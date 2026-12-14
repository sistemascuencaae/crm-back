<?php

namespace App\Http\Controllers\dropshipping;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ecommerce\PedidoController;
use App\Http\Resources\RespuestaApi;
use App\Http\Traits\PermisoMenuTrait;
use App\Support\CorreosPedido;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

// Dropshipping > Pedidos: los envíos de la tienda que le tocan al proveedor (los productos donde su oferta ganó).
// Los acepta, los despacha con transportista y guía (obligatoria) y, si hace falta, los marca entregados. No los puede
// rechazar: el envío que le toca lo despacha sí o sí. Ve su costo y los datos de entrega; no nuestro precio ni el correo del cliente.
// De qué proveedor es lo decide la base con el usuario de la sesión (inventarios.fn_dropshipping_proveedor_sesion): un
// usuario ligado (perfil DROPSHIPPING) siempre trabaja con el suyo y el cli_id que llegue se ignora; un usuario interno
// elige el proveedor. Reglas en ecommerce.fn_pedido_envio_* (database/sql/pedidos_envios.sql); los correos al cliente
// salen después de cada acción (App\Support\CorreosPedido).
class PedidoProveedorController extends Controller
{
    use PermisoMenuTrait;

    private const MENU = 'DROPSHIPPING-PEDIDOS';

    // Código que lanza la función PG -> mensaje para el usuario. %s: el número del código (largo máximo)
    private const MENSAJES_ERROR = [
        'REQUIERE_USUARIO'        => 'No se identificó al usuario.',
        'USUARIO_SIN_PROVEEDOR'   => 'El usuario no está ligado a ningún proveedor. Se asigna en Configuración > Usuarios.',
        'PROVEEDOR_REQUERIDO'     => 'Seleccione el proveedor.',
        'PROVEEDOR_NO_EXISTE'     => 'El proveedor no existe.',
        'ENVIO_NO_EXISTE'         => 'El pedido no existe o ya no es del proveedor.',
        'ENVIO_ESTADO_INVALIDO'   => 'El pedido ya cambió de estado. Actualice la lista.',
        'CAMPO_REQUERIDO'         => 'El campo es requerido.',
        'CAMPO_MUY_LARGO'         => 'Máximo %s caracteres.',
        'TRANSPORTISTA_NO_EXISTE' => 'Elija una transportista activa.',
        'GUIA_INVALIDA'           => 'Solo letras, números y guion (4 a 40).',
    ];

    // Filtro de la lista: los estados del envío (ck_pedidos_envios_estado)
    private const ESTADOS = [
        ['id' => 'NUEVO', 'label' => 'Nuevo'],
        ['id' => 'ACEPTADO', 'label' => 'Aceptado'],
        ['id' => 'DESPACHADO', 'label' => 'Despachado'],
        ['id' => 'EN_REPARTO', 'label' => 'En reparto'],
        ['id' => 'ENTREGADO', 'label' => 'Entregado'],
    ];

    public function __construct()
    {
        $this->middleware('auth:api');
    }

    // GET dropshipping/pedidosContexto?cli_id=   → {fijo, proveedor} (como Dropshipping > Productos). fijo = usuario de un
    // proveedor (sin combo); proveedor = null si un usuario interno todavía no eligió.
    public function contexto(Request $request)
    {
        if ($sinPermiso = $this->sinPermisoVer()) {
            return $sinPermiso;
        }

        try {
            $fila = DB::selectOne('SELECT inventarios.fn_dropshipping_contexto(?, ?) AS datos', [auth('api')->id(), $this->cliIdPedido($request)]);

            return response()->json(RespuestaApi::returnResultado('success', 'Contexto cargado con éxito', json_decode($fila->datos)));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudo cargar el proveedor');
        }
    }

    // GET dropshipping/pedidosCatalogos → {estados, transportistas, proveedores}
    // proveedores: para el combo de un usuario interno (los que tienen o tuvieron envíos)
    public function catalogos()
    {
        if ($sinPermiso = $this->sinPermisoVer()) {
            return $sinPermiso;
        }

        try {
            return response()->json(RespuestaApi::returnResultado('success', 'Catálogos', [
                'estados'        => self::ESTADOS,
                'transportistas' => DB::select('SELECT * FROM ecommerce.fn_transportistas_catalogo()'),
                'proveedores'    => DB::select('SELECT id, label FROM ecommerce.fn_pedido_remitentes_filtro() WHERE id > 0'),
            ]));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudieron cargar los catálogos');
        }
    }

    // GET dropshipping/pedidos?cli_id=&busqueda=&estado=&pagina=1&tamanio=20 → {registros, total, pagina, tamanio, resumen}
    // resumen: {nuevos} para el aviso de arriba
    public function listar(Request $request)
    {
        if ($sinPermiso = $this->sinPermisoVer()) {
            return $sinPermiso;
        }

        try {
            $userId   = auth('api')->id();
            $cliId    = $this->cliIdPedido($request);
            $pagina   = max((int) $request->query('pagina', 1), 1);
            $tamanio  = min(max((int) $request->query('tamanio', 20), 1), 100);
            $busqueda = trim((string) $request->query('busqueda', ''));
            $estado   = trim((string) $request->query('estado', ''));

            $registros = DB::select('SELECT * FROM ecommerce.fn_pedido_envios_proveedor_listar(?, ?, ?, ?, ?, ?)', [$userId, $cliId, $pagina, $tamanio, $busqueda, $estado]);

            return response()->json(RespuestaApi::returnResultado('success', 'Pedidos listados con éxito', [
                'registros' => $registros,
                'total'     => (int) ($registros[0]->total_registros ?? 0),
                'pagina'    => $pagina,
                'tamanio'   => $tamanio,
                'resumen'   => json_decode(DB::selectOne('SELECT ecommerce.fn_pedido_envios_proveedor_resumen(?, ?) AS r', [$userId, $cliId])->r, true),
            ]));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudieron listar los pedidos');
        }
    }

    // GET dropshipping/pedido/{penId}?cli_id=   El pedido con la misma información que Ecommerce > Pedidos (cliente,
    // entrega, pago, productos, despacho, seguimiento e historial), pero solo con SU envío (lo de otros remitentes no sale)
    public function ver(Request $request, int $penId)
    {
        if ($sinPermiso = $this->sinPermisoVer()) {
            return $sinPermiso;
        }

        try {
            $propio = $this->envioPropio($request, $penId);
            $pedido = json_decode(DB::selectOne('SELECT ecommerce.fn_pedido_foto(?) AS p', [(int) $propio['ped_id']])->p, true);
            $pedido['envios'] = array_values(array_filter($pedido['envios'] ?? [], fn ($e) => (int) $e['pen_id'] === $penId));
            // Los productos y totales de todo el pedido incluyen los de otros remitentes: no se mandan
            unset($pedido['items'], $pedido['total'], $pedido['subtotal'], $pedido['envio']);
            foreach ($pedido['envios'] as $k => $envio) {
                $pedido['envios'][$k]['historial'] = json_decode(DB::selectOne('SELECT ecommerce.fn_pedido_envio_historial(?) AS h', [$penId])->h, true);
                $pedido['envios'][$k]['rastreo'] = json_decode(DB::selectOne('SELECT ecommerce.fn_pedido_envio_rastreo(?) AS r', [$penId])->r, true);
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Pedido', $pedido));
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudo cargar el pedido');
        }
    }

    // GET dropshipping/pedidoAuditoria?pen_id=&cli_id=&pagina=&tamanio=&busqueda=   La auditoría del pedido de SU envío
    // (la misma de Ecommerce > Pedidos)
    public function auditoria(Request $request)
    {
        if ($sinPermiso = $this->sinPermisoVer()) {
            return $sinPermiso;
        }

        try {
            $propio   = $this->envioPropio($request, (int) $request->query('pen_id', 0));
            $pedId    = (int) $propio['ped_id'];
            $pagina   = max((int) $request->query('pagina', 1), 1);
            $tamanio  = min(max((int) $request->query('tamanio', 10), 1), 100);
            $busqueda = trim((string) $request->query('busqueda', ''));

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

    // POST dropshipping/consultarSeguimiento/{penId}   {cli_id?}   "Consultar ahora" a la transportista (lo mismo que
    // Ecommerce > Pedidos), solo para su envío
    public function consultarSeguimiento(Request $request, int $penId)
    {
        if (!$this->tienePermiso(self::MENU, 'edit')) {
            return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para atender pedidos.', null));
        }

        try {
            $this->envioPropio($request, $penId);
        } catch (QueryException $e) {
            return $this->error($e, 'No se pudo consultar el seguimiento');
        }

        return app(PedidoController::class)->consultarSeguimientoEnvio($penId);
    }

    // POST dropshipping/aceptarPedido/{penId}   {cli_id?}   NUEVO → ACEPTADO
    public function aceptar(Request $request, int $penId)
    {
        return $this->escribir('fn_pedido_envio_aceptar', $request, $penId, [], 'Pedido aceptado', 'Error al aceptar el pedido');
    }

    // POST dropshipping/despacharPedido/{penId}   {cli_id?, tra_id, guia}   ACEPTADO → DESPACHADO (correo al cliente);
    // ya despachado o en reparto: corrige la transportista o la guía
    public function despachar(Request $request, int $penId)
    {
        return $this->escribir('fn_pedido_envio_despachar', $request, $penId, $request->only(['tra_id', 'guia']), 'Pedido despachado', 'Error al despachar el pedido');
    }

    // POST dropshipping/entregarPedido/{penId}   {cli_id?}   DESPACHADO / EN_REPARTO → ENTREGADO (correo al cliente)
    public function entregar(Request $request, int $penId)
    {
        return $this->escribir('fn_pedido_envio_entregar', $request, $penId, [], 'Pedido entregado', 'Error al marcar el pedido como entregado');
    }

    // -----------------------------------------------------------------

    // La acción con el proveedor de la sesión ("proveedor": la base solo deja tocar sus envíos) → {pen_id}
    private function escribir(string $funcion, Request $request, int $penId, array $datos, string $mensaje, string $mensajeGenerico)
    {
        if (!$this->tienePermiso(self::MENU, 'edit')) {
            return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para atender pedidos.', null));
        }

        try {
            $cliId = (int) $request->input('cli_id', 0);
            $id = (int) DB::selectOne("SELECT ecommerce.{$funcion}(?::jsonb) AS id", [json_encode(
                ['pen_id' => $penId] + $datos + [
                    'proveedor' => ['user_id' => auth('api')->id(), 'cli_id' => $cliId > 0 ? $cliId : null],
                    'auditoria' => $this->contextoAuditoriaForense($request),
                ],
                JSON_UNESCAPED_UNICODE
            )])->id;

            // Los correos al cliente que dejó anotados (si uno falla, la acción ya quedó; se reintenta cada hora)
            $pedId = (int) DB::selectOne('SELECT ped_id FROM ecommerce.pedidos_envios WHERE pen_id = ?', [$id])->ped_id;
            CorreosPedido::enviarPendientes($pedId);

            return response()->json(RespuestaApi::returnResultado('success', $mensaje, ['pen_id' => $id]));
        } catch (QueryException $e) {
            return $this->error($e, $mensajeGenerico);
        }
    }

    // El envío, solo si es del proveedor de la sesión (si no, la base lanza ENVIO_NO_EXISTE)
    private function envioPropio(Request $request, int $penId): array
    {
        return json_decode(DB::selectOne('SELECT ecommerce.fn_pedido_envio_proveedor_ver(?::jsonb) AS e', [json_encode([
            'pen_id' => $penId, 'user_id' => auth('api')->id(), 'cli_id' => $this->cliIdPedido($request),
        ])])->e, true);
    }

    // El proveedor elegido por un usuario interno (?cli_id= o en el cuerpo); al de un proveedor la base le pone el suyo.
    private function cliIdPedido(Request $request): ?int
    {
        $cliId = (int) $request->input('cli_id', 0);

        return $cliId > 0 ? $cliId : null;
    }

    private function sinPermisoVer()
    {
        if ($this->tienePermiso(self::MENU, 'ejecutar')) {
            return null;
        }

        return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para Dropshipping > Pedidos.', null));
    }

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

    // Código conocido → su mensaje; si trae campo, data = {campo: mensaje} (el formulario lo pinta debajo del campo).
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
