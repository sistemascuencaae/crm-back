<?php

namespace App\Http\Controllers\paginaWeb;

use App\Http\Controllers\Controller;
use App\Http\Resources\RespuestaApi;
use App\Support\CorreosPedido;
use App\Support\RastreoTransportista;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

// Checkout y pedidos del cliente de la tienda (siempre con sesión: guard 'cliente', middleware cliente.sesion).
// Las reglas viven en ecommerce.fn_pedido_* (database/sql/pedidos.sql y pedidos_tienda.sql): qué se compra (el carrito
// tal como lo muestra la tienda), los datos de entrega, los montos, los estados y la auditoría (módulo PEDIDOS).
// El pago es SIMULADO mientras no se elige la pasarela: solo funciona si config('tienda.pago_simulado') está activo
// (TIENDA_PAGO_SIMULADO en el .env; nunca en producción).
// Respuesta de siempre (RespuestaApi, HTTP 200); los errores llevan además 'codigo' y 'campo'.
class PedidosTiendaController extends Controller
{
    private const METODO_SIMULADO = 'SIMULADO';

    // Código que lanza la función PG -> mensaje para la tienda. %s: el número del código (largo máximo)
    private const MENSAJES_ERROR = [
        'CLIENTE_NO_EXISTE'       => 'Tu sesión venció. Vuelve a ingresar.',
        'CORREO_SIN_CONFIRMAR'    => 'Confirma tu correo para poder comprar. Puedes reenviar el correo desde Mi cuenta.',
        'CARRITO_VACIO'           => 'Tu carrito está vacío.',
        'CARRITO_CON_AVISOS'      => 'Algunos productos de tu carrito cambiaron. Revísalo antes de pagar.',
        'TOTAL_CAMBIO'            => 'El total de tu compra cambió. Revisa tu carrito antes de pagar.',
        'CAMPO_REQUERIDO'         => 'Este dato es obligatorio.',
        'CAMPO_LARGO'             => 'Máximo %s caracteres.',
        'CAMPO_INVALIDO'          => 'El valor no es válido.',
        'TELEFONO_INVALIDO'       => 'Escribe un celular válido (09XXXXXXXX).',
        'PARROQUIA_INVALIDA'      => 'Elige la provincia, la ciudad y la parroquia de la lista.',
        'IDENTIFICACION_INVALIDA' => 'La cédula o RUC no es válida.',
        'PEDIDO_NO_EXISTE'        => 'No encontramos ese pedido.',
        'ENVIO_NO_EXISTE'         => 'No encontramos ese paquete.',
        'PEDIDO_NO_POR_PAGAR'     => 'Este pedido ya no se puede pagar.',
        'PAGO_NO_DISPONIBLE'      => 'El pago todavía no está disponible.',
    ];

    // GET public/pagina-web/pedidos/checkout → {carrito, subtotal, envio, total, puede_comprar, entrega, pago_simulado}
    public function checkout(Request $request)
    {
        try {
            $c = json_decode(DB::selectOne('SELECT ecommerce.fn_pedido_checkout(?::jsonb) AS c', [json_encode(['clw_id' => $this->clwId($request)])])->c, true);
            $c['carrito']['lineas'] = $this->conImagenes($c['carrito']['lineas']);
            $c['pago_simulado']     = (bool) config('tienda.pago_simulado');

            return response()->json(RespuestaApi::returnResultado('success', 'Checkout', $c));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudo cargar el checkout');
        }
    }

    // GET public/pagina-web/pedidos/ubicaciones → [{id, nombre, ciudades: [{id, nombre, parroquias: [{id, nombre}]}]}]
    // El catálogo para los combos Provincia → Ciudad → Parroquia del checkout (ecommerce.fn_pedido_ubicaciones)
    public function ubicaciones()
    {
        try {
            $u = json_decode(DB::selectOne('SELECT ecommerce.fn_pedido_ubicaciones() AS u')->u, true);

            return response()->json(RespuestaApi::returnResultado('success', 'Ubicaciones', $u));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudieron cargar las provincias');
        }
    }

    // POST public/pagina-web/pedidos   (el intento de compra: todavía sin número; el número se asigna al pagar)
    //   {entrega: {nombres, apellidos, identificacion, telefono, parroquia_id, calle_principal,
    //                                   calle_secundaria, referencia}, total_esperado}
    // Crea el pedido POR_PAGAR desde el carrito → {ped_id, numero, total}
    public function crear(Request $request)
    {
        try {
            $clwId = $this->clwId($request);
            $id = DB::selectOne('SELECT ecommerce.fn_pedido_crear(?::jsonb) AS id', [json_encode([
                'clw_id'         => $clwId,
                'entrega'        => is_array($request->input('entrega')) ? $request->input('entrega') : null,
                'total_esperado' => $request->input('total_esperado'),
                'auditoria'      => $this->auditoria($request),
            ], JSON_UNESCAPED_UNICODE)])->id;

            $pedido = DB::selectOne('SELECT ped_numero AS numero, ped_total AS total FROM ecommerce.pedidos WHERE ped_id = ?', [$id]);

            return response()->json(RespuestaApi::returnResultado('success', 'Pedido creado', [
                'ped_id' => (int) $id, 'numero' => $pedido->numero, 'total' => (float) $pedido->total,
            ]));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudo crear el pedido');
        }
    }

    // POST public/pagina-web/pedidos/{id}/pago-simulado   {aprobado: true | false}
    // Imita la respuesta de la pasarela. Aprobado → PAGADO con su número (lo comprado sale del carrito y sale el correo
    // "Gracias por tu compra"); rechazado → sigue por pagar.
    public function pagoSimulado(Request $request, int $pedId)
    {
        if (!config('tienda.pago_simulado')) {
            return $this->errorCodigo('PAGO_NO_DISPONIBLE');
        }
        $aprobado = filter_var($request->input('aprobado'), FILTER_VALIDATE_BOOLEAN);

        try {
            DB::selectOne('SELECT ecommerce.fn_pedido_pagar(?::jsonb) AS id', [json_encode([
                'ped_id'     => $pedId,
                'clw_id'     => $this->clwId($request),
                'aprobado'   => $aprobado,
                'metodo'     => self::METODO_SIMULADO,
                'referencia' => 'SIM-' . Str::upper(Str::random(12)),
                'auditoria'  => $this->auditoria($request),
            ])]);

            if (!$aprobado) {
                return response()->json(['code' => 500] + RespuestaApi::returnResultado('error', 'El pago fue rechazado. Puedes intentarlo de nuevo.', null)
                    + ['codigo' => 'PAGO_RECHAZADO', 'campo' => null]);
            }

            CorreosPedido::enviarPendientes($pedId);

            return response()->json(RespuestaApi::returnResultado('success', '¡Pago confirmado! Gracias por tu compra.', $this->detalle($request, $pedId)));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudo registrar el pago');
        }
    }

    // GET public/pagina-web/pedidos?pagina=1&tamanio=10   ("Mis pedidos") → {registros, total, pagina, tamanio}
    public function listar(Request $request)
    {
        try {
            $pagina  = max((int) $request->query('pagina', 1), 1);
            $tamanio = min(max((int) $request->query('tamanio', 10), 1), 50);
            $registros = DB::select('SELECT * FROM ecommerce.fn_pedidos_cliente_listar(?, ?, ?)', [$this->clwId($request), $pagina, $tamanio]);

            return response()->json(RespuestaApi::returnResultado('success', 'Tus pedidos', [
                'registros' => $registros,
                'total'     => (int) ($registros[0]->total_registros ?? 0),
                'pagina'    => $pagina,
                'tamanio'   => $tamanio,
            ]));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudieron cargar tus pedidos');
        }
    }

    // GET public/pagina-web/pedidos/{id} → el pedido con sus productos, la línea de tiempo y el enlace de rastreo
    public function ver(Request $request, int $pedId)
    {
        try {
            $pedido = $this->detalle($request, $pedId);
            if ($pedido === null) {
                return $this->errorCodigo('PEDIDO_NO_EXISTE');
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Pedido ' . $pedido['numero'], $pedido));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudo cargar el pedido');
        }
    }

    // GET public/pagina-web/pedidos/envios/{penId}/rastreo → el movimiento de un paquete que publica la transportista
    // (un pedido puede llegar en varios paquetes, cada uno con su guía):
    //   {disponible, estado_actual, origen, destino, movimientos: [{estado, fecha, detalle}], consultado_en, url}
    // disponible = false: no hay nada que mostrar (sin despachar, transportista sin lector o su página no se pudo leer):
    // la tienda deja solo el enlace. La lectura se guarda 30 minutos (ecommerce.pedidos_rastreos); si la página falla se
    // muestra la última que hubo.
    public function rastreo(Request $request, int $penId)
    {
        try {
            $r = json_decode(DB::selectOne('SELECT ecommerce.fn_pedido_rastreo_ver(?::jsonb) AS r', [json_encode([
                'pen_id' => $penId, 'clw_id' => $this->clwId($request),
            ])])->r, true);

            $datos = $r['datos'];
            $consultadoEn = $r['consultado_en'];
            $pedidoActualizado = null;
            if ($r['lector'] !== null && !$r['vigente']) {
                $leido = RastreoTransportista::leer($r['lector'], $r['url']);
                if ($leido !== null) {
                    $antes = DB::selectOne('SELECT ped_id, pen_estado FROM ecommerce.pedidos_envios WHERE pen_id = ?', [$penId]);
                    // Si la lectura dice "en reparto" o "entregado", la base cambia el paquete (y el pedido) y anota su correo
                    DB::selectOne('SELECT ecommerce.fn_pedido_rastreo_guardar(?::jsonb)', [json_encode([
                        'pen_id' => $penId, 'guia' => $r['guia'], 'datos' => $leido,
                    ], JSON_UNESCAPED_UNICODE)]);
                    CorreosPedido::enviarPendientes((int) $antes->ped_id);
                    $datos = $leido;
                    $consultadoEn = now()->toIso8601String();

                    // Si el paquete cambió de estado, va el pedido como quedó en la base: la tienda lo repinta (sus pasos
                    // y su estado) sin recargar, y coincide con el movimiento que acaba de leer.
                    $ahora = DB::selectOne('SELECT pen_estado FROM ecommerce.pedidos_envios WHERE pen_id = ?', [$penId]);
                    if ($ahora->pen_estado !== $antes->pen_estado) {
                        $pedidoActualizado = $this->detalle($request, (int) $antes->ped_id);
                    }
                }
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Movimiento del envío', [
                'disponible'    => $datos !== null,
                'estado_actual' => $datos['estado_actual'] ?? null,
                'origen'        => $datos['origen'] ?? null,
                'destino'       => $datos['destino'] ?? null,
                'movimientos'   => $datos['movimientos'] ?? [],
                'consultado_en' => $datos !== null ? $consultadoEn : null,
                'url'           => $r['url'],
                'pedido'        => $pedidoActualizado,   // null si el paquete no cambió
            ]));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudo consultar el movimiento del envío');
        }
    }

    // -----------------------------------------------------------------

    private function detalle(Request $request, int $pedId): ?array
    {
        $fila = DB::selectOne('SELECT ecommerce.fn_pedido_cliente_ver(?::jsonb) AS p', [json_encode(['ped_id' => $pedId, 'clw_id' => $this->clwId($request)])]);
        if ($fila === null || $fila->p === null) {
            return null;
        }
        $p = json_decode($fila->p, true);
        $p['items'] = $this->conImagenes($p['items']);
        foreach ($p['envios'] ?? [] as $k => $envio) {
            $p['envios'][$k]['items'] = $this->conImagenes($envio['items'] ?? []);
        }

        return $p;
    }

    // Las fotos con la dirección de este servidor (como el carrito)
    private function conImagenes(array $filas): array
    {
        foreach ($filas as $i => $f) {
            $filas[$i]['imagenes'] = array_map(fn ($ruta) => url($ruta), is_array($f['imagenes'] ?? null) ? $f['imagenes'] : []);
        }

        return $filas;
    }

    private function clwId(Request $request): int
    {
        return (int) $request->attributes->get('cliente_perfil')->clw_id;
    }

    // El cliente que hace la operación (como en ClientesTiendaController)
    private function auditoria(Request $request): array
    {
        $c = $request->attributes->get('cliente_perfil');

        return [
            'usuario_id'     => null,
            'usuario_login'  => mb_strtolower(trim((string) ($c->clw_correo ?? ''))),
            'usuario_nombre' => trim(trim((string) ($c->clw_nombres ?? '')) . ' ' . trim((string) ($c->clw_apellidos ?? ''))),
            'ip_address'     => $request->ip(),
            'user_agent'     => $request->userAgent(),
            'request_id'     => (string) Str::uuid(),
        ];
    }

    // Error de un código de la base. Desconocido → mensaje genérico con codigo null (el detalle queda en el log).
    // El código viene después de "ERROR:", con el campo y a veces un número:  ERROR:  CAMPO_LARGO:direccion:300
    private function error(QueryException $e, string $mensajeGenerico)
    {
        if (preg_match('/ERROR:\s+([A-Z_]+)(?::([a-z0-9_.]+))?(?::(\d+))?/', $e->getMessage(), $m) && isset(self::MENSAJES_ERROR[$m[1]])) {
            return $this->errorCodigo($m[1], $m[2] ?? null, $m[3] ?? null);
        }

        Log::error($mensajeGenerico, ['error' => $e->getMessage()]);

        return response()->json(RespuestaApi::returnResultado('error', $mensajeGenerico, null) + ['codigo' => null, 'campo' => null]);
    }

    // {code: 500, status: 'error', message, data: null, codigo, campo}
    private function errorCodigo(string $codigo, ?string $campo = null, $numero = null)
    {
        $mensaje = sprintf(self::MENSAJES_ERROR[$codigo], $numero ?? '');

        return response()->json(
            ['code' => 500] + RespuestaApi::returnResultado('error', $mensaje, null) + ['codigo' => $codigo, 'campo' => $campo ?: null]
        );
    }
}
