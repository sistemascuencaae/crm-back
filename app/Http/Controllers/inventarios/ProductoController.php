<?php

namespace App\Http\Controllers\inventarios;

use App\Http\Controllers\Controller;
use App\Http\Resources\RespuestaApi;
use App\Http\Controllers\paginaWeb\CategoriasTiendaController;
use App\Http\Controllers\paginaWeb\ProductosTiendaController;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

// CRUD de productos de Dynamo (public.producto). Las reglas y la bitácora del ERP
// viven en las funciones crm.fn_producto_* (PLANES/PRODUCTOS/produccion_productos.sql).
class ProductoController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:api');
    }

    // Código que lanza la función PG -> mensaje para el usuario.
    private const MENSAJES_ERROR = [
        'CODIGO_REQUERIDO' => 'Debe ingresar el código del producto.',
        'CODIGO_MUY_LARGO' => 'El código no puede tener más de 15 caracteres.',
        'CODIGO_DUPLICADO' => 'Ya existe un producto con ese código.',
        'uk_producto_codigo' => 'Ya existe un producto con ese código.',
        'UNIDAD_NO_VALIDA' => 'La unidad no es válida o no está activa.',
        'NOMBRE_REQUERIDO' => 'Debe ingresar el nombre del producto.',
        'NOMBRE_MUY_LARGO' => 'El nombre no puede tener más de 500 caracteres.',
        'NOMBRE_DUPLICADO' => 'Ya existe un producto con ese nombre.',
        'TIPO_BLOQUEADO' => 'No se puede cambiar el tipo: el producto ya tiene movimientos o facturas.',
        'TIPO_NO_VALIDO' => 'El tipo de producto no es válido: debe estar activo y ser del último nivel.',
        'TIPO_NO_TRANSACCIONAL' => 'Los productos nuevos solo se crean en categorías de tercer nivel.',
        'MARCA_NO_VALIDA' => 'La marca no es válida o no está activa.',
        'IVA_NO_VALIDO' => 'Indique si el producto graba IVA.',
        'IVA_BLOQUEADO' => 'No se puede cambiar el IVA: el producto ya tiene movimientos o facturas.',
        'INVENTARIO_BLOQUEADO' => 'No se puede cambiar "Maneja inventario": el producto ya tiene movimientos o facturas.',
        'MEDIDA_NO_VALIDA' => 'El peso y las medidas no pueden ser negativos.',
        'COSTO_NEGOCIACION_NO_VALIDO' => 'El costo de negociación debe ser mayor a 0.',
        'PRODUCTO_CON_STOCK' => 'No se puede inactivar: el producto todavía tiene stock.',
        'PRODUCTO_BLOQUEADO' => 'El producto está abierto en edición en Dynamo. Intente de nuevo en unos minutos.',
        'PRODUCTO_NO_EXISTE' => 'El producto no existe.',
        'PAPELERA_PRODUCTO_ACTIVO' => 'No se puede eliminar porque está activo: inactívelo primero.',
        'PAPELERA_CON_STOCK' => 'No se puede eliminar: el producto todavía tiene stock.',
        'PAPELERA_EN_PEDIDOS' => 'No se puede eliminar: el producto está en pedidos pendientes.',
        'PAPELERA_EN_PROFORMAS' => 'No se puede eliminar: el producto está en proformas de pedido pendientes.',
        'PAPELERA_EN_ORDENES_COMPRA' => 'No se puede eliminar: el producto está en órdenes de compra que todavía no llegan a bodega.',
        'PAPELERA_TIPO_EN_PAPELERA' => 'No se puede restaurar porque su tipo de producto está en la papelera: restáurelo primero.',
        'OBSERVACION_FACTURA_NO_VALIDA' => 'Elija qué datos pide la factura (MOTOS o GENERAL).',
        'USUARIO_SIN_DYNAMO' => 'Su usuario del CRM no tiene un usuario en Dynamo: no se puede registrar la bitácora.',
        'CAMPO_LARGO:pro_codbarras' => 'El código de barras no puede tener más de 200 caracteres.',
        'CAMPO_LARGO:pro_observacion' => 'La descripción no puede tener más de 500 caracteres.',
        'MARCA_NO_VALIDA' => 'Desde la lista solo se puede cambiar si el producto es visible en la web o si es regalo.',
        'VALOR_NO_VALIDO' => 'El valor tiene que ser sí o no.',
        'REQUIERE_USUARIO' => 'No se pudo identificar al usuario del CRM.',
    ];

    private const CAMPOS_CREAR = [
        'pro_codigo',
        'pro_nombre',
        'tpr_id',
        'mar_id',
        'uni_id',
        'pro_impuesto',
        'pro_inventario',
        'costo_negociacion',
        'pro_observacion_factura',
        'pro_observacion',
        'obs_id',
        'pro_codbarras',
        'pro_visible_web',
        'pro_es_regalo',
        'pro_permite_descuento',
        'pro_activo',
    ];

    // El código y la unidad no se cambian al editar (igual que en Dynamo); el peso y las medidas tampoco.
    // pro_codbarras, pro_observacion, pro_visible_web, pro_es_regalo y pro_permite_descuento son opcionales: si no
    // vienen, conservan su valor.
    private const CAMPOS_EDITAR = [
        'pro_nombre',
        'tpr_id',
        'mar_id',
        'pro_impuesto',
        'pro_inventario',
        'pro_activo',
        'costo_negociacion',
        'pro_observacion_factura',
        'pro_observacion',
        'obs_id',
        'pro_codbarras',
        'pro_visible_web',
        'pro_es_regalo',
        'pro_permite_descuento',
    ];

    private const REGLAS_COMUNES = [
        'pro_nombre' => 'required|string|max:500',
        'tpr_id' => 'required|integer',
        'mar_id' => 'required|integer',
        'pro_impuesto' => 'required|boolean',
        'pro_inventario' => 'required|boolean',
        'costo_negociacion' => 'nullable|numeric|gt:0',
        // Serie requerida al facturar: pro_observacion_factura + obs_id (MOTOS o GENERAL).
        'pro_observacion_factura' => 'required|boolean',
        'obs_id' => 'nullable|integer',
        'pro_codbarras' => 'nullable|string|max:200',
        // La descripción del producto; vacía = sin descripción.
        'pro_observacion' => 'nullable|string|max:500',
        // Sale en la web (tienda). Opcional: al crear, si no viene, nace visible; al clonar, el del origen.
        'pro_visible_web' => 'sometimes|boolean',
        // Es regalo. Opcional: al crear, si no viene, no es regalo; al clonar, el del origen.
        'pro_es_regalo' => 'sometimes|boolean',
        // Permite descuento. Opcional: al crear, si no viene, lo permite; al clonar, el del origen.
        'pro_permite_descuento' => 'sometimes|boolean',
        // Estado. Al crear y clonar es opcional (si no viene, nace activo); al editar es obligatorio (regla aparte).
        'pro_activo' => 'sometimes|boolean',
    ];

    // Árbol de tipos (niveles 1, 2 y 3) con los productos de cada rama; con búsqueda, solo las ramas que coinciden.
    public function arbolTiposProducto(Request $request)
    {
        try {
            $busqueda = trim((string) $request->query('busqueda', ''));
            $registros = DB::select('SELECT * FROM crm.fn_producto_arbol_tipos(?)', [$busqueda]);

            return response()->json(RespuestaApi::returnResultado('success', 'Árbol de tipos cargado con éxito', ['registros' => $registros]));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar el árbol de tipos', $th->getMessage()));
        }
    }

    // Productos paginados (los de un tipo con tpr_id). Busca cada palabra en código, nombre, marca, tipo o código de barras.
    public function listProductos(Request $request)
    {
        try {
            $pagina = max((int) $request->query('pagina', 1), 1);
            $tamanio = min(max((int) $request->query('tamanio', 10), 1), 100);
            $busqueda = trim((string) $request->query('busqueda', ''));
            $tprId = $request->query('tpr_id');
            $tprId = ($tprId === null || $tprId === '') ? null : (int) $tprId;

            $registros = DB::select('SELECT * FROM crm.fn_producto_listar_paginacion(?, ?, ?, ?)', [$pagina, $tamanio, $busqueda, $tprId]);
            $total = $registros[0]->total_registros ?? 0;

            // Stock global (todas las bodegas) solo de los productos de esta página.
            $ids = array_map(fn ($r) => (int) $r->pro_id, $registros);
            $stock = [];
            if ($ids) {
                foreach (DB::select('SELECT * FROM crm.fn_producto_stock_global_por_productos(?::integer[])', ['{' . implode(',', $ids) . '}']) as $s) {
                    $stock[(int) $s->pro_id] = $s->stock_actual;
                }
            }
            // Stock vendible: el que usa la tienda (ecommerce.v_productos_web: solo las bodegas que venden, sin saldos,
            // servicio técnico, consignación...). null = el producto no puede salir en la tienda (inactivo, sin "En la
            // web", servicio, categoría que no es de tercer nivel...).
            $vendible = [];
            if ($ids) {
                foreach (DB::select('SELECT v.pro_id, v.stock FROM ecommerce.v_productos_web v WHERE v.pro_id = ANY (?::integer[])', ['{' . implode(',', $ids) . '}']) as $s) {
                    $vendible[(int) $s->pro_id] = $s->stock;
                }
            }
            // Contenido de la tienda (como Ecommerce > Contenido de productos): si sale hoy, fotos, ficha, descripción
            // completa, 360° y lo que le falta (ecommerce.fn_contenido_producto_estado_lista).
            $contenido = [];
            if ($ids) {
                foreach (DB::select('SELECT * FROM ecommerce.fn_contenido_producto_estado_lista(?::integer[])', ['{' . implode(',', $ids) . '}']) as $c) {
                    $contenido[(int) $c->pro_id] = $c;
                }
            }
            foreach ($registros as $r) {
                $r->stock_actual = $stock[(int) $r->pro_id] ?? 0;
                $r->stock_vendible = array_key_exists((int) $r->pro_id, $vendible) ? max((float) $vendible[(int) $r->pro_id], 0) : null;
                foreach ((array) ($contenido[(int) $r->pro_id] ?? []) as $campo => $valor) {
                    if ($campo !== 'pro_id') {
                        $r->$campo = $valor;
                    }
                }
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Productos listados con éxito', [
                'registros' => $registros,
                'total' => (int) $total,
                'pagina' => $pagina,
                'tamanio' => $tamanio,
            ]));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron listar los productos', $th->getMessage()));
        }
    }

    // Combos del formulario: tipos (último nivel), marcas, unidades e IVA.
    public function catalogosProducto()
    {
        try {
            $fila = DB::selectOne('SELECT crm.fn_producto_catalogos() AS resultado');

            return response()->json(RespuestaApi::returnResultado('success', 'Catálogos cargados con éxito', json_decode($fila->resultado, true)));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron cargar los catálogos', $th->getMessage()));
        }
    }

    // Ficha para editar + si tiene movimientos (bloquea IVA e inventario en la pantalla) + su stock global (el de la
    // columna Stock de la lista: activo y con stock, el interruptor Estado queda bloqueado).
    public function getProducto($id)
    {
        try {
            $fila = DB::selectOne(
                'SELECT crm.fn_producto_buscar(?) AS producto, crm.fn_producto_tiene_movimientos(?)::int AS tiene_movimientos',
                [(int) $id, (int) $id]
            );

            if (!$fila || !$fila->producto) {
                return response()->json(RespuestaApi::returnResultado('error', 'El producto no existe.', null));
            }

            $stock = DB::selectOne('SELECT s.stock_actual FROM crm.fn_producto_stock_global_por_productos(?::integer[]) s', ['{' . (int) $id . '}']);

            return response()->json(RespuestaApi::returnResultado('success', 'Producto cargado con éxito', [
                'producto' => json_decode($fila->producto, true),
                'tiene_movimientos' => (int) $fila->tiene_movimientos === 1,
                'stock_actual' => (float) ($stock->stock_actual ?? 0),
                // Con ofertas aprobadas de proveedores (dropshipping), el costo de negociación lo pone el que gana.
                'costo_negociacion_bloqueado' => $this->costoNegociacionBloqueado((int) $id),
            ]));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar el producto', $th->getMessage()));
        }
    }

    // Stock actual del producto en cada bodega (modal "Stock por bodega"), de mayor a menor.
    public function stockBodegasProducto($id)
    {
        try {
            $registros = DB::select('SELECT * FROM crm.fn_producto_stock_por_bodega(?)', [(int) $id]);

            return response()->json(RespuestaApi::returnResultado('success', 'Stock cargado con éxito', ['registros' => $registros]));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar el stock del producto', $th->getMessage()));
        }
    }

    public function crearProducto(Request $request)
    {
        $validator = Validator::make($request->all(), self::REGLAS_COMUNES + [
            'pro_codigo' => 'required|string|max:15',
            'uni_id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', 'Datos inválidos: ' . $validator->errors()->first(), $validator->errors()));
        }

        $payload = $request->only(self::CAMPOS_CREAR);

        try {
            $resultado = DB::selectOne('SELECT crm.fn_producto_registrar(?::jsonb) AS pro_id', [json_encode($payload + ['auditoria' => $this->contextoAuditoriaForense($request)])]);

            CategoriasTiendaController::limpiarCache();
            ProductosTiendaController::limpiarCache();

            return response()->json(RespuestaApi::returnResultado('success', 'Producto creado con éxito', ['pro_id' => $resultado->pro_id]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'Error al crear el producto');
        }
    }

    // Crea un producto nuevo a partir de otro: los campos del formulario llegan aquí y el resto se copia del origen.
    public function clonarProducto(Request $request, int $id)
    {
        $validator = Validator::make($request->all(), self::REGLAS_COMUNES + [
            'pro_codigo' => 'required|string|max:15',
            'uni_id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', 'Datos inválidos: ' . $validator->errors()->first(), $validator->errors()));
        }

        $payload = $request->only(self::CAMPOS_CREAR) + ['pro_id_origen' => $id];

        try {
            $resultado = DB::selectOne('SELECT crm.fn_producto_clonar(?::jsonb) AS pro_id', [json_encode($payload + ['auditoria' => $this->contextoAuditoriaForense($request)])]);

            CategoriasTiendaController::limpiarCache();
            ProductosTiendaController::limpiarCache();

            return response()->json(RespuestaApi::returnResultado('success', 'Producto clonado con éxito', ['pro_id' => $resultado->pro_id]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'Error al clonar el producto');
        }
    }

    public function editarProducto(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'pro_activo' => 'required|boolean',
        ] + self::REGLAS_COMUNES);

        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', 'Datos inválidos: ' . $validator->errors()->first(), $validator->errors()));
        }

        $payload = $request->only(self::CAMPOS_EDITAR);
        $payload['pro_id'] = (int) $id;

        // Con ofertas aprobadas de proveedores (dropshipping) el costo de negociación lo pone el que gana: aquí no se
        // cambia (el próximo cambio de ganador lo pisaría). Se guarda con el valor que ya tiene.
        $teniaGanadora = $this->costoNegociacionBloqueado((int) $id);
        if ($teniaGanadora) {
            $actual = DB::selectOne('SELECT costo_negociacion FROM public.producto WHERE pro_id = ?', [(int) $id])->costo_negociacion ?? null;
            $pedido = $request->input('costo_negociacion');
            if ($pedido !== null && $pedido !== '' && ($actual === null || round((float) $pedido, 2) !== round((float) $actual, 2))) {
                return response()->json(RespuestaApi::returnResultado('error',
                    'El costo de negociación lo pone el proveedor (Dropshipping): no se puede cambiar aquí.', null));
            }
            $payload['costo_negociacion'] = $actual;
        }

        try {
            $auditoria = $this->contextoAuditoriaForense($request);
            $resultado = DB::transaction(function () use ($payload, $auditoria, $id) {
                $fila = DB::selectOne('SELECT crm.fn_producto_modificar(?::jsonb) AS pro_id', [json_encode($payload + ['auditoria' => $auditoria])]);
                // Dropshipping: el costo de negociación se recalcula siempre. Un cambio de categoría o del costo nuestro
                // decide si va el del proveedor de menor costo (solo si es menor que el nuestro) o el nuestro.
                DB::selectOne('SELECT inventarios.fn_dropshipping_ganadores_recalcular(ARRAY[?]::integer[], ARRAY[?]::integer[], ?::jsonb)',
                    [(int) $id, (int) $id, json_encode($auditoria)]);

                return $fila;
            });

            // El menú de la tienda (categorías con productos) va en caché.
            CategoriasTiendaController::limpiarCache();
            ProductosTiendaController::limpiarCache();

            return response()->json(RespuestaApi::returnResultado('success', 'Producto modificado con éxito', ['pro_id' => $resultado->pro_id]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'Error al modificar el producto');
        }
    }

    // Auditoría de UN producto: resumen (quién creó / última modificación) + eventos paginados de auditoria.logs_cambios.
    // Marca del producto desde la lista (checks "Web", "Regalo" y "Descuento" de la grilla).
    // Cambia solo esa marca (crm.fn_producto_web_marcar), sin la edición completa del producto.
    // Body: { campo: pro_visible_web | pro_es_regalo | pro_permite_descuento | pro_oferta | pro_destacado |
    //         pro_ofertas_todas, valor: true | false }
    public function marcarProductoWeb(Request $request, int $id)
    {
        $validator = Validator::make($request->all(), [
            // pro_visible_web / pro_es_regalo: checks "Web" y "Regalo" de la lista; pro_oferta / pro_destacado: botones
            // del editor de secciones; pro_ofertas_todas: "Mostrar todas las ofertas" de la pestaña Proveedores.
            'campo' => 'required|in:pro_visible_web,pro_es_regalo,pro_permite_descuento,pro_oferta,pro_destacado,pro_ofertas_todas',
            'valor' => 'required|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', 'Datos inválidos: ' . $validator->errors()->first(), $validator->errors()));
        }

        try {
            DB::selectOne('SELECT crm.fn_producto_web_marcar(?::jsonb) AS pro_id', [json_encode([
                'pro_id' => $id,
                'campo' => $request->input('campo'),
                'valor' => filter_var($request->input('valor'), FILTER_VALIDATE_BOOLEAN),
                'auditoria' => $this->contextoAuditoriaForense($request),
            ])]);

            // El menú de la tienda (categorías con productos) va en caché.
            CategoriasTiendaController::limpiarCache();
            ProductosTiendaController::limpiarCache();

            $datos = ['pro_id' => $id];
            // "Mostrar todas las ofertas" cambia el costo de negociación (prendido: el nuestro; apagado: el del proveedor
            // de menor costo): se devuelve para que la ficha del producto lo muestre y sepa si se puede editar.
            if ($request->input('campo') === 'pro_ofertas_todas') {
                $datos['costo_negociacion'] = DB::selectOne('SELECT costo_negociacion FROM public.producto WHERE pro_id = ?', [$id])->costo_negociacion ?? null;
                $datos['costo_negociacion_bloqueado'] = $this->costoNegociacionBloqueado($id);
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Producto actualizado', $datos));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo cambiar la marca web del producto');
        }
    }

    public function productoAuditoria(Request $request)
    {
        try {
            $proId = (int) $request->query('pro_id', 0);
            $pagina = max((int) $request->query('pagina', 1), 1);
            $tamanio = min(max((int) $request->query('tamanio', 10), 1), 100);
            $busqueda = trim((string) $request->query('busqueda', ''));

            if ($proId <= 0) {
                return response()->json(RespuestaApi::returnResultado('error', 'Producto no válido', null));
            }

            $resumen = DB::selectOne('SELECT * FROM crm.fn_producto_auditoria_resumen(?)', [$proId]);
            $eventos = DB::select('SELECT * FROM crm.fn_producto_auditoria_listar_paginacion(?, ?, ?, ?)', [$proId, $pagina, $tamanio, $busqueda]);
            $total = $eventos[0]->total_registros ?? 0;

            return response()->json(RespuestaApi::returnResultado('success', 'Auditoría cargada con éxito', [
                'resumen' => $resumen,
                'eventos' => $eventos,
                'total' => (int) $total,
                'pagina' => $pagina,
                'tamanio' => $tamanio,
            ]));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar la auditoría del producto', $th->getMessage()));
        }
    }

    // A la papelera: borrado lógico. No se puede vaciar.
    public function eliminarProducto(Request $request, int $id)
    {
        try {
            $resultado = DB::selectOne('SELECT crm.fn_producto_papelera(?::jsonb) AS pro_id', [json_encode(['pro_id' => $id, 'auditoria' => $this->contextoAuditoriaForense($request)])]);

            CategoriasTiendaController::limpiarCache();
            ProductosTiendaController::limpiarCache();

            return response()->json(RespuestaApi::returnResultado('success', 'Producto enviado a la papelera', ['pro_id' => $resultado->pro_id]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'Error al eliminar el producto');
        }
    }

    public function restaurarProducto(Request $request, int $id)
    {
        try {
            $resultado = DB::selectOne('SELECT crm.fn_producto_restaurar(?::jsonb) AS pro_id', [json_encode(['pro_id' => $id, 'auditoria' => $this->contextoAuditoriaForense($request)])]);

            CategoriasTiendaController::limpiarCache();
            ProductosTiendaController::limpiarCache();

            return response()->json(RespuestaApi::returnResultado('success', 'Producto restaurado con éxito', ['pro_id' => $resultado->pro_id]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'Error al restaurar el producto');
        }
    }

    public function papeleraProductos(Request $request)
    {
        try {
            $pagina = max((int) $request->query('pagina', 1), 1);
            $tamanio = min(max((int) $request->query('tamanio', 20), 1), 100);
            $busqueda = trim((string) $request->query('busqueda', ''));

            $registros = DB::select('SELECT * FROM crm.fn_producto_papelera_paginacion(?, ?, ?)', [$pagina, $tamanio, $busqueda]);
            $total = $registros[0]->total_registros ?? 0;

            return response()->json(RespuestaApi::returnResultado('success', 'Papelera cargada con éxito', [
                'registros' => $registros,
                'total' => (int) $total,
                'pagina' => $pagina,
                'tamanio' => $tamanio,
            ]));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar la papelera', $th->getMessage()));
        }
    }

    // errorInfo[2] trae solo el mensaje de PG (getMessage() incluye el SQL con el payload).
    // ¿El costo de negociación lo pone el proveedor que gana? (la base decide: inventarios.fn_producto_costo_negociacion_bloqueado)
    private function costoNegociacionBloqueado(int $proId): bool
    {
        return (bool) DB::selectOne('SELECT inventarios.fn_producto_costo_negociacion_bloqueado(?) AS b', [$proId])->b;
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

    // Contexto del usuario para la auditoría forense y para el usuario de Dynamo de la bitácora.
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
}
