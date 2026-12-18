<?php

namespace App\Http\Controllers\dropshipping;

use App\Http\Controllers\Controller;
use App\Http\Controllers\paginaWeb\CategoriasTiendaController;
use App\Http\Controllers\paginaWeb\ProductosTiendaController;
use App\Http\Resources\RespuestaApi;
use App\Http\Traits\ArchivosProveedorTrait;
use App\Http\Traits\PermisoMenuTrait;
use App\Servicios\PaginaWeb\ArchivosPaginaWeb;
use App\Servicios\PaginaWeb\LimpiadorDocumento;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Dropshipping > Productos: la pantalla de Inventarios > Productos para los proveedores. El árbol solo trae los tipos
// asignados al proveedor (Inventarios > Proveedores).
// De qué proveedor es lo decide la base con el usuario de la sesión (inventarios.fn_dropshipping_proveedor_sesion):
// un usuario ligado (perfil DROPSHIPPING) siempre trabaja con el suyo y el cli_id que llegue se ignora; un usuario
// interno elige el proveedor en el combo. Funciones en database/sql/dropshipping/dropshipping_instalacion.sql.
class ProductoProveedorController extends Controller
{
    use PermisoMenuTrait;
    use ArchivosProveedorTrait;

    private const MENU = 'DROPSHIPPING-PRODUCTOS';
    // Las imágenes van en la carpeta del producto (la misma de Inventarios), en el disco que diga crm.parametro 'NAS'.
    private const CARPETA_IMAGENES = ArchivosPaginaWeb::CARPETA . '/productos';
    private const IMAGEN_MAXIMO_KB = 2048;
    // Vista 360°: lo mismo que la nuestra (ecommerce/ProductoImagenes360Controller).
    private const IMAGEN_360_MAXIMO_PX = 1200;
    private const RECOMENDADOS_360 = 36;

    // Código que lanza la función PG -> mensaje para el usuario.
    private const MENSAJES_ERROR = [
        'REQUIERE_USUARIO' => 'No se identificó al usuario.',
        'USUARIO_SIN_PROVEEDOR' => 'El usuario no está ligado a ningún proveedor. Se asigna en Configuración > Usuarios.',
        'PROVEEDOR_REQUERIDO' => 'Seleccione el proveedor.',
        'PROVEEDOR_NO_EXISTE' => 'El proveedor no existe.',
        'PROVEEDOR_INACTIVO' => 'El proveedor está inactivo: no puede registrar productos.',
        'REFERENCIA_REQUERIDA' => 'Elija el producto.',
        'REFERENCIA_NO_VALIDA' => 'El producto no existe, está inactivo o en la papelera.',
        'TIPO_NO_ASIGNADO' => 'El tipo del producto no está asignado al proveedor.',
        'OFERTA_DUPLICADA' => 'El proveedor ya tiene registrado ese producto.',
        'uq_productos_proveedores_pro_cli' => 'El proveedor ya tiene registrado ese producto.',
        'PRODUCTO_NO_EXISTE' => 'El producto no existe o no es del proveedor.',
        'PRODUCTO_CON_PEDIDOS_EN_CURSO' => 'Este producto tiene pedidos en curso: se puede eliminar cuando estén entregados.',
        'PRODUCTO_EN_PAPELERA' => 'El producto está en la papelera: no se puede cambiar.',
        'CATEGORIA_NO_ASIGNADA' => 'La categoría del producto ya no está asignada al proveedor: no se puede cambiar (sí eliminar).',
        'PRODUCTO_BLOQUEADO' => 'El producto está abierto en edición en Dynamo. Intente de nuevo en unos minutos.',
        'CODIGO_EXTERNO_REQUERIDO' => 'Ingrese el código del proveedor.',
        'CODIGO_EXTERNO_NO_VALIDO' => 'El código del proveedor solo puede tener letras, números, punto, guion y guion bajo (sin espacios).',
        'CODIGO_MUY_LARGO' => 'El código del proveedor no puede pasar de 30 caracteres.',
        'CODIGO_EXTERNO_DUPLICADO' => 'El proveedor ya usa ese código en otro producto.',
        'uq_productos_proveedores_codigo' => 'El proveedor ya usa ese código en otro producto.',
        'COSTO_PROVEEDOR_NO_VALIDO' => 'El costo debe ser mayor a 0.',
        'USUARIO_SIN_DYNAMO' => 'Ni el usuario ni quien ligó al proveedor tienen usuario en Dynamo: no se puede registrar la bitácora.',
        'IMAGENES_MAXIMO' => 'Ya tiene 10 imágenes en este producto: quite una para subir otra.',
        'IMAGEN_NO_EXISTE' => 'La imagen ya no existe.',
        'IMAGEN_INVALIDA' => 'La imagen no es válida: súbala de nuevo.',
        'IMAGENES_ORDEN_INVALIDO' => 'Las imágenes cambiaron mientras las ordenaba: revise el orden e inténtelo de nuevo.',
        'FICHA_INVALIDA' => 'Los datos de la ficha no tienen un formato válido.',
        'FICHA_DESACTUALIZADA' => 'Las características de esta categoría cambiaron. Vuelva a abrir el producto.',
        'CAMPO_NUMERO' => 'Escriba solo un número (por ejemplo 150 o 150.5).',
        'SUELTA_REPETIDA' => 'Ese nombre ya está en la ficha.',
        'SUELTAS_MAXIMO' => 'Se pueden agregar como máximo 20 datos sueltos.',
        'CAMPO_REQUERIDO:sueltas' => 'Cada dato suelto necesita nombre y valor.',
        'CAMPO_LARGO:sueltas' => 'El nombre de un dato suelto admite 60 caracteres y su valor 500.',
        'CAMPO_LARGO:valores' => 'Un valor de la ficha admite máximo 500 caracteres.',
        'REQUIERE_IMAGENES' => 'Suba las fotos de la vista 360°.',
        'IMAGENES_POCAS' => 'La vista 360° necesita al menos 2 fotos (se recomiendan 36).',
        'IMAGEN_REPETIDA' => 'Una foto está repetida en la serie.',
        'VISTA_NO_EXISTE' => 'Este producto no tiene vista 360°.',
        'DESCRIPCION_LARGA' => 'La descripción es demasiado larga.',
        'DESCRIPCION_NO_PERMITIDA' => 'La descripción tiene contenido no permitido.',
        'CAMBIO_NO_EXISTE' => 'Ese cambio ya no está en revisión (puede que ya lo revisaron).',
        'SOLO_USUARIOS_INTERNOS' => 'El usuario no puede revisar el contenido de los proveedores.',
        'CARGA_VACIA' => 'El archivo no tiene filas para cargar.',
        'CARGA_MAXIMO' => 'El archivo admite máximo 2000 filas: divídalo en varios.',
        'CARGA_CATEGORIA_NO_VALIDA' => 'Elija en el árbol una categoría de tercer nivel asignada al proveedor.',
    ];

    // Carga masiva: columnas de la plantilla Excel (en este orden, encabezado en la fila 1) y límites. La de costos
    // actualiza solo el costo, buscando por el código del proveedor.
    private const CARGA_COLUMNAS = ['SKU', 'CODIGO', 'COSTO'];
    private const COSTOS_COLUMNAS = ['CODIGO', 'COSTO'];
    private const CARGA_MAXIMO_KB = 1024;
    private const CARGA_MAXIMO_FILAS = 2000;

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
            return response()->json(RespuestaApi::returnResultado('error', 'El usuario trabaja solo con el proveedor que tiene asignado.', null));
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
            Log::error('Dropshipping: no se pudieron listar los proveedores', ['error' => $th->getMessage()]);
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron listar los proveedores', null));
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

    // Las ofertas del proveedor (la grilla), paginadas. GET ?cli_id=&tpr_id=&pagina=&tamanio=&busqueda=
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
            'cli_id' => 'nullable|integer|min:1|max:2147483647',
            'pro_id' => 'required|integer',
            'codigo_externo' => 'required|string|max:30',
            'costo' => 'required|numeric|gt:0|max:9999999999.99',
        ], [
            'pro_id.required' => 'Elija el producto.',
            'costo.max' => 'El costo admite máximo 9999999999.99.',
        ]);

        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', 'Datos inválidos: ' . $validator->errors()->first(), $validator->errors()));
        }

        $payload = $request->only(['cli_id', 'pro_id', 'codigo_externo', 'costo']);

        try {
            $fila = DB::selectOne('SELECT inventarios.fn_dropshipping_producto_registrar(?::jsonb) AS ppr_id', [json_encode($payload + ['auditoria' => $this->contextoAuditoriaForense($request)])]);

            CategoriasTiendaController::limpiarCache();
            ProductosTiendaController::limpiarCache();

            return response()->json(RespuestaApi::returnResultado('success', 'Producto registrado: queda pendiente de aprobación', ['ppr_id' => $fila->ppr_id]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo registrar el producto');
        }
    }

    // Editar la oferta: código y costo. POST editarProducto/{id}   (id = ppr_id)
    // El costo se aplica al instante; el código de una oferta ya aprobada queda en revisión. La oferta no tiene activo: compite
    // si está aprobada.
    public function editarProducto(Request $request, int $id)
    {
        if (!$this->tienePermiso(self::MENU, 'edit')) {
            return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para editar productos en Dropshipping.', null));
        }

        $validator = Validator::make($request->all(), [
            'cli_id' => 'nullable|integer|min:1|max:2147483647',
            'codigo_externo' => 'required|string|max:30',
            'costo' => 'required|numeric|gt:0|max:9999999999.99',
        ], [
            'costo.max' => 'El costo admite máximo 9999999999.99.',
        ]);
        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', 'Datos inválidos: ' . $validator->errors()->first(), $validator->errors()));
        }

        $payload = $request->only(['cli_id', 'codigo_externo', 'costo']) + ['ppr_id' => $id];

        try {
            DB::selectOne('SELECT inventarios.fn_dropshipping_producto_modificar(?::jsonb) AS ppr_id', [json_encode($payload + ['auditoria' => $this->contextoAuditoriaForense($request)])]);
            CategoriasTiendaController::limpiarCache();
            ProductosTiendaController::limpiarCache();

            return response()->json(RespuestaApi::returnResultado('success', $this->hayCambio($id, 'CODIGO')
                ? 'Producto actualizado. El cambio de código queda pendiente de aprobación.'
                : 'Producto actualizado con éxito', ['ppr_id' => $id]));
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
            $fila = DB::selectOne('SELECT inventarios.fn_dropshipping_producto_eliminar(?::jsonb) AS datos', [json_encode([
                'ppr_id' => $id,
                'cli_id' => $request->input('cli_id'),
                'auditoria' => $this->contextoAuditoriaForense($request),
            ])]);
            // Su contenido se borró en la base (es suyo): ahora sus archivos (imágenes, fotos 360° y las de su descripción).
            $datos = json_decode($fila->datos);
            foreach ($datos->imagenes ?? [] as $img) {
                $this->borrarImagen((int) $img->pro_id, $img->imagen);
            }
            $this->borrarArchivos360((int) $datos->pro_id, $datos->imagenes_360 ?? []);
            $this->borrarImagenesDescripcion((int) $datos->pro_id, $id, null);
            CategoriasTiendaController::limpiarCache();
            $this->limpiarCachesTienda();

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

    // Inventarios > Productos, pestaña Proveedores: todas las ofertas de un producto (las aprobadas primero, por costo). Solo usuarios
    // internos (la base lo revisa: un proveedor no ve los costos de los demás). GET proveedoresProducto/{id} (id = pro_id)
    public function proveedoresProducto(int $id)
    {
        // Es de la pantalla Inventarios > Productos: sin ese menú no se ven los costos de los proveedores.
        if (!$this->tienePermiso('PRODUCTOS', 'ejecutar')) {
            return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para Inventarios > Productos.', null));
        }

        try {
            $registros = DB::select('SELECT * FROM inventarios.fn_producto_proveedores_listar(?, ?)', [auth('api')->id(), $id]);
            // Si la tienda muestra todas sus ofertas (interruptor de la pestaña).
            $todas = (bool) DB::selectOne('SELECT ecommerce.fn_tienda_ofertas_todas(?) AS todas', [$id])->todas;

            return response()->json(RespuestaApi::returnResultado('success', 'Proveedores listados con éxito', ['registros' => $registros, 'ofertas_todas' => $todas]));
        } catch (QueryException $e) {
            if (strpos($e->errorInfo[2] ?? '', 'SOLO_USUARIOS_INTERNOS') !== false) {
                return response()->json(RespuestaApi::returnResultado('error', 'El usuario no puede ver los proveedores del producto.', null));
            }

            return $this->errorTraducido($e, 'No se pudieron listar los proveedores del producto');
        }
    }

    // Sus imágenes: las de su cambio en revisión si tiene uno; si no, las aprobadas. GET imagenes?ppr_id=&cli_id=
    //   → { registros, maximo, estado: PENDIENTE (cambio en revisión) | APROBADO | null }
    public function imagenes(Request $request)
    {
        if ($sinPermiso = $this->sinPermisoVer()) {
            return $sinPermiso;
        }

        try {
            $pprId = (int) $request->query('ppr_id', 0);
            $registros = DB::select('SELECT * FROM inventarios.fn_dropshipping_imagenes_listar(?, ?, ?)', [
                auth('api')->id(), $this->cliIdPedido($request), $pprId,
            ]);
            foreach ($registros as $r) {
                $r->url = $this->urlImagen($r->pro_id, $r->ppi_imagen);
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Imágenes listadas con éxito', [
                'registros' => $registros,
                'estado' => DB::selectOne('SELECT inventarios.fn_dropshipping_imagenes_estado(?) AS e', [$pprId])->e,
                'maximo' => (int) DB::selectOne('SELECT inventarios.fn_producto_imagen_maximo() AS m')->m,
            ]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudieron listar las imágenes');
        }
    }

    // Sube una imagen suya (WebP, máx. 2 MB): queda pendiente hasta que la aprueben en Inventarios > Productos.
    // multipart: { ppr_id, imagen, cli_id? }
    public function subirImagen(Request $request)
    {
        if (!$this->tienePermiso(self::MENU, 'edit')) {
            return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para editar productos en Dropshipping.', null));
        }

        $validator = Validator::make($request->all(), [
            'ppr_id' => 'required|integer|min:1',
            'cli_id' => 'nullable|integer|min:1|max:2147483647',
            'imagen' => 'required|file|mimetypes:image/webp|max:' . self::IMAGEN_MAXIMO_KB,
        ], [
            'imagen.required' => 'Elija una imagen.',
            'imagen.file' => 'Elija una imagen.',
            'imagen.mimetypes' => 'Solo se aceptan imágenes WebP.',
            'imagen.max' => 'La imagen no puede pesar más de 2 MB.',
        ]);
        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', 'Datos inválidos: ' . $validator->errors()->first(), $validator->errors()));
        }

        // La carpeta es la del producto de la oferta; la base revisa después que la oferta sea del proveedor.
        $proId = DB::selectOne('SELECT pro_id FROM inventarios.productos_proveedores WHERE ppr_id = ?', [(int) $request->input('ppr_id')])->pro_id ?? null;
        if ($proId === null) {
            return response()->json(RespuestaApi::returnResultado('error', self::MENSAJES_ERROR['PRODUCTO_NO_EXISTE'], null));
        }

        $nombre = Str::random(40) . '.webp';
        if (!ArchivosPaginaWeb::guardar($request->file('imagen'), self::CARPETA_IMAGENES . '/' . $proId, $nombre)) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo guardar la imagen.', null));
        }

        try {
            $fila = DB::selectOne('SELECT inventarios.fn_dropshipping_imagen_add(?::jsonb) AS ppi_id', [json_encode([
                'ppr_id' => (int) $request->input('ppr_id'),
                'cli_id' => $request->input('cli_id'),
                'ppi_imagen' => $nombre,
                'auditoria' => $this->contextoAuditoriaForense($request),
            ])]);

            return response()->json(RespuestaApi::returnResultado('success', 'Imagen agregada: queda pendiente de aprobación', ['ppi_id' => $fila->ppi_id]));
        } catch (QueryException $e) {
            // No quedó en la base (no es su oferta, ya tiene 10...): el archivo se borra.
            $this->borrarImagen((int) $proId, $nombre);

            return $this->errorTraducido($e, 'No se pudo agregar la imagen');
        }
    }

    // Quita una imagen de su propuesta (si estaba aprobada, sigue en la tienda hasta que aprueben el cambio). El archivo
    // se borra solo si ninguna versión lo usa. POST quitarImagen/{id} { ppr_id, cli_id? }  (id = ppi_id)
    public function quitarImagen(Request $request, int $id)
    {
        if (!$this->tienePermiso(self::MENU, 'edit')) {
            return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para editar productos en Dropshipping.', null));
        }

        try {
            $fila = DB::selectOne('SELECT inventarios.fn_dropshipping_imagen_eliminar(?::jsonb) AS datos', [json_encode([
                'ppi_id' => $id,
                'ppr_id' => (int) $request->input('ppr_id'),
                'cli_id' => $request->input('cli_id'),
                'auditoria' => $this->contextoAuditoriaForense($request),
            ])]);
            $this->borrarArchivoDevuelto($fila->datos);
            ProductosTiendaController::limpiarCache();

            return response()->json(RespuestaApi::returnResultado('success', 'Imagen quitada', ['ppi_id' => $id]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo quitar la imagen');
        }
    }

    // Ordena sus imágenes (queda pendiente de aprobación; mientras tanto sigue el orden aprobado).
    // POST ordenarImagenes { ppr_id, cli_id?, ppi_ids: [el orden completo] }
    public function ordenarImagenes(Request $request)
    {
        if (!$this->tienePermiso(self::MENU, 'edit')) {
            return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para editar productos en Dropshipping.', null));
        }

        $validator = Validator::make($request->all(), [
            'ppr_id' => 'required|integer|min:1',
            'cli_id' => 'nullable|integer|min:1|max:2147483647',
            'ppi_ids' => 'required|array|max:50',
            'ppi_ids.*' => 'integer|min:1',
        ]);
        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', 'Datos inválidos: ' . $validator->errors()->first(), $validator->errors()));
        }

        try {
            DB::select('SELECT inventarios.fn_dropshipping_imagenes_ordenar(?::jsonb)', [json_encode([
                'ppr_id' => (int) $request->input('ppr_id'),
                'cli_id' => $request->input('cli_id'),
                'ppi_ids' => array_map('intval', $request->input('ppi_ids')),
                'auditoria' => $this->contextoAuditoriaForense($request),
            ])]);

            return response()->json(RespuestaApi::returnResultado('success', 'Orden enviado: queda pendiente de aprobación', null));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo ordenar las imágenes');
        }
    }

    // Reemplaza una imagen por otra en el mismo lugar (WebP, máx. 2 MB; queda pendiente de aprobación). El archivo viejo
    // se borra solo si ninguna versión lo usa. multipart: reemplazarImagen/{id} { ppr_id, cli_id?, imagen }  (id = ppi_id)
    public function reemplazarImagen(Request $request, int $id)
    {
        if (!$this->tienePermiso(self::MENU, 'edit')) {
            return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para editar productos en Dropshipping.', null));
        }

        $validator = Validator::make($request->all(), [
            'ppr_id' => 'required|integer|min:1',
            'cli_id' => 'nullable|integer|min:1|max:2147483647',
            'imagen' => 'required|file|mimetypes:image/webp|max:' . self::IMAGEN_MAXIMO_KB,
        ], [
            'imagen.required' => 'Elija una imagen.',
            'imagen.file' => 'Elija una imagen.',
            'imagen.mimetypes' => 'Solo se aceptan imágenes WebP.',
            'imagen.max' => 'La imagen no puede pesar más de 2 MB.',
        ]);
        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', 'Datos inválidos: ' . $validator->errors()->first(), $validator->errors()));
        }

        // La carpeta es la del producto de la oferta; la base revisa después que la oferta y la imagen sean del proveedor.
        $proId = DB::selectOne('SELECT pro_id FROM inventarios.productos_proveedores WHERE ppr_id = ?', [(int) $request->input('ppr_id')])->pro_id ?? null;
        if ($proId === null) {
            return response()->json(RespuestaApi::returnResultado('error', self::MENSAJES_ERROR['PRODUCTO_NO_EXISTE'], null));
        }

        $nombre = Str::random(40) . '.webp';
        if (!ArchivosPaginaWeb::guardar($request->file('imagen'), self::CARPETA_IMAGENES . '/' . $proId, $nombre)) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo guardar la imagen.', null));
        }

        try {
            $fila = DB::selectOne('SELECT inventarios.fn_dropshipping_imagen_reemplazar(?::jsonb) AS datos', [json_encode([
                'ppi_id' => $id,
                'ppr_id' => (int) $request->input('ppr_id'),
                'cli_id' => $request->input('cli_id'),
                'ppi_imagen' => $nombre,
                'auditoria' => $this->contextoAuditoriaForense($request),
            ])]);
            $this->borrarArchivoDevuelto($fila->datos);

            return response()->json(RespuestaApi::returnResultado('success', 'Imagen reemplazada: queda pendiente de aprobación', ['ppi_id' => $id]));
        } catch (QueryException $e) {
            // No quedó en la base: el archivo nuevo se borra.
            $this->borrarImagen((int) $proId, $nombre);

            return $this->errorTraducido($e, 'No se pudo reemplazar la imagen');
        }
    }

    // Su ficha (la de su cambio en revisión si tiene uno; si no, la aprobada): la plantilla del producto con sus valores
    // y sus datos sueltos. GET ficha?ppr_id=&cli_id=   → { ficha: [...], estado: PENDIENTE | APROBADO | null }
    public function ficha(Request $request)
    {
        if ($sinPermiso = $this->sinPermisoVer()) {
            return $sinPermiso;
        }

        try {
            $pprId = (int) $request->query('ppr_id', 0);
            $ficha = DB::select('SELECT * FROM inventarios.fn_dropshipping_ficha_ver(?, ?, ?)', [
                auth('api')->id(), $this->cliIdPedido($request), $pprId,
            ]);
            $estado = DB::selectOne('SELECT inventarios.fn_dropshipping_ficha_estado(?) AS estado', [$pprId])->estado;

            return response()->json(RespuestaApi::returnResultado('success', 'Ficha cargada con éxito', ['ficha' => $ficha, 'estado' => $estado]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo cargar la ficha');
        }
    }

    // Guarda su ficha (la reemplaza entera; si cambió, vuelve a pendiente). { ppr_id, cli_id?, valores: {car_id: valor}, sueltas: [{nombre, valor}] }
    public function guardarFicha(Request $request)
    {
        if (!$this->tienePermiso(self::MENU, 'edit')) {
            return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para editar productos en Dropshipping.', null));
        }

        $validator = Validator::make($request->all(), [
            'ppr_id' => 'required|integer|min:1',
            'cli_id' => 'nullable|integer|min:1|max:2147483647',
            'valores' => 'present|array',
            'sueltas' => 'present|array|max:20',
        ]);
        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', 'Datos inválidos: ' . $validator->errors()->first(), $validator->errors()));
        }

        try {
            DB::selectOne('SELECT inventarios.fn_dropshipping_ficha_guardar(?::jsonb) AS ppr_id', [json_encode([
                'ppr_id' => (int) $request->input('ppr_id'),
                'cli_id' => $request->input('cli_id'),
                'valores' => (object) $request->input('valores', []),
                'sueltas' => array_values($request->input('sueltas', [])),
                'auditoria' => $this->contextoAuditoriaForense($request),
            ])]);

            return response()->json(RespuestaApi::returnResultado('success', $this->hayCambio((int) $request->input('ppr_id'), 'FICHA')
                ? 'Ficha enviada: queda pendiente de aprobación' : 'Ficha guardada: queda igual a la aprobada', null));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo guardar la ficha');
        }
    }

    // ================= Vista 360° del proveedor =================
    // Las fotos van en la carpeta 360 del producto (la misma de la nuestra, así la tienda arma la ruta igual); la base
    // solo deja borrar las que ninguna otra serie del producto usa.

    // Su serie (la de su cambio en revisión si tiene uno; si no, la aprobada; null si no tiene o si su cambio es quitarla),
    // con la dirección de cada foto. GET vista360?ppr_id=&cli_id=
    //   → { vista: { ppv_id, estado, imagenes: [{pp3_id, pp3_imagen, pp3_orden, url}] } | null, estado, recomendados, maximo_px }
    public function vista360(Request $request)
    {
        if ($sinPermiso = $this->sinPermisoVer()) {
            return $sinPermiso;
        }

        try {
            $d = json_decode(DB::selectOne('SELECT inventarios.fn_dropshipping_vista_360_ver(?, ?, ?) AS d', [
                auth('api')->id(), $this->cliIdPedido($request), (int) $request->query('ppr_id', 0),
            ])->d, true);
            $vista = $d['vista'] ?? null;
            if ($vista) {
                foreach ($vista['imagenes'] as $i => $imagen) {
                    $vista['imagenes'][$i]['url'] = $this->url360((int) $d['pro_id'], $imagen['pp3_imagen']);
                }
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Vista 360° cargada', [
                'vista' => $vista,
                'estado' => $d['estado'] ?? null,
                'recomendados' => self::RECOMENDADOS_360,
                'maximo_px' => self::IMAGEN_360_MAXIMO_PX,
            ]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo cargar la vista 360°');
        }
    }

    // Sube UNA foto (todavía no queda en su serie: se guarda con guardarImagenes360). multipart: { ppr_id, cli_id?, imagen }
    //   → { nombre, url, ancho, alto }
    public function subirImagen360(Request $request)
    {
        if (!$this->tienePermiso(self::MENU, 'edit')) {
            return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para editar productos en Dropshipping.', null));
        }

        $validator = Validator::make($request->all(), [
            'ppr_id' => 'required|integer|min:1',
            'cli_id' => 'nullable|integer|min:1|max:2147483647',
            'imagen' => 'required|file|mimetypes:image/webp|max:' . self::IMAGEN_MAXIMO_KB,
        ], [
            'imagen.required' => 'Elija una foto.',
            'imagen.file' => 'Elija una foto.',
            'imagen.mimetypes' => 'Solo se aceptan fotos WebP.',
            'imagen.max' => 'Cada foto puede pesar hasta 2 MB.',
        ]);
        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', 'Datos inválidos: ' . $validator->errors()->first(), $validator->errors()));
        }

        $medidas = @getimagesize($request->file('imagen')->getRealPath());
        if (!$medidas) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo leer la foto: súbala de nuevo.', null));
        }
        if ($medidas[0] > self::IMAGEN_360_MAXIMO_PX || $medidas[1] > self::IMAGEN_360_MAXIMO_PX) {
            return response()->json(RespuestaApi::returnResultado('error',
                'Cada foto puede medir hasta ' . self::IMAGEN_360_MAXIMO_PX . ' px de ancho y de alto (esta mide ' . $medidas[0] . ' × ' . $medidas[1] . ' px).', null));
        }

        try {
            $proId = $this->productoDeLaOferta($request);
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo subir la foto');
        }

        $nombre = Str::random(40) . '.webp';
        if (!ArchivosPaginaWeb::guardar($request->file('imagen'), $this->carpeta360($proId), $nombre)) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo guardar la foto.', null));
        }

        return response()->json(RespuestaApi::returnResultado('success', 'Foto subida', [
            'nombre' => $nombre,
            'url' => $this->url360($proId, $nombre),
            'ancho' => $medidas[0],
            'alto' => $medidas[1],
        ]));
    }

    // Guarda su serie completa en su orden (la crea o la reemplaza; si cambió, vuelve a pendiente).
    // { ppr_id, cli_id?, imagenes: [nombre…] }. Las fotos que dejó de usar se borran.
    public function guardarImagenes360(Request $request)
    {
        if (!$this->tienePermiso(self::MENU, 'edit')) {
            return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para editar productos en Dropshipping.', null));
        }

        $validator = Validator::make($request->all(), [
            'ppr_id' => 'required|integer|min:1',
            'cli_id' => 'nullable|integer|min:1|max:2147483647',
            'imagenes' => 'required|array',
            'imagenes.*' => 'string|max:60',
        ], ['imagenes.required' => 'Suba las fotos de la vista 360°.']);
        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', 'Datos inválidos: ' . $validator->errors()->first(), $validator->errors()));
        }

        try {
            $r = json_decode(DB::selectOne('SELECT inventarios.fn_dropshipping_vista_360_guardar(?::jsonb) AS r', [json_encode([
                'ppr_id' => (int) $request->input('ppr_id'),
                'cli_id' => $request->input('cli_id'),
                'imagenes' => array_values($request->input('imagenes', [])),
                'auditoria' => $this->contextoAuditoriaForense($request),
            ])])->r, true);
            $this->borrarArchivos360((int) $r['pro_id'], $r['quitadas'] ?? []);
            $this->limpiarCachesTienda();

            return response()->json(RespuestaApi::returnResultado('success', $this->hayCambio((int) $request->input('ppr_id'), 'VISTA_360')
                ? 'Vista 360° enviada: queda pendiente de aprobación' : 'Vista 360° guardada: queda igual a la aprobada', ['ppv_id' => $r['ppv_id']]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo guardar la vista 360°');
        }
    }

    // Quita su serie: si tiene una aprobada, quitarla queda en revisión (sigue en la tienda hasta que lo aprueben).
    // POST eliminarImagenes360/{id} { cli_id? }  (id = ppr_id)
    public function eliminarImagenes360(Request $request, int $id)
    {
        if (!$this->tienePermiso(self::MENU, 'edit')) {
            return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para editar productos en Dropshipping.', null));
        }

        try {
            $r = json_decode(DB::selectOne('SELECT inventarios.fn_dropshipping_vista_360_eliminar(?::jsonb) AS r', [json_encode([
                'ppr_id' => $id,
                'cli_id' => $request->input('cli_id'),
                'auditoria' => $this->contextoAuditoriaForense($request),
            ])])->r, true);
            $this->borrarArchivos360((int) $r['pro_id'], $r['quitadas'] ?? []);
            $this->limpiarCachesTienda();

            return response()->json(RespuestaApi::returnResultado('success', $this->hayCambio($id, 'VISTA_360')
                ? 'Quitar la vista 360° queda pendiente de aprobación' : 'Vista 360° quitada', null));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo quitar la vista 360°');
        }
    }

    // Borra fotos subidas que no se guardaron (si algo falló al subir la serie). Solo las que ninguna serie usa.
    // { ppr_id, cli_id?, imagenes: [nombre…] }
    public function descartarImagenes360(Request $request)
    {
        if (!$this->tienePermiso(self::MENU, 'edit')) {
            return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para editar productos en Dropshipping.', null));
        }

        $validator = Validator::make($request->all(), [
            'ppr_id' => 'required|integer|min:1',
            'cli_id' => 'nullable|integer|min:1|max:2147483647',
            'imagenes' => 'required|array',
            'imagenes.*' => 'string|max:60',
        ]);
        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', 'Datos inválidos: ' . $validator->errors()->first(), null));
        }

        try {
            $proId = $this->productoDeLaOferta($request);
            $sinUsar = json_decode(DB::selectOne('SELECT inventarios.fn_dropshipping_vista_360_sin_usar(?, ?::jsonb) AS r',
                [$proId, json_encode(array_values($request->input('imagenes', [])))])->r, true);
            $this->borrarArchivos360($proId, $sinUsar ?? []);

            return response()->json(RespuestaApi::returnResultado('success', 'Fotos descartadas', ['borradas' => count($sinUsar ?? [])]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudieron descartar las fotos');
        }
    }

    // ================= Descripción del proveedor =================
    // Sus imágenes van en una carpeta propia (productos/{pro_id}/descripcion/{ppr_id}/): la limpieza de la nuestra no la toca.

    // Su descripción (la de su cambio en revisión si tiene uno; si no, la aprobada). GET descripcion?ppr_id=&cli_id=
    //   → { pro_id, ppr_id, contenido ('' si no tiene), estado, fecha }
    public function descripcion(Request $request)
    {
        if ($sinPermiso = $this->sinPermisoVer()) {
            return $sinPermiso;
        }

        try {
            $d = json_decode(DB::selectOne('SELECT inventarios.fn_dropshipping_descripcion_ver(?, ?, ?) AS d', [
                auth('api')->id(), $this->cliIdPedido($request), (int) $request->query('ppr_id', 0),
            ])->d, true);
            $d['contenido'] = $this->conImagenesCompletas($d['contenido'] ?? '');

            return response()->json(RespuestaApi::returnResultado('success', 'Descripción cargada', $d));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo cargar la descripción');
        }
    }

    // Guarda su descripción (vacía = la quita; si cambió, vuelve a pendiente). { ppr_id, cli_id?, contenido }
    public function guardarDescripcion(Request $request)
    {
        if (!$this->tienePermiso(self::MENU, 'edit')) {
            return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para editar productos en Dropshipping.', null));
        }

        $validator = Validator::make($request->all(), [
            'ppr_id' => 'required|integer|min:1',
            'cli_id' => 'nullable|integer|min:1|max:2147483647',
            'contenido' => 'present|nullable|string|max:500000',
        ], ['contenido.max' => 'La descripción es demasiado larga.']);
        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', $validator->errors()->first(), null));
        }

        try {
            $proId = $this->productoDeLaOferta($request);
            $pprId = (int) $request->input('ppr_id');
            $contenido = app(LimpiadorDocumento::class)->limpiar((string) $request->input('contenido', ''), $this->rutaDescripcion($proId, $pprId));
            $r = json_decode(DB::selectOne('SELECT inventarios.fn_dropshipping_descripcion_guardar(?::jsonb) AS r', [json_encode([
                'ppr_id' => $pprId,
                'cli_id' => $request->input('cli_id'),
                'contenido' => $contenido,
                'auditoria' => $this->contextoAuditoriaForense($request),
            ])])->r, true);
            // Las imágenes que ya no usa ninguna de sus dos versiones (la aprobada y la propuesta).
            $this->borrarImagenesDescripcion($proId, $pprId, (string) $r['contenidos']);

            return response()->json(RespuestaApi::returnResultado('success',
                $this->hayCambio($pprId, 'DESCRIPCION') ? 'Descripción enviada: queda pendiente de aprobación'
                    : ($r['tiene'] ? 'Descripción guardada: queda igual a la aprobada' : 'Descripción quitada'), [
                'tiene' => $r['tiene'],
                'contenido' => $this->conImagenesCompletas($r['tiene'] ? $contenido : ''),
            ]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo guardar la descripción');
        }
    }

    // Sube una imagen para su descripción (WebP, JPG o PNG hasta 2 MB). POST subirImagenDescripcion/{id} multipart:
    // { imagen, cli_id? }  (id = ppr_id) → { nombre, url }. Queda en la descripción cuando la guarda.
    public function subirImagenDescripcion(Request $request, int $id)
    {
        if (!$this->tienePermiso(self::MENU, 'edit')) {
            return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para editar productos en Dropshipping.', null));
        }

        $validator = Validator::make($request->all(), [
            'cli_id' => 'nullable|integer|min:1|max:2147483647',
            'imagen' => 'required|file|mimetypes:image/webp,image/jpeg,image/png|max:' . self::IMAGEN_MAXIMO_KB,
        ], [
            'imagen.required' => 'Elija una imagen.',
            'imagen.file' => 'Elija una imagen.',
            'imagen.mimetypes' => 'Solo se aceptan imágenes WebP, JPG o PNG.',
            'imagen.max' => 'La imagen no puede pesar más de 2 MB.',
        ]);
        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', $validator->errors()->first(), null));
        }

        try {
            $request->merge(['ppr_id' => $id]);
            $proId = $this->productoDeLaOferta($request);
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo subir la imagen');
        }

        $tipos = ['webp' => 'image/webp', 'jpg' => 'image/jpeg', 'png' => 'image/png'];
        $extension = array_search($request->file('imagen')->getMimeType(), $tipos, true) ?: 'webp';
        $nombre = Str::random(40) . '.' . $extension;
        if (!ArchivosPaginaWeb::guardar($request->file('imagen'), $this->carpetaDescripcion($proId, $id), $nombre)) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo subir la imagen.', null));
        }

        return response()->json(RespuestaApi::returnResultado('success', 'Imagen subida', [
            'nombre' => $nombre,
            'url' => url(ltrim($this->rutaDescripcion($proId, $id), '/') . $nombre),
        ]));
    }

    // La plantilla de la carga masiva (Excel): encabezado en la fila 1 como la de Dynamo > Series. GET plantillaCargaMasiva
    public function plantillaCargaMasiva()
    {
        if ($sinPermiso = $this->sinPermisoVer()) {
            return $sinPermiso;
        }

        return $this->plantillaExcel(self::CARGA_COLUMNAS, [22, 32, 14], 'plantilla_productos_proveedor.xlsx');
    }

    // La plantilla de la carga de costos (CODIGO, COSTO). GET plantillaCargaCostos
    public function plantillaCargaCostos()
    {
        if ($sinPermiso = $this->sinPermisoVer()) {
            return $sinPermiso;
        }

        return $this->plantillaExcel(self::COSTOS_COLUMNAS, [32, 14], 'plantilla_costos_proveedor.xlsx');
    }

    // Un Excel con el encabezado en la fila 1 (gris, en negrita, fijo). Todas las columnas como texto (no se pierden
    // ceros ni se vuelven números), menos la última (COSTO), con 2 decimales.
    private function plantillaExcel(array $columnas, array $anchos, string $nombre)
    {
        $libro = new Spreadsheet();
        $hoja = $libro->getActiveSheet();
        $hoja->setTitle('Plantilla');
        $ultimaFila = self::CARGA_MAXIMO_FILAS + 1;
        $ultimaColumna = chr(64 + count($columnas));
        $columnaTexto = chr(63 + count($columnas));

        foreach ($columnas as $i => $titulo) {
            $hoja->setCellValue([$i + 1, 1], $titulo);
            $hoja->getColumnDimension(chr(65 + $i))->setWidth($anchos[$i] ?? 14);
        }
        $hoja->getStyle("A1:{$columnaTexto}{$ultimaFila}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $hoja->getStyle("{$ultimaColumna}2:{$ultimaColumna}{$ultimaFila}")->getNumberFormat()->setFormatCode('0.00');

        $encabezado = $hoja->getStyle("A1:{$ultimaColumna}1");
        $encabezado->getFont()->setBold(true)->setSize(11);
        $encabezado->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE5E7EB');
        $encabezado->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $hoja->freezePane('A2');

        ob_start();
        (new Xlsx($libro))->save('php://output');
        $contenido = ob_get_clean();
        $libro->disconnectWorksheets();

        return response($contenido, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $nombre . '"',
            'Content-Length' => strlen($contenido),
        ]);
    }

    // Carga masiva de los productos del proveedor desde la plantilla Excel (SKU, CODIGO, COSTO). Todo o nada: la base valida
    // cada fila con las mismas reglas que crear / editar y, si alguna falla (o validar = 1), no guarda nada y devuelve
    // los errores. Los nuevos nacen por aprobar. Para un usuario ligado, cli_id se ignora. El archivo solo se lee.
    // POST cargaMasiva (multipart) { cli_id, tpr_id (categoría de tercer nivel), validar: 1|0, archivo }
    //   → { cargado, total, nuevas, actualizadas, sin_cambios, errores: [{fila, sku, mensaje}] }
    public function cargaMasiva(Request $request)
    {
        if (!$this->tienePermiso(self::MENU, 'create')) {
            return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para registrar productos en Dropshipping.', null));
        }

        $validator = Validator::make($request->all(), [
            'cli_id' => 'nullable|integer|min:1|max:2147483647',
            'tpr_id' => 'required|integer',
            'validar' => 'required|boolean',
            'archivo' => 'required|file|max:' . self::CARGA_MAXIMO_KB,
        ], [
            'tpr_id.*' => 'Elija en el árbol una categoría de tercer nivel.',
            'validar.*' => 'No se indicó si solo se valida.',
            'archivo.required' => 'Elija el archivo Excel.',
            'archivo.file' => 'Elija el archivo Excel.',
            'archivo.max' => 'El archivo admite máximo 1 MB.',
        ]);
        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', $validator->errors()->first(), null));
        }
        $archivo = $request->file('archivo');
        if (strtolower($archivo->getClientOriginalExtension()) !== 'xlsx') {
            return response()->json(RespuestaApi::returnResultado('error', 'El archivo debe ser Excel .xlsx (descargue la plantilla).', null));
        }

        $filas = $this->leerExcel($archivo->getRealPath(), self::CARGA_COLUMNAS);
        if (is_string($filas)) {
            return response()->json(RespuestaApi::returnResultado('error', $filas, null));
        }
        if (!$filas) {
            return response()->json(RespuestaApi::returnResultado('error', self::MENSAJES_ERROR['CARGA_VACIA'], null));
        }

        try {
            $validar = $request->boolean('validar');
            $r = json_decode(DB::selectOne('SELECT inventarios.fn_dropshipping_productos_carga_masiva(?::jsonb) AS r', [json_encode([
                'cli_id' => $request->input('cli_id'),
                'tpr_id' => (int) $request->input('tpr_id'),
                'validar' => $validar,
                'filas' => $filas,
                'auditoria' => $this->contextoAuditoriaForense($request),
            ])])->r, true);

            if ($r['cargado']) {
                // Los costos cambian quién gana: la tienda se refresca.
                CategoriasTiendaController::limpiarCache();
                $this->limpiarCachesTienda();
            }
            $mensaje = $r['errores'] ? 'El archivo tiene errores: corríjalos y vuelva a subirlo (no se guardó nada).'
                : ($r['cargado'] ? 'Carga masiva guardada' : 'Archivo revisado: no tiene errores');

            return response()->json(RespuestaApi::returnResultado('success', $mensaje, $r));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo hacer la carga masiva');
        }
    }

    // Carga de costos: actualiza el costo de los productos que el proveedor ya tiene, buscando por su código (CODIGO,
    // COSTO) en la categoría de tercer nivel elegida, como la carga masiva. No crea productos ni cambia códigos. Todo o nada.
    // POST cargaCostos (multipart) { cli_id, tpr_id (categoría de tercer nivel), validar: 1|0, archivo }
    //   → { cargado, total, actualizadas, sin_cambios, errores: [{fila, codigo, mensaje}] }
    public function cargaCostos(Request $request)
    {
        if (!$this->tienePermiso(self::MENU, 'edit')) {
            return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para editar productos en Dropshipping.', null));
        }

        $validator = Validator::make($request->all(), [
            'cli_id' => 'nullable|integer|min:1|max:2147483647',
            'tpr_id' => 'required|integer',
            'validar' => 'required|boolean',
            'archivo' => 'required|file|max:' . self::CARGA_MAXIMO_KB,
        ], [
            'tpr_id.*' => 'Elija en el árbol una categoría de tercer nivel.',
            'validar.*' => 'No se indicó si solo se valida.',
            'archivo.required' => 'Elija el archivo Excel.',
            'archivo.file' => 'Elija el archivo Excel.',
            'archivo.max' => 'El archivo admite máximo 1 MB.',
        ]);
        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', $validator->errors()->first(), null));
        }
        $archivo = $request->file('archivo');
        if (strtolower($archivo->getClientOriginalExtension()) !== 'xlsx') {
            return response()->json(RespuestaApi::returnResultado('error', 'El archivo debe ser Excel .xlsx (descargue la plantilla).', null));
        }

        $filas = $this->leerExcel($archivo->getRealPath(), self::COSTOS_COLUMNAS);
        if (is_string($filas)) {
            return response()->json(RespuestaApi::returnResultado('error', $filas, null));
        }
        if (!$filas) {
            return response()->json(RespuestaApi::returnResultado('error', self::MENSAJES_ERROR['CARGA_VACIA'], null));
        }

        try {
            $r = json_decode(DB::selectOne('SELECT inventarios.fn_dropshipping_costos_carga_masiva(?::jsonb) AS r', [json_encode([
                'cli_id' => $request->input('cli_id'),
                'tpr_id' => (int) $request->input('tpr_id'),
                'validar' => $request->boolean('validar'),
                'filas' => $filas,
                'auditoria' => $this->contextoAuditoriaForense($request),
            ])])->r, true);

            if ($r['cargado']) {
                // Los costos cambian quién gana: la tienda se refresca.
                CategoriasTiendaController::limpiarCache();
                $this->limpiarCachesTienda();
            }
            $mensaje = $r['errores'] ? 'El archivo tiene errores: corríjalos y vuelva a subirlo (no se guardó nada).'
                : ($r['cargado'] ? 'Costos actualizados' : 'Archivo revisado: no tiene errores');

            return response()->json(RespuestaApi::returnResultado('success', $mensaje, $r));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudieron actualizar los costos');
        }
    }

    // La primera hoja del Excel en filas [{fila, <columna en minúsculas>...}] (fila = la de Excel), o el error como
    // texto. La fila 1 es el encabezado ($columnas, sin importar mayúsculas ni tildes); las vacías se saltan.
    private function leerExcel(string $ruta, array $columnas)
    {
        try {
            $lector = IOFactory::createReader('Xlsx');
            $lector->setReadDataOnly(true);
            $hoja = $lector->load($ruta)->getSheet(0);
        } catch (\Throwable $e) {
            return 'No se pudo leer el archivo: guárdelo de nuevo como Excel .xlsx.';
        }

        $ultima = $hoja->getHighestDataRow();
        // Las filas vacías del final no cuentan, pero un archivo enorme no se lee.
        if ($ultima > self::CARGA_MAXIMO_FILAS * 3) {
            return self::MENSAJES_ERROR['CARGA_MAXIMO'];
        }
        $datos = $hoja->rangeToArray('A1:' . chr(64 + count($columnas)) . max($ultima, 1), null, true, false, false);

        $normalizar = fn ($v) => strtoupper(trim(strtr((string) $v, ['ó' => 'o', 'Ó' => 'O'])));
        if (array_map($normalizar, $datos[0]) !== $columnas) {
            return 'La fila 1 debe tener el encabezado: ' . implode(', ', $columnas) . ' (descargue la plantilla).';
        }

        // Un número de Excel como texto sin notación científica (1250.5, 12345678).
        $texto = function ($v): string {
            if (is_float($v) || is_int($v)) {
                return rtrim(rtrim(number_format((float) $v, 6, '.', ''), '0'), '.');
            }

            return trim((string) $v);
        };

        $filas = [];
        foreach (array_slice($datos, 1) as $i => $v) {
            $v = array_map($texto, $v);
            if (implode('', $v) === '') {
                continue;
            }
            $filas[] = ['fila' => $i + 2] + array_combine(array_map('strtolower', $columnas), $v);
        }

        return $filas;
    }

    // El proveedor descarta su propio cambio en revisión (vuelve a lo aprobado). Los archivos que ya nadie usa se borran.
    // POST descartarCambio/{id} { tipo: CODIGO | IMAGENES | FICHA | VISTA_360 | DESCRIPCION, cli_id? }  (id = ppr_id)
    public function descartarCambio(Request $request, int $id)
    {
        if (!$this->tienePermiso(self::MENU, 'edit')) {
            return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para editar productos en Dropshipping.', null));
        }

        $validator = Validator::make($request->all(), [
            'tipo' => 'required|in:CODIGO,IMAGENES,FICHA,VISTA_360,DESCRIPCION',
            'cli_id' => 'nullable|integer|min:1|max:2147483647',
        ]);
        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', 'Datos inválidos: ' . $validator->errors()->first(), null));
        }

        try {
            $fila = DB::selectOne('SELECT inventarios.fn_dropshipping_cambio_descartar(?::jsonb) AS datos', [json_encode([
                'ppr_id' => $id,
                'cli_id' => $request->input('cli_id'),
                'tipo' => $request->input('tipo'),
                'auditoria' => $this->contextoAuditoriaForense($request),
            ])]);
            $this->borrarArchivosDelCambio($fila->datos);

            return response()->json(RespuestaApi::returnResultado('success', 'Cambio descartado: queda lo aprobado', ['ppr_id' => $id]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo descartar el cambio');
        }
    }

    private function hayCambio(int $pprId, string $tipo): bool
    {
        return (bool) DB::selectOne('SELECT inventarios.fn_dropshipping_cambio_hay(?, ?) AS h', [$pprId, $tipo])->h;
    }

    // El producto de la oferta, revisando en la base que la oferta sea del proveedor (o que el usuario sea interno).
    private function productoDeLaOferta(Request $request): int
    {
        $cliId = (int) $request->input('cli_id', 0);

        return (int) DB::selectOne('SELECT (inventarios.fn_dropshipping_producto_propio(?, ?, ?)).pro_id AS pro_id', [
            auth('api')->id(), $cliId > 0 ? $cliId : null, (int) $request->input('ppr_id', 0),
        ])->pro_id;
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

        // El detalle (SQL y datos) va al log, nunca a la respuesta: la ven los proveedores.
        Log::error('Dropshipping: ' . $porDefecto, ['error' => $e->getMessage()]);

        return response()->json(RespuestaApi::returnResultado('error', $porDefecto, null));
    }
}
