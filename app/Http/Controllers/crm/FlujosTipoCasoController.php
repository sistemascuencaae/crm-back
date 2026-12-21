<?php

namespace App\Http\Controllers\crm;

use App\Events\TableroOrdenCasosEvent;
use App\Http\Controllers\Controller;
use App\Http\Resources\crm\Funciones;
use App\Http\Resources\RespuestaApi;
use App\Http\Traits\AuditoriaForenseTrait;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Version 1.0
// CRM > Flujos por tipo de caso (menú FLUJOS-TIPO-CASO): el dibujo del flujo de un tipo de caso y su editor.
// El negocio vive en crm.fn_* (PLANES/FLUJOS-TIPO-CASO/produccion_flujos_tipo_caso.sql): aquí se revisa la bandera del menú,
// se arma el jsonb con los campos de cada acción y el bloque 'auditoria', y se traduce el código que levanta la función.
// Viene de EstadosFormulasController (12-dic-2026, deja de ser demo): las mismas URLs, funciones SQL, reglas y mensajes.
class FlujosTipoCasoController extends Controller
{
    use AuditoriaForenseTrait;

    // 07-nov: textos de los códigos que levantan las funciones del editor del flujo (RAISE EXCEPTION 'CODIGO').
    private const MENSAJES_ERROR = [
        'REQUIERE_NOMBRE' => 'Escribe el nombre.',
        'NOMBRE_TIPO_MUY_LARGO' => 'El nombre del tipo de caso no puede pasar de 250 caracteres.',
        'NOMBRE_DUPLICADO' => 'Ya existe un tipo de caso con ese nombre (puede estar inactivo). Elige otro.',
        'TIPO_CASO_NO_EXISTE' => 'El tipo de caso no existe.',
        'TABLERO_NO_ES_DEL_TIPO' => 'El tablero no es de este tipo de caso.',
        'NOMBRE_FASE_MUY_LARGO' => 'El nombre de la fase no puede pasar de 500 caracteres.',
        'DESCRIPCION_MUY_LARGA' => 'La descripción no puede pasar de 200 caracteres.',
        'REQUIERE_COLOR' => 'Elige el color de la fase.',
        'COLOR_INVALIDO' => 'El color elegido no es de la paleta de las fases.',
        'FASE_DUPLICADA' => 'Ya existe una fase con ese nombre en el tablero (puede estar inactiva).',
        'FASES_NO_COINCIDEN' => 'Las fases del tablero cambiaron mientras ordenabas. Vuelve a abrir Ordenar fases.',
        'FASE_REPETIDA' => 'Una fase viene dos veces en el orden.',
        // 07-nov (etapa 2): configuración del tablero, tableros del tipo, copiar fórmulas y permisos del perfil.
        'SIN_PERMISO' => 'No tienes permiso para esta acción.',
        'FASE_NO_EXISTE' => 'La fase no existe o está inactiva.',
        'REQUIERE_DESCRIPCION' => 'Escribe la descripción.',
        'CONDICIONES_INVALIDAS' => 'Las condiciones de movimientos solo pueden ser otras fases del mismo tablero.',
        'ESTADO_NO_EXISTE' => 'El estado no existe.',
        // 12-dic: las funciones de estados ya no lo levantan (el Inicial se protege por su marca); queda por el SQL anterior.
        'ESTADO_PREDETERMINADO' => 'PENDIENTE y TERMINADO son los estados de siempre del tablero: no se editan ni se eliminan.',
        'NOMBRE_ESTADO_MUY_LARGO' => 'El nombre del estado no puede pasar de 250 caracteres.',
        'ESTADO_DUPLICADO' => 'Ya existe un estado con ese nombre en el tablero.',
        'ESTADO_EN_USO' => 'El estado está en uso y no se puede desactivar ni eliminar:',
        // 12-dic: las marcas de los estados (Inicio y fin, y Resultado).
        'TIPO_ESTADO_NO_EXISTE' => 'La marca de inicio y fin elegida no existe.',
        'RESULTADO_ESTADO_NO_EXISTE' => 'El resultado elegido no existe.',
        'ESTADO_INICIAL_INACTIVO' => 'El estado Inicial no se puede desactivar.',
        'REQUIERE_ESTADO_INICIAL' => 'El tablero necesita un estado Inicial: para cambiarlo, marca otro estado como Inicial.',
        'REQUIERE_ESTADO_FINAL' => 'El tablero necesita al menos un estado Final activo.',
        'ESTADO_FINAL_CON_CASOS' => 'Al quitarle la marca Final, se reabren los casos que están en este estado. Casos:',
        'ESTADO_INICIAL' => 'El estado Inicial no se puede eliminar.',
        'RESPUESTA_NO_EXISTE' => 'La respuesta no existe.',
        'NOMBRE_RESPUESTA_MUY_LARGO' => 'El nombre de la respuesta no puede pasar de 250 caracteres.',
        'REQUIERE_FASE' => 'Elige la fase.',
        'FASE_NO_ES_DEL_TABLERO' => 'La fase no es de este tablero.',
        'RESPUESTA_DUPLICADA' => 'Ya existe una respuesta con ese nombre en esa fase.',
        'RESPUESTA_EN_USO' => 'La respuesta está en uso:',
        'TABLERO_NO_EXISTE' => 'El tablero no existe.',
        'TABLERO_INACTIVO' => 'El tablero está inactivo.',
        'TABLERO_YA_ES_DEL_TIPO' => 'El tablero ya es de este tipo de caso.',
        'TABLERO_EN_USO' => 'El tipo de caso todavía usa este tablero:',
        'FASE_ORIGEN_NO_EXISTE' => 'La fase de donde se copian las fórmulas no existe.',
        // 11-dic: el orden de los casos (Ordenar fases) y el switch del tipo de caso, desde el editor.
        'ORDEN_CASOS_INVALIDO' => 'El orden de los casos debe ser ASC o DESC.',
        'CREAR_CASO_INVALIDO' => 'El valor de «Crear el caso al consultar el cliente» debe ser sí o no.',
    ];

    // El menú cuyo permiso se revisa (crm.menu.name): de él salen las banderas Nuevo (create), Modificar (edit) y Eliminar (delete).
    private const MENU = 'FLUJOS-TIPO-CASO';

    public function __construct()
    {
        $this->middleware('auth:api');
    }

    // ================= Dibujo y datos del flujo =================

    // Version 1.0 (27-oct): flujo de un tipo de caso para CRM > Flujos por tipo de caso.
    // 27-oct (rediseño): todo el diagrama en un JSON (crm.fn_tipo_caso_flujo): tipo_caso, tableros, fases (con la de
    // creación y su estado inicial), formulas y requerimientos.
    public function listEstadosFormulasFlujoByTipoCasoId($tipo_caso_id)
    {
        $log = new Funciones();
        try {
            $fila = DB::selectOne('SELECT crm.fn_tipo_caso_flujo(?) AS flujo', [(int) $tipo_caso_id]);
            $flujo = $fila && $fila->flujo ? json_decode($fila->flujo) : null;

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $flujo));
        } catch (Exception $e) {
            $log->logError(FlujosTipoCasoController::class, 'Error al listar el flujo del tipo de caso con el ID: ' . $tipo_caso_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error al listar el flujo del tipo de caso', $e->getMessage()));
        }
    }

    // Version 1.0 (28-oct): editor del flujo (CRM > Flujos por tipo de caso). Los combos de una fórmula: por tablero del tipo, sus
    // fases, estados y respuestas activas (crm.fn_tipo_caso_flujo_catalogos).
    public function listFlujoCatalogosByTipoCasoId($tipo_caso_id)
    {
        $log = new Funciones();
        try {
            $fila = DB::selectOne('SELECT crm.fn_tipo_caso_flujo_catalogos(?) AS catalogos', [(int) $tipo_caso_id]);
            $catalogos = $fila && $fila->catalogos ? json_decode($fila->catalogos) : null;

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $catalogos));
        } catch (Exception $e) {
            $log->logError(FlujosTipoCasoController::class, 'Error al listar los catálogos del flujo del tipo de caso con el ID: ' . $tipo_caso_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error al listar los catálogos del flujo', $e->getMessage()));
        }
    }

    // Version 1.0 (07-nov, etapa 2): fases (con condiciones de movimientos), estados y respuestas de un tablero, con en
    // qué se usa cada uno (crm.fn_tablero_configuracion_flujo_listar). data = {tablero, tipos, fases, estados, respuestas}.
    public function listConfiguracionTableroFlujo($tab_id)
    {
        $log = new Funciones();
        try {
            $fila = DB::selectOne('SELECT crm.fn_tablero_configuracion_flujo_listar(?::integer) AS datos', [(int) $tab_id]);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $fila && $fila->datos ? json_decode($fila->datos) : null));
        } catch (Exception $e) {
            $log->logError(FlujosTipoCasoController::class, 'Error al listar la configuración del tablero con el ID: ' . $tab_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo leer la configuración del tablero.', $e->getMessage()));
        }
    }

    // Version 1.0 (07-nov): los tipos de caso que usan un tablero (crm.fn_tablero_tipos_caso_listar): a quiénes les cambia el
    // kanban al crear u ordenar sus fases desde el editor del flujo. data = [{id, nombre, estado}].
    // 07-nov: se llamaba listTiposCasoByTableroId, como la ruta de TableroController que tapaba: renombrado.
    public function listTiposCasoUsanTablero($tab_id)
    {
        $log = new Funciones();
        try {
            $fila = DB::selectOne('SELECT crm.fn_tablero_tipos_caso_listar(?::integer) AS tipos', [(int) $tab_id]);
            $tipos = $fila && $fila->tipos ? json_decode($fila->tipos) : [];

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $tipos));
        } catch (Exception $e) {
            $log->logError(FlujosTipoCasoController::class, 'Error al listar los tipos de caso del tablero con el ID: ' . $tab_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron leer los tipos de caso del tablero.', $e->getMessage()));
        }
    }

    // ================= Guardar, revisar y copiar fórmulas =================

    // Version 1.0 (28-oct): botón Guardar del editor del flujo: todos los cambios juntos. Las reglas y los mensajes están en
    // crm.fn_tipo_caso_flujo_guardar. data = {estado: success | confirmar | error, errores, avisos, version, recargar}.
    // "confirmar" llega con status success: no se guardó nada y la pantalla pregunta antes de mandar confirmar = true.
    public function guardarFlujoTipoCaso(Request $request, $tipo_caso_id)
    {
        $log = new Funciones();
        try {
            $cambios = $request->input('cambios');
            // 07-nov: quién hace el cambio (IP, navegador y request_id) para la auditoría de los requerimientos.
            if (is_array($cambios)) {
                $cambios['auditoria'] = $this->contextoAuditoriaForense($request);
            }
            $fila = DB::selectOne(
                'SELECT crm.fn_tipo_caso_flujo_guardar(?, ?, ?::json, ?::boolean, ?) AS resultado',
                [
                    (int) $tipo_caso_id,
                    (string) $request->input('version', ''),
                    json_encode(is_array($cambios) ? $cambios : new \stdClass(), JSON_UNESCAPED_UNICODE),
                    $request->boolean('confirmar') ? 'true' : 'false',
                    auth('api')->user()->id ?? null,
                ]
            );
            $resultado = $fila && $fila->resultado ? json_decode($fila->resultado) : null;
            $estado = $resultado->status ?? 'error';
            $mensaje = $resultado->mensaje ?? 'No se pudo guardar el flujo.';
            $data = [
                'estado' => $estado,
                'errores' => $resultado->errores ?? [],
                'avisos' => $resultado->avisos ?? [],
                'version' => $resultado->version ?? null,
                'recargar' => $resultado->recargar ?? false,
                // 07-nov: SIN_PERMISO cuando el perfil no tiene Nuevo, Modificar o Eliminar para lo que trae el Guardar.
                'codigo' => $resultado->codigo ?? null,
            ];

            if ($estado === 'error') {
                $log->logError(FlujosTipoCasoController::class, 'No se guardó el flujo del tipo de caso con el ID: ' . $tipo_caso_id . ': ' . $mensaje);

                return response()->json(RespuestaApi::returnResultado('error', $mensaje, $data));
            }

            if ($estado === 'success') {
                $log->logInfo(FlujosTipoCasoController::class, 'Se guardó el flujo del tipo de caso con el ID: ' . $tipo_caso_id . ': ' . $mensaje);
            }

            return response()->json(RespuestaApi::returnResultado('success', $mensaje, $data));
        } catch (Exception $e) {
            $log->logError(FlujosTipoCasoController::class, 'Error al guardar el flujo del tipo de caso con el ID: ' . $tipo_caso_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo guardar el flujo.', $e->getMessage()));
        }
    }

    // Version 1.0 (07-nov, etapa 3): revisar TODO el flujo con los cambios sin guardar (crm.fn_tipo_caso_flujo_revisar).
    // body {cambios} (la forma del Guardar). data = {avisos: [{tipo, nivel, mensaje, fase_id, est_id, formula_ids, req_id, nuevo}]}.
    public function revisarFlujoTipoCaso(Request $request, $tipo_caso_id)
    {
        $log = new Funciones();
        try {
            $cambios = $request->input('cambios');
            $fila = DB::selectOne('SELECT crm.fn_tipo_caso_flujo_revisar(?::integer, ?::json) AS resultado', [
                (int) $tipo_caso_id,
                json_encode(is_array($cambios) ? $cambios : new \stdClass(), JSON_UNESCAPED_UNICODE),
            ]);
            $resultado = $fila && $fila->resultado ? json_decode($fila->resultado) : null;
            if (($resultado->status ?? 'error') !== 'success') {
                return response()->json(RespuestaApi::returnResultado('error', $resultado->mensaje ?? 'No se pudo revisar el flujo.', null));
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Se revisó el flujo.', ['avisos' => $resultado->avisos ?? []]));
        } catch (Exception $e) {
            $log->logError(FlujosTipoCasoController::class, 'Error al revisar el flujo del tipo de caso con el ID: ' . $tipo_caso_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo revisar el flujo.', $e->getMessage()));
        }
    }

    // Version 1.0 (07-nov, etapa 2): cómo quedarían en una fase de este tipo las fórmulas de otra fase o tipo
    // (crm.fn_estados_formulas_copiar_preparar). Solo lee; copiar es Nuevo (create).
    public function prepararCopiaFormulasFlujo(Request $request, $tipo_caso_id)
    {
        return $this->accionEditor($request, $tipo_caso_id, 'create', 'fn_estados_formulas_copiar_preparar',
            ['fase_id', 'tipo_origen_id', 'fase_origen_id', 'existentes'], 'Se listo con éxito', 'No se pudieron leer las fórmulas para copiar.');
    }

    // ================= Tipo de caso =================

    // 28-oct: clona el tipo de caso con todo su flujo (crm.fn_tipo_caso_clonar): sale activo y con el nombre + "_clon".
    // data = {id, nombre} del tipo nuevo.
    // Version 2.0 (07-nov): con el nombre que elige el usuario (body: nombre); sin nombre, como antes. Los errores del
    // nombre llegan como código (MENSAJES_ERROR).
    public function clonarTipoCaso(Request $request, $tipo_caso_id)
    {
        // 07-nov: clonar es Nuevo (create) del menú del editor.
        if ($sinPermiso = $this->sinPermiso('create')) {
            return $sinPermiso;
        }
        $log = new Funciones();
        try {
            // DESACTIVADO 07-nov: $fila = DB::selectOne('SELECT crm.fn_tipo_caso_clonar(?) AS resultado', [(int) $tipo_caso_id]);
            $nombre = $request->has('nombre') ? (string) $request->input('nombre', '') : null;
            $fila = DB::selectOne('SELECT crm.fn_tipo_caso_clonar(?::integer, ?::text) AS resultado', [(int) $tipo_caso_id, $nombre]);
            $resultado = $fila && $fila->resultado ? json_decode($fila->resultado) : null;

            if (($resultado->status ?? 'error') !== 'success') {
                $mensaje = $resultado->mensaje ?? 'No se pudo clonar el tipo de caso.';
                $log->logError(FlujosTipoCasoController::class, 'No se clonó el tipo de caso con el ID: ' . $tipo_caso_id . ': ' . $mensaje);

                return response()->json(RespuestaApi::returnResultado('error', $mensaje, null));
            }

            $log->logInfo(FlujosTipoCasoController::class, 'Se clonó el tipo de caso con el ID: ' . $tipo_caso_id . ' en el ID: ' . $resultado->id);

            return response()->json(RespuestaApi::returnResultado('success', $resultado->mensaje, ['id' => $resultado->id, 'nombre' => $resultado->nombre]));
        } catch (QueryException $e) {
            return $this->respuestaError($e, 'No se pudo clonar el tipo de caso.', 'Error al clonar el tipo de caso con el ID: ' . $tipo_caso_id);
        } catch (Exception $e) {
            $log->logError(FlujosTipoCasoController::class, 'Error al clonar el tipo de caso con el ID: ' . $tipo_caso_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo clonar el tipo de caso.', $e->getMessage()));
        }
    }

    // Version 1.0 (07-nov): el nombre que propone Clonar (crm.fn_tipo_caso_sugerir_nombre_clon): <nombre>_clon, _clon2...
    // data = {nombre}.
    public function sugerirNombreClonTipoCaso($tipo_caso_id)
    {
        $log = new Funciones();
        try {
            $fila = DB::selectOne('SELECT crm.fn_tipo_caso_sugerir_nombre_clon(?::integer) AS nombre', [(int) $tipo_caso_id]);
            if (!$fila || $fila->nombre === null) {
                return response()->json(RespuestaApi::returnResultado('error', self::MENSAJES_ERROR['TIPO_CASO_NO_EXISTE'], null));
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', ['nombre' => $fila->nombre]));
        } catch (Exception $e) {
            $log->logError(FlujosTipoCasoController::class, 'Error al sugerir el nombre del clon del tipo de caso con el ID: ' . $tipo_caso_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo proponer el nombre del clon.', $e->getMessage()));
        }
    }

    // Version 1.0 (11-dic): el switch «Crear el caso al consultar el cliente» del tipo de caso, desde el editor del flujo
    // (crm.fn_tipo_caso_crear_caso_al_consultar_modificar). Se guarda al momento; Modificar (edit). Body
    // {crear_caso_al_actualizar_cliente: true | false}. data = {id, crear_caso_al_actualizar_cliente}.
    public function modificarCrearCasoAlConsultarFlujo(Request $request, $tipo_caso_id)
    {
        $exito = $request->input('crear_caso_al_actualizar_cliente') === true
            ? 'Se prendió «Crear el caso al consultar el cliente».'
            : 'Se apagó «Crear el caso al consultar el cliente».';

        return $this->accionEditor($request, $tipo_caso_id, 'edit', 'fn_tipo_caso_crear_caso_al_consultar_modificar',
            ['crear_caso_al_actualizar_cliente'], $exito, 'No se pudo guardar «Crear el caso al consultar el cliente».');
    }

    // ================= Fases =================

    // Version 1.0 (07-nov): Nueva fase desde el editor del flujo (crm.fn_fase_crear, que valida todo). La fase es del
    // tablero: sale en el kanban de todos los tipos de caso que lo usan. Se guarda al momento. data = {id, tab_id, nombre, orden}.
    public function crearFaseFlujo(Request $request, $tipo_caso_id)
    {
        // 07-nov: Nuevo (create) del menú del editor.
        if ($sinPermiso = $this->sinPermiso('create')) {
            return $sinPermiso;
        }
        $log = new Funciones();
        try {
            $datos = [
                'tipo_caso_id' => (int) $tipo_caso_id,
                'tab_id' => $request->input('tab_id'),
                'nombre' => $request->input('nombre'),
                'descripcion' => $request->input('descripcion'),
                'color_id' => $request->input('color_id'),
                'generar_caso' => $request->boolean('generar_caso'),
                // 07-nov (etapa 2): las condiciones de movimientos, como en Nueva fase del tablero.
                'condiciones' => $request->input('condiciones'),
                'auditoria' => $this->contextoAuditoriaForense($request),
            ];
            $fila = DB::selectOne('SELECT crm.fn_fase_crear(?::jsonb) AS resultado', [json_encode($datos, JSON_UNESCAPED_UNICODE)]);
            $resultado = $fila && $fila->resultado ? json_decode($fila->resultado) : null;
            $log->logInfo(FlujosTipoCasoController::class, 'Se creó la fase ID: ' . ($resultado->id ?? '?') . ' desde el editor del flujo del tipo de caso con el ID: ' . $tipo_caso_id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se creó la fase.', $resultado));
        } catch (QueryException $e) {
            return $this->respuestaError($e, 'No se pudo crear la fase.', 'Error al crear una fase desde el editor del flujo del tipo de caso con el ID: ' . $tipo_caso_id);
        } catch (Exception $e) {
            $log->logError(FlujosTipoCasoController::class, 'Error al crear una fase desde el editor del flujo del tipo de caso con el ID: ' . $tipo_caso_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo crear la fase.', $e->getMessage()));
        }
    }

    // Version 1.0 (07-nov): ordenar las fases de un tablero desde el editor del flujo (crm.fn_fase_ordenar): body
    // {tab_id, fases: [id, ...]} con todas las activas menos la fija, en el orden nuevo. Se guarda al momento.
    // data = {tab_id, cambiadas, fases: [{id, nombre, orden, fija}]}.
    public function ordenarFasesFlujo(Request $request, $tipo_caso_id)
    {
        // 07-nov: ordenar es Modificar (edit) del menú del editor.
        if ($sinPermiso = $this->sinPermiso('edit')) {
            return $sinPermiso;
        }
        $log = new Funciones();
        try {
            $fases = $request->input('fases');
            $datos = [
                'tipo_caso_id' => (int) $tipo_caso_id,
                'tab_id' => $request->input('tab_id'),
                'fases' => is_array($fases) ? array_values($fases) : null,
                // 11-dic: ASC o DESC, como en el Kanban; sin la clave (o null) no cambia. La base valida y audita.
                'orden_casos' => $request->input('orden_casos'),
                'auditoria' => $this->contextoAuditoriaForense($request),
            ];
            $fila = DB::selectOne('SELECT crm.fn_fase_ordenar(?::jsonb) AS resultado', [json_encode($datos, JSON_UNESCAPED_UNICODE)]);
            $resultado = $fila && $fila->resultado ? json_decode($fila->resultado) : null;
            $cambiadas = (int) ($resultado->cambiadas ?? 0);
            $log->logInfo(FlujosTipoCasoController::class, 'Se ordenaron las fases del tablero ' . ($resultado->tab_id ?? '?') . ' (' . $cambiadas . ' cambiaron) desde el editor del flujo del tipo de caso con el ID: ' . $tipo_caso_id);

            // 11-dic: cambió el orden de los casos: los tableros abiertos se recargan. Si el aviso falla, lo guardado queda.
            $ordenCambiado = (bool) ($resultado->orden_cambiado ?? false);
            if ($ordenCambiado) {
                $log->logInfo(FlujosTipoCasoController::class, 'Orden de los casos del tablero ' . $resultado->tab_id . ': ' . $resultado->orden_casos . ' (editor del flujo)');
                try {
                    broadcast(new TableroOrdenCasosEvent((int) $resultado->tab_id, (string) $resultado->orden_casos));
                } catch (\Throwable $e) {
                    $log->logError(FlujosTipoCasoController::class, 'No se pudo avisar el nuevo orden de los casos del tablero ' . $resultado->tab_id, $e);
                }
            }

            // return response()->json(RespuestaApi::returnResultado('success', $cambiadas ? 'Se guardó el orden de las fases.' : 'El orden ya estaba así.', $resultado)); QUITADO 11-dic: también el orden de los casos
            if ($cambiadas && $ordenCambiado) {
                $mensaje = 'Se guardó el orden de las fases y de los casos.';
            } elseif ($ordenCambiado) {
                $mensaje = 'Se guardó el orden de los casos.';
            } else {
                $mensaje = $cambiadas ? 'Se guardó el orden de las fases.' : 'El orden ya estaba así.';
            }

            return response()->json(RespuestaApi::returnResultado('success', $mensaje, $resultado));
        } catch (QueryException $e) {
            return $this->respuestaError($e, 'No se pudo guardar el orden de las fases.', 'Error al ordenar las fases desde el editor del flujo del tipo de caso con el ID: ' . $tipo_caso_id);
        } catch (Exception $e) {
            $log->logError(FlujosTipoCasoController::class, 'Error al ordenar las fases desde el editor del flujo del tipo de caso con el ID: ' . $tipo_caso_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo guardar el orden de las fases.', $e->getMessage()));
        }
    }

    // Version 1.0 (07-nov, etapa 2): editar una fase (crm.fn_fase_modificar): nombre, descripción, color, permitir crear
    // tarjetas y condiciones de movimientos. Modificar (edit).
    public function modificarFaseFlujo(Request $request, $tipo_caso_id)
    {
        return $this->accionEditor($request, $tipo_caso_id, 'edit', 'fn_fase_modificar',
            ['id', 'nombre', 'descripcion', 'color_id', 'generar_caso', 'condiciones'], 'Se guardó la fase.', 'No se pudo guardar la fase.');
    }

    // ================= Estados =================

    // Version 1.0 (07-nov, etapa 2): estados del tablero (crm.fn_estados_caso_crear, _modificar y _eliminar).
    // 12-dic: con las marcas (tipo_estado_id, resultado_estado_id); al modificar, «confirmar» quita el Final a un estado con casos.
    public function crearEstadoFlujo(Request $request, $tipo_caso_id)
    {
        return $this->accionEditor($request, $tipo_caso_id, 'create', 'fn_estados_caso_crear',
            ['tab_id', 'nombre', 'estado'], 'Se creó el estado.', 'No se pudo crear el estado.',
            ['tipo_estado_id', 'resultado_estado_id']);
    }

    public function modificarEstadoFlujo(Request $request, $tipo_caso_id)
    {
        return $this->accionEditor($request, $tipo_caso_id, 'edit', 'fn_estados_caso_modificar',
            ['id', 'nombre', 'estado'], 'Se guardó el estado.', 'No se pudo guardar el estado.',
            ['tipo_estado_id', 'resultado_estado_id', 'confirmar']);
    }

    public function eliminarEstadoFlujo(Request $request, $tipo_caso_id)
    {
        return $this->accionEditor($request, $tipo_caso_id, 'delete', 'fn_estados_caso_eliminar',
            ['id'], 'Se eliminó el estado.', 'No se pudo eliminar el estado.');
    }

    // ================= Respuestas =================

    // Version 1.0 (07-nov, etapa 2): respuestas del tablero (crm.fn_respuestas_caso_crear, _modificar y _eliminar).
    public function crearRespuestaFlujo(Request $request, $tipo_caso_id)
    {
        return $this->accionEditor($request, $tipo_caso_id, 'create', 'fn_respuestas_caso_crear',
            ['tab_id', 'fase_id', 'nombre', 'estado'], 'Se creó la respuesta.', 'No se pudo crear la respuesta.');
    }

    public function modificarRespuestaFlujo(Request $request, $tipo_caso_id)
    {
        return $this->accionEditor($request, $tipo_caso_id, 'edit', 'fn_respuestas_caso_modificar',
            ['id', 'nombre', 'fase_id', 'estado'], 'Se guardó la respuesta.', 'No se pudo guardar la respuesta.');
    }

    public function eliminarRespuestaFlujo(Request $request, $tipo_caso_id)
    {
        return $this->accionEditor($request, $tipo_caso_id, 'delete', 'fn_respuestas_caso_eliminar',
            ['id'], 'Se eliminó la respuesta.', 'No se pudo eliminar la respuesta.');
    }

    // ================= Tableros del tipo =================

    // Version 1.0 (07-nov, etapa 2): los tableros del tipo y los que se pueden agregar (crm.fn_tipo_caso_tableros_listar).
    // data = {asignados: [{id, nombre, estado, asignado, formulas, requerimientos}], disponibles: [{id, nombre}]}.
    public function listTablerosTipoCasoFlujo($tipo_caso_id)
    {
        $log = new Funciones();
        try {
            $fila = DB::selectOne('SELECT crm.fn_tipo_caso_tableros_listar(?::integer) AS datos', [(int) $tipo_caso_id]);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $fila && $fila->datos ? json_decode($fila->datos) : null));
        } catch (Exception $e) {
            $log->logError(FlujosTipoCasoController::class, 'Error al listar los tableros del tipo de caso con el ID: ' . $tipo_caso_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron leer los tableros del tipo de caso.', $e->getMessage()));
        }
    }

    // Version 1.0 (07-nov, etapa 2): agregar (Nuevo) o quitar (Eliminar) un tablero del tipo de caso.
    public function agregarTableroTipoCasoFlujo(Request $request, $tipo_caso_id)
    {
        return $this->accionEditor($request, $tipo_caso_id, 'create', 'fn_tipo_caso_tablero_agregar',
            ['tab_id'], 'Se agregó el tablero al tipo de caso.', 'No se pudo agregar el tablero.');
    }

    public function quitarTableroTipoCasoFlujo(Request $request, $tipo_caso_id)
    {
        return $this->accionEditor($request, $tipo_caso_id, 'delete', 'fn_tipo_caso_tablero_quitar',
            ['tab_id'], 'Se quitó el tablero del tipo de caso.', 'No se pudo quitar el tablero.');
    }

    // ================= Internos =================

    // Version 1.0 (07-nov): una acción del editor que se guarda al momento: revisa la bandera del perfil, arma el jsonb con el
    // tipo de caso, los campos pedidos y la auditoría, llama a la función y responde con su resultado o con el texto del código.
    // 12-dic: $opcionales van solo si llegan, aunque sea en null: así la función distingue «no tocar» de «quitar».
    private function accionEditor(Request $request, $tipo_caso_id, string $bandera, string $funcion, array $campos, string $exito, string $error, array $opcionales = [])
    {
        if ($sinPermiso = $this->sinPermiso($bandera)) {
            return $sinPermiso;
        }
        $log = new Funciones();
        try {
            $datos = ['tipo_caso_id' => (int) $tipo_caso_id];
            foreach ($campos as $campo) {
                $datos[$campo] = $request->input($campo);
            }
            foreach ($opcionales as $campo) {
                if ($request->has($campo)) {
                    $datos[$campo] = $request->input($campo);
                }
            }
            $datos['auditoria'] = $this->contextoAuditoriaForense($request);
            $fila = DB::selectOne('SELECT crm.' . $funcion . '(?::jsonb) AS resultado', [json_encode($datos, JSON_UNESCAPED_UNICODE)]);
            $resultado = $fila && $fila->resultado ? json_decode($fila->resultado) : null;
            $log->logInfo(FlujosTipoCasoController::class, $exito . ' (' . $funcion . ', tipo de caso ' . $tipo_caso_id . ')');

            return response()->json(RespuestaApi::returnResultado('success', $exito, $resultado));
        } catch (QueryException $e) {
            return $this->respuestaError($e, $error, 'Error en ' . $funcion . ' desde el editor del flujo del tipo de caso con el ID: ' . $tipo_caso_id);
        } catch (Exception $e) {
            $log->logError(FlujosTipoCasoController::class, 'Error en ' . $funcion . ' desde el editor del flujo del tipo de caso con el ID: ' . $tipo_caso_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', $error, $e->getMessage()));
        }
    }

    // Version 1.0 (07-nov): el perfil del usuario necesita la bandera (create, edit o delete) del menú del editor
    // (crm.fn_access_verificar, en SQL). null = la tiene; si no, la respuesta con SIN_PERMISO.
    private function sinPermiso(string $bandera)
    {
        $usuario = auth('api')->user();
        $fila = DB::selectOne('SELECT crm.fn_access_verificar(?::bigint, ?::text, ?::text) AS ok', [(int) ($usuario->id ?? 0), self::MENU, $bandera]);
        if ($fila && $fila->ok) {
            return null;
        }
        (new Funciones())->logInfo(FlujosTipoCasoController::class, 'Sin permiso (' . $bandera . ') en el editor de flujos: usuario ' . ($usuario->id ?? '?'));

        return response()->json(RespuestaApi::returnResultado('error', self::MENSAJES_ERROR['SIN_PERMISO'], ['codigo' => 'SIN_PERMISO']));
    }

    // Version 1.0 (07-nov): el texto del código que levantó la función (se busca en el mensaje de PostgreSQL); si no es uno
    // conocido, el mensaje por defecto y el error al log. data = {codigo} para que la pantalla marque el campo.
    private function respuestaError(QueryException $e, string $porDefecto, string $paraElLog)
    {
        $mensajeBd = (string) ($e->errorInfo[2] ?? $e->getMessage());
        // QUITADO 12-dic-2026: el código se buscaba con strpos ($mensajeBd, $codigo). Ahora como palabra entera (estándar CRUD):
        // así un código nunca se confunde con otro más largo que lo contenga.
        foreach (self::MENSAJES_ERROR as $codigo => $mensaje) {
            if (preg_match('/\b' . preg_quote($codigo, '/') . '\b/', $mensajeBd)) {
                $data = ['codigo' => $codigo];
                // 07-nov: el detalle que manda la función (en qué se usa un estado, una respuesta o un tablero).
                if (preg_match('/DETAIL:\s*([^\r\n]+)/u', $mensajeBd, $detalle)) {
                    $mensaje = rtrim($mensaje) . ' ' . trim($detalle[1]) . '.';
                    // 12-dic: quitar el Final a un estado con casos se confirma: la pantalla recibe cuántos son.
                    if ($codigo === 'ESTADO_FINAL_CON_CASOS') {
                        $data['casos'] = (int) trim($detalle[1]);
                    }
                }

                // QUITADO 12-dic: return response()->json(RespuestaApi::returnResultado('error', $mensaje, ['codigo' => $codigo]));
                return response()->json(RespuestaApi::returnResultado('error', $mensaje, $data));
            }
        }
        (new Funciones())->logError(FlujosTipoCasoController::class, $paraElLog, $e);

        return response()->json(RespuestaApi::returnResultado('error', $porDefecto, $e->getMessage()));
    }
}
