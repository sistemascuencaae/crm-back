<?php

namespace App\Http\Controllers\ecommerce;

use App\Http\Controllers\Controller;
use App\Http\Resources\RespuestaApi;
use App\Support\CorreosPedido;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

// Pedidos de la tienda desde el CRM (Ecommerce > Pedidos): solo los pagados. Listar (con el aviso de los que esperan
// confirmación), ver, aceptar (confirmar), despachar (transportista + guía), entregar y rechazar. Por ahora vendemos y
// despachamos nosotros (sin proveedores). Las reglas viven en ecommerce.fn_pedido_* (database/sql/pedidos*.sql):
// validan el estado, guardan, auditan (módulo PEDIDOS) y anotan los correos al cliente, que se envían después de cada
// acción (App\Support\CorreosPedido). Cada escritura manda {datos, auditoria} (estándar de Clientes).
class PedidoController extends Controller
{
    // Código que lanza la función PG -> mensaje para el usuario. %s: el número del código (largo máximo)
    private const MENSAJES_ERROR = [
        'PEDIDO_NO_EXISTE'       => 'El pedido no existe.',
        'PEDIDO_ESTADO_INVALIDO' => 'El pedido ya cambió de estado. Actualice la lista.',
        'CAMPO_REQUERIDO'        => 'El campo es requerido.',
        'CAMPO_MUY_LARGO'        => 'Máximo %s caracteres.',
        'TRANSPORTISTA_NO_EXISTE'=> 'Elija una transportista activa.',
        'GUIA_INVALIDA'          => 'Solo letras, números y guion (4 a 40).',
    ];

    // Filtro de la lista: los estados de un pedido pagado (ck_pedidos_estado sin POR_PAGAR, que el CRM no ve) y
    // SIN_CONFIRMAR (Recibidos hace más de ecommerce.fn_pedido_horas_sin_confirmar() horas)
    private const ESTADOS = [
        ['id' => 'SIN_CONFIRMAR', 'label' => 'Sin confirmar (atrasados)'],
        ['id' => 'PAGADO', 'label' => 'Recibido'],
        ['id' => 'CONFIRMADO', 'label' => 'Confirmado'],
        ['id' => 'DESPACHADO', 'label' => 'Despachado'],
        ['id' => 'EN_REPARTO', 'label' => 'En reparto'],
        ['id' => 'ENTREGADO', 'label' => 'Entregado'],
        ['id' => 'ANULADO', 'label' => 'Rechazado'],
    ];

    // GET ecommerce/listPedidos?busqueda=&estado=&pagina=1&tamanio=20   → {registros, total, pagina, tamanio, resumen}
    // resumen: {sin_confirmar, horas} para el aviso de arriba de la lista
    public function listar(Request $request)
    {
        try {
            $pagina   = max((int) $request->query('pagina', 1), 1);
            $tamanio  = min(max((int) $request->query('tamanio', 20), 1), 100);
            $busqueda = trim((string) $request->query('busqueda', ''));
            $estado   = trim((string) $request->query('estado', ''));

            $registros = DB::select('SELECT * FROM ecommerce.fn_pedido_listar_paginacion(?, ?, ?, ?)', [$pagina, $tamanio, $busqueda, $estado]);

            return response()->json(RespuestaApi::returnResultado('success', 'Pedidos listados con éxito', [
                'registros' => $registros,
                'total'     => (int) ($registros[0]->total_registros ?? 0),
                'pagina'    => $pagina,
                'tamanio'   => $tamanio,
                'resumen'   => json_decode(DB::selectOne('SELECT ecommerce.fn_pedido_resumen_crm() AS r')->r, true),
            ]));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudieron listar los pedidos');
        }
    }

    // GET ecommerce/catalogosPedidos → {estados, transportistas}
    public function catalogos()
    {
        try {
            return response()->json(RespuestaApi::returnResultado('success', 'Catálogos', [
                'estados'        => self::ESTADOS,
                'transportistas' => DB::select('SELECT * FROM ecommerce.fn_transportistas_catalogo()'),
            ]));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudieron cargar los catálogos');
        }
    }

    // GET ecommerce/getPedido/{id}   (sin filas → code 404 en el cuerpo)
    public function buscar(int $pedId)
    {
        try {
            $fila = DB::selectOne('SELECT ecommerce.fn_pedido_foto(?) AS p', [$pedId]);
            if ($fila === null || $fila->p === null) {
                return response()->json(['code' => 404] + RespuestaApi::returnResultado('error', 'El pedido no existe.', null));
            }
            $pedido = json_decode($fila->p, true);
            $pedido['linea_tiempo'] = json_decode(DB::selectOne('SELECT ecommerce.fn_pedido_linea_tiempo(?) AS l', [$pedId])->l, true);

            return response()->json(RespuestaApi::returnResultado('success', 'Pedido', $pedido));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudo cargar el pedido');
        }
    }

    // POST ecommerce/confirmarPedido/{id}   Recibido (PAGADO) → CONFIRMADO ("Aceptar pedido"; sin correo al cliente)
    public function confirmar(Request $request, int $pedId)
    {
        return $this->escribir('fn_pedido_confirmar', $request, $pedId, [], 'Pedido aceptado', 'Error al aceptar el pedido');
    }

    // POST ecommerce/despacharPedido/{id}   {tra_id, guia}   CONFIRMADO → DESPACHADO (correo "Tu paquete ha sido enviado").
    // Ya despachado o en reparto: corrige la transportista o la guía
    public function despachar(Request $request, int $pedId)
    {
        return $this->escribir('fn_pedido_despachar', $request, $pedId, $request->only(['tra_id', 'guia']), 'Pedido despachado', 'Error al despachar el pedido');
    }

    // POST ecommerce/entregarPedido/{id}   DESPACHADO / EN_REPARTO → ENTREGADO (correo "Tu paquete fue entregado"). Con
    // Servientrega lo hace solo el seguimiento automático; el botón queda por si acaso
    public function entregar(Request $request, int $pedId)
    {
        return $this->escribir('fn_pedido_entregar', $request, $pedId, [], 'Pedido entregado', 'Error al marcar el pedido como entregado');
    }

    // POST ecommerce/anularPedido/{id}   {motivo}   Rechaza el pedido: solo Recibido o Confirmado (con guía ya no). Correo
    // al cliente con el motivo; la devolución del dinero se hace fuera del sistema
    public function anular(Request $request, int $pedId)
    {
        return $this->escribir('fn_pedido_anular', $request, $pedId, $request->only(['motivo']), 'Pedido rechazado', 'Error al rechazar el pedido');
    }

    // GET ecommerce/pedidoAuditoria?ped_id=&pagina=1&tamanio=10&busqueda=
    // Resumen (quién lo creó y lo cambió por última vez) e historial paginado con la foto completa de cada cambio.
    public function auditoria(Request $request)
    {
        try {
            $pedId    = (int) $request->query('ped_id', 0);
            $pagina   = max((int) $request->query('pagina', 1), 1);
            $tamanio  = min(max((int) $request->query('tamanio', 10), 1), 100);
            $busqueda = trim((string) $request->query('busqueda', ''));

            if ($pedId <= 0) {
                return response()->json(RespuestaApi::returnResultado('error', 'Pedido no válido', null));
            }

            $resumen = DB::selectOne('SELECT * FROM ecommerce.fn_pedido_auditoria_resumen(?)', [$pedId]);
            $eventos = DB::select('SELECT * FROM ecommerce.fn_pedido_auditoria_listar_paginacion(?, ?, ?, ?)', [$pedId, $pagina, $tamanio, $busqueda]);

            return response()->json(RespuestaApi::returnResultado('success', 'Auditoría cargada con éxito', [
                'resumen' => $resumen,
                'eventos' => $eventos,
                'total'   => (int) ($eventos[0]->total_registros ?? 0),
                'pagina'  => $pagina,
                'tamanio' => $tamanio,
            ]));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudo cargar la auditoría del pedido');
        }
    }

    // -----------------------------------------------------------------

    private function escribir(string $funcion, Request $request, int $pedId, array $datos, string $mensaje, string $mensajeGenerico)
    {
        try {
            $id = DB::selectOne("SELECT ecommerce.{$funcion}(?::jsonb) AS id", [json_encode(
                ['ped_id' => $pedId] + $datos + ['auditoria' => $this->contextoAuditoriaForense($request)],
                JSON_UNESCAPED_UNICODE
            )])->id;

            // Los correos que la acción dejó anotados (si uno falla, la acción ya quedó; se reintenta cada hora)
            CorreosPedido::enviarPendientes((int) $id);

            return response()->json(RespuestaApi::returnResultado('success', $mensaje, ['ped_id' => (int) $id]));
        } catch (QueryException $e) {
            return $this->error($e, $mensajeGenerico);
        }
    }

    // Contexto de auditoría (estándar de Clientes): el usuario del CRM que hace el cambio.
    private function contextoAuditoriaForense(Request $request): array
    {
        $u = auth('api')->user();

        return [
            'usuario_id'     => $u->id ?? null,
            'usuario_login'  => $u->usu_alias ?? null,
            'usuario_nombre' => $u ? trim(trim($u->surname ?? '') . ' ' . trim($u->name ?? '')) : null,
            'ip_address'     => $request->ip(),
            'user_agent'     => $request->userAgent(),
            'request_id'     => (string) Str::uuid(),
        ];
    }

    // Código conocido → su mensaje; si trae campo, data = {campo: mensaje} y el CRM lo pinta debajo del campo.
    // Desconocido → mensaje genérico (el detalle queda en el log). Ejemplo:  ERROR:  GUIA_INVALIDA:guia
    private function error(QueryException $e, string $mensajeGenerico)
    {
        if (preg_match('/ERROR:\s+([A-Z_]+)(?::([a-z0-9_.]+))?(?::(\d+))?/', $e->getMessage(), $m)
            && isset(self::MENSAJES_ERROR[$m[1]])) {
            $mensaje = sprintf(self::MENSAJES_ERROR[$m[1]], $m[3] ?? '');
            $campo   = $m[2] ?? '';

            if ($campo !== '') {
                return response()->json(RespuestaApi::returnResultado('error', 'Revisa los datos marcados.', [$campo => $mensaje]));
            }

            return response()->json(RespuestaApi::returnResultado('error', $mensaje, null));
        }

        Log::error($mensajeGenerico, ['error' => $e->getMessage()]);

        return response()->json(RespuestaApi::returnResultado('error', $mensajeGenerico, null));
    }
}
