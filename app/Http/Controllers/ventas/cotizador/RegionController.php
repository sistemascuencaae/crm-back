<?php

namespace App\Http\Controllers\ventas\cotizador;

use App\Http\Controllers\Controller;
use App\Http\Resources\RespuestaApi;
use App\Http\Traits\AuditoriaForenseTrait;
use App\Http\Traits\PermisoMenuTrait;
use App\Models\ventas\cotizador\PuntoVenta;
use App\Models\ventas\cotizador\Region;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

// Version 1.0
// Ventas > Margen y aportes: el ojito de Región (lo abren los formularios de Margen y de Aporte). Los almacenes con sus puntos
// de venta activos de una región (public.region, puntoventa y almacen: la región es del punto de venta, así que un almacén
// puede tener puntos en varias regiones). Solo lectura y sin modelo (catálogos del ERP). La consulta vive en
// ventas.fn_region_puntos_venta_listar (PLANES/COTIZADOR/produccion_cmargen.sql). Viene de
// ventas/MargenCotizadorController@listPuntosVentaByRegionId (Fase 2 del plan del cotizador, 11-nov-2026).
// 30-nov-2026 (pedido del usuario): también la pantalla Cotizador > Regiones (menú REGIONES): las regiones de Dynamo con sus
// puntos de venta y los que no tienen región; se crean y se cambian regiones (public.region) y se cambia la región de los puntos de
// venta (solo public.puntoventa.reg_id: no se crean puntos de venta). El negocio vive en ventas.fn_region_*: aquí van el permiso
// del menú (listar pide ejecutar; guardar pide edit y, si es una región nueva, además create; la auditoría pide audit), la forma
// de los datos, el jsonb con los campos de los modelos Region y PuntoVenta y el bloque 'auditoria'.
class RegionController extends Controller
{
    use AuditoriaForenseTrait;
    use PermisoMenuTrait;

    // El menú cuyo permiso se revisa (crm.menu.name) en la pantalla Regiones. El ojito de Margen y Aporte no lo pide.
    private const MENU = 'REGIONES';

    // Los mensajes del Validator en español (la pantalla siempre manda todo: solo otro cliente de la API los ve).
    private const MENSAJES = [
        'required'      => 'Falta el campo :attribute.',
        'required_with' => 'Falta el campo :attribute.',
        'present'       => 'Falta el campo :attribute.',
        'integer'       => 'El campo :attribute tiene que ser un número entero.',
        'boolean'       => 'El campo :attribute tiene que ser verdadero o falso.',
        'string'        => 'El campo :attribute tiene que ser un texto.',
        'max'           => 'El campo :attribute no puede pasar de :max.',
        'array'         => 'El campo :attribute tiene que ser una lista.',
        'min'           => 'El campo :attribute no puede estar vacío.',
    ];

    // Los nombres de los campos en esos mensajes.
    private const ATRIBUTOS = [
        'reg_id'           => 'región',
        'codigo'           => 'código',
        'nombre'           => 'nombre',
        'activo'           => 'activo',
        'cambios'          => 'puntos de venta',
        'cambios.*.pve_id' => 'punto de venta',
        'cambios.*.reg_id' => 'región',
    ];

    public function __construct()
    {
        $this->middleware('auth:api');
    }

    // Version 1.0
    // GET /api/ventas/listPuntosVentaRegion/{reg_id} — la región, cuántos almacenes y puntos de venta tiene, y cada almacén con
    // sus puntos de venta. Antes listPuntosVentaByRegionId.
    public function listPuntosVentaRegion($reg_id)
    {
        try {
            $fila = DB::selectOne('SELECT ventas.fn_region_puntos_venta_listar(?) AS resultado', [(int) $reg_id]);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listó con éxito', json_decode($fila->resultado, true)));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron cargar los puntos de venta de la región', $e->getMessage()));
        }
    }

    // Version 1.0
    // GET /api/ventas/listRegion — 30-nov-2026: las regiones (también las inactivas) con sus puntos de venta activos (almacén,
    // número y nombre; si Dynamo los tiene en edición) y los puntos de venta activos sin región (ventas.fn_region_listar).
    public function listRegion()
    {
        try {
            if (!$this->tienePermiso(self::MENU, 'ejecutar')) {
                return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para ver las regiones.', null));
            }

            $fila = DB::selectOne('SELECT ventas.fn_region_listar() AS datos');

            return response()->json(RespuestaApi::returnResultado('success', 'Se listó con éxito', json_decode($fila->datos, true)));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron cargar las regiones', $e->getMessage()));
        }
    }

    // Version 1.0
    // POST /api/ventas/addRegion — 30-nov-2026: crea una región (código y nombre en mayúsculas, únicos; nace activa si no se dice
    // otra cosa) y la devuelve.
    public function addRegion(Request $request)
    {
        return $this->guardar($request, null);
    }

    // Version 1.0
    // POST /api/ventas/editRegion/{reg_id} — 30-nov-2026: cambia el código, el nombre o el activo de una región (no si Dynamo la
    // tiene en edición) y la devuelve.
    public function editRegion(Request $request, $reg_id)
    {
        return $this->guardar($request, $reg_id);
    }

    // Version 1.0
    // POST /api/ventas/guardarPuntosVentaRegion — 30-nov-2026: el Guardar de la pantalla: cambia de región los puntos de venta de
    // la lista ({cambios: [{pve_id, reg_id}]}; reg_id vacío = sin región), deja la auditoría de cada uno y devuelve las regiones y
    // los sueltos de ahora (ventas.fn_region_puntos_venta_guardar). Pide edit.
    public function guardarPuntosVentaRegion(Request $request)
    {
        try {
            if (!$this->tienePermiso(self::MENU, 'edit')) {
                return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para cambiar los puntos de venta de región.', null));
            }

            $validator = Validator::make($request->all(), [
                'cambios'          => 'required|array|min:1',
                'cambios.*.pve_id' => 'required|integer',
                'cambios.*.reg_id' => 'present|nullable|integer',
            ], self::MENSAJES, self::ATRIBUTOS);

            if ($validator->fails()) {
                return response()->json(RespuestaApi::returnResultado('error', $validator->errors()->first(), $validator->errors()));
            }

            // Cada cambio con los campos del modelo PuntoVenta (y su pve_id).
            $cambios = [];
            foreach ($request->input('cambios') as $cambio) {
                $fila = ['pve_id' => $this->enteroONulo($cambio['pve_id'] ?? null)];
                foreach ((new PuntoVenta())->getFillable() as $columna) {
                    $clave = PuntoVenta::CLAVES_FUNCION[$columna];
                    $fila[$clave] = $this->enteroONulo($cambio[$clave] ?? null);
                }
                $cambios[] = $fila;
            }
            $payload = [
                'cambios' => $cambios,
                'auditoria' => $this->contextoAuditoriaForense($request),
            ];

            $resultado = DB::selectOne('SELECT ventas.fn_region_puntos_venta_guardar(?::jsonb) AS resultado', [json_encode($payload, JSON_UNESCAPED_UNICODE)]);
            $respuesta = json_decode($resultado->resultado, true);

            if ($respuesta['success']) {
                return response()->json(RespuestaApi::returnResultado('success', $respuesta['message'], [
                    'movidos' => $respuesta['movidos'] ?? 0,
                    'datos' => $respuesta['datos'] ?? null,
                ]));
            }

            return response()->json(RespuestaApi::returnResultado('error', $respuesta['message'], null));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron guardar los puntos de venta', $e->getMessage()));
        }
    }

    // Version 1.0
    // GET /api/ventas/regionAuditoria?id&pagina&tamanio&busqueda — 30-nov-2026: la auditoría de UNA región (lo guardado desde el
    // CRM: sus cambios y los puntos de venta que entraron o salieron de ella; resumen + historial paginado), con el permiso audit
    // del menú REGIONES (ventas.fn_region_auditoria_resumen y ventas.fn_region_auditoria_paginacion).
    public function regionAuditoria(Request $request)
    {
        try {
            if (!$this->tienePermiso(self::MENU, 'audit')) {
                return response()->json(RespuestaApi::returnResultado('error', 'Su perfil no tiene permiso para ver la auditoría de las regiones.', null));
            }

            $id = (int) $request->query('id', 0);
            $pagina = max((int) $request->query('pagina', 1), 1);
            $tamanio = max((int) $request->query('tamanio', 10), 1);
            $busqueda = trim((string) $request->query('busqueda', ''));

            if ($id <= 0) {
                return response()->json(RespuestaApi::returnResultado('error', 'Región no válida', null));
            }

            $resumen = DB::selectOne('SELECT * FROM ventas.fn_region_auditoria_resumen(?)', [$id]);
            $eventos = DB::select('SELECT * FROM ventas.fn_region_auditoria_paginacion(?, ?, ?, ?)', [$id, $pagina, $tamanio, $busqueda]);

            return response()->json(RespuestaApi::returnResultado('success', 'Auditoría cargada con éxito', [
                'resumen' => $resumen,
                'eventos' => $eventos,
                'total' => (int) ($eventos[0]->total_registros ?? 0),
                'pagina' => $pagina,
                'tamanio' => $tamanio,
            ]));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar la auditoría de la región', $e->getMessage()));
        }
    }

    // Version 1.0
    // Crear (id null) o cambiar una región: el permiso del menú va antes que revisar los datos; las reglas y sus mensajes son de
    // ventas.fn_region_validaciones (aquí solo la forma). Devuelve {reg_id, region}.
    private function guardar(Request $request, $regId)
    {
        try {
            $sinPermiso = $this->sinPermisoParaGuardar(self::MENU, $regId, 'regiones');
            if ($sinPermiso !== null) {
                return response()->json(RespuestaApi::returnResultado('error', $sinPermiso, null));
            }

            $validator = Validator::make(array_merge($request->all(), ['reg_id' => $regId]), [
                'reg_id' => 'nullable|integer',
                'codigo' => 'present|nullable|string|max:100',
                'nombre' => 'present|nullable|string|max:600',
                'activo' => 'required_with:reg_id|nullable|boolean',
            ], self::MENSAJES, self::ATRIBUTOS);

            if ($validator->fails()) {
                return response()->json(RespuestaApi::returnResultado('error', $validator->errors()->first(), $validator->errors()));
            }

            // Los campos del modelo, cada uno con la clave que espera la función.
            $payload = ['reg_id' => $this->enteroONulo($regId)];
            foreach ((new Region())->getFillable() as $columna) {
                $clave = Region::CLAVES_FUNCION[$columna];
                $valor = $request->input($clave);
                $payload[$clave] = $clave === 'activo' ? $this->booleanoONulo($valor) : $valor;
            }
            $payload['auditoria'] = $this->contextoAuditoriaForense($request);

            $resultado = DB::selectOne('SELECT ventas.fn_region_guardar(?::jsonb) AS resultado', [json_encode($payload, JSON_UNESCAPED_UNICODE)]);
            $respuesta = json_decode($resultado->resultado, true);

            if ($respuesta['success']) {
                return response()->json(RespuestaApi::returnResultado('success', $respuesta['message'], [
                    'reg_id' => $respuesta['reg_id'] ?? null,
                    'region' => $respuesta['region'] ?? null,
                ]));
            }

            return response()->json(RespuestaApi::returnResultado('error', $respuesta['message'], null));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo guardar la región', $e->getMessage()));
        }
    }

    private function enteroONulo($valor): ?int
    {
        return ($valor === null || trim((string) $valor) === '') ? null : (int) $valor;
    }

    // null se queda null (la función pone el valor por defecto: activa).
    private function booleanoONulo($valor): ?bool
    {
        return ($valor === null || $valor === '') ? null : filter_var($valor, FILTER_VALIDATE_BOOLEAN);
    }
}
