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

// Checkout y pedidos de la tienda. Comprar se puede:
//   - con sesión (guard 'cliente', middleware cliente.sesion:opcional deja el perfil): su carrito y el correo de su cuenta;
//   - sin cuenta: el carrito de invitado (su token en la cabecera X-Carrito, como en CarritoTiendaController). Al crear el
//     pedido se genera su enlace privado (acceso, 48 caracteres): con él lo paga, lo ve y sigue sus paquetes
//     (invitado/{acceso}); va también en los correos.
// "Mis pedidos" (listar, ver, rastreo por id) exige sesión.
// Las reglas viven en ecommerce.fn_pedido_* (database/sql/pedidos*.sql, la última pedidos_sin_cuenta.sql): qué se compra
// (el carrito tal como lo muestra la tienda), los datos del comprador y de envío, los montos, los estados, la auditoría
// (módulo PEDIDOS) y unir a la cuenta los pedidos hechos sin cuenta con el mismo correo.
// El pago es SIMULADO mientras no se elige la pasarela: solo funciona si config('tienda.pago_simulado') está activo
// (TIENDA_PAGO_SIMULADO en el .env; nunca en producción).
// Respuesta de siempre (RespuestaApi, HTTP 200); los errores llevan además 'codigo' y 'campo'.
class PedidosTiendaController extends Controller
{
    private const METODO_SIMULADO = 'SIMULADO';
    private const CABECERA_INVITADO = 'X-Carrito';
    private const CABECERA_COMPARTIDO = 'X-Carrito-Compartido';   // venta asistida: la clave del carrito compartido

    // Código que lanza la función PG -> mensaje para la tienda. %s: el número del código (largo máximo)
    private const MENSAJES_ERROR = [
        'CLIENTE_NO_EXISTE'   => 'Tu sesión venció. Vuelve a ingresar.',
        'CARRITO_VACIO'       => 'Tu carrito está vacío.',
        'CARRITO_SIN_DUENO'   => 'Tu carrito está vacío.',
        'CARRITO_INVALIDO'    => 'No encontramos tu carrito.',
        'CARRITO_CON_AVISOS'  => 'Algunos productos de tu carrito cambiaron. Revísalo antes de pagar.',
        'TOTAL_CAMBIO'        => 'El total de tu compra cambió. Revisa tu carrito antes de pagar.',
        'CAMPO_REQUERIDO'     => 'Este dato es obligatorio.',
        'CAMPO_LARGO'         => 'Máximo %s caracteres.',
        'CAMPO_INVALIDO'      => 'El valor no es válido.',
        'CORREO_INVALIDO'     => 'Escribe un correo válido.',
        'TELEFONO_INVALIDO'   => 'Escribe un celular válido (09XXXXXXXX).',
        'CEDULA_INVALIDA'     => 'La cédula no es válida.',
        'PASAPORTE_INVALIDO'  => 'El pasaporte debe tener de 5 a 20 letras o números.',
        'RUC_INVALIDO'        => 'El RUC no es válido. Revisa los 13 dígitos (el de una persona es su cédula + 001).',
        'CIUDAD_INVALIDA'     => 'Elige la provincia y la ciudad de la lista.',
        'ACCESO_INVALIDO'     => 'No se pudo crear el pedido. Inténtalo de nuevo.',
        'PEDIDO_NO_EXISTE'    => 'No encontramos ese pedido.',
        'ENVIO_NO_EXISTE'     => 'No encontramos ese paquete.',
        'PEDIDO_NO_POR_PAGAR' => 'Este pedido ya no se puede pagar.',
        'PAGO_NO_DISPONIBLE'  => 'El pago todavía no está disponible.',
        'CARRITO_COMPARTIDO_NO_EXISTE' => 'Ese carrito compartido ya no existe.',
        'TERMINOS_NO_ACEPTADOS' => 'Acepta los términos y condiciones y la política de datos para continuar.',
    ];

    // GET public/pagina-web/pedidos/checkout
    //   → {carrito, subtotal, envio, total, con_cuenta, correo, puede_comprar, entrega, pago_simulado}
    // correo: el de la cuenta (fijo en el formulario); entrega: lo del último pedido pagado (solo con cuenta)
    public function checkout(Request $request)
    {
        $dueno = $this->dueno($request);
        if ($dueno === null) {
            return $this->errorCodigo('CARRITO_VACIO');
        }

        try {
            $c = json_decode(DB::selectOne('SELECT ecommerce.fn_pedido_checkout(?::jsonb) AS c', [json_encode($dueno)])->c, true);
            $c['carrito']['lineas'] = $this->conImagenes($c['carrito']['lineas']);
            $c['entrega']           = (object) $c['entrega'];
            $c['pago_simulado']     = (bool) config('tienda.pago_simulado');

            return response()->json(RespuestaApi::returnResultado('success', 'Checkout', $c));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudo cargar el checkout');
        }
    }

    // GET public/pagina-web/pedidos/ubicaciones → [{id, nombre, ciudades: [{id, nombre}]}]
    // El catálogo para los combos Provincia → Ciudad del checkout (ecommerce.fn_pedido_ubicaciones)
    public function ubicaciones()
    {
        try {
            $u = json_decode(DB::selectOne('SELECT ecommerce.fn_pedido_ubicaciones() AS u')->u, true);

            return response()->json(RespuestaApi::returnResultado('success', 'Ubicaciones', $u));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudieron cargar las provincias');
        }
    }

    // POST public/pagina-web/pedidos/validar-personales   {entrega: {correo (sin cuenta), tipo_documento, identificacion,
    //   nombres, apellidos, telefono, factura, ruc, razon_social, actividad_economica}}
    // Revisa el paso 1 del checkout antes de pasar al envío (las mismas reglas que al crear el pedido) → {valido: true}
    public function validarPersonales(Request $request)
    {
        $perfil = $request->attributes->get('cliente_perfil');
        $datos  = ['entrega' => is_array($request->input('entrega')) ? $request->input('entrega') : null];
        if ($perfil) {
            $datos['clw_id'] = (int) $perfil->clw_id;
        }

        try {
            DB::selectOne('SELECT ecommerce.fn_pedido_validar_personales(?::jsonb) AS v', [json_encode($datos, JSON_UNESCAPED_UNICODE)]);

            return response()->json(RespuestaApi::returnResultado('success', 'Datos correctos', ['valido' => true]));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudieron revisar los datos');
        }
    }

    // POST public/pagina-web/pedidos   (el intento de compra: todavía sin número; el número se asigna al pagar)
    //   {entrega: {correo (sin cuenta), tipo_documento, identificacion, nombres, apellidos, telefono,
    //              factura, ruc, razon_social, actividad_economica,
    //              provincia_id, ciudad_id, calle_principal, numero, calle_secundaria, referencia, destinatario},
    //    total_esperado, acepta_terminos}
    // Crea el pedido POR_PAGAR desde el carrito → {ped_id, numero, total, acceso (sin cuenta; null con sesión)}
    public function crear(Request $request)
    {
        $dueno = $this->dueno($request);
        if ($dueno === null) {
            return $this->errorCodigo('CARRITO_VACIO');
        }
        $entrega = is_array($request->input('entrega')) ? $request->input('entrega') : null;
        // La clave del enlace del pedido (/pedido/<clave>): todos los pedidos la tienen; al front solo va sin cuenta (con
        // sesión el pedido se sigue en "Mis pedidos"; la clave llega en el correo)
        $acceso  = Str::random(48);

        try {
            $id = DB::selectOne('SELECT ecommerce.fn_pedido_crear(?::jsonb) AS id', [json_encode($dueno + [
                'acceso'         => $acceso,
                'entrega'        => $entrega,
                'total_esperado' => $request->input('total_esperado'),
                // La casilla de los términos y la política de datos (la base exige true)
                'acepta_terminos' => $request->boolean('acepta_terminos'),
                'auditoria'      => $this->auditoria($request, $entrega),
            ], JSON_UNESCAPED_UNICODE)])->id;

            $pedido = DB::selectOne('SELECT ped_numero AS numero, ped_total AS total FROM ecommerce.pedidos WHERE ped_id = ?', [$id]);

            return response()->json(RespuestaApi::returnResultado('success', 'Pedido creado', [
                'ped_id' => (int) $id, 'numero' => $pedido->numero, 'total' => (float) $pedido->total,
                'acceso' => isset($dueno['huella']) ? $acceso : null,
            ]));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudo crear el pedido');
        }
    }

    // POST public/pagina-web/pedidos/{id}/pago-simulado   {aprobado: true | false, acceso (sin cuenta)}
    // Imita la respuesta de la pasarela. Aprobado → PAGADO con su número (lo comprado sale del carrito y sale el correo
    // "Gracias por tu compra"); rechazado → sigue por pagar.
    public function pagoSimulado(Request $request, int $pedId)
    {
        if (!config('tienda.pago_simulado')) {
            return $this->errorCodigo('PAGO_NO_DISPONIBLE');
        }
        $aprobado = filter_var($request->input('aprobado'), FILTER_VALIDATE_BOOLEAN);
        $quien = $this->quien($request, (string) $request->input('acceso', ''));
        if ($quien === null) {
            return $this->errorCodigo('PEDIDO_NO_EXISTE');
        }

        try {
            DB::selectOne('SELECT ecommerce.fn_pedido_pagar(?::jsonb) AS id', [json_encode(['ped_id' => $pedId] + $quien + [
                'aprobado'   => $aprobado,
                'metodo'     => self::METODO_SIMULADO,
                'referencia' => 'SIM-' . Str::upper(Str::random(12)),
                'auditoria'  => $this->auditoria($request, null, $pedId),
            ])]);

            if (!$aprobado) {
                return response()->json(['code' => 500] + RespuestaApi::returnResultado('error', 'El pago fue rechazado. Puedes intentarlo de nuevo.', null)
                    + ['codigo' => 'PAGO_RECHAZADO', 'campo' => null]);
            }

            CorreosPedido::enviarPendientes($pedId);

            return response()->json(RespuestaApi::returnResultado('success', '¡Pago confirmado! Gracias por tu compra.', $this->detalle(['ped_id' => $pedId] + $quien)));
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
        return $this->responderPedido(['ped_id' => $pedId, 'clw_id' => $this->clwId($request)]);
    }

    // GET public/pagina-web/pedidos/invitado/{acceso} → igual que ver, con el enlace privado (sin sesión)
    public function verInvitado(string $acceso)
    {
        return $this->responderPedido(['acceso' => $acceso]);
    }

    // GET public/pagina-web/pedidos/envios/{penId}/rastreo → el movimiento de un paquete que publica la transportista
    // (un pedido puede llegar en varios paquetes, cada uno con su guía):
    //   {disponible, estado_actual, origen, destino, movimientos: [{estado, fecha, detalle}], consultado_en, url, pedido}
    // disponible = false: no hay nada que mostrar (sin despachar, transportista sin lector o su página no se pudo leer):
    // la tienda deja solo el enlace. La lectura se guarda 30 minutos (ecommerce.pedidos_rastreos); si la página falla se
    // muestra la última que hubo.
    public function rastreo(Request $request, int $penId)
    {
        return $this->responderRastreo($penId, ['clw_id' => $this->clwId($request)]);
    }

    // GET public/pagina-web/pedidos/invitado/{acceso}/envios/{penId}/rastreo → igual, con el enlace privado
    public function rastreoInvitado(string $acceso, int $penId)
    {
        return $this->responderRastreo($penId, ['acceso' => $acceso]);
    }

    // -----------------------------------------------------------------

    private function responderPedido(array $quien)
    {
        try {
            $pedido = $this->detalle($quien);
            if ($pedido === null) {
                return $this->errorCodigo('PEDIDO_NO_EXISTE');
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Pedido ' . $pedido['numero'], $pedido));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudo cargar el pedido');
        }
    }

    // $quien: {clw_id} o {acceso}
    private function responderRastreo(int $penId, array $quien)
    {
        try {
            $r = json_decode(DB::selectOne('SELECT ecommerce.fn_pedido_rastreo_ver(?::jsonb) AS r', [json_encode(['pen_id' => $penId] + $quien)])->r, true);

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
                        $pedidoActualizado = $this->detalle(isset($quien['acceso']) ? $quien : ['ped_id' => (int) $antes->ped_id] + $quien);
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

    // $quien: {ped_id, clw_id} o {acceso}
    private function detalle(array $quien): ?array
    {
        $fila = DB::selectOne('SELECT ecommerce.fn_pedido_cliente_ver(?::jsonb) AS p', [json_encode($quien)]);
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

    // De quién es el carrito: {clw_id} con sesión, {huella} del invitado con token, o null (invitado sin carrito).
    // Con la cabecera X-Carrito-Compartido va además {enlace}: se compra el carrito compartido (venta asistida).
    private function dueno(Request $request): ?array
    {
        $perfil = $request->attributes->get('cliente_perfil');
        if ($perfil) {
            $dueno = ['clw_id' => (int) $perfil->clw_id];
        } else {
            $token = trim((string) $request->header(self::CABECERA_INVITADO, ''));
            $dueno = preg_match('/^[A-Za-z0-9]{64}$/', $token) ? ['huella' => hash('sha256', $token)] : null;
        }
        $enlace = trim((string) $request->header(self::CABECERA_COMPARTIDO, ''));

        return $dueno !== null && $enlace !== '' ? $dueno + ['enlace' => $enlace] : $dueno;
    }

    // Para una acción sobre un pedido: {clw_id} con sesión, {acceso} sin cuenta, o null
    private function quien(Request $request, string $acceso): ?array
    {
        $perfil = $request->attributes->get('cliente_perfil');
        if ($perfil) {
            return ['clw_id' => (int) $perfil->clw_id];
        }

        return preg_match('/^[A-Za-z0-9]{48}$/', $acceso) ? ['acceso' => $acceso] : null;
    }

    // Quien hace la operación: el cliente con sesión, o el comprador sin cuenta (lo que escribió en el checkout o, al
    // pagar, lo que quedó en su pedido)
    private function auditoria(Request $request, ?array $entrega = null, ?int $pedId = null): array
    {
        $c = $request->attributes->get('cliente_perfil');
        if ($c) {
            $login  = $c->clw_correo ?? '';
            $nombre = trim(trim((string) ($c->clw_nombres ?? '')) . ' ' . trim((string) ($c->clw_apellidos ?? '')));
        } elseif ($pedId !== null) {
            $p = DB::selectOne('SELECT ped_correo, ped_nombre FROM ecommerce.pedidos WHERE ped_id = ?', [$pedId]);
            $login  = $p->ped_correo ?? '';
            $nombre = (string) ($p->ped_nombre ?? '');
        } else {
            $login  = is_string($entrega['correo'] ?? null) ? $entrega['correo'] : '';
            $nombre = trim((is_string($entrega['nombres'] ?? null) ? trim($entrega['nombres']) : '') . ' '
                         . (is_string($entrega['apellidos'] ?? null) ? trim($entrega['apellidos']) : ''));
        }

        return [
            'usuario_id'     => null,
            'usuario_login'  => mb_substr(mb_strtolower(trim((string) $login)), 0, 150) . ($c ? '' : ' (sin cuenta)'),
            'usuario_nombre' => mb_substr($nombre, 0, 160),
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
