<?php

namespace App\Http\Controllers\inventarios;

use App\Http\Controllers\Controller;
use App\Http\Controllers\paginaWeb\CategoriasTiendaController;
use App\Http\Resources\RespuestaApi;
use App\Http\Traits\ArchivosProveedorTrait;
use App\Http\Traits\PermisoMenuTrait;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

// Inventarios > Proveedores productos (dropshipping): aquí se revisa y aprueba lo que envían los proveedores.
// A la izquierda los proveedores ligados a un usuario; a la derecha sus productos (ofertas); la revisión de un producto
// muestra cada contenido con su versión aprobada y su propuesta.
//   - La primera vez, el producto no compite ni sale en la tienda hasta aprobarlo (sin cambios sin revisar).
//   - Después, cada cambio (código, imágenes, ficha, vista 360°, descripción) se aprueba o se rechaza; mientras tanto
//     sigue saliendo lo aprobado. El costo no pasa por aquí: se aplica al instante.
// Las reglas viven en database/sql/dropshipping/dropshipping_instalacion.sql. Solo usuarios internos (la base lo revisa).
class ProveedorProductoController extends Controller
{
    use PermisoMenuTrait;
    use ArchivosProveedorTrait;

    private const MENU = 'PROVEEDORES-PRODUCTOS';
    private const TIPOS = 'CODIGO,IMAGENES,FICHA,VISTA_360,DESCRIPCION';

    private const MENSAJES_ERROR = [
        'REQUIERE_USUARIO' => 'No se identificó al usuario.',
        'SOLO_USUARIOS_INTERNOS' => 'Su usuario no puede revisar los productos de los proveedores.',
        'PRODUCTO_NO_EXISTE' => 'El producto del proveedor ya no existe.',
        'PRODUCTO_YA_APROBADO' => 'El producto ya está aprobado.',
        'CAMBIOS_PENDIENTES' => 'Primero revise todos sus cambios: apruébelos o recháce los que no sirvan.',
        'PRODUCTO_SIN_CONTENIDO' => 'Para aprobar el producto necesita al menos un contenido aprobado (imágenes, ficha, 360 o descripción).',
        'SIN_CONTENIDO' => 'No se puede aprobar: el producto quedaría sin ningún contenido (imágenes, ficha, 360 o descripción). Rechácelo.',
        'MOTIVO_REQUERIDO' => 'Escriba por qué lo rechaza: el proveedor lo verá.',
        'MOTIVO_LARGO' => 'El motivo admite máximo 300 caracteres.',
        'CAMBIO_NO_EXISTE' =>'Ese cambio ya no está en revisión (puede que otro usuario ya lo revisó o el proveedor lo descartó).',
        'CAMBIO_MODIFICADO' => 'El proveedor cambió lo que estaba revisando: la pantalla se actualizó, revíselo de nuevo.',
        'CODIGO_EXTERNO_DUPLICADO' => 'El proveedor ya usa ese código en otro producto: no se puede aprobar.',
        'uq_productos_proveedores_codigo' => 'El proveedor ya usa ese código en otro producto: no se puede aprobar.',
        'PRODUCTO_BLOQUEADO' => 'El producto está abierto en edición en Dynamo. Intente de nuevo en unos minutos.',
        'USUARIO_SIN_DYNAMO' => 'Ni su usuario ni quien ligó al proveedor tienen usuario en Dynamo: no se puede registrar la bitácora.',
    ];


    public function __construct()
    {
        $this->middleware('auth:api');
    }

    // Los proveedores ligados a un usuario, con cuántos productos tienen y cuántos esperan revisión.
    // GET proveedoresProductos?busqueda=   → { registros: [{cli_id, cli_codigo, identificacion, nombre, cli_activo, productos, pendientes}] }
    public function proveedores(Request $request)
    {
        if ($sinPermiso = $this->sinPermisoVer()) {
            return $sinPermiso;
        }

        try {
            $registros = DB::select('SELECT * FROM inventarios.fn_proveedores_productos_listar(?, ?)', [
                auth('api')->id(), trim((string) $request->query('busqueda', '')),
            ]);

            return response()->json(RespuestaApi::returnResultado('success', 'Proveedores listados con éxito', ['registros' => $registros]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudieron listar los proveedores');
        }
    }

    // Los productos (ofertas) de un proveedor; primero los que esperan revisión.
    // GET productosProveedor?cli_id=&pagina=&tamanio=&busqueda=   → { registros, total, pagina, tamanio }
    public function productos(Request $request)
    {
        if ($sinPermiso = $this->sinPermisoVer()) {
            return $sinPermiso;
        }

        try {
            $pagina = max((int) $request->query('pagina', 1), 1);
            $tamanio = min(max((int) $request->query('tamanio', 20), 1), 100);
            $registros = DB::select('SELECT * FROM inventarios.fn_proveedor_productos_listar_paginacion(?, ?, ?, ?, ?)', [
                auth('api')->id(), (int) $request->query('cli_id', 0), $pagina, $tamanio, trim((string) $request->query('busqueda', '')),
            ]);

            return response()->json(RespuestaApi::returnResultado('success', 'Productos listados con éxito', [
                'registros' => $registros,
                'total' => (int) ($registros[0]->total_registros ?? 0),
                'pagina' => $pagina,
                'tamanio' => $tamanio,
            ]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudieron listar los productos del proveedor');
        }
    }

    // Todo lo del producto para revisar: cada contenido con su versión aprobada y su propuesta (null = sin cambio).
    // GET revisionProductoProveedor/{id} (id = ppr_id)
    public function revision(int $id)
    {
        if ($sinPermiso = $this->sinPermisoVer()) {
            return $sinPermiso;
        }

        try {
            $r = json_decode(DB::selectOne('SELECT inventarios.fn_producto_proveedor_revision(?, ?) AS r', [auth('api')->id(), $id])->r, true);
            $proId = (int) $r['oferta']['pro_id'];
            $pprId = (int) $r['oferta']['ppr_id'];

            foreach (['aprobada', 'propuesta'] as $version) {
                if (is_array($r['imagenes'][$version])) {
                    $r['imagenes'][$version] = array_map(fn ($n) => $this->urlImagen($proId, $n), $r['imagenes'][$version]);
                }
                if (is_array($r['vista_360'][$version])) {
                    $r['vista_360'][$version] = array_map(fn ($n) => $this->url360($proId, $n), $r['vista_360'][$version]);
                }
                if ($r['descripcion'][$version] !== null) {
                    $r['descripcion'][$version] = $this->conImagenesCompletas($r['descripcion'][$version]);
                }
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Producto cargado', $r));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo cargar el producto');
        }
    }

    // Aprobar un cambio: la propuesta reemplaza a lo aprobado. POST aprobarCambioProveedor/{id} { tipo }  (id = ppr_id)
    public function aprobarCambio(Request $request, int $id)
    {
        return $this->resolverCambio($request, $id, 'fn_producto_proveedor_cambio_aprobar', 'Cambio aprobado', 'No se pudo aprobar el cambio');
    }

    // Rechazar un cambio: se borra la propuesta y queda lo aprobado; el motivo lo ve el proveedor.
    // POST rechazarCambioProveedor/{id} { tipo, motivo }
    public function rechazarCambio(Request $request, int $id)
    {
        return $this->resolverCambio($request, $id, 'fn_producto_proveedor_cambio_rechazar', 'Cambio rechazado', 'No se pudo rechazar el cambio');
    }

    // Aprobar el producto (primera vez): desde ahí compite y sale en la tienda. POST aprobarProductoProveedor/{id}
    public function aprobarProducto(Request $request, int $id)
    {
        if ($sinPermiso = $this->sinPermisoEditar()) {
            return $sinPermiso;
        }

        try {
            DB::selectOne('SELECT inventarios.fn_producto_proveedor_aprobar(?::jsonb) AS pro_id', [json_encode([
                'ppr_id' => $id,
                // El código que se vio al revisar: si el proveedor lo cambió después, la base no lo aprueba.
                'codigo' => mb_substr((string) $request->input('codigo', ''), 0, 30),
                'auditoria' => $this->contextoAuditoriaForense($request),
            ])]);
            CategoriasTiendaController::limpiarCache();
            $this->limpiarCachesTienda();

            return response()->json(RespuestaApi::returnResultado('success', 'Producto aprobado: ya sale en la tienda', ['ppr_id' => $id]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo aprobar el producto');
        }
    }

    // -----------------------------------------------------------------

    private function resolverCambio(Request $request, int $id, string $funcion, string $exito, string $porDefecto)
    {
        if ($sinPermiso = $this->sinPermisoEditar()) {
            return $sinPermiso;
        }

        $validator = Validator::make($request->all(), [
            'tipo' => 'required|in:' . self::TIPOS,
            'motivo' => 'nullable|string|max:300',
            'marca' => 'nullable|string|max:100',
        ], [
            'tipo.required' => 'Elija qué cambio revisar.',
            'tipo.in' => 'Elija qué cambio revisar.',
            'motivo.max' => 'El motivo admite máximo 300 caracteres.',
        ]);
        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', $validator->errors()->first(), null));
        }

        try {
            // El motivo solo lo usa el rechazo (la base lo exige ahí).
            $fila = DB::selectOne("SELECT inventarios.$funcion(?::jsonb) AS datos", [json_encode([
                'ppr_id' => $id,
                'tipo' => $request->input('tipo'),
                'motivo' => trim((string) $request->input('motivo', '')),
                // La marca de la propuesta que se mostró: si el proveedor la cambió después, la base no la resuelve.
                'marca' => (string) $request->input('marca', ''),
                'auditoria' => $this->contextoAuditoriaForense($request),
            ])]);
            // Los archivos que ya no usa ninguna versión.
            $this->borrarArchivosDelCambio($fila->datos);
            $this->limpiarCachesTienda();

            return response()->json(RespuestaApi::returnResultado('success', $exito, ['ppr_id' => $id]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, $porDefecto);
        }
    }

    private function sinPermisoVer()
    {
        return $this->tienePermiso(self::MENU, 'view') ? null
            : response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para Inventarios > Proveedores productos.', null));
    }

    private function sinPermisoEditar()
    {
        return $this->tienePermiso(self::MENU, 'edit') ? null
            : response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para editar en Inventarios > Proveedores productos.', null));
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

        // El detalle (SQL y datos) va al log, nunca a la respuesta.
        Log::error('Proveedores - productos: ' . $porDefecto, ['error' => $e->getMessage()]);

        return response()->json(RespuestaApi::returnResultado('error', $porDefecto, null));
    }
}
