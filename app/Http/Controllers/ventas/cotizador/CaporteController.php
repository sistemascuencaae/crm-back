<?php

namespace App\Http\Controllers\ventas\cotizador;

use App\Http\Controllers\Controller;
use App\Http\Resources\RespuestaApi;
use App\Http\Traits\AuditoriaForenseTrait;
use App\Http\Traits\CabeceraVariasRegionesTrait;
use App\Models\ventas\cotizador\Caporte;
use App\Models\ventas\cotizador\Daporte;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

// Version 1.0
// Ventas > Margen y aportes, pestaña Aportes (V01): las cabeceras ventas.caporte, sus detalles ventas.daporte y sus productos
// ventas.caporte_productos, todo con un solo Guardar (agregar o editar). El aporte es un valor en dólares y la cabecera no tiene
// rango de negociación (el rango va en cada detalle). Sin eliminar: cabeceras y detalles se desactivan.
// El negocio vive en ventas.fn_caporte_*, ventas.fn_daporte_* y ventas.fn_caporte_productos_* (PLANES/COTIZADOR/
// produccion_caporte.sql): este controller valida la forma, arma el jsonb con los campos de los modelos (Caporte y Daporte),
// la lista de productos y el bloque 'auditoria', y devuelve tal cual el {success, message} de la función. Viene de
// ventas/AporteCotizadorController (Fase 3 del plan del cotizador, 11-nov-2026), con los mismos mensajes y las mismas funciones
// SQL (las que confundían, con su nombre nuevo). Es el clon de CmargenController.
class CaporteController extends Controller
{
    use AuditoriaForenseTrait;
    // 1-dic: crear en varias regiones de una vez.
    use CabeceraVariasRegionesTrait;

    public function __construct()
    {
        $this->middleware('auth:api');
    }

    // Version 1.0
    // GET /api/ventas/listCaporte — todas las cabeceras (activas e inactivas), con el concepto, la región y cuántos detalles
    // activos y productos tienen. Son pocas: sin paginar. Antes listAporteCotizador.
    public function listCaporte()
    {
        try {
            $registros = DB::select('SELECT * FROM ventas.fn_caporte_listar()');

            // PDO entrega los numeric como texto: al JSON van como números.
            foreach ($registros as $r) {
                $r->valor_aporte = (float) $r->valor_aporte;
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Se listó con éxito', $registros));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron listar los aportes', $e->getMessage()));
        }
    }

    // Version 1.0
    // GET /api/ventas/listCombosCaporte — los combos del formulario en una sola llamada: los conceptos de tipo APORTE (con
    // sus topes) y las regiones activas. Antes combosAporteCotizador.
    public function listCombosCaporte()
    {
        try {
            $fila = DB::selectOne('SELECT ventas.fn_caporte_combos_listar() AS resultado');

            return response()->json(RespuestaApi::returnResultado('success', 'Se listó con éxito', json_decode($fila->resultado, true)));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron cargar los conceptos y regiones', $e->getMessage()));
        }
    }

    // Version 1.0
    // GET /api/ventas/getCaporte/{id} — una cabecera con sus detalles, para precargar el formulario de editar. Antes
    // getAporteCotizador.
    public function getCaporte($id)
    {
        try {
            $fila = DB::selectOne('SELECT ventas.fn_caporte_buscar(?) AS resultado', [(int) $id]);

            if (!$fila || !$fila->resultado) {
                return response()->json(RespuestaApi::returnResultado('error', 'El aporte no existe.', null));
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Se obtuvo con éxito', json_decode($fila->resultado, true)));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo obtener el aporte', $e->getMessage()));
        }
    }

    // Version 1.0
    // POST /api/ventas/addCaporte — crea una cabecera con sus detalles y, si vienen, sus productos. Devuelve su id. Antes
    // addAporteCotizador.
    public function addCaporte(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), $this->reglasRequest());

            if ($validator->fails()) {
                return response()->json(RespuestaApi::returnResultado('error', $validator->errors()->first(), $validator->errors()));
            }

            $payload = $this->payloadCaporte($request);
            $payload['auditoria'] = $this->contextoAuditoriaForense($request);

            // 1-dic (pedido del usuario): con varias regiones, una cabecera por región (todo o nada).
            $regIds = $this->regionesElegidas($request);
            if (count($regIds) > 1) {
                [$estado, $mensaje, $datos] = $this->crearEnVariasRegiones('fn_caporte_crear', $payload, $regIds, 'aporte', 'aportes');

                return response()->json(RespuestaApi::returnResultado($estado, $mensaje, $datos));
            }
            if (count($regIds) === 1) {
                $payload['reg_id'] = $regIds[0];
            }

            $resultado = DB::selectOne('SELECT ventas.fn_caporte_crear(?::jsonb) AS resultado', [json_encode($payload, JSON_UNESCAPED_UNICODE)]);
            $respuesta = json_decode($resultado->resultado, true);

            if ($respuesta['success']) {
                return response()->json(RespuestaApi::returnResultado('success', $respuesta['message'], [
                    'id' => $respuesta['id'] ?? null,
                ]));
            }

            return response()->json(RespuestaApi::returnResultado('error', $respuesta['message'], null));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo crear el aporte', $e->getMessage()));
        }
    }

    // Version 1.0
    // POST /api/ventas/editCaporte/{id} — modifica una cabecera con sus detalles y, si vienen, sus productos. Devuelve su id.
    // Antes editAporteCotizador.
    public function editCaporte(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), $this->reglasRequest());

            if ($validator->fails()) {
                return response()->json(RespuestaApi::returnResultado('error', $validator->errors()->first(), $validator->errors()));
            }

            $payload = $this->payloadCaporte($request);
            $payload['id'] = (int) $id;
            $payload['auditoria'] = $this->contextoAuditoriaForense($request);

            $resultado = DB::selectOne('SELECT ventas.fn_caporte_modificar(?::jsonb) AS resultado', [json_encode($payload, JSON_UNESCAPED_UNICODE)]);
            $respuesta = json_decode($resultado->resultado, true);

            if ($respuesta['success']) {
                return response()->json(RespuestaApi::returnResultado('success', $respuesta['message'], [
                    'id' => $respuesta['id'] ?? null,
                ]));
            }

            return response()->json(RespuestaApi::returnResultado('error', $respuesta['message'], null));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo actualizar el aporte', $e->getMessage()));
        }
    }

    // Version 1.0
    // GET /api/ventas/listProductosCaporte?caporte_id&reg_id&cotizador_parametros_id — la tabla de productos del formulario:
    // los activos y los inactivos ya asignados, con asignado (en esta cabecera) y conflicto (otra cabecera de esa región y
    // concepto). El que falte va NULL (al crear no hay cabecera). Antes catalogoProductosAporteCotizador.
    public function listProductosCaporte(Request $request)
    {
        try {
            $validator = Validator::make($request->query(), [
                'caporte_id' => 'nullable|integer',
                'reg_id' => 'nullable|integer',
                // 1-dic: al crear en varias regiones, "1,2,3".
                'reg_ids' => 'nullable|string',
                'cotizador_parametros_id' => 'nullable|integer',
            ]);

            if ($validator->fails()) {
                return response()->json(RespuestaApi::returnResultado('error', $validator->errors()->first(), $validator->errors()));
            }

            // 1-dic: con varias regiones, el catálogo de cada una junto (el conflicto dice de qué región es).
            $regIds = $this->regionesElegidas($request, true);
            if (count($regIds) > 1) {
                $registros = $this->catalogoVariasRegiones('fn_caporte_productos_catalogo_productos',
                    $this->enteroONulo($request->query('caporte_id')), $regIds, $this->enteroONulo($request->query('cotizador_parametros_id')));

                return response()->json(RespuestaApi::returnResultado('success', 'Se listó con éxito', $registros));
            }

            $registros = DB::select('SELECT * FROM ventas.fn_caporte_productos_catalogo_productos(?::integer, ?::integer, ?::integer)', [
                $this->enteroONulo($request->query('caporte_id')),
                $this->enteroONulo($request->query('reg_id')),
                $this->enteroONulo($request->query('cotizador_parametros_id')),
            ]);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listó con éxito', $registros));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar el catálogo de productos', $e->getMessage()));
        }
    }

    // Version 1.0
    // GET /api/ventas/listProductosBloqueadosCaporte?caporte_id&reg_ids=1,2&cotizador_parametros_id — 1-dic-2026 (pedido del
    // usuario): solo los productos que ya están en otro aporte de esas regiones y ese concepto ({pro_id, conflicto}). El
    // formulario carga el catálogo una vez y al cambiar región o concepto pide solo esto. Sin regiones o sin concepto: [].
    public function listProductosBloqueadosCaporte(Request $request)
    {
        try {
            $validator = Validator::make($request->query(), [
                'caporte_id' => 'nullable|integer',
                'reg_ids' => 'nullable|string',
                'cotizador_parametros_id' => 'nullable|integer',
            ]);

            if ($validator->fails()) {
                return response()->json(RespuestaApi::returnResultado('error', $validator->errors()->first(), $validator->errors()));
            }

            $regIds = $this->regionesElegidas($request, true);
            $concepto = $this->enteroONulo($request->query('cotizador_parametros_id'));
            if (!$regIds || $concepto === null) {
                return response()->json(RespuestaApi::returnResultado('success', 'Se listó con éxito', []));
            }

            $registros = DB::select('SELECT * FROM ventas.fn_caporte_productos_bloqueados(?::integer, ?::integer[], ?::integer)', [
                $this->enteroONulo($request->query('caporte_id')),
                '{' . implode(',', $regIds) . '}',
                $concepto,
            ]);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listó con éxito', $registros));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron revisar los productos de otros aportes', $e->getMessage()));
        }
    }

    // Version 1.0
    // GET /api/ventas/listCaportesProducto?pro_id&caporte_id — 7-dic-2026 (pedido del usuario): para el ojito del producto, en qué
    // otros aportes está (de cualquier región y concepto), con su región y su concepto. Al crear, caporte_id va vacío.
    public function listCaportesProducto(Request $request)
    {
        try {
            $validator = Validator::make($request->query(), [
                'pro_id' => 'required|integer',
                'caporte_id' => 'nullable|integer',
            ]);

            if ($validator->fails()) {
                return response()->json(RespuestaApi::returnResultado('error', $validator->errors()->first(), $validator->errors()));
            }

            $registros = DB::select('SELECT * FROM ventas.fn_caporte_productos_listar_por_producto(?::integer, ?::integer)', [
                $this->enteroONulo($request->query('pro_id')),
                $this->enteroONulo($request->query('caporte_id')),
            ]);

            return response()->json(RespuestaApi::returnResultado('success', 'Aportes del producto', $registros));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron listar los aportes del producto', $e->getMessage()));
        }
    }

    // Version 1.0
    // GET /api/ventas/caporteAuditoria?id&pagina&tamanio&busqueda — resumen + historial paginado de UNA cabecera: sus
    // guardados (con los detalles) y la asignación y el retiro de sus productos (auditoria.logs_cambios). Antes
    // aporteCotizadorAuditoria.
    public function caporteAuditoria(Request $request)
    {
        try {
            $id = (int) $request->query('id', 0);
            $pagina = max((int) $request->query('pagina', 1), 1);
            $tamanio = max((int) $request->query('tamanio', 10), 1);
            $busqueda = trim((string) $request->query('busqueda', ''));

            if ($id <= 0) {
                return response()->json(RespuestaApi::returnResultado('error', 'Aporte no válido', null));
            }

            $resumen = DB::selectOne('SELECT * FROM ventas.fn_caporte_auditoria_resumen(?)', [$id]);
            $eventos = DB::select('SELECT * FROM ventas.fn_caporte_auditoria_paginacion(?, ?, ?, ?)', [$id, $pagina, $tamanio, $busqueda]);

            return response()->json(RespuestaApi::returnResultado('success', 'Auditoría cargada con éxito', [
                'resumen' => $resumen,
                'eventos' => $eventos,
                'total' => (int) ($eventos[0]->total_registros ?? 0),
                'pagina' => $pagina,
                'tamanio' => $tamanio,
            ]));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar la auditoría del aporte', $e->getMessage()));
        }
    }

    // Solo los tipos. Lo obligatorio y el negocio (con mensajes en español) lo valida ventas.fn_caporte_validaciones. La
    // cabecera no lleva rango de negociación; el detalle sí.
    private function reglasRequest(): array
    {
        return [
            'cotizador_parametros_id' => 'nullable|integer',
            'reg_id' => 'nullable|integer',
            // 1-dic: al crear, varias regiones = una cabecera por región.
            'reg_ids' => 'nullable|array',
            'reg_ids.*' => 'integer',
            'nombre' => 'nullable|string|max:255',
            'valor_aporte' => 'nullable|numeric',
            'activo' => 'nullable|boolean',
            'detalles' => 'nullable|array',
            'detalles.*' => 'array',
            'detalles.*.id' => 'nullable|integer',
            'detalles.*.orden' => 'nullable|integer',
            'detalles.*.fecha_inicio' => 'nullable|string',
            'detalles.*.fecha_fin' => 'nullable|string',
            'detalles.*.lunes' => 'nullable|boolean',
            'detalles.*.martes' => 'nullable|boolean',
            'detalles.*.miercoles' => 'nullable|boolean',
            'detalles.*.jueves' => 'nullable|boolean',
            'detalles.*.viernes' => 'nullable|boolean',
            'detalles.*.sabado' => 'nullable|boolean',
            'detalles.*.domingo' => 'nullable|boolean',
            'detalles.*.minimo_negociacion' => 'nullable|numeric',
            'detalles.*.maximo_negociacion' => 'nullable|numeric',
            'detalles.*.valor_aporte' => 'nullable|numeric',
            'detalles.*.activo' => 'nullable|boolean',
            // 7-dic-2026 (pedido del usuario): el tipo, la cantidad y dónde aplica cada detalle (pro_id y alm_id).
            'detalles.*.tipo_aporte' => 'nullable|string|max:20',
            'detalles.*.cantidad_disponible' => 'nullable|integer',
            'detalles.*.productos' => 'nullable|array',
            'detalles.*.productos.*' => 'integer',
            'detalles.*.almacenes' => 'nullable|array',
            'detalles.*.almacenes.*' => 'integer',
            'productos' => 'nullable|array',
            'productos.*' => 'integer',
        ];
    }

    // La cabecera con los campos del modelo Caporte, sus detalles y, si viene, la lista final de productos.
    private function payloadCaporte(Request $request): array
    {
        $campos = (new Caporte())->getFillable();
        $payload = array_combine($campos, array_map(fn ($campo) => $request->input($campo), $campos));
        $payload['activo'] = $this->booleanoONulo($payload['activo']);
        $payload['detalles'] = $this->payloadDetalles($request);

        // Lista final de productos: sin la clave (o null) no se tocan; [] los quita todos.
        if (is_array($request->input('productos'))) {
            $payload['productos'] = array_map('intval', array_values($request->input('productos')));
        }

        return $payload;
    }

    // Cada detalle con los campos del modelo Daporte. Sin id = nuevo; con id = existente (la función verifica que sea de
    // esta cabecera). Los que no vienen no se tocan; el día que no viene cuenta como no marcado.
    private function payloadDetalles(Request $request): array
    {
        $campos = (new Daporte())->getFillable();

        return array_map(function ($d) use ($campos) {
            $detalle = ['id' => isset($d['id']) && $d['id'] !== '' ? (int) $d['id'] : null];
            foreach ($campos as $campo) {
                $detalle[$campo] = $d[$campo] ?? null;
            }
            $detalle['activo'] = $this->booleanoONulo($detalle['activo']);
            foreach (Daporte::DIAS as $dia) {
                $detalle[$dia] = filter_var($d[$dia] ?? false, FILTER_VALIDATE_BOOLEAN);
            }
            // 7-dic-2026: listas finales de productos y almacenes del detalle; sin la clave no se tocan, [] = todos.
            foreach (['productos', 'almacenes'] as $lista) {
                if (isset($d[$lista]) && is_array($d[$lista])) {
                    $detalle[$lista] = array_map('intval', array_values($d[$lista]));
                }
            }

            return $detalle;
        }, array_values((array) $request->input('detalles', [])));
    }

    // null se queda null (la función pone el valor por defecto o conserva el actual).
    private function booleanoONulo($valor): ?bool
    {
        return ($valor === null || $valor === '') ? null : filter_var($valor, FILTER_VALIDATE_BOOLEAN);
    }

    // Entero del query string; null si falta o viene vacío (lo demás ya lo frenó el Validator).
    private function enteroONulo($valor): ?int
    {
        return ($valor === null || trim((string) $valor) === '') ? null : (int) $valor;
    }
}
