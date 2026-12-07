<?php

namespace App\Http\Controllers\dropshipping;

use App\Http\Controllers\Controller;
use App\Http\Controllers\paginaWeb\CategoriasTiendaController;
use App\Http\Controllers\paginaWeb\ProductosTiendaController;
use App\Http\Resources\RespuestaApi;
use App\Http\Traits\PermisoMenuTrait;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

// Dropshipping > Productos: la pantalla de Inventarios > Productos para los proveedores. El árbol solo trae los tipos
// asignados al proveedor (Inventarios > Proveedores).
// De qué proveedor es lo decide la base con el usuario de la sesión (inventarios.fn_dropshipping_proveedor_sesion):
// un usuario ligado (perfil DROPSHIPPING) siempre trabaja con el suyo y el cli_id que llegue se ignora; un usuario
// interno elige el proveedor en el combo. Funciones en database/sql/dropshipping/dropshipping_productos_arbol.sql.
class ProductoProveedorController extends Controller
{
    use PermisoMenuTrait;

    private const MENU = 'DROPSHIPPING-PRODUCTOS';

    // Código que lanza la función PG -> mensaje para el usuario.
    private const MENSAJES_ERROR = [
        'REQUIERE_USUARIO' => 'No se identificó al usuario.',
        'USUARIO_SIN_PROVEEDOR' => 'Su usuario no está ligado a ningún proveedor. Pida que se lo asignen en Configuración > Usuarios.',
        'PROVEEDOR_REQUERIDO' => 'Seleccione el proveedor.',
        'PROVEEDOR_NO_EXISTE' => 'El proveedor no existe.',
        'PROVEEDOR_INACTIVO' => 'El proveedor está inactivo: no puede registrar productos.',
        'REFERENCIA_REQUERIDA' => 'Elija el producto.',
        'REFERENCIA_NO_VALIDA' => 'El producto no existe, está inactivo o en la papelera.',
        'TIPO_NO_ASIGNADO' => 'El tipo del producto no está asignado al proveedor.',
        'OFERTA_DUPLICADA' => 'El proveedor ya tiene registrado ese producto.',
        'uq_productos_proveedores_pro_cli' => 'El proveedor ya tiene registrado ese producto.',
        'PRODUCTO_NO_EXISTE' => 'El producto no existe o no es de su proveedor.',
        'PRODUCTO_BLOQUEADO' => 'El producto está abierto en edición en Dynamo. Intente de nuevo en unos minutos.',
        'CODIGO_EXTERNO_REQUERIDO' => 'Ingrese el código del proveedor.',
        'CODIGO_EXTERNO_NO_VALIDO' => 'El código del proveedor solo puede tener letras, números, punto, guion y guion bajo (sin espacios).',
        'CODIGO_MUY_LARGO' => 'El código del proveedor no puede pasar de 30 caracteres.',
        'CODIGO_EXTERNO_DUPLICADO' => 'El proveedor ya usa ese código en otro producto.',
        'uq_productos_proveedores_codigo' => 'El proveedor ya usa ese código en otro producto.',
        'COSTO_PROVEEDOR_NO_VALIDO' => 'El costo debe ser mayor a 0.',
        'USUARIO_SIN_DYNAMO' => 'Ni su usuario ni quien ligó al proveedor tienen usuario en Dynamo: no se puede registrar la bitácora.',
    ];

    public function __construct()
    {
        $this->middleware('auth:api');
    }

    // El proveedor de la pantalla: { fijo, proveedor }. fijo = usuario de un proveedor (sin combo); proveedor = null si un
    // usuario interno todavía no eligió. GET ?cli_id=
    public function contexto(Request $request)
    {
        if ($sinPermiso = $this->sinPermisoVer()) {
            return $sinPermiso;
        }

        try {
            $fila = DB::selectOne('SELECT inventarios.fn_dropshipping_contexto(?, ?) AS datos', [auth('api')->id(), $this->cliIdPedido($request)]);

            return response()->json(RespuestaApi::returnResultado('success', 'Contexto cargado con éxito', json_decode($fila->datos)));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo cargar el proveedor');
        }
    }

    // Combo de proveedores para los usuarios internos: los que tienen tipos asignados, paginados.
    // GET ?pagina=&tamanio=&busqueda=. Un usuario de un proveedor no lo usa (trabaja solo con el suyo).
    public function proveedores(Request $request)
    {
        if ($sinPermiso = $this->sinPermisoVer()) {
            return $sinPermiso;
        }

        if (DB::table('inventarios.proveedores_usuarios')->where('user_id', auth('api')->id())->exists()) {
            return response()->json(RespuestaApi::returnResultado('error', 'Su usuario trabaja solo con su proveedor.', null));
        }

        try {
            $pagina = max((int) $request->query('pagina', 1), 1);
            $tamanio = min(max((int) $request->query('tamanio', 10), 1), 50);
            $busqueda = trim((string) $request->query('busqueda', ''));

            $registros = DB::select("SELECT * FROM inventarios.fn_proveedores_listar_paginacion(?, ?, ?, 'con')", [$pagina, $tamanio, $busqueda]);

            return response()->json(RespuestaApi::returnResultado('success', 'Proveedores listados con éxito', [
                'registros' => $registros,
                'total' => (int) ($registros[0]->total_registros ?? 0),
                'pagina' => $pagina,
                'tamanio' => $tamanio,
            ]));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron listar los proveedores', $th->getMessage()));
        }
    }

    // El árbol de tipos del proveedor (solo los asignados y sus padres), con cuántos productos del catálogo tiene cada
    // uno (solo los suyos); mismas columnas que el árbol de Inventarios > Productos. GET ?cli_id=&busqueda=
    public function arbolTipos(Request $request)
    {
        if ($sinPermiso = $this->sinPermisoVer()) {
            return $sinPermiso;
        }

        try {
            $busqueda = trim((string) $request->query('busqueda', ''));
            $registros = DB::select('SELECT * FROM inventarios.fn_dropshipping_arbol_tipos(?, ?, ?)', [auth('api')->id(), $this->cliIdPedido($request), $busqueda]);

            return response()->json(RespuestaApi::returnResultado('success', 'Árbol de tipos cargado con éxito', ['registros' => $registros]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo cargar el árbol de tipos');
        }
    }

    // Las ofertas del proveedor (la grilla), paginadas; gana = su costo es hoy el menor. GET ?cli_id=&tpr_id=&pagina=&tamanio=&busqueda=
    // tpr_id = el tipo elegido en el árbol (con su rama); sin tpr_id, todos.
    public function productos(Request $request)
    {
        if ($sinPermiso = $this->sinPermisoVer()) {
            return $sinPermiso;
        }

        try {
            [$pagina, $tamanio, $busqueda] = $this->paginacion($request, 20, 100);
            $registros = DB::select('SELECT * FROM inventarios.fn_dropshipping_productos_listar_paginacion(?, ?, ?, ?, ?, ?)', [
                auth('api')->id(), $this->cliIdPedido($request), $this->tprIdPedido($request), $pagina, $tamanio, $busqueda,
            ]);

            return response()->json(RespuestaApi::returnResultado('success', 'Productos listados con éxito', $this->lista($registros, $pagina, $tamanio)));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudieron listar los productos');
        }
    }

    // Los productos del catálogo que el proveedor puede registrar (de un tipo asignado y donde todavía no tiene oferta),
    // de 10 en 10 para el combo con scroll. GET ?cli_id=&tpr_id=&pagina=&tamanio=&busqueda=
    public function referencias(Request $request)
    {
        if ($sinPermiso = $this->sinPermisoVer()) {
            return $sinPermiso;
        }

        try {
            [$pagina, $tamanio, $busqueda] = $this->paginacion($request, 10, 50);
            $registros = DB::select('SELECT * FROM inventarios.fn_dropshipping_referencias_listar_paginacion(?, ?, ?, ?, ?, ?)', [
                auth('api')->id(), $this->cliIdPedido($request), $this->tprIdPedido($request), $pagina, $tamanio, $busqueda,
            ]);

            return response()->json(RespuestaApi::returnResultado('success', 'Productos listados con éxito', $this->lista($registros, $pagina, $tamanio)));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudieron listar los productos');
        }
    }

    // Una oferta del proveedor (solo si es suya). GET producto/{id}?cli_id=   (id = ppr_id)
    public function producto(Request $request, int $id)
    {
        if ($sinPermiso = $this->sinPermisoVer()) {
            return $sinPermiso;
        }

        try {
            $fila = DB::selectOne('SELECT inventarios.fn_dropshipping_producto_ver(?, ?, ?) AS datos', [auth('api')->id(), $this->cliIdPedido($request), $id]);

            return response()->json(RespuestaApi::returnResultado('success', 'Producto cargado con éxito', json_decode($fila->datos)));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo cargar el producto');
        }
    }

    // Registra la oferta del proveedor sobre un producto nuestro: su código (hasta 30) y su costo, en
    // inventarios.productos_proveedores. Si su costo es el menor, la base lo pasa a public.producto.costo_negociacion.
    // El producto no se toca más (se factura con nuestro código). Para un usuario ligado, cli_id se ignora.
    public function crearProducto(Request $request)
    {
        if (!$this->tienePermiso(self::MENU, 'create')) {
            return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para registrar productos en Dropshipping.', null));
        }

        $validator = Validator::make($request->all(), [
            'cli_id' => 'nullable|integer',
            'pro_id' => 'required|integer',
            'codigo_externo' => 'required|string|max:30',
            'costo' => 'required|numeric|gt:0',
        ], [
            'pro_id.required' => 'Elija el producto.',
        ]);

        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', 'Datos inválidos: ' . $validator->errors()->first(), $validator->errors()));
        }

        $payload = $request->only(['cli_id', 'pro_id', 'codigo_externo', 'costo']);

        try {
            $fila = DB::selectOne('SELECT inventarios.fn_dropshipping_producto_registrar(?::jsonb) AS ppr_id', [json_encode($payload + ['auditoria' => $this->contextoAuditoriaForense($request)])]);

            CategoriasTiendaController::limpiarCache();
            ProductosTiendaController::limpiarCache();

            return response()->json(RespuestaApi::returnResultado('success', 'Producto registrado con éxito', ['ppr_id' => $fila->ppr_id]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo registrar el producto');
        }
    }

    // Editar la oferta: código, costo y si está activa. POST editarProducto/{id}   (id = ppr_id)
    public function editarProducto(Request $request, int $id)
    {
        if (!$this->tienePermiso(self::MENU, 'edit')) {
            return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para editar productos en Dropshipping.', null));
        }

        $validator = Validator::make($request->all(), [
            'cli_id' => 'nullable|integer',
            'codigo_externo' => 'required|string|max:30',
            'costo' => 'required|numeric|gt:0',
            'activo' => 'required|boolean',
        ]);
        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', 'Datos inválidos: ' . $validator->errors()->first(), $validator->errors()));
        }

        $payload = $request->only(['cli_id', 'codigo_externo', 'costo']) + ['activo' => $request->boolean('activo'), 'ppr_id' => $id];

        try {
            DB::selectOne('SELECT inventarios.fn_dropshipping_producto_modificar(?::jsonb) AS ppr_id', [json_encode($payload + ['auditoria' => $this->contextoAuditoriaForense($request)])]);
            CategoriasTiendaController::limpiarCache();
            ProductosTiendaController::limpiarCache();

            return response()->json(RespuestaApi::returnResultado('success', 'Producto actualizado con éxito', ['ppr_id' => $id]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo actualizar el producto');
        }
    }

    // Quitar la oferta (el producto del catálogo no se toca). POST eliminarProducto/{id}   (id = ppr_id)
    public function eliminarProducto(Request $request, int $id)
    {
        if (!$this->tienePermiso(self::MENU, 'delete')) {
            return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para eliminar productos en Dropshipping.', null));
        }

        try {
            DB::selectOne('SELECT inventarios.fn_dropshipping_producto_eliminar(?::jsonb) AS ppr_id', [json_encode([
                'ppr_id' => $id,
                'cli_id' => $request->input('cli_id'),
                'auditoria' => $this->contextoAuditoriaForense($request),
            ])]);
            CategoriasTiendaController::limpiarCache();
            ProductosTiendaController::limpiarCache();

            return response()->json(RespuestaApi::returnResultado('success', 'Producto quitado', ['ppr_id' => $id]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo quitar el producto');
        }
    }

    // Auditoría de la oferta. Misma respuesta que la de Inventarios > Productos (sin resumen):
    // { resumen, eventos, total, pagina, tamanio }. GET auditoria?pro_id=&cli_id=&pagina=&tamanio=&busqueda=
    // (pro_id = ppr_id de la oferta; se conserva el nombre del parámetro del componente de auditoría).
    public function auditoria(Request $request)
    {
        if (!$this->tienePermiso(self::MENU, 'audit')) {
            return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para ver la auditoría.', null));
        }

        try {
            $pprId = (int) $request->query('pro_id', 0);
            [$pagina, $tamanio, $busqueda] = $this->paginacion($request, 10, 100);
            $eventos = DB::select('SELECT * FROM inventarios.fn_dropshipping_producto_auditoria_listar_paginacion(?, ?, ?, ?, ?, ?)', [
                auth('api')->id(), $this->cliIdPedido($request), $pprId, $pagina, $tamanio, $busqueda,
            ]);

            return response()->json(RespuestaApi::returnResultado('success', 'Auditoría cargada con éxito', [
                'resumen' => null,
                'eventos' => $eventos,
                'total' => (int) ($eventos[0]->total_registros ?? 0),
                'pagina' => $pagina,
                'tamanio' => $tamanio,
            ]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo cargar la auditoría del producto');
        }
    }

    // Inventarios > Productos, pestaña Proveedores: todas las ofertas de un producto (la que gana primero). Solo usuarios
    // internos (la base lo revisa: un proveedor no ve los costos de los demás). GET proveedoresProducto/{id} (id = pro_id)
    public function proveedoresProducto(int $id)
    {
        try {
            $registros = DB::select('SELECT * FROM inventarios.fn_producto_proveedores_listar(?, ?)', [auth('api')->id(), $id]);

            return response()->json(RespuestaApi::returnResultado('success', 'Proveedores listados con éxito', ['registros' => $registros]));
        } catch (QueryException $e) {
            if (strpos($e->errorInfo[2] ?? '', 'SOLO_USUARIOS_INTERNOS') !== false) {
                return response()->json(RespuestaApi::returnResultado('error', 'Su usuario no puede ver los proveedores del producto.', null));
            }

            return $this->errorTraducido($e, 'No se pudieron listar los proveedores del producto');
        }
    }

    // El cli_id que manda la pantalla (combo de los usuarios internos); para un usuario ligado la base lo ignora.
    private function cliIdPedido(Request $request): ?int
    {
        $cliId = (int) $request->query('cli_id', 0);

        return $cliId > 0 ? $cliId : null;
    }

    // El tipo elegido en el árbol (null = todos).
    private function tprIdPedido(Request $request): ?int
    {
        $tprId = (int) $request->query('tpr_id', 0);

        return $tprId > 0 ? $tprId : null;
    }

    // [pagina, tamanio, busqueda] con límites.
    private function paginacion(Request $request, int $porDefecto, int $maximo): array
    {
        return [
            max((int) $request->query('pagina', 1), 1),
            min(max((int) $request->query('tamanio', $porDefecto), 1), $maximo),
            trim((string) $request->query('busqueda', '')),
        ];
    }

    private function lista(array $registros, int $pagina, int $tamanio): array
    {
        return [
            'registros' => $registros,
            'total' => (int) ($registros[0]->total_registros ?? 0),
            'pagina' => $pagina,
            'tamanio' => $tamanio,
        ];
    }

    private function sinPermisoVer()
    {
        if ($this->tienePermiso(self::MENU, 'ejecutar')) {
            return null;
        }

        return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para Dropshipping > Productos.', null));
    }

    private function contextoAuditoriaForense(Request $request): array
    {
        $u = auth('api')->user();

        return [
            'usuario_id' => $u->id ?? null,
            'usuario_login' => $u->usu_alias ?? null,
            'usuario_nombre' => $u ? trim(trim($u->surname ?? '') . ' ' . trim($u->name ?? '')) : null,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'request_id' => (string) Str::uuid(),
        ];
    }

    private function errorTraducido(QueryException $e, string $porDefecto)
    {
        $texto = $e->errorInfo[2] ?? $e->getMessage();

        foreach (self::MENSAJES_ERROR as $codigo => $mensaje) {
            if (strpos($texto, $codigo) !== false) {
                return response()->json(RespuestaApi::returnResultado('error', $mensaje, null));
            }
        }

        return response()->json(RespuestaApi::returnResultado('error', $porDefecto, $e->getMessage()));
    }
}
