<?php

namespace App\Http\Controllers\ecommerce;

use App\Http\Controllers\Controller;
use App\Http\Resources\RespuestaApi;
use App\Support\CorreosPedido;
use App\Support\RastreoTransportista;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

// Pedidos de la tienda desde el CRM (Ecommerce > Pedidos): solo los pagados. Cada pedido se divide en ENVÍOS, uno por
// remitente (cada proveedor de dropshipping y Almacenes España). Aquí: listar (con el filtro por remitente), ver y, por envío: aceptar y despachar (transportista + guía); entregado lo marca solo el rastreo de la transportista. Un pedido pagado
// no se rechaza ni cambia de remitente: cada remitente despacha el suyo sí o sí. Los proveedores trabajan los suyos en Dropshipping > Pedidos
// (dropshipping/PedidoProveedorController). Las reglas viven en ecommerce.fn_pedido_* (database/sql/pedidos*.sql,
// pedidos_envios.sql): validan el estado, guardan, auditan (módulo PEDIDOS) y anotan los correos al cliente y a los
// proveedores, que se envían después de cada acción (App\Support\CorreosPedido). Cada escritura manda
// {datos, auditoria} (estándar de Clientes).
// También lo usa el perfil DROPSHIPPING (15-dic-2026): con un usuario ligado a un proveedor la base deja ver y atender solo sus
// envíos (fn_pedido_proveedor_sesion, fn_pedido_foto_sesion; database/sql/pedidos_tienda_proveedor.sql).
class PedidoController extends Controller
{
    // Código que lanza la función PG -> mensaje para el usuario. %s: el número del código (largo máximo)
    private const MENSAJES_ERROR = [
        'PEDIDO_NO_EXISTE'        => 'El pedido no existe.',
        'PEDIDO_ESTADO_INVALIDO'  => 'El pedido ya cambió de estado. Actualice la lista.',
        'ENVIO_NO_EXISTE'         => 'El envío no existe.',
        'ENVIO_ESTADO_INVALIDO'   => 'El envío ya cambió de estado. Vuelva a abrir el pedido.',
        'CAMPO_REQUERIDO'         => 'El campo es requerido.',
        'CAMPO_MUY_LARGO'         => 'Máximo %s caracteres.',
        'TRANSPORTISTA_NO_EXISTE' => 'Elija una transportista activa.',
        'GUIA_INVALIDA'           => 'Solo letras, números y guion (4 a 40).',
        'REQUIERE_USUARIO'        => 'No se identificó al usuario.',
        'USUARIO_SIN_PROVEEDOR'   => 'El usuario no está ligado a ningún proveedor. Se asigna en Configuración > Usuarios.',
    ];

    // Filtro de la lista: los estados de un pedido pagado (sin POR_PAGAR ni ANULADO: el CRM solo ve los pagados y un
    // pedido pagado no se anula)
    private const ESTADOS = [
        ['id' => 'PAGADO', 'label' => 'Recibido'],
        ['id' => 'CONFIRMADO', 'label' => 'Confirmado'],
        ['id' => 'ENVIO_PARCIAL', 'label' => 'Enviado parcialmente'],
        ['id' => 'DESPACHADO', 'label' => 'Despachado'],
        ['id' => 'EN_REPARTO', 'label' => 'En reparto'],
        ['id' => 'ENTREGADO', 'label' => 'Entregado'],
    ];

    // GET ecommerce/listPedidos?busqueda=&estado=&cli_id=&emp_id=&pagina=1&tamanio=20   → {registros, total, pagina, tamanio}
    // cli_id: vacío = todos; 0 = con envíos de Almacenes España; > 0 = con envíos de ese proveedor.
    // emp_id: vacío = todos; si no, solo las ventas asistidas de ese vendedor.
    public function listar(Request $request)
    {
        try {
            $pagina   = max((int) $request->query('pagina', 1), 1);
            $tamanio  = min(max((int) $request->query('tamanio', 20), 1), 100);
            $busqueda = trim((string) $request->query('busqueda', ''));
            $estado   = trim((string) $request->query('estado', ''));
            $cliId    = trim((string) $request->query('cli_id', ''));
            $cliId    = ctype_digit($cliId) ? (int) $cliId : null;
            $empId    = trim((string) $request->query('emp_id', ''));
            $empId    = ctype_digit($empId) ? (int) $empId : null;
            // Usuario de un proveedor: siempre sus envíos, llegue el cli_id que llegue
            $cliId    = $this->proveedorSesion() ?? $cliId;

            $registros = DB::select('SELECT * FROM ecommerce.fn_pedido_listar_paginacion(?, ?, ?, ?, ?, ?)', [$pagina, $tamanio, $busqueda, $estado, $cliId, $empId]);

            return response()->json(RespuestaApi::returnResultado('success', 'Pedidos listados con éxito', [
                'registros' => $registros,
                'total'     => (int) ($registros[0]->total_registros ?? 0),
                'pagina'    => $pagina,
                'tamanio'   => $tamanio,
            ]));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudieron listar los pedidos');
        }
    }

    // GET ecommerce/catalogosPedidos → {estados, transportistas, remitentes, vendedores}
    // remitentes: el combo del filtro (0 = Almacenes España y los proveedores que tienen o tuvieron envíos)
    // vendedores: el combo del filtro (los vendedores con pedidos pagados: venta asistida)
    // proveedor: {id, label} si el usuario es de un proveedor (la lista queda fija en sus envíos, sin los filtros de
    // remitente ni vendedor); null = usuario interno
    public function catalogos()
    {
        try {
            $cliId = $this->proveedorSesion();
            $proveedor = $cliId === null ? null : [
                'id'    => $cliId,
                'label' => DB::selectOne('SELECT ecommerce.fn_pedido_remitente_nombre(?) AS n', [$cliId])->n,
            ];

            return response()->json(RespuestaApi::returnResultado('success', 'Catálogos', [
                'estados'        => self::ESTADOS,
                'transportistas' => DB::select('SELECT * FROM ecommerce.fn_transportistas_catalogo()'),
                'proveedor'      => $proveedor,
                // Solo proveedores: sin elegir ninguno, la lista es la de Almacenes España (cli_id 0)
                'remitentes'     => $proveedor ? [$proveedor] : DB::select('SELECT id, label FROM ecommerce.fn_pedido_remitentes_filtro() WHERE id > 0'),
                'vendedores'     => $proveedor ? [] : DB::select('SELECT id, label FROM ecommerce.fn_pedido_vendedores_filtro()'),
            ]));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudieron cargar los catálogos');
        }
    }

    // GET ecommerce/enviosEnCaminoPedidos   Los envíos despachados o en reparto que se pueden consultar a la transportista
    // (botón "Actualizar seguimiento": el front los consulta uno por uno) → [{pen_id, numero, envio, guia, ...}]
    // Usuario de un proveedor: solo los suyos (lo decide la base)
    public function enviosEnCamino()
    {
        try {
            $envios = array_map(fn ($e) => [
                'pen_id' => $e->pen_id, 'numero' => $e->numero, 'envio' => $e->envio, 'estado' => $e->estado,
                'transportista' => $e->transportista, 'guia' => $e->guia,
            ], DB::select('SELECT * FROM ecommerce.fn_pedido_rastreo_en_camino_sesion(?)', [auth('api')->id()]));

            return response()->json(RespuestaApi::returnResultado('success', 'Envíos en camino', $envios));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudieron cargar los envíos en camino');
        }
    }

    // POST ecommerce/consultarSeguimientoEnvio/{penId}   Lee ahora la página de la transportista y guarda lo leído (la
    // base decide si pasa a "En reparto" o "Entregado", igual que el comando de cada hora) y envía los correos que falten.
    // → {pen_id, leido (false = la transportista no respondió), estado_antes, estado, cambio, ultimo_movimiento}
    public function consultarSeguimientoEnvio(int $penId)
    {
        try {
            // Usuario de un proveedor: solo un envío suyo
            $e = DB::selectOne('SELECT * FROM ecommerce.fn_pedido_rastreo_en_camino_sesion(?) WHERE pen_id = ?', [auth('api')->id(), $penId]);
            if ($e === null) {
                return response()->json(RespuestaApi::returnResultado('error', 'El envío ya no está en camino.', null));
            }

            $leido = RastreoTransportista::leer($e->lector, $e->url, RastreoTransportista::SEGUNDOS_TIENDA);
            $estado = $e->estado;
            if ($leido !== null) {
                DB::selectOne('SELECT ecommerce.fn_pedido_rastreo_guardar(?::jsonb)', [json_encode([
                    'pen_id' => $e->pen_id, 'guia' => $e->guia, 'datos' => $leido,
                ], JSON_UNESCAPED_UNICODE)]);
                $estado = DB::selectOne('SELECT pen_estado FROM ecommerce.pedidos_envios WHERE pen_id = ?', [$e->pen_id])->pen_estado;
                CorreosPedido::enviarPendientes((int) $e->ped_id);
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Seguimiento consultado', [
                'pen_id'            => $e->pen_id,
                'leido'             => $leido !== null,
                'estado_antes'      => $e->estado,
                'estado'            => $estado,
                'cambio'            => $estado !== $e->estado,
                'ultimo_movimiento' => $leido['movimientos'][0]['estado'] ?? ($leido['estado_actual'] ?? null),
            ]));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudo consultar el seguimiento');
        }
    }

    // GET ecommerce/getPedido/{id}   El pedido con sus envíos (sin filas → code 404 en el cuerpo). Usuario de un
    // proveedor: solo su envío, sin los productos ni los totales de todo el pedido (lo decide la base)
    public function buscar(int $pedId)
    {
        try {
            $fila = DB::selectOne('SELECT ecommerce.fn_pedido_foto_sesion(?, ?) AS p', [$pedId, auth('api')->id()]);
            if ($fila === null || $fila->p === null) {
                return response()->json(['code' => 404] + RespuestaApi::returnResultado('error', 'El pedido no existe.', null));
            }
            $pedido = json_decode($fila->p, true);
            if ($this->proveedorSesion() === null) {
                $pedido['linea_tiempo'] = json_decode(DB::selectOne('SELECT ecommerce.fn_pedido_linea_tiempo(?) AS l', [$pedId])->l, true);
            }
            // Seguimiento de cada envío con su historia completa (rechazos y cambios de remitente incluidos) y la última
            // lectura de la página de la transportista (pestaña Seguimiento)
            foreach ($pedido['envios'] ?? [] as $k => $envio) {
                $pedido['envios'][$k]['historial'] = json_decode(DB::selectOne('SELECT ecommerce.fn_pedido_envio_historial(?) AS h', [$envio['pen_id']])->h, true);
                $pedido['envios'][$k]['rastreo'] = json_decode(DB::selectOne('SELECT ecommerce.fn_pedido_envio_rastreo(?) AS r', [$envio['pen_id']])->r, true);
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Pedido', $pedido));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudo cargar el pedido');
        }
    }

    // POST ecommerce/aceptarEnvioPedido/{penId}   NUEVO → ACEPTADO (sin correo al cliente). Normalmente los nuestros; los de
    // un proveedor los acepta él, pero el CRM puede hacerlo por él (por ejemplo, si avisó por teléfono)
    public function aceptarEnvio(Request $request, int $penId)
    {
        return $this->escribirEnvio('fn_pedido_envio_aceptar', $request, $penId, [], 'Envío aceptado', 'Error al aceptar el envío');
    }

    // POST ecommerce/despacharEnvioPedido/{penId}   {tra_id, guia}   ACEPTADO → DESPACHADO (correo "Tu paquete ha sido
    // enviado"). Ya despachado o en reparto: corrige la transportista o la guía
    public function despacharEnvio(Request $request, int $penId)
    {
        return $this->escribirEnvio('fn_pedido_envio_despachar', $request, $penId, $request->only(['tra_id', 'guia']), 'Envío despachado', 'Error al despachar el envío');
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
            // Usuario de un proveedor: solo de un pedido con un envío suyo
            if ($this->proveedorSesion() !== null
                && DB::selectOne('SELECT ecommerce.fn_pedido_foto_sesion(?, ?) AS p', [$pedId, auth('api')->id()])->p === null) {
                return response()->json(RespuestaApi::returnResultado('error', 'El pedido no existe.', null));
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

    // Acción sobre un envío → {pen_id, ped_id}. Después, los correos que dejó anotados (si uno falla, la acción ya quedó;
    // se reintenta cada hora).
    private function escribirEnvio(string $funcion, Request $request, int $penId, array $datos, string $mensaje, string $mensajeGenerico)
    {
        try {
            $id = (int) $this->ejecutar($funcion, ['pen_id' => $penId] + $datos, $request);
            $pedId = (int) DB::selectOne('SELECT ped_id FROM ecommerce.pedidos_envios WHERE pen_id = ?', [$id])->ped_id;
            CorreosPedido::enviarPendientes($pedId);

            return response()->json(RespuestaApi::returnResultado('success', $mensaje, ['pen_id' => $id, 'ped_id' => $pedId]));
        } catch (QueryException $e) {
            return $this->error($e, $mensajeGenerico);
        }
    }

    // Usuario de un proveedor: va "proveedor" y la base solo le deja tocar sus envíos (fn_pedido_envio_bloquear)
    private function ejecutar(string $funcion, array $datos, Request $request)
    {
        if ($this->proveedorSesion() !== null) {
            $datos['proveedor'] = ['user_id' => auth('api')->id(), 'cli_id' => null];
        }

        return DB::selectOne("SELECT ecommerce.{$funcion}(?::jsonb) AS id", [json_encode(
            $datos + ['auditoria' => $this->contextoAuditoriaForense($request)],
            JSON_UNESCAPED_UNICODE
        )])->id;
    }

    // El proveedor del usuario de la sesión (perfil DROPSHIPPING ligado a un proveedor); null = usuario interno, ve todo.
    // Lo decide la base (ecommerce.fn_pedido_proveedor_sesion, database/sql/pedidos_tienda_proveedor.sql).
    private ?int $proveedorSesion = null;
    private bool $proveedorSesionLeido = false;

    private function proveedorSesion(): ?int
    {
        if (!$this->proveedorSesionLeido) {
            $cliId = DB::selectOne('SELECT ecommerce.fn_pedido_proveedor_sesion(?) AS c', [auth('api')->id()])->c;
            $this->proveedorSesion = $cliId === null ? null : (int) $cliId;
            $this->proveedorSesionLeido = true;
        }

        return $this->proveedorSesion;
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
