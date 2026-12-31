<?php

namespace App\Http\Controllers\crm;

use App\Events\NotificacionesCrmEvent;
use App\Events\ReasignarCasoEvent;
use App\Events\TableroEvent;
use App\Http\Controllers\Controller;
use App\Http\Controllers\crm\EmailDinamicoController;
use App\Http\Controllers\crm\credito\RobotCasoController;
use App\Http\Controllers\ventas\cotizador\PrecalificaController;
use App\Servicios\Consultas\ConsultasService;
use App\Servicios\Consultas\ProveedorRespuestasService;
use App\Http\Resources\crm\Funciones;
use App\Http\Resources\RespuestaApi;
use App\Models\configuracion\Agencia;
use App\Models\configuracion\TipoCasoTablero;
use App\Models\crm\Audits;
use App\Models\crm\Caso;
use App\Models\crm\ClienteCrm;
use App\Models\crm\ControlTiemposCaso;
use App\Models\crm\credito\ClienteEnrolamiento;
use App\Models\crm\Estados;
use App\Models\crm\EstadosFormulas;
use App\Models\crm\formularios2\CasoComprobante;
use App\Models\crm\formularios2\CForm;
use App\Models\crm\formularios2\Form;
use App\Models\crm\Miembros;
use App\Models\crm\Notificaciones;
use App\Models\crm\ReferenciasCliente;
use App\Models\crm\RequerimientoCaso;
use App\Models\crm\Tablero;
use App\Models\crm\TableroUsuario;
use App\Models\crm\TelefonosCliente;
use App\Models\crm\TelefonosReferencias;
use App\Models\crm\TipoCaso;
use App\Models\crm\Fase;
use App\Models\crm\VistaTodosLosCasos;
use App\Models\Formulario\FormCampoValor;
use App\Models\Formulario\FormValor;
use App\Models\openceo\CPedidoProforma;
use App\Models\User;
use Carbon\Carbon;
use DateTime;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

class CasoController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:api', [
            'except' =>
            [
                'add',
                'addCaso2',
                //'addCasoOPMICreativa'
                'getCasoFormulario',
            ]
        ]);
    }

    // 07-nov: alta por la ruta POST /api/crm/addCaso (Soporte; la página web llega sin token). Con usuario autenticado,
    // el creador, el anterior y el departamento salen de la base (ver contextoCreadorCaso); la agencia también, pero solo
    // si el body trae codigo_agencia: Soporte no la manda y cae en el DEFAULT '1' de crm.caso, y cambiarla es una decisión
    // pendiente (C12 del inventario: con la agencia de quien pide, el tablero de RRHH dejaría de verlos). Sin usuario
    // autenticado queda como hoy.
    public function add(Request $request)
    {
        return $this->guardarCasoAdd($request, true);
    }

    // 07-nov: altas internas que arman su Request con el creador ya sacado de la base (app móvil, addCasoOPMICreativa:
    // empleado del pedido o usuario de la fórmula; automático, UltimoIdController: usuario de la fórmula 33). No se pisan
    // con el usuario del token: en la app móvil quien llama la ruta no es el creador del caso.
    public function addInterno(Request $request)
    {
        return $this->guardarCasoAdd($request, false);
    }

    // 07-nov: el cuerpo que antes era add(). $usarUsuarioAutenticado = true solo para la ruta HTTP.
    private function guardarCasoAdd(Request $request, bool $usarUsuarioAutenticado)
    {
        $log = new Funciones();

        $casoInput = $request->all();

        // 07-nov: con usuario autenticado, creador, anterior y departamento (y la agencia si vino en el body) de la base
        $actor = $usarUsuarioAutenticado ? auth('api')->user() : null;
        if ($actor) {
            try {
                $conAgencia = $request->has('codigo_agencia');
                $casoInput = array_merge($casoInput, $this->contextoCreadorCaso($actor, $conAgencia));
                if (!$conAgencia) {
                    // Sin agencia en el body tampoco se acepta su zona: quedan los DEFAULT de crm.caso, como hoy en Soporte
                    unset($casoInput['id_zona_agencia']);
                }
            } catch (\Throwable $e) {
                $log->logError(CasoController::class, 'No se pudo armar el creador del caso', $e);

                return response()->json(RespuestaApi::returnResultado('error', 'No se pudo crear el caso: ' . $e->getMessage(), null));
            }
        }

        // $miembros = $request->input('miembros');
        $miembros2 = $request->input('miembros');
        //datos formulario estatico creacion de usuario
        $dataFormStatic = $request->input('form_estatico');
        // Verificar si $miembros2 es un string
        if (is_string($miembros2)) {
            // Convertir la cadena en un array usando la coma como delimitador
            $miembros = array_map('intval', explode(',', $miembros2));
        } else {
            $miembros = $miembros2;
        }
        //try {
        $casoCreado = DB::transaction(function () use ($casoInput, $miembros, $request, $dataFormStatic) {


            $caso = new Caso($casoInput);
            $caso->fecha_ingreso_fase = now(); // orden de llegada: entra a su primera fase ahora
            $caso->save();
            if ($dataFormStatic) {
                $this->crearFormularioStatico($dataFormStatic, $caso->id);
            }
            // //buscar las tareas predefinidas
            // //$arrayDtipoTareas = DTipoTarea::where('ctt_id', $caso->ctt_id)->get();
            // $arrayDtipoTareas = DB::select('SELECT dt.* from crm.tipo_caso tc
            //     inner join crm.ctipo_tarea ct on ct.id = tc.ctt_id
            //     inner join crm.dtipo_tarea dt on dt.ctt_id = ct.id
            //     where tc.id = ?', [$caso->tc_id]);
            // //insertar en la tabla tareas
            // foreach ($arrayDtipoTareas as $dtt) {
            //     $tarea = new Tareas();
            //     $tarea->nombre = $dtt->nombre;
            //     $tarea->requerido = $dtt->requerido;
            //     $tarea->estado = $dtt->estado;
            //     $tarea->ctt_id = $caso->ctt_id;
            //     $tarea->tab_id = $dtt->tab_id;
            //     $tarea->marcado = false;
            //     $caso->tareas()->save($tarea);
            // }
            // // $newGrupo = new ChatGroups();
            // // $newGrupo->nombre = 'GRUPO CASO ' . $caso->id;
            // // $newGrupo->uniqd = 'caso.grupo.' . $caso->id;
            // //$newGrupo->save();
            // QUITADO 12-dic: $estadoInicial = Estados::where('tab_id', $caso->tablero_creacion_id)->where('tipo_estado_id', 1)->first();
            $estadoInicial = Estados::where('tab_id', $caso->tablero_creacion_id)->where('tipo_estado_id', Estados::TIPO_INICIAL)->orderBy('id')->first(); // 12-dic: el Inicial, por id
            //--------------------
            $caso->estado_2 = $estadoInicial->id;
            $caso->nombre = 'CASO # ' . $caso->id;
            // DESACTIVADO 07-nov: $caso->user_creador_id = $request->user_creador_id;
            // 07-nov: de $casoInput: el de la base con usuario autenticado; sin él (y en las altas internas), el del body como hoy
            $caso->user_creador_id = $casoInput['user_creador_id'] ?? null;

            $caso->cliente_id = $this->validarClienteSolicitudCredito($caso->ent_id)->id;

            if ($caso->desc_json) {
            }

            // Buscar id_zona_agencia por codigo_agencia
            if ($caso->codigo_agencia) {
                $agencia = Agencia::where('codigo', $caso->codigo_agencia)->first();
                if ($agencia) {
                    $caso->id_zona_agencia = $agencia->id_zona_agencia;
                }
            }

            $caso->save();

            // 27-oct: casa la consulta GaranCheck vigente del cliente con el caso (crm.caso.cliente_consulta_id).
            $this->vincularConsultaGarancheck($caso->id);
            // 19-nov: si el tipo de caso pide precalifica, se precalifica (después de la calificación). Nunca tumba el alta.
            app(PrecalificaController::class)->calcular((int) $caso->id, true);

            for ($i = 0; $i < sizeof($miembros); $i++) {
                $mieExixte = Miembros::where("user_id", $miembros[$i])->where("caso_id", $caso->id)->first();
                if (!$mieExixte) {
                    $miembro = new Miembros();
                    $miembro->user_id = $miembros[$i];
                    $caso->miembros()->save($miembro);
                }
            }
            $this->addRequerimientosFase($caso->id, $caso->fas_id, $caso->user_creador_id, $caso->tc_id);

            $soporteController = new SoporteController();
            $soporteController->addGaleriaArchivos($request, $caso->id);


            $ccm_id_input = $request->input('ccm_id');
            if ($ccm_id_input) {
                CasoComprobante::create([
                    'caso_id' => $caso->id,
                    'ccm_id' => $ccm_id_input,
                ]);
            }

            return $this->getCaso($caso->id);
        });
        $dataFormSopo = $request->input('valoresFormulario');
        if ($dataFormSopo) {
            $this->formularioSoporte($request, $casoCreado['id']);
        }
        // START Bloque de código que genera un registro de auditoría manualmente
        $audit = new Audits();
        $audit->user_id = Auth::id();
        $audit->event = 'created';
        $audit->auditable_type = Caso::class;
        $audit->auditable_id = $casoCreado->id;
        $audit->user_type = User::class;
        $audit->ip_address = $request->ip(); // Obtener la dirección IP del cliente
        $audit->url = $request->fullUrl();
        // Establecer old_values y new_values
        $audit->old_values = json_encode($casoCreado); // json_encode para convertir en string ese array
        $audit->new_values = json_encode([]); // json_encode para convertir en string ese array
        $audit->user_agent = $request->header('User-Agent'); // Obtener el valor del User-Agent
        $audit->estado_caso = $casoCreado->estadodos->nombre;
        $audit->estado_caso_id = $casoCreado->estado_2;
        $audit->accion = 'addCaso';
        $audit->caso_id = $casoCreado->id;
        $audit->save();
        // END Auditoria
        // le mando uno porque es la primera vez q se crea el caso
        $tipo = 1; // 1 reasignacion manual // 2 automatica por formulas // 3 cambio de fase
        $this->calcularTiemposCaso($casoCreado, $casoCreado->id, $casoCreado->estado_2, $casoCreado->fas_id, $tipo, $casoCreado->user_id);
        $log->logInfo(CasoController::class, 'Se guardo con exito el caso');
        broadcast(new TableroEvent($casoCreado));
        return response()->json(RespuestaApi::returnResultado('success', 'Se guardó con éxito', $casoCreado));
        // } catch (\Throwable $e) {
        //     $log->logError(CasoController::class, 'Error al guardar el caso', $e);

        //     return response()->json(RespuestaApi::returnResultado('error', 'Error al crear caso.', $e->getMessage()));
        // }
    }

    public function crearFormularioStatico($data, $casoId)
    {
        $dataObject = json_decode($data); // assuming $data is a JSON string
        $dataObject->caso_id = $casoId;
        $dataObject->user_id = Auth::id();
        $result = DB::table('crm.formulario_estatico')->insert((array) $dataObject);
    }

    public function formularioSoporte($request, $casoId)
    {
        $valoresFormulario = json_decode($request->input('valoresFormulario'), true);
        $descriCaso = '';
        foreach ($valoresFormulario as $valor) {
            $valor['caso_id'] = $casoId;
            $valorCreado = FormValor::create($valor);
            FormCampoValor::create([
                "valor_id" => $valorCreado->id,
                "campo_id" => $valor['campo_id'],
            ]);
        }
    }

    // 27-oct: casa el caso recién creado con la consulta GaranCheck VIGENTE más reciente de su cliente (por
    // identificación). La regla vive en crm.fn_caso_vincular_consulta (PLANES/GARANCHECK/produccion_garancheck_caso.sql).
    // La llaman add y addCaso2, por donde pasan todas las altas de casos. Nunca tumba el alta: va en un SAVEPOINT y, si
    // falla (por ejemplo, si la función aún no está en la base), el caso queda sin consulta y se anota en el log.
    // 30-oct: ahora crm.fn_caso_calificacion_iniciar: copia el switch "Pide calificación" del tipo de caso en el caso, casa la
    // consulta del mes de cualquier calificador (fn_caso_vincular_consulta) y guarda la calificación en crm.caso.calificacion_proveedor
    // (PLANES/YUPANA/produccion_yupana.sql, sección 3).
    private function vincularConsultaGarancheck($casoId): void
    {
        try {
            DB::transaction(function () use ($casoId) {
                // ANTES (27-oct): DB::selectOne('SELECT crm.fn_caso_vincular_consulta(?) AS consulta_id', [(int) $casoId]);
                DB::selectOne('SELECT crm.fn_caso_calificacion_iniciar(?) AS resultado', [(int) $casoId]);
            });
        } catch (\Throwable $e) {
            (new Funciones())->logError(CasoController::class, 'No se pudo casar la consulta GaranCheck con el caso #' . $casoId, $e);
        }
    }

    // 11-dic: los códigos de crm.fn_caso_consulta_asignar (la consulta de la lupa de Nuevo Caso).
    private const MENSAJES_CONSULTA_CASO = [
        'CONSULTA_DE_OTRA_IDENTIFICACION' => 'La consulta no es de esa identificación; salga y vuelva a consultar.',
        'CONSULTA_CON_OTRO_CASO' => 'Esa consulta ya tiene un caso; salga y vuelva a consultar.',
        'CASO_CON_OTRA_CONSULTA' => 'El caso ya tiene otra consulta.',
        'CONSULTA_NO_EXISTE' => 'La consulta ya no existe; salga y vuelva a consultar.',
    ];

    // 11-dic: el mensaje de un código de crm.fn_caso_consulta_asignar, o null si el error es otro.
    private function mensajeConsultaCaso(\Throwable $e): ?string
    {
        $texto = $e instanceof \Illuminate\Database\QueryException && $e->getPrevious() ? $e->getPrevious()->getMessage() : $e->getMessage();
        foreach (self::MENSAJES_CONSULTA_CASO as $codigo => $mensaje) {
            if (strpos($texto, $codigo) !== false) {
                return $mensaje;
            }
        }

        return null;
    }

    // 07-nov: mensaje cuando el usuario que crea el caso no tiene una agencia que exista en crm.agencia.
    private const MENSAJE_CREADOR_SIN_AGENCIA = 'tu usuario no tiene una agencia válida. Pide que la revisen en Configuración > Usuarios.';

    // 07-nov: PARTE 2 (el back decide con la base). Quién crea el caso y desde qué agencia salen de crm.users, no del
    // front: auth('api')->user() es la fila de la base de ESTA petición (el JWT solo lleva el id), así que un cambio de
    // agencia o de departamento vale en el siguiente caso aunque la pantalla tenga la sesión vieja.
    // La agencia es crm.users.alm_id validada contra crm.agencia.codigo, igual que en el login
    // (JWTController::respondWithToken), y la zona sale de esa misma agencia. Se llama solo con usuario autenticado.
    private function contextoCreadorCaso($usuario, bool $conAgencia = true): array
    {
        $contexto = [
            'user_creador_id' => $usuario->id,
            'user_anterior_id' => $usuario->id,
            'dep_creacion_id' => $usuario->dep_id,
        ];

        if ($conAgencia) {
            $agencia = $usuario->alm_id !== null ? Agencia::where('codigo', (string) $usuario->alm_id)->first() : null;
            if (!$agencia) {
                throw new \RuntimeException(self::MENSAJE_CREADOR_SIN_AGENCIA);
            }
            $contexto['codigo_agencia'] = $agencia->codigo;
            $contexto['id_zona_agencia'] = $agencia->id_zona_agencia;
        }

        return $contexto;
    }

    // 07-nov: el nombre con que se bloquea un caso: el mismo full_name que arma el login (alias - nombres apellidos),
    // que es con el que el Kanban y la Lista comparan bloqueado_user.
    private function nombreCompletoUsuario($usuario): string
    {
        return $usuario->usu_alias . ' - ' . $usuario->name . ' ' . $usuario->surname;
    }

    // 07-nov: ¿el usuario del token es usuario común (usu_tipo 4)? Se lee de la base, no de la sesión del front.
    private function esUsuarioComunActor(): bool
    {
        $usuario = auth('api')->user();

        return $usuario !== null && (int) $usuario->usu_tipo === 4;
    }

    // LISTADO/ HISTORICO DE LOS ESTADOS DEL CASO
    public function listHistoricoEstadoCaso($caso_id)
    {
        $log = new Funciones();
        try {
            $data = Audits::where('auditable_id', $caso_id)
                ->whereIn('accion', ['addCaso', 'cambioEstado'])
                ->orderBy('id', 'ASC')
                ->get();

            // Especificar las propiedades que representan fechas en tu objeto Nota
            $dateFields = ['created_at', 'updated_at'];
            // Utilizar la función map para transformar y obtener una nueva colección
            $data->map(function ($item) use ($dateFields) {
                // $this->formatoFechaItem($item, $dateFields);
                $funciones = new Funciones();
                $funciones->formatoFechaItem($item, $dateFields);
                return $item;
            });

            $log->logInfo(CasoController::class, 'Se listo con exito los estados del caso');

            return response()->json(RespuestaApi::returnResultado('success', 'El listo con éxito', $data));
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al listar los estados del caso', $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function list()
    {
        $log = new Funciones();
        try {
            $data = Caso::with('caso.user', 'caso.clienteCrm')->get();

            $log->logInfo(CasoController::class, 'Se listo con exito las fases');

            return response()->json(RespuestaApi::returnResultado('success', 'El listado de fases se consigio con exito', $data));
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al listar las fases', $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function casoById($id)
    {
        $log = new Funciones();
        try {
            $data = $this->getCaso($id);

            $log->logInfo(CasoController::class, 'Se listo con exito el caso: #' . $id);

            return response()->json(RespuestaApi::returnResultado('success', 'Listado con exito', $data));
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al listar el caso: #' . $id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error al actualizar', $e));
        }
    }

    public function editFase(Request $request)
    {
        $log = new Funciones();

        $casoId = $request->input('casoId');
        $faseId = $request->input('faseId');
        $faseAnteriorId = $request->input('faseAnteriorId');
        try {
            $caso = Caso::find($casoId);

            // 8-dic: a una fase inactiva no se mueven casos (p. ej. un tablero abierto antes de desactivarla).
            if ($caso && $caso->fas_id != $faseId && Fase::where('id', $faseId)->value('estado') === false) {
                return response()->json(RespuestaApi::returnResultado('error', 'La fase está inactiva; recargue el tablero.', null));
            }

            // 30-dic: el caso que pide precalifica no avanza sin ella, tampoco arrastrándolo.
            $errorPrecalifica = $caso && $caso->fas_id != $faseId ? DB::selectOne('SELECT crm.fn_caso_validar_precalifica(?) AS error', [$caso->id])->error : null;
            if ($errorPrecalifica !== null) {
                return response()->json(RespuestaApi::returnResultado('error', $errorPrecalifica, null));
            }

            $casoAudit = Caso::with(
                'user',
                'userCreador',
                'clienteCrm',
                'fase.tablero',
            )->find($casoId); // Solo para el audits NADA MAS

            $audit = new Audits();
            // Obtener el old_values (valor antiguo)
            $valorAntiguo = $casoAudit;
            $audit->old_values = json_encode($valorAntiguo); // json_encode para convertir en string ese array

            // Orden de llegada: la hora en que entra a la fase nueva (solo si de verdad cambia de fase)
            if ($caso->fas_id != $faseId) {
                $caso->fecha_ingreso_fase = now();
            }
            $caso->update([
                'fas_id' => $faseId,
                'fase_anterior_id' => $faseAnteriorId
            ]);

            // start diferencia de tiempos en horas minutos y segundos
            $tipo = 3;
            $this->calcularTiemposCaso(
                $caso,
                $caso->id,
                $caso->estado_2,
                $caso->fas_id,
                $tipo,
                $caso->user_id
            );
            // end diferencia de tiempos en horas minutos y segundos

            $this->addRequerimientosFase($caso->id, $caso->fas_id, $caso->user_creador_id, $caso->tc_id);
            $data = $this->getCaso($caso->id);
            broadcast(new TableroEvent($data));

            // START Bloque de código que genera un registro de auditoría manualmente
            $audit->user_id = Auth::id();
            $audit->event = 'updated';
            $audit->auditable_type = Caso::class;
            $audit->auditable_id = $caso->id;
            $audit->user_type = User::class;
            $audit->ip_address = $request->ip(); // Obtener la dirección IP del cliente
            $audit->url = $request->fullUrl();
            $audit->user_agent = $request->header('User-Agent'); // Obtener el valor del User-Agent
            $audit->accion = 'editFase';
            // Establecer old_values y new_values
            $audit->new_values = json_encode($data); // json_encode para convertir en string ese array
            $audit->caso_id = $caso->id;
            $audit->save();
            // END Auditoria
            $emailController = new EmailDinamicoController();
            $emailController->sendEmailDinamico($caso->id, $caso->fas_id);
            //$this->enviarCorreoCliente($caso->id);

            $log->logInfo(CasoController::class, 'Se actualizo la fase del caso con exito');

            return response()->json(RespuestaApi::returnResultado('success', 'El caso se actualizo con exito', $data));
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al actualizar la fase del caso', $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error al actualizar', $e));
        }
    }

    public function listCasoById($id)
    {
        // $data = Caso::with('user', 'clienteCrm', 'cTipoTarea.dTipoTarea')->where('id', $id)->get();
        // return response()->json(RespuestaApi::returnResultado('success', 'El caso se listo con éxito', $data));
        $log = new Funciones();

        try {

            $data = $this->getCaso($id);

            $log->logInfo(CasoController::class, 'Se listo con exito el caso: #' . $id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al listar el caso: #' . $id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function bloqueoCaso(Request $request)
    {
        $log = new Funciones();

        $casoId = $request->input("casoId");
        $bloqueado = $request->input("bloqueado");
        // DESACTIVADO 07-nov: $bloqueado_user = $request->input("bloqueado_user");
        $user = auth('api')->user();
        // 07-nov: el nombre de quien bloquea se arma con el usuario del token (el full_name del login), no con el que
        // manda el front. Al desbloquear, el Kanban, la Lista y el modal mandan bloqueado_user vacío y por eso nunca
        // cuenta como desbloqueo forzado; se conserva: solo se revisa el forzado si el llamador mandó un nombre.
        $bloqueado_user = $this->nombreCompletoUsuario($user);
        $desbloqueoConNombre = $request->filled('bloqueado_user');

        // Usar transacción para evitar condiciones de carrera (race conditions)
        DB::beginTransaction();
        try {
            // Obtener el caso con bloqueo de fila (FOR UPDATE) para evitar lecturas concurrentes
            $caso = Caso::where('id', $casoId)->lockForUpdate()->first();

            if (!$caso) {
                DB::rollBack();
                return response()->json(
                    RespuestaApi::returnResultado('error', 'Caso no encontrado', null),
                    404
                );
            }

            // Obtener información del usuario que hace la petición
            $usuarioActual = User::find($user->id);
            $esAdmin = $usuarioActual && ($usuarioActual->usu_tipo == 2 || $usuarioActual->usu_tipo == 3);

            // Variable para detectar desbloqueo forzado por admin
            $desbloqueoForzado = false;
            $usuarioAnterior = null;

            // Si se quiere BLOQUEAR el caso
            if ($bloqueado === true || $bloqueado === "true" || $bloqueado === 1) {
                // ¿El caso sigue en el tablero desde donde el usuario lo abrió? (si no, su tarjeta está vieja)
                // Tablero que el usuario tiene abierto en pantalla (lo mandan el Kanban y la Lista)
                $tableroId = $request->input('tableroId');
                // Solo se valida si llegó el tablero; si no llega, se bloquea como antes
                if ($tableroId) {
                    // Buscar a qué tablero pertenece hoy la fase donde está el caso
                    $faseCaso = DB::selectOne('SELECT tab_id FROM crm.fase WHERE id = ?', [$caso->fas_id]);
                    // Si la fase no existe o es de otro tablero, el caso ya se movió
                    if (!$faseCaso || $faseCaso->tab_id != $tableroId) {
                        // Deshacer la transacción: no se bloquea nada
                        DB::rollBack();

                        // Dejar rastro en el log de quién intentó bloquear y desde qué tablero
                        $log->logInfo(CasoController::class, 'Bloqueo rechazado - Caso #' . $casoId . ' ya no está en el tablero ' . $tableroId . '. Usuario que intentó: ' . $bloqueado_user);

                        // Responder 409 para que la pantalla avise y quite la tarjeta vieja
                        return response()->json([
                            'status' => 'error',
                            'message' => 'El caso #' . $casoId . ' ya se movió a otro tablero',
                            'data' => [
                                'caso_id' => $casoId,
                                'movido' => true
                            ]
                        ], 409); // HTTP 409 Conflict
                    }
                }

                // Verificar si ya está bloqueado por OTRO usuario
                if ($caso->bloqueado && $caso->bloqueado_user !== $bloqueado_user) {

                    // ⭐ Si es ADMIN o SUPERUSUARIO, puede forzar el bloqueo y tomar control
                    if ($esAdmin) {
                        $desbloqueoForzado = true;
                        $usuarioAnterior = $caso->bloqueado_user;
                        $log->logInfo(CasoController::class, 'BLOQUEO FORZADO - Admin/Superusuario: ' . $bloqueado_user . ' tomó control del caso #' . $casoId . ' que estaba bloqueado por: ' . $usuarioAnterior);
                    } else {
                        // Si NO es admin, rechazar el bloqueo
                        DB::rollBack();

                        $log->logInfo(CasoController::class, 'Intento de bloqueo fallido - Caso #' . $casoId . ' ya está bloqueado por: ' . $caso->bloqueado_user . '. Usuario que intentó: ' . $bloqueado_user);

                        return response()->json([
                            'status' => 'error',
                            'message' => 'Este caso está siendo atendido por ' . $caso->bloqueado_user,
                            'data' => [
                                'bloqueado' => true,
                                'bloqueado_user' => $caso->bloqueado_user,
                                'caso_id' => $casoId
                            ]
                        ], 423); // HTTP 423 Locked
                    }
                }

                // Bloquear el caso (o re-bloquearlo si es admin forzando)
                $caso->bloqueado = true;
                $caso->bloqueado_user = $bloqueado_user;

                if (!$desbloqueoForzado) {
                    $log->logInfo(CasoController::class, 'Caso #' . $casoId . ' bloqueado exitosamente por: ' . $bloqueado_user);
                }
            } else {
                // DESBLOQUEAR el caso
                // Detectar si es un desbloqueo forzado por admin/superusuario
                // Solo es desbloqueo forzado si:
                // 1. El caso está bloqueado
                // 2. Tiene un usuario que lo bloqueó
                // 3. El usuario que desbloquea NO es el mismo (y no es vacío)
                // 4. El usuario que desbloquea ES admin/superusuario
                // DESACTIVADO 07-nov: if ($caso->bloqueado && $caso->bloqueado_user && $bloqueado_user && $caso->bloqueado_user !== $bloqueado_user && $esAdmin) {
                // 07-nov: $bloqueado_user ya sale de la base y nunca viene vacío; "mandó nombre" lo dice $desbloqueoConNombre
                if ($caso->bloqueado && $caso->bloqueado_user && $desbloqueoConNombre && $caso->bloqueado_user !== $bloqueado_user && $esAdmin) {
                    $desbloqueoForzado = true;
                    $usuarioAnterior = $caso->bloqueado_user;
                    $log->logInfo(CasoController::class, 'Desbloqueo FORZADO - Admin/Superusuario: ' . $bloqueado_user . ' desbloqueó el caso #' . $casoId . ' que estaba bloqueado por: ' . $usuarioAnterior);
                } else {
                    // 07-nov: $bloqueado_user ya es el nombre del usuario del token
                    $log->logInfo(CasoController::class, 'Caso #' . $casoId . ' desbloqueado por: ' . ($bloqueado_user ?: 'usuario'));
                }

                $caso->bloqueado = false;
                $caso->bloqueado_user = null;
            }

            $caso->save();
            DB::commit();

            // Obtener datos actualizados del caso
            $data = $this->getCaso($casoId);

            // Agregar información sobre desbloqueo forzado al evento
            if ($desbloqueoForzado) {
                $data->desbloqueo_forzado = true;
                $data->admin_que_desbloqueo = $bloqueado_user;
                $data->usuario_anterior = $usuarioAnterior;
                $data->tipo_admin = $usuarioActual->usu_tipo == 2 ? 'Administrador' : 'Superusuario';
            }

            // Avisar por websocket a los tableros abiertos que el caso cambió
            try {
                broadcast(new TableroEvent($data));
            } catch (\Throwable $e) {
                // Si el servidor de websockets está caído, el bloqueo YA quedó guardado:
                // solo se anota el error en el log y se responde "success" igual
                $log->logError(CasoController::class, 'No se pudo emitir el evento del bloqueo del caso #' . $casoId, $e);
            }

            // 18-dic: al abrir el caso desde el Kanban o la Lista, los tiempos se calculan aquí (antes, otra petición de la ventana).
            // Si falla queda en el log: el caso ya está bloqueado y se abre igual.
            if ($request->boolean('calcularTiempos')) {
                try {
                    $this->editCalcularTiemposCaso($casoId);
                } catch (\Throwable $e) {
                    $log->logError(CasoController::class, 'No se pudieron calcular los tiempos al abrir el caso #' . $casoId, $e);
                }
            }

            return response()->json(RespuestaApi::returnResultado('success', 'El caso se actualizó con éxito', $data));
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->logError(CasoController::class, 'Error al actualizar el bloqueo del caso #' . $casoId, $e);

            return response()->json(
                RespuestaApi::returnResultado('error', 'Error al actualizar: ' . $e->getMessage(), null),
                500
            );
        }
    }

    private function getCasoJoinTablero($casoId)
    {
        $data = DB::select('SELECT ca.*, ta.id as tablero_id FROM crm.users us
        inner join crm.caso ca on ca.user_id = us.id
        INNER JOIN crm.fase fa on fa.id = ca.fas_id
        INNER JOIN crm.tablero ta on ta.id = fa.tab_id
        where ca.id = ' . $casoId);
        return $data[0];
    }

    public function listMiembrosCasoById($caso_id)
    {
        $log = new Funciones();

        try {
            $miembros = Miembros::where('caso_id', $caso_id)->with('usuario')->orderBy('id', 'DESC')->get();

            $log->logInfo(CasoController::class, 'Se listo con exito los miembros del caso #' . $caso_id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $miembros));
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al listar los miembros del caso #' . $caso_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function editMiembrosCaso(Request $request, $caso_id)
    {
        $log = new Funciones();
        try {
            $eliminados = $request->input('eliminados');
            $usuarios = $request->input('usuarios');
            $miembros = $request->all();

            //echo(json_encode($eliminados[0]['id']));
            $miembros = DB::transaction(function () use ($miembros, $caso_id, $eliminados, $usuarios, $request) {

                for ($i = 0; $i < sizeof($eliminados); $i++) {
                    if ($caso_id && $eliminados[$i]['id']) {
                        DB::delete("DELETE FROM crm.miembros WHERE caso_id = " . $caso_id . " and user_id = " . $eliminados[$i]['id']);
                    }
                }

                for ($i = 0; $i < sizeof($usuarios); $i++) {
                    $tabl = Miembros::where('caso_id', $caso_id)->where('user_id', $usuarios[$i])->first();
                    if (!$tabl) {
                        Miembros::create([
                            "caso_id" => $caso_id,
                            "user_id" => $usuarios[$i]['id'],
                            "chat_group_id" => $request->chat_group_id
                        ]);
                    }
                }
                return $miembros;
            });

            $dataRe = $this->getCaso($caso_id);

            $log->logInfo(CasoController::class, 'Se actualizo con exito los miembros del caso #' . $caso_id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se actualizo con éxito', $dataRe));
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al actualizar los miembros del caso #' . $caso_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    public function editPrioridadCaso(Request $request, $caso_id)
    {
        $log = new Funciones();
        try {
            $caso = $request->all();

            DB::transaction(function () use ($caso, $caso_id, $request) {

                $caso = Caso::findOrFail($caso_id);

                // Obtener el old_values (valor antiguo)
                $valorAntiguo = $caso->prioridad;

                $caso->update([
                    "prioridad" => $request->prioridad,
                ]);

                // START Bloque de código que genera un registro de auditoría manualmente
                $audit = new Audits();
                $audit->user_id = Auth::id();
                $audit->event = 'updated';
                $audit->auditable_type = Caso::class;
                $audit->auditable_id = $caso->id;
                $audit->user_type = User::class;
                $audit->ip_address = $request->ip(); // Obtener la dirección IP del cliente
                $audit->url = $request->fullUrl();
                // Establecer old_values y new_values
                $audit->old_values = json_encode(['prioridad' => $valorAntiguo]); // json_encode para convertir en string ese array
                $audit->new_values = json_encode(['prioridad' => $caso->prioridad]); // json_encode para convertir en string ese array
                $audit->user_agent = $request->header('User-Agent'); // Obtener el valor del User-Agent
                $audit->accion = 'editPrioridad';
                $audit->caso_id = $caso->id;
                $audit->save();
                // END Auditoria

            });

            $data = $this->getCaso($caso_id);

            $log->logInfo(CasoController::class, 'Se actualizo con exito la prioridad del caso #' . $caso_id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se actualizo con éxito', $data));
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al actualizar la prioridad del caso #' . $caso_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    public function editarTipoCaso(Request $request, $caso_id)
    {
        $log = new Funciones();
        try {
            $caso = $request->all();

            DB::transaction(function () use ($caso, $caso_id, $request) {
                $caso = Caso::findOrFail($caso_id);

                // Obtener el old_values (valor antiguo)
                $casoAudit = TipoCaso::find($caso->tc_id); // Solo para el audits NADA MAS

                // Obtener el old_values (valor antiguo)
                $valorAntiguo = $casoAudit;

                $caso->update([
                    "tc_id" => $request->tc_id,
                ]);

                // START Bloque de código que genera un registro de auditoría manualmente
                $audit = new Audits();
                $audit->user_id = Auth::id();
                $audit->event = 'updated';
                $audit->auditable_type = Caso::class;
                $audit->auditable_id = $caso->id;
                $audit->user_type = User::class;
                $audit->ip_address = $request->ip(); // Obtener la dirección IP del cliente
                $audit->url = $request->fullUrl();
                // Establecer old_values y new_values
                $audit->old_values = json_encode($valorAntiguo); // json_encode para convertir en string ese array

                // Obtener el old_values (valor antiguo)
                $casoAuditNewValue = TipoCaso::find($caso->tc_id); // Solo para el audits NADA MAS

                $audit->new_values = json_encode($casoAuditNewValue); // json_encode para convertir en string ese array
                $audit->user_agent = $request->header('User-Agent'); // Obtener el valor del User-Agent
                $audit->accion = 'editTipoCaso';
                $audit->caso_id = $caso->id;
                $audit->save();
                // END Auditoria
            });

            $data = $this->getCaso($caso_id);

            $log->logInfo(CasoController::class, 'Se actualizo con exito el tipo_Caso del caso #' . $caso_id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se actualizo con éxito', $data));
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al actualizar el tipo_Caso del caso #' . $caso_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    public function editObservacion(Request $request, $caso_id)
    {
        $log = new Funciones();
        try {
            $caso = Caso::findOrFail($caso_id);

            // Obtener el old_values (valor antiguo)
            $valorAntiguo = $caso->descripcion;

            DB::transaction(function () use ($caso, $request, $valorAntiguo) {
                $caso->update([
                    "descripcion" => $request->descripcion
                ]);

                // START Bloque de código que genera un registro de auditoría manualmente
                $audit = new Audits();
                $audit->user_id = Auth::id();
                $audit->event = 'updated';
                $audit->auditable_type = Caso::class;
                $audit->auditable_id = $caso->id;
                $audit->user_type = User::class;
                $audit->ip_address = $request->ip(); // Obtener la dirección IP del cliente
                $audit->url = $request->fullUrl();
                // Establecer old_values y new_values
                $audit->old_values = json_encode(['descripcion' => $valorAntiguo]); // json_encode para convertir en string ese array
                $audit->new_values = json_encode(['descripcion' => $caso->descripcion]); // json_encode para convertir en string ese array
                $audit->user_agent = $request->header('User-Agent'); // Obtener el valor del User-Agent
                $audit->accion = 'editDescripcion';
                $audit->caso_id = $caso->id;
                $audit->save();
                // END Auditoria
            });

            $data = $this->getCaso($caso_id);

            $log->logInfo(CasoController::class, 'Se actualizo con exito la descripción del caso #' . $caso_id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se actualizó con éxito', $data));
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al actualizar la descripción del caso #' . $caso_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    public function reasignarCaso(Request $request)
    {
        $log = new Funciones();

        $caso_id = $request->input('caso_id');
        $audit = new Audits();
        try {
            $notificacion = DB::transaction(function () use ($request, $audit) {
                $caso_id = $request->input('caso_id');
                $estado_2 = $request->input('estado_2');
                // DESACTIVADO 07-nov: $user_anterior_id = $request->input('user_anterior_id');
                $fase_anterior_id = $request->input('fase_anterior_id');
                $fase_anterior_id_reasigna = $request->input('fase_anterior_id_reasigna');
                $tablero_anterior_id = $request->input('tablero_anterior_id');
                $dep_anterior_id = $request->input('dep_anterior_id');
                // DESACTIVADO 07-nov: $new_user_id = $request->input('new_user_id');
                // 07-nov: "Asignarme" (único que llama esta ruta) ya no manda su id: si no llega usuario, es el del token
                $new_user_id = $request->input('new_user_id') ?: auth('api')->id();
                $new_fase_id = $request->input('new_fase_id');
                $new_dep_id = $request->input('new_dep_id'); // 07-nov: no se usa (el front ya no lo manda)
                $new_tablero_id = $request->input('new_tablero_id');

                //try {
                $casoEnProceso = Caso::with(
                    'user',
                    'userCreador',
                    'clienteCrm',
                    'fase.tablero',
                    'estadodos',
                )->find($caso_id);

                // 07-nov: el usuario anterior es el asignado que tiene el caso en la base, no la copia del caso en el front
                $user_anterior_id = $casoEnProceso->user_id;

                if ($casoEnProceso->fas_id != $new_fase_id) {
                    $casoEnProceso->fecha_ingreso_fase = now(); // orden de llegada a la fase
                }
                $casoEnProceso->fas_id = $new_fase_id;
                $casoEnProceso->user_id = $new_user_id;
                $casoEnProceso->estado_2 = $estado_2;
                $casoEnProceso->bloqueado = false;
                $casoEnProceso->bloqueado_user = '';
                $casoEnProceso->fase_anterior_id_reasigna = $fase_anterior_id_reasigna;
                $casoEnProceso->fase_anterior_id = $fase_anterior_id;
                $casoEnProceso->user_anterior_id = $user_anterior_id;
                $casoEnProceso->save();
                $this->addRequerimientosFase($casoEnProceso->id, $casoEnProceso->fas_id, $casoEnProceso->user_creador_id, $casoEnProceso->tc_id);
                $emailController = new EmailDinamicoController();
                $emailController->sendEmailDinamico($caso_id, $casoEnProceso->fas_id);
                //$this->enviarCorreoCliente($caso_id);

                // Obtener el old_values (valor antiguo)
                $valorAntiguo = $casoEnProceso;
                $audit->old_values = json_encode($valorAntiguo); // json_encode para convertir en string ese array

                // start diferencia de tiempos en horas minutos y segundos
                $tipo = 1;
                $this->calcularTiemposCaso(
                    $casoEnProceso,
                    $casoEnProceso->id,
                    $casoEnProceso->estado_2,
                    $casoEnProceso->fas_id,
                    $tipo,
                    $casoEnProceso->user_id
                );
                // end diferencia de tiempos en horas minutos y segundos

                $miemExist = DB::select('SELECT * FROM crm.miembros where user_id = ? and caso_id = ?', [$new_user_id, $caso_id]);
                if (sizeof($miemExist) == 0) {
                    $miembro = new Miembros();
                    $miembro->user_id = $new_user_id;
                    $miembro->caso_id = $caso_id;
                    $miembro->save();
                }

                $noti = $this->getNotificacion(
                    'reasigno el caso #',
                    'Reasignar',
                    $casoEnProceso->user_anterior->name,
                    $casoEnProceso->id,
                    $casoEnProceso->user_id,
                    $casoEnProceso->fas_id,
                    $casoEnProceso->user->name
                );

                // START Bloque de código que genera un registro de auditoría manualmente
                $audit->user_id = Auth::id();
                $audit->event = 'updated';
                $audit->auditable_type = Caso::class;
                $audit->auditable_id = $casoEnProceso->id;
                $audit->user_type = User::class;
                $audit->ip_address = $request->ip(); // Obtener la dirección IP del cliente
                $audit->url = $request->fullUrl();
                $audit->user_agent = $request->header('User-Agent'); // Obtener el valor del User-Agent
                $audit->accion = 'reasignarCaso';
                $audit->caso_id = $casoEnProceso->id;

                return $noti;
            });

            $data = $this->getCaso($caso_id);
            if ($notificacion) {
                broadcast(new NotificacionesCrmEvent($notificacion));
            }

            broadcast(new ReasignarCasoEvent($data));

            // Establecer old_values y new_values
            $audit->new_values = json_encode($data); // json_encode para convertir en string ese array
            $audit->save();
            // END Auditoria

            $log->logInfo(CasoController::class, 'Se reasigno con exito el caso #' . $caso_id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se actualizo con éxito', $data));
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al reasignar el caso #' . $caso_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    public function respuestaCaso(Request $request)
    {
        $log = new Funciones();

        $estadoFormId = $request->input('estadoFormId');
        $casoId = $request->input('casoId');

        try {

            $formula = EstadosFormulas::find($estadoFormId);
            if (!$formula) {
                return response()->json(RespuestaApi::returnResultado('error', 'Error', 'La formula no existe.'));
            }

            $casoEnProceso = Caso::find($casoId);
            if (!$casoEnProceso) {
                return response()->json(RespuestaApi::returnResultado('error', 'Error', 'El caso no existe.'));
            }

            if ($casoEnProceso->fas_id != $formula->fase_id) {
                $casoEnProceso->fecha_ingreso_fase = now(); // orden de llegada a la fase
            }
            $casoEnProceso->fas_id = $formula->fase_id;
            $casoEnProceso->estado_2 = $formula->est_id_proximo;
            $casoEnProceso->save();
            $data = $this->getCaso($casoEnProceso->id);

            broadcast(new ReasignarCasoEvent($data));

            $log->logInfo(CasoController::class, 'Se actualizo con exito la respuesta del caso #' . $casoId);

            return response()->json(RespuestaApi::returnResultado('success', 'Se actualizó con éxito', $data));
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al actualizar la respuesta del caso #' . $casoId, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    public function depUserTablero($casoId)
    {
        $log = new Funciones();

        try {
            $tableros = Tablero::with('tableroUsuario.usuario')->where('estado', true)->get();
            $departamentos = DB::select("SELECT * from crm.departamento where estado = true");
            $fases = DB::select("SELECT * from crm.fase where estado = true");

            $estados = Estados::all();

            $depUserTablero = DB::select(
                'SELECT
            d.id as dep_anterior_id,
            t.id as tablero_anterior_id,
            c.fase_anterior_id,
            c.fase_anterior_id_reasigna,
            c.user_anterior_id,
            c.estado_2,
            c.fase_creacion_id,
            c.dep_creacion_id,
            c.tablero_creacion_id,
            c.user_creador_id,
            usant.usu_tipo
            from crm.caso c
            inner join crm.fase f on f.id = c.fase_anterior_id_reasigna
            inner join crm.tablero t on t.id = f.tab_id
            inner join crm.departamento d on d.id = t.dep_id
            inner join crm.users us on us.id = c.user_creador_id
            inner join crm.users usant on usant.id = c.user_anterior_id
            where c.id = ? limit 1;',
                [$casoId]
            );

            $data = (object) [
                "departamentos" => $departamentos,
                "tableros" => $tableros,
                "fases" => $fases,
                "estados" => $estados,
                "depUserTablero" => null
            ];

            if ($depUserTablero) {
                $data->depUserTablero = $depUserTablero[0];
            }

            $log->logInfo(CasoController::class, 'Exito depUserTablero');

            return response()->json(RespuestaApi::returnResultado('success', 'Exito', $data));
        } catch (\Throwable $e) {
            $log->logError(CasoController::class, 'Error depUserTablero', $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    public function getCaso($casoId)
    {
        $log = new Funciones();

        try {

            $tabId = DB::selectOne('SELECT t.id, t.nombre FROM crm.caso ca
            inner join crm.fase fa on fa.id = ca.fas_id
            inner join crm.tablero t on t.id = fa.tab_id
                where ca.id = ?', [$casoId]);

            //"nombre"	"cpp_id"	"cpp_estado"	"ecr_nombre"
            //"CASO # 2664"	542	9	"APROBADO"

            //VALIDAR CASO TERMINADO CUANDO TIENE UN CPEDIDO_PROFORMA DEL DYNAMO
            $this->validarEstadoOPMdynamo($casoId);
            $log->logInfo(CasoController::class, 'Se listo con exito el caso #' . $casoId);
            //$userLogin = Auth::id();
            //$user = DB::selectOne("SELECT usu_tipo FROM crm.users where id = ?", [$userLogin]);

            $caso = Caso::selectRaw("*, (CASE WHEN crm.caso.acc_publico = false THEN 'PUBLICO' ELSE 'PRIVADO' END) AS acceso_caso")
                ->with([
                    'user',
                    'userCreador',
                    'clienteCrm',
                    // 'resumen',
                    // 'tareas' => function ($query) use ($tabId) {
                    //     $query->where('tab_id', $tabId->id);
                    // },
                    'tareas2',
                    'actividad',
                    'Etiqueta',
                    // 'miembros.usuario.departamento',
                    'Galeria',
                    'Archivo',
                    'req_caso' => function ($query) {
                        $query->orderBy('id', 'asc')->orderBy('orden', 'asc');
                    },
                    'tablero',
                    'fase.tablero',
                    'estadodos',
                    // 'estadodos' => function ($query) {
                    //     $query->where('nombre', '!=', 'TERMINADO');
                    // },
                    'tipocaso' => function ($query) {
                        $query->select('*', DB::raw("
                            CASE 
                                WHEN categoria_caso = 2 THEN 'ACTIVIDAD'
                                WHEN categoria_caso = 3 THEN 'RECORDATORIO'
                                ELSE 'TABLERO'
                            END as categoria_caso_nombre"));
                    },
                    'tiempo_caso',
                    'agencia'
                ])->where('id', $casoId)->first();

            // 26-nov: perfil y comportamiento del cliente (la tarjeta los muestra y el WebSocket los lleva)
            Caso::ponerPerfilComportamiento($caso);

            return $caso;
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al listar el caso #' . $casoId, $e);
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    // 26-nov: comportamiento y tipo de cliente del caso para la cabecera del modal, con la misma regla de la tarjeta
    // (crm.fn_caso_perfil_comportamiento_listar). Liviano: no trae el caso completo.
    public function perfilComportamientoCaso($casoId)
    {
        $log = new Funciones();
        try {
            $caso = Caso::select('id')->find((int) $casoId);
            if (!$caso) {
                return response()->json(RespuestaApi::returnResultado('error', 'El caso no existe.', null));
            }
            Caso::ponerPerfilComportamiento($caso);

            return response()->json(RespuestaApi::returnResultado('success', 'Perfil y comportamiento del caso', [
                'perfil_cliente' => $caso->perfil_cliente,
                'comportamiento_cliente' => $caso->comportamiento_cliente,
                // 18-dic: la franja encima de los comentarios
                'ultima_respuesta' => $caso->ultima_respuesta,
            ]));
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al leer el perfil y el comportamiento del caso #' . $casoId, $e);
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo leer el perfil y el comportamiento del caso.', null));
        }
    }

    // 17-dic: la barra del cliente arriba de los tabs del caso: los 4 contadores y los otros casos activos para el aviso
    // (crm.fn_caso_resumen_cliente). Sin identificación en el caso, data = null.
    public function resumenClienteCaso($casoId)
    {
        $log = new Funciones();
        try {
            $fila = DB::selectOne('SELECT * FROM crm.fn_caso_resumen_cliente(?)', [(int) $casoId]);
            if (!$fila) {
                return response()->json(RespuestaApi::returnResultado('success', 'El caso no tiene cliente', null));
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Resumen del cliente del caso', [
                'total_casos' => (int) $fila->total_casos,
                'casos_activos' => (int) $fila->casos_activos,
                'referencias' => (int) $fila->referencias,
                'solicitudes' => (int) $fila->solicitudes,
                'otros_activos' => json_decode($fila->otros_activos ?? '[]', true) ?? [],
            ]));
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al leer el resumen del cliente del caso #' . $casoId, $e);
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo leer el resumen del cliente.', null));
        }
    }

    // 26-nov: las opciones de los filtros de comportamiento y tipo de cliente del Kanban y la lista (los catálogos y
    // SIN DATOS, crm.fn_caso_perfil_comportamiento_opciones)
    public function perfilComportamientoOpciones()
    {
        $log = new Funciones();
        try {
            $fila = DB::selectOne('SELECT crm.fn_caso_perfil_comportamiento_opciones() AS resultado');

            return response()->json(RespuestaApi::returnResultado('success', 'Opciones de los filtros', json_decode($fila->resultado, true)));
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al listar las opciones de comportamiento y tipo de cliente', $e);
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron cargar las opciones de los filtros.', null));
        }
    }

    public function validarEstadoOPMdynamo($casoId)
    {
        $cpedidoProforma = DB::selectOne("SELECT ca.nombre, cpp.cpp_id, cpp.cpp_estado, ec.ecr_nombre from crm.caso ca
                inner join public.cpedido_proforma cpp on cpp.cpp_id = ca.cpp_id
                inner join public.estado_credito ec on ec.ecr_id = cpp.cpp_estado
                where ca.id = ?
                order by ca.id", [$casoId]);
        if ($cpedidoProforma) {
            $tableroCaso = DB::selectOne("SELECT ta.nombre from crm.caso ca
                inner join crm.fase fa on fa.id = ca.fas_id
                inner join crm.tablero ta on ta.id = fa.tab_id
                where ca.id = ?", [$casoId]);
            if ($tableroCaso) {
                $parametro = DB::selectOne("SELECT p.valor from crm.parametro p where p.abreviacion = 'TABFACOPM'");
                if (stripos($parametro->valor, $tableroCaso->nombre) !== false) {
                    DB::update("UPDATE public.cpedido_proforma SET cpp_estado = 9 WHERE cpp_id = ?", [$cpedidoProforma->cpp_id]);
                }
            }
        }
    }

    public function getNotificacion($descripcion, $tipo, $usuarioAccion, $casoId, $userId, $faseId, $user_name_actual)
    {
        $log = new Funciones();
        try {
            $tabDepa = DB::select('SELECT t.id as tab_id, d.id as dep_id FROM crm.tablero t inner join crm.fase f on f.tab_id = t.id
            inner join crm.departamento d on d.id = t.dep_id
            where f.id = ? limit 1;', [$faseId]);

            $noti = Notificaciones::create([
                "titulo" => 'CRM NOTIFICACION',
                "descripcion" => $descripcion,
                "estado" => true,
                "color" => '#5DADE2',
                "caso_id" => $casoId,
                "dep_id" => sizeof($tabDepa) > 0 ? $tabDepa[0]->dep_id : null,
                "tipo" => $tipo,
                "usuario_accion" => $usuarioAccion,
                "usuario_destino_id" => $userId,
                "tab_id" => sizeof($tabDepa) > 0 ? $tabDepa[0]->tab_id : null,
            ]);

            $data = Notificaciones::with('caso.user', 'caso.miembros', 'tablero', 'user_destino')
                ->where('id', $noti->id)
                ->orderBy('id', 'DESC')->first();

            //     return $data;
            // } catch (\Throwable $th) {
            //     return null;
            // }

            $log->logInfo(CasoController::class, 'Se listo con exito la notificacion');

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al listar la notificacion', $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    public function testControl($casoId, $faseId, $userCreadorId)
    {
        $reqFase = DB::select(
            'SELECT rp.* from crm.Dequerimientos_predefinidos rp
                left join crm.requerimientos_caso rc on rc.caso_id = ? and rc.titulo = rp.nombre
                WHERE rc.titulo IS null and rp.fase_id = ?',
            [$casoId, $faseId]
        );
        $arrayTest = [];
        for ($i = 0; $i < sizeof($reqFase); $i++) {
            $reqCaso = new RequerimientoCaso();
            $reqCaso->form_control_name = Funciones::fun_obtenerAlfanumericos($reqFase[$i]->nombre);
            $reqCaso->user_requiere_id = $userCreadorId;
            $reqCaso->titulo = $reqFase[$i]->nombre;
            $reqCaso->fas_id = $reqFase[$i]->fase_id;
            $reqCaso->tab_id = $reqFase[$i]->tab_id;
            $reqCaso->tipo_campo = $reqFase[$i]->tipo;
            $reqCaso->caso_id = $casoId;
            $reqCaso->valor_lista = $reqFase[$i]->valor_lista;
            $reqCaso->requerido = $reqFase[$i]->requerido;

            if ($reqCaso->tipo_campo == 'lista') {
                $array = explode(';', $reqCaso->valor_lista);
                $nuevoArray = array();

                foreach ($array as $item) {
                    $objeto = array(
                        'id' => $item,
                        'valor' => $item
                    );
                    $nuevoArray[] = $objeto;
                }

                $reqCaso->valor_multiple = $nuevoArray;
            }

            if ($reqCaso->tipo_campo == 'lista agrupada') {
                $grupos = json_decode($reqCaso->valor_lista, true);
                $nuevoArray = array();

                if (is_array($grupos)) {
                    foreach ($grupos as $grupo) {
                        if (isset($grupo['items']) && is_array($grupo['items'])) {
                            foreach ($grupo['items'] as $item) {
                                $nuevoArray[] = array(
                                    'id' => $item,
                                    'valor' => $item,
                                    'grupo' => $grupo['grupo'] ?? '',
                                );
                            }
                        }
                    }
                }

                $reqCaso->valor_multiple = $nuevoArray;
            }
            array_push($arrayTest, $reqCaso);
            //echo ('$reqCaso: '.json_encode($reqCaso));
            //$reqCaso->save();
        }

        return response()->json($arrayTest);
    }

    public function addRequerimientosFase($casoId, $faseId, $userCreadorId, $tipo_caso_id)
    {

        /*---------******** ADD REQUERIMIENTOS AL CASO ********------------- */


        // $casorReqEquifa = DB::select("SELECT * from crm.requerimientos_caso rc where rc.caso_id = ? and tipo_campo = ?; ", [$casoId,'equifax']);

        // if($casorReqEquifa){
        //     //hacer esto si ya existe un requerimiento equifax
        //     $reqFase = DB::select(
        //         "SELECT rp.* from crm.requerimientos_predefinidos rp
        //         left join crm.requerimientos_caso rc on rc.caso_id = ? and rc.titulo = rp.nombre
        //         WHERE rc.titulo IS null and rp.fase_id = ?  and rp.tipo <> 'equifax' order by rp.orden asc",
        //         [$casoId, $faseId]
        //     );
        // }else{
        //     //hacer esto si todavia no tiene requerimiento equifax
        //     $reqFase = DB::select(
        //         'SELECT rp.* from crm.requerimientos_predefinidos rp
        //         left join crm.requerimientos_caso rc on rc.caso_id = ? and rc.titulo = rp.nombre
        //         WHERE rc.titulo IS null and rp.fase_id = ? order by rp.orden asc',
        //         [$casoId, $faseId]
        //     );
        // }
        $log = new Funciones();

        try {
            // funcion orginal de felipao | JGSJ
            // $reqFase = DB::select(
            //     'SELECT rp.* from crm.requerimientos_predefinidos rp
            //     left join crm.requerimientos_caso rc on rc.caso_id = ? and rc.titulo = rp.nombre
            //     WHERE rc.titulo IS null and rp.fase_id = ? order by rp.orden asc',
            //     [$casoId, $faseId]
            // );
            // 10-dic: también la copia de las excepciones que lo cambian (nace con ella; las de después no lo tocan).
            // QUITADO 11-dic (ya existía si el caso tenía CUALQUIER fila con ese título: un nombre repetido no llegaba):
            // $reqFase = DB::select(
            //     'SELECT req_pre.*, crm.fn_requerimientos_predefinidos_excepciones_copia(req_pre.id) AS excepciones_copia
            //                         from crm.requerimientos_predefinidos req_pre
            //                     left join crm.requerimientos_caso req_caso on req_caso.caso_id = ?
            //                         and req_caso.titulo = req_pre.nombre
            //                     WHERE req_caso.titulo IS null
            //                         and req_pre.fase_id = ?
            //                         and req_pre.tipo_caso_id = ?
            //                     order by req_pre.orden asc',
            //     [$casoId, $faseId, $tipo_caso_id]
            // );
            // 11-dic: ya existe si el caso tiene una fila de ESE predefinido. Las viejas (sin id, o de un predefinido borrado
            // o de otro tipo de caso) se comparan por título, como antes.
            $reqFase = DB::select(
                'SELECT req_pre.*, crm.fn_requerimientos_predefinidos_excepciones_copia(req_pre.id) AS excepciones_copia
                   FROM crm.requerimientos_predefinidos req_pre
                  WHERE req_pre.fase_id = ?
                    AND req_pre.tipo_caso_id = ?
                    AND NOT EXISTS (
                          SELECT 1
                            FROM crm.requerimientos_caso req_caso
                           WHERE req_caso.caso_id = ?
                             AND (req_caso.requerimientos_predefinidos_id = req_pre.id
                                  OR (req_caso.titulo = req_pre.nombre
                                      AND NOT EXISTS (SELECT 1
                                                        FROM crm.requerimientos_predefinidos otro
                                                       WHERE otro.id = req_caso.requerimientos_predefinidos_id
                                                         AND otro.tipo_caso_id = req_pre.tipo_caso_id))))
                  ORDER BY req_pre.orden ASC',
                [$faseId, $tipo_caso_id, $casoId]
            );

            // 11-dic: llaves del formulario que ya usa el caso. Un nombre repetido lleva _<id del predefinido> para no
            // compartir el campo en la pantalla; la primera queda igual.
            $llavesUsadas = array_flip(DB::table('crm.requerimientos_caso')->where('caso_id', $casoId)
                ->whereNotNull('form_control_name')->pluck('form_control_name')->all());

            // QUITADO 27-nov (ya no hay requerimientos automáticos): $hayAutomaticos = false;
            for ($i = 0; $i < sizeof($reqFase); $i++) {
                $reqCaso = new RequerimientoCaso();
                // QUITADO 11-dic (dos con el mismo nombre compartían la llave): $reqCaso->form_control_name = Funciones::fun_obtenerAlfanumericos($reqFase[$i]->nombre);
                $llave = Funciones::fun_obtenerAlfanumericos($reqFase[$i]->nombre);
                if (isset($llavesUsadas[$llave])) {
                    $llave .= '_' . $reqFase[$i]->id;
                }
                $llavesUsadas[$llave] = true;
                $reqCaso->form_control_name = $llave;
                $reqCaso->user_requiere_id = $userCreadorId;
                $reqCaso->titulo = $reqFase[$i]->nombre;
                $reqCaso->fas_id = $reqFase[$i]->fase_id;
                $reqCaso->tab_id = $reqFase[$i]->tab_id;
                $reqCaso->tipo_campo = $reqFase[$i]->tipo;
                $reqCaso->caso_id = $casoId;
                $reqCaso->requerido = $reqFase[$i]->requerido;
                $reqCaso->valor_lista = $reqFase[$i]->valor_lista;
                $reqCaso->orden = $reqFase[$i]->orden;
                $reqCaso->acc_publico = $reqFase[$i]->acc_publico;
                $reqCaso->desc_requerida = $reqFase[$i]->desc_requerida;
                $reqCaso->minimo = $reqFase[$i]->minimo;
                $reqCaso->maximo = $reqFase[$i]->maximo;
                $reqCaso->editable = $reqFase[$i]->editable;
                // 28-oct: las fases donde se habilita (texto integer[] de PostgreSQL); sin config, solo su fase.
                $reqCaso->fases_habilitadas = $reqFase[$i]->fases_habilitadas ?? ('{' . (int) $reqFase[$i]->fase_id . '}');
                // 06-nov: el dato que le manda al cotizador. No está en el fillable: desde el caso no se puede cambiar.
                $reqCaso->dato_cotizador = $reqFase[$i]->dato_cotizador ?? null;
                // 10-dic: de qué predefinido nace, su Visible y la copia de sus excepciones (fuera del fillable).
                $reqCaso->requerimientos_predefinidos_id = $reqFase[$i]->id;
                $reqCaso->visible = $reqFase[$i]->visible ?? true;
                $reqCaso->excepciones = $reqFase[$i]->excepciones_copia !== null
                    ? json_decode($reqFase[$i]->excepciones_copia, true)
                    : null;

                if ($reqCaso->tipo_campo == 'lista') {
                    $array = explode(';', $reqCaso->valor_lista);
                    $nuevoArray = array();
                    foreach ($array as $item) {
                        $objeto = array(
                            'id' => $item,
                            'valor' => $item
                        );
                        $nuevoArray[] = $objeto;
                    }
                    $reqCaso->valor_multiple = json_encode($nuevoArray);
                }

                if ($reqCaso->tipo_campo == 'lista agrupada') {
                    $grupos = json_decode($reqCaso->valor_lista, true);
                    $nuevoArray = array();
                    if (is_array($grupos)) {
                        foreach ($grupos as $grupo) {
                            if (isset($grupo['items']) && is_array($grupo['items'])) {
                                foreach ($grupo['items'] as $item) {
                                    $nuevoArray[] = array(
                                        'id' => $item,
                                        'valor' => $item,
                                        'grupo' => $grupo['grupo'] ?? '',
                                    );
                                }
                            }
                        }
                    }
                    $reqCaso->valor_multiple = json_encode($nuevoArray);
                }

                $reqCaso->marcado = $this->validarEnrolamiento($casoId, $reqFase[$i]->tipo);
                // QUITADO 27-nov (ya no hay requerimientos automáticos): nacían marcados y se calculaban al entrar a la fase.
                // if (in_array($reqCaso->tipo_campo, RequerimientoCaso::TIPOS_AUTOMATICOS, true)) {
                //     $reqCaso->marcado = true;
                //     $hayAutomaticos = true;
                // }
                $reqCaso->save();
            }

            // QUITADO 27-nov: if ($hayAutomaticos) { $this->calcularRequerimientosAutomaticos((int) $casoId); }

            $log->logInfo(CasoController::class, 'Se agregaron con exito los requerimientos de la fase ' . $faseId . ', en el caso #' . $casoId);
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al agregar los requerimientos de la fase ' . $faseId . ', en el caso #' . $casoId, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    // QUITADO 27-nov (ya no hay requerimientos automáticos; la función SQL se borró). Reactivar = descomentar.
    /*
    // Version 1.0
    // 06-nov: llena los requerimientos que calcula el sistema (crm.fn_requerimientos_caso_automaticos_calcular). Corre al entrar a
    // la fase y en Reintentar. Si falla, se registra y el caso sigue: dentro de la transacción de quien llama, DB::transaction es
    // un savepoint y no la deja abortada.
    public function calcularRequerimientosAutomaticos(int $casoId): void
    {
        $log = new Funciones();

        try {
            $u = auth('api')->user();
            $payload = json_encode([
                'caso_id' => $casoId,
                'auditoria' => [
                    'usuario_id' => $u->id ?? null,
                    'usuario_login' => $u->usu_alias ?? null,
                    'usuario_nombre' => $u ? trim(trim($u->surname ?? '') . ' ' . trim($u->name ?? '')) : null,
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                    'request_id' => (string) Str::uuid(),
                ],
            ], JSON_UNESCAPED_UNICODE);

            $fila = DB::transaction(fn () => DB::selectOne('SELECT crm.fn_requerimientos_caso_automaticos_calcular(?::jsonb) AS resultado', [$payload]));

            foreach (json_decode($fila->resultado, true)['errores'] ?? [] as $error) {
                $log->logError(CasoController::class, 'No se pudo calcular el requerimiento "' . $error['titulo'] . '" del caso #' . $casoId . ': ' . $error['mensaje']);
            }
        } catch (\Throwable $e) {
            $log->logError(CasoController::class, 'No se pudieron calcular los requerimientos automáticos del caso #' . $casoId, $e);
        }
    }
    */

    public function validarEnrolamiento($casoId, $tipoCampo)
    {

        $clienteCaso = Caso::find($casoId);
        if ($tipoCampo !== 'equifax') {
            return false;
        }
        if ($clienteCaso == null) {
            return false;
        }
        $cedula = $clienteCaso['clienteCrm']->ent_identificacion;
        if ($cedula == '1234567991') {
            return false;
        }
        //--El cliente ya esta enrolado?
        $clienteEnrolamiento = ClienteEnrolamiento::where('IdNumber', $cedula)->first();
        if ($clienteEnrolamiento) {
            return true;
        }

        return false;
    }

    public function validarClienteSolicitudCredito($entId)
    {
        $log = new Funciones();

        try {
            $data = DB::transaction(function () use ($entId) {

                //$cliente = DB::selectOne('SELECT * FROM crm.cliente WHERE ent_id = ?', [$entId]);
                $cliente = ClienteCrm::where('ent_id', $entId)->first();
                if ($cliente)
                    return $cliente;
                //entidad dinamo
                $entidadPublic = DB::selectOne('SELECT * FROM public.entidad WHERE ent_id = ?', [$entId]);
                //telefonos del cliente en el dinamo
                $telefonosCliDynamo = DB::selectOne("SELECT com.com_telefono1 as tel_1_trabajo_sc, com.com_telefono2 as tel_2,
	            (SELECT te.tel_numero
                FROM telefono te
                WHERE te.tel_id = ent.ent_telefono_principal) AS tel_domicilio_sc,
                ( SELECT array_to_string(array_agg(tel.tel_numero), ','::text) AS array_to_string
                FROM telefono_entidad te
                JOIN telefono tel ON te.tel_id = tel.tel_id
                WHERE te.ent_id = ent.ent_id) AS telefonos_adicionales
                FROM entidad ent
                inner join public.telefono telp on telp.tel_id = ent.ent_telefono_principal
                LEFT JOIN public.cliente cli ON cli.ent_id = ent.ent_id
                LEFT JOIN public.cliente_anexo cliane ON cliane.cli_id = cli.cli_id
                LEFT JOIN public.compania com ON cliane.com_id = com.com_id
                where ent.ent_identificacion = ?", [$entidadPublic->ent_identificacion]);
                //vista solicitud de credito datos del cliente
                $clienteSC = DB::selectOne("SELECT * FROM crm.av_solicitud_credito WHERE ent_id = ?", [$entId]);
                //cliente conyuge
                $clienteConyuge = DB::selectOne(" SELECT 'CED'::text AS tipodocumento,
                    cliane.cliane_identificacion_conyuge AS numerodocumento,
                    split_part(btrim(cliane.cliane_nombre_conyuge::text), ' '::text, 1) AS apellidopaterno,
                    split_part(btrim(cliane.cliane_nombre_conyuge::text), ' '::text, 2) AS apellidomaterno,
                    split_part(btrim(cliane.cliane_nombre_conyuge::text), ' '::text, 3) AS primernombre,
                    cliane.cliane_fecha_nacimiento_conyuge AS fecha_nacimiento,
	                    CASE
                        WHEN cliane.cliane_sexo_conyuge::text = 4::text THEN 'M'::text
                        WHEN cliane.cliane_sexo_conyuge::text = 5::text THEN 'F'::text
                        ELSE 'F'::text
                    END AS sexo
                    FROM entidad ent
                    LEFT JOIN cliente cli ON cli.ent_id = ent.ent_id
                    LEFT JOIN cliente_anexo cliane ON cliane.cli_id = cli.cli_id
                    where ent.ent_id = ? and cliane.cliane_identificacion_conyuge <> null", [$entId]);

                //crear nuevo cliente
                $nuevoCliente = new ClienteCrm();
                $nuevoCliente->ent_id = $entidadPublic->ent_id;
                $nuevoCliente->tipo_identificacion = $entidadPublic->ent_tipo_identificacion;
                $nuevoCliente->identificacion = $entidadPublic->ent_identificacion;
                $nuevoCliente->nombres = $entidadPublic->ent_nombres;
                $nuevoCliente->apellidos = $entidadPublic->ent_apellidos;
                $nuevoCliente->nombre_comercial = $entidadPublic->ent_apellidos . ' ' . $entidadPublic->ent_nombres;
                $nuevoCliente->fechanacimiento = $entidadPublic->ent_fechanacimiento;
                $nuevoCliente->email = $entidadPublic->ent_email;

                if ($clienteSC) {
                    $nuevoCliente->pai_nombre = $clienteSC->pai_nombre;
                    $nuevoCliente->ctn_nombre = $clienteSC->ctn_nombre;
                    $nuevoCliente->prq_nombre = $clienteSC->prq_nombre;
                    $nuevoCliente->prv_nombre = $clienteSC->prv_nombre;
                    $nuevoCliente->nivel_educacion = $clienteSC->nivel_educacion;
                    $nuevoCliente->cactividad_economica = $clienteSC->cactividad_economica;
                    $nuevoCliente->numero_dependientes = $clienteSC->numero_dependientes;
                    $nuevoCliente->nombre_empresa = $clienteSC->nombre_empresa;
                    $nuevoCliente->tipo_empresa = $clienteSC->tipo_empresa;
                    $nuevoCliente->direccion = $clienteSC->direccion;
                    $nuevoCliente->numero_casa = $clienteSC->numero_casa;
                    $nuevoCliente->calle_secundaria = $clienteSC->calle_secundaria;
                    $nuevoCliente->referencias_direccion = $clienteSC->referencias_direccion;
                    $nuevoCliente->trabajo_direccion = $clienteSC->trabajo_direccion;
                    $nuevoCliente->fecha_ingreso = $clienteSC->fecha_ingreso;
                    $nuevoCliente->ingresos_totales = $clienteSC->ingresos_totales;
                    $nuevoCliente->gastos_totales = $clienteSC->gastos_totales;
                    $nuevoCliente->activos_totales = $clienteSC->activos_totales;
                    $nuevoCliente->pasivos_totales = $clienteSC->pasivos_totales;
                }

                if ($clienteConyuge) {
                    $nuevoCliente->cedula_conyuge = $clienteConyuge->numerodocumento;
                    $nuevoCliente->nombres_conyuge = $clienteConyuge->primernombre;
                    $nuevoCliente->apellidos_conyuge = $clienteConyuge->apellidopaterno . ' ' . $clienteConyuge->apellidomaterno;
                    $nuevoCliente->sexo_conyuge = $clienteConyuge->sexo;
                    $nuevoCliente->fecha_nacimiento_conyuge = $clienteConyuge->fecha_nacimiento;
                }

                $nuevoCliente->save();

                if ($telefonosCliDynamo != null) {
                    if ($telefonosCliDynamo->tel_1_trabajo_sc) {
                        $telefonoCliente = new TelefonosCliente();
                        $telefonoCliente->cli_id = $nuevoCliente->id;
                        $telefonoCliente->numero_telefono = $telefonosCliDynamo->tel_1_trabajo_sc;
                        $telefonoCliente->tipo_telefono = "No Definido";
                        $telefonoCliente->save();
                    }

                    if ($telefonosCliDynamo->tel_2) {
                        $telefonoCliente = new TelefonosCliente();
                        $telefonoCliente->cli_id = $nuevoCliente->id;
                        $telefonoCliente->numero_telefono = $telefonosCliDynamo->tel_2;
                        $telefonoCliente->tipo_telefono = "No Definido";
                        $telefonoCliente->save();
                    }

                    if ($telefonosCliDynamo->tel_domicilio_sc) {
                        $telefonoCliente = new TelefonosCliente();
                        $telefonoCliente->cli_id = $nuevoCliente->id;
                        $telefonoCliente->numero_telefono = $telefonosCliDynamo->tel_domicilio_sc;
                        $telefonoCliente->tipo_telefono = "No Definido";
                        $telefonoCliente->save();
                    }

                    if ($telefonosCliDynamo->telefonos_adicionales) {
                        $telefonosAdicionales = $telefonosCliDynamo->telefonos_adicionales;
                        $telefonosAdicionalesArray = explode(',', $telefonosAdicionales);
                        foreach ($telefonosAdicionalesArray as $telefono) {
                            $telefonoCliente = new TelefonosCliente();
                            $telefonoCliente->cli_id = $nuevoCliente->id;
                            $telefonoCliente->numero_telefono = $telefono;
                            $telefonoCliente->tipo_telefono = "No Definido";
                            $telefonoCliente->save();
                        }
                    }
                }

                $clienteReferencias = DB::select("SELECT
		    split_part(btrim(refane.refane_nombre::text), ' '::text, 2) AS refane2_apellpa,
			CASE
				WHEN length(split_part(btrim(refane.refane_nombre::text), ' '::text, 3)) > 0 THEN split_part(btrim(refane.refane_nombre::text), ' '::text, 3)
				ELSE 'SN'::text
			END AS refane2_apellma,
		    split_part(btrim(refane.refane_nombre::text), ' '::text, 1) AS refane2_nombre,
		    refane.refane_nombre,
            ( SELECT fa_datos_cliente('accion'::character varying, refane.refane_descripcion) AS fa_datos_cliente) AS refane_parentesco,
            refane.refane_direccion,
            refane.refane_numero_telefono,
            refane.refane_numero_telefono2,
            refane.refane_numero_telefono3
            from public.entidad ent
            inner join public.referencias_anexo refane on refane.ent_id = ent.ent_id
            where ent.ent_id = ? ", [$entId]);
                if ($clienteReferencias) {
                    foreach ($clienteReferencias as $ref) {
                        $nuevaRef = new ReferenciasCliente();
                        $nuevaRef->cli_id = $nuevoCliente->id;
                        $nuevaRef->ent_id = $nuevoCliente->ent_id;
                        $nuevaRef->nombre1 = $ref->refane2_nombre;
                        $nuevaRef->apellido1 = $ref->refane2_apellpa;
                        $nuevaRef->apellido2 = $ref->refane2_apellma;
                        $nuevaRef->nombre_comercial = $ref->refane_nombre;
                        $nuevaRef->parentesco = $ref->refane_parentesco;
                        $nuevaRef->direccion = $ref->refane_direccion;
                        $nuevaRef->estado = true;
                        $nuevaRef->save();
                        //telefono 1
                        if ($ref->refane_numero_telefono) {
                            $telefonoRef = new TelefonosReferencias();
                            $telefonoRef->ref_id = $nuevaRef->id;
                            $telefonoRef->numero_telefono = $ref->refane_numero_telefono;
                            $telefonoRef->tipo_telefono = "No Definido";
                            $telefonoRef->save();
                        }
                        //telefono 2
                        if ($ref->refane_numero_telefono2) {
                            $telefonoRef = new TelefonosReferencias();
                            $telefonoRef->ref_id = $nuevaRef->id;
                            $telefonoRef->numero_telefono = $ref->refane_numero_telefono2;
                            $telefonoRef->tipo_telefono = "No Definido";
                            $telefonoRef->save();
                        }
                        //telefono 3
                        if ($ref->refane_numero_telefono3) {
                            $telefonoRef = new TelefonosReferencias();
                            $telefonoRef->ref_id = $nuevaRef->id;
                            $telefonoRef->numero_telefono = $ref->refane_numero_telefono3;
                            $telefonoRef->tipo_telefono = "No Definido";
                            $telefonoCliente->save();
                        }
                    }
                }

                $resul = ClienteCrm::with('telefonos', 'referencias.telefonos')->find($nuevoCliente->id);
                return $resul;
            });

            $log->logInfo(CasoController::class, 'Exito al validar el cliente en la solicitud de credito');

            return $data;
        } catch (\Throwable $e) {
            $log->logError(CasoController::class, 'Error al validar el cliente en la solicitud de credito', $e);

            return $e;
        }
    }

    public function calcularTiemposCaso($caso, $caso_id, $estado_2, $fase_id, $tipo, $user_id)
    {
        $log = new Funciones();

        // Tipo
        // 1 reasignacion manual
        // 2 automatica por formulas
        // 3 cambio de fase

        try {
            DB::transaction(function () use ($caso, $caso_id, $estado_2, $fase_id, $tipo, $user_id) {

                // Consulta si ya existe un registro con el mismo caso_id
                $registroAnterior = ControlTiemposCaso::where('caso_id', $caso_id)->latest()->first();

                if ($registroAnterior) {

                    $faseNueva = Fase::where('id', $fase_id)->with('tablero')->first();
                    $userNuevo = User::where('id', $user_id)->first();

                    // Crear un nuevo registro en ControlTiemposCaso
                    $nuevoRegistro = ControlTiemposCaso::create([
                        "caso_id" => $caso_id,
                        "est_caso_id" => $estado_2,
                        "estado_caso" => $caso->estadodos->nombre,
                        "resultado_estado_id" => $caso->estadodos->resultado_estado_id, // 12-dic: el resultado del momento
                        "tiempo_cambio" => '00:00:00',
                        "fase" => $faseNueva->nombre,
                        "fase_id" => $fase_id,
                        "tipo" => $tipo,
                        "user_id" => $user_id,
                        "usuario" => $userNuevo->usu_alias,
                        "tab_id" => $faseNueva->tablero->id,
                        "tablero" => $faseNueva->tablero->nombre,
                    ]);

                    $this->editCalcularTiemposCaso($nuevoRegistro->caso_id);  // calculamos los tiempos de caso pero como las dos horas del sistema y del nuevo caso son la misma por eso me da 00:00:00

                    // Convierte las fechas a objetos Carbon para manejar la zona horaria
                    $created_at_actual = Carbon::parse($nuevoRegistro->created_at);
                    $created_at_anterior = Carbon::parse($registroAnterior->created_at);

                    // Calcula la diferencia de tiempo en segundos
                    $diferenciaSegundos = $created_at_actual->diffInSeconds($created_at_anterior);

                    // Calcula las horas, minutos y segundos
                    $horas = floor($diferenciaSegundos / 3600);
                    $diferenciaSegundos %= 3600;
                    $minutos = floor($diferenciaSegundos / 60);
                    $segundos = $diferenciaSegundos % 60;

                    // Formatea la diferencia de tiempo en formato TIME (HH:MM:SS)
                    $tiempoCambio = sprintf("%02d:%02d:%02d", $horas, $minutos, $segundos);

                    // Actualiza el nuevo registro con el tiempo_cambio calculado
                    $registroAnterior->update([
                        "tiempo_cambio" => $tiempoCambio,
                    ]);
                } else {

                    // start diferencia de tiempos en horas minutos y segundos
                    $casoNuevo = ControlTiemposCaso::create([
                        "caso_id" => $caso->id,
                        "est_caso_id" => $caso->estado_2,
                        "estado_caso" => $caso->estadodos->nombre,
                        "resultado_estado_id" => $caso->estadodos->resultado_estado_id, // 12-dic: el resultado del momento
                        "tiempo_cambio" => '00:00:00',
                        "fase" => $caso->fase->nombre,
                        "fase_id" => $caso->fas_id,
                        "tipo" => $tipo,
                        "user_id" => $caso->user_id,
                        "usuario" => $caso->user->usu_alias,
                        "tab_id" => $caso->tablero->id,
                        "tablero" => $caso->tablero->nombre,
                    ]);
                    // end diferencia de tiempos en horas minutos y segundos

                    $this->editCalcularTiemposCaso($casoNuevo->caso_id); // calculamos los tiempos de caso pero como las dos horas del sistema y del nuevo caso son la misma por eso me da 00:00:00

                }
            });

            $log->logInfo(CasoController::class, 'Exito al calcular los tiempos del caso #' . $caso_id);
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al calcular los tiempos del caso #' . $caso_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    public function editCalcularTiemposCaso($caso_id)
    {
        $log = new Funciones();

        try {
            $data = DB::transaction(function () use ($caso_id) {

                $ultimoRegistro = ControlTiemposCaso::where('caso_id', $caso_id)->latest()->first();


                //echo ('$ultimoRegistro: '.json_encode($ultimoRegistro));

                // if($ultimoRegistro == null){
                //     return;
                // }


                // Convierte las fechas a objetos Carbon para manejar la zona horaria
                $created_at_actual = Carbon::parse($ultimoRegistro->created_at);
                $horaSistema = Carbon::parse(date('H:i:s'));

                // Calcula la diferencia de tiempo en segundos
                $diferenciaSegundos = $created_at_actual->diffInSeconds($horaSistema);

                // Calcula las horas, minutos y segundos
                $horas = floor($diferenciaSegundos / 3600);
                $diferenciaSegundos %= 3600;
                $minutos = floor($diferenciaSegundos / 60);
                $segundos = $diferenciaSegundos % 60;

                // Formatea la diferencia de tiempo en formato TIME (HH:MM:SS)
                $tiempoCambio = sprintf("%02d:%02d:%02d", $horas, $minutos, $segundos);

                // Actualiza el nuevo registro con el tiempo_cambio calculado
                $ultimoRegistro->update([
                    "tiempo_cambio" => $tiempoCambio,
                ]);

                return $ultimoRegistro;
            });

            $log->logInfo(CasoController::class, 'Se actualizo con exito el tiempo del caso #' . $caso_id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se actualizó con éxito', $data));
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al actualizar el tiempo del caso #' . $caso_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    public function addCasoOPMICreativa($cppId)
    {
        $log = new Funciones();

        try {

            $opm = DB::selectOne("SELECT
              cli.cli_id,
              ent.ent_id,
              (cti.cti_sigla || '-'|| alm.alm_codigo || '-' || pve.pve_numero ||'-' || cpp.cpp_numero) as comprobante,
              cpp.emp_id
              from cpedido_proforma cpp
              join public.cliente cli on cli.cli_id = cpp.cli_id
              join public.entidad ent on ent.ent_id = cli.ent_id
              inner join public.ctipocom cti on cti.cti_id = cpp.cti_id
              inner join public.puntoventa pve on pve.pve_id = cpp.pve_id
              inner join public.almacen alm on alm.alm_id = pve.alm_id
              where cpp.cpp_id = ? ", [$cppId]);

            if (!$opm) {
                return null;
            }
            //--- Configuracion del destino del caso
            $configuracion = DB::selectOne("SELECT tcf.* from crm.tipo_caso tc
            inner join crm.tipo_caso_formulas tcf on tcf.tc_id = tc.id
            where tc.nombre = 'SOLICITUD DE CREDITO APP MOVIL' and tc.estado = true limit 1;");

            if ($configuracion && $opm) {





                //--- Add miembros administradores del tablero
                $miembrosAdminTablero = DB::select('SELECT u.id from crm.tablero_user tu
                inner join crm.users u on u.id = tu.user_id
                where tu.tab_id = ? and u.usu_tipo in (2,3);', [$configuracion->tab_id]);
                $miembros = [];
                foreach ($miembrosAdminTablero as $miembro) {
                    array_push($miembros, $miembro->id);
                }





                // usuario de acuerdo al empleado existe en el tablero
                $usuarioCreador = DB::selectOne("SELECT us.id as user_id, tu.tab_id  FROM crm.users us
                left join crm.tablero_user tu on tu.user_id = us.id
                where emp_id = ? and tu.tab_id = ?", [$opm->emp_id, $configuracion->tab_id]);
                //se agrega el usuario
                array_push($miembros, $usuarioCreador ? $usuarioCreador->user_id : $configuracion->user_id);
                // Fecha actual
                $fechaActual = Carbon::now();

                // Separar las horas, minutos y segundos
                list($horas, $minutos, $segundos) = explode(':', $configuracion->tiempo_vencimiento);

                // Sumar las horas, minutos y segundos
                $fechaVencimiento = ($fechaActual->addHours($horas)->addMinutes($minutos)->addSeconds($segundos))->format('Y-m-d H:i:s');

                $objetoJson = (object) [
                    "id" => null,
                    "fas_id" => $configuracion->fase_id,
                    "nombre" => 'Solicitud de credito aplicación movil)',
                    "descripcion" => 'Pedido:' . $opm->comprobante . ', generado desde la aplicacion',
                    "estado" => $configuracion->estado,
                    "orden" => 1,
                    "ent_id" => $opm->ent_id,
                    "user_id" => $usuarioCreador ? $usuarioCreador->user_id : $configuracion->user_id,
                    "prioridad" => $configuracion->prioridad,
                    "fecha_vencimiento" => $fechaVencimiento,
                    "fase_anterior_id" => $configuracion->fase_id,
                    "user" => null,
                    "entidad" => null,
                    "miembros" => $miembros,
                    "comentarios" => null,
                    "resumen" => null,
                    "bloqueado" => false,
                    "bloqueado_user" => "",
                    "tar_id" => null,
                    "ctt_id" => null,
                    "tareas" => null,
                    "tc_id" => $configuracion->tc_id,
                    "tableroId" => $configuracion->tab_id,
                    "estado_2" => $configuracion->estado_2,
                    "fase_creacion_id" => $configuracion->fase_id,
                    "tablero_creacion_id" => $configuracion->tab_id,
                    "dep_creacion_id" => $configuracion->dep_id,
                    "fase_anterior_id_reasigna" => $configuracion->fase_id,
                    "user_anterior_id" => $usuarioCreador ? $usuarioCreador->user_id : $configuracion->user_id,
                    "user_creador_id" => $usuarioCreador ? $usuarioCreador->user_id : $configuracion->user_id,
                    "cpp_id" => $cppId,
                ];
                $dataEmail = CPedidoProforma::with('dpedidoProforma')->where('cpp_id', $cppId)->first();
                $emailCliente = DB::selectOne('select ent_email from entidad where ent_id = ?', [$opm->ent_id]);
                //$email = "sistemas.cuenca.ae@gmail.com"; // $data->email pero como aqui no se va a llamar desde este metodo cuando se llame el metodo hay que porner el email del cliente
                if (!$emailCliente) {
                    $t = new EmailController();
                    $t->send_email("sistemas.cuenca.ae@gmail.com", $dataEmail);
                } else {
                    $t = new EmailController();
                    $t->send_email($emailCliente->ent_email, $dataEmail);
                }


                $requestData = json_decode(json_encode($objetoJson), true);
                $request = new Request($requestData);

                $log->logInfo(CasoController::class, 'Se creo con exito el caso desde la App');

                // DESACTIVADO 07-nov: return $this->add($request);
                // 07-nov: alta interna: el creador es el empleado del pedido (o el de la fórmula), no el usuario del token
                return $this->addInterno($request);
            } else {
                $log->logError(CasoController::class, 'No se creo el caso, porque falta la configuracion de destino del caso o el OPM');
                return null;
            }
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al crear caso desde la App', $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    // public function enviarCorreoCliente($casoId){
    //     if ($sendEmail) {
    //         if ($sendEmail->auto) {
    //             $emailController = new EmailController();
    //             $emailController->send_emailCambioFase($sendEmail->caso_id, $sendEmail->fase_id, $sendEmail->nombre_cliente);
    //         }
    //     };
    // }

    public function listHistorialCaso($caso_id)
    {
        $log = new Funciones();

        try {
            $data = ControlTiemposCaso::where('caso_id', $caso_id)->orderBy('id', 'ASC')->get();

            $log->logInfo(CasoController::class, 'Se listo con exito el historial del caso #' . $caso_id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al listar el historial del caso #' . $caso_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    public function listHistorialCasoAgrupadoTablero($caso_id)
    {
        $log = new Funciones();

        try {
            $data = ControlTiemposCaso::where('caso_id', $caso_id)
                ->select(
                    'tablero',
                    DB::raw('SUM(tiempo_cambio) as tiempo_cambio')
                )
                ->groupBy('tablero')
                ->orderBy('tablero', 'ASC')
                ->get();

            $log->logInfo(CasoController::class, 'Se listo con exito el historial del caso #' . $caso_id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al listar el historial del caso #' . $caso_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    public function actualizarCaso(Request $request, $casoId, $tabId)
    {
        $log = new Funciones();

        try {
            // DESACTIVADO 07-nov: $casoData = $request->all();
            // 07-nov: Reasignar caso manda el caso entero; solo se acepta el usuario asignado que eligió. Creador, agencia,
            // zona, estado, fase y lo demás ya no se toman del body (la copia del front puede estar vieja).
            $casoData = $request->only(['user_id']);

            if (!$casoId) {
                $log->logError(CasoController::class, 'El caso #' . $casoId . ' no existe' . $casoId);

                return response()->json(RespuestaApi::returnResultado('error', 'Error', 'El caso no existe'));
            }

            $caso = Caso::find($casoId);

            if ($caso) {
                // 07-nov (revisión): foto del caso en la base ANTES del cambio, para la auditoría. La Bitácora del caso arma
                // "Reasignó el caso de X a Y" con old_values.user y old_values.fase.tablero (lee old_values.user.name sin "?."):
                // antes old_values era el caso entero que mandaba el front; ahora el front manda solo user_id y, sin esta foto,
                // la Bitácora de ese caso fallaba en el navegador.
                $casoAntes = Caso::with(['user', 'fase.tablero', 'estadodos'])->find($casoId);
                // 07-nov: el anterior es el asignado que tiene el caso en la base, no el que manda el front
                $casoData['user_anterior_id'] = $caso->user_id;
                $caso->update($casoData);
                $tipo = 1;
                $this->calcularTiemposCaso(
                    $caso,
                    $caso->id,
                    $caso->estado_2,
                    $caso->fas_id,
                    $tipo,
                    $caso->user_id
                );
                $data = $this->getCaso($casoId);
                $robot = new RobotCasoController();
                $robot->addMiembro($data->user_id, $casoId, $tabId);
                broadcast(new TableroEvent($data));
                $log->logInfo(CasoController::class, 'Se actualizo con exito el caso #' . $casoId);

                // START Bloque de código que genera un registro de auditoría manualmente
                $audit = new Audits();
                // Obtener el old_values (valor antiguo)
                // DESACTIVADO 07-nov (revisión): $valorAntiguo = $casoData; (ahora $casoData es solo user_id y user_anterior_id)
                $valorAntiguo = $casoAntes; // 07-nov (revisión): el caso de la base antes del cambio, con user y fase.tablero
                $audit->old_values = json_encode($valorAntiguo); // json_encode para convertir en string ese array

                $audit->user_id = Auth::id();
                $audit->event = 'updated';
                $audit->auditable_type = Caso::class;
                $audit->auditable_id = $casoId;
                $audit->user_type = User::class;
                $audit->ip_address = $request->ip(); // Obtener la dirección IP del cliente
                $audit->url = $request->fullUrl();
                $audit->user_agent = $request->header('User-Agent'); // Obtener el valor del User-Agent
                $audit->accion = 'reasignarCaso';
                $audit->caso_id = $casoId;
                // Establecer old_values y new_values
                $audit->new_values = json_encode($data); // json_encode para convertir en string ese array
                $audit->save();
                // END Auditoria

                return response()->json(RespuestaApi::returnResultado('success', 'Se actualizo con éxito', $data));
            }

            $log->logError(CasoController::class, 'El caso #' . $casoId . ' no existe' . $casoId);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', 'El caso no existe'));
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al actualizar el caso #' . $casoId, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    // public function asignarmeCaso($casoId, $userId)
    // {
    //     try {
    //         $dataCaso = Caso::find($casoId);
    //         if ($dataCaso) {
    //             $robot = new RobotCasoController();
    //             $robot->addMiembro($userId, $casoId);
    //             $dataCaso->user_id = $userId;
    //             $dataCaso->save();
    //             $caso = $this->getCaso($casoId);
    //             broadcast(new TableroEvent($caso));
    //             return response()->json(RespuestaApi::returnResultado('success', 'Se actualizo con éxito', $caso));
    //         }
    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', 'El caso no existe'));
    //     } catch (Exception $e) {
    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
    //     }
    // }

    public function getCasoFormulario()
    {
        $casos = Caso::with('formValores.campoValores.campo.formSeccion.formulario')->get();
        return response($casos);
    }

    public function deleteCasoById($caso_id)
    {
        $log = new Funciones();
        try {
            $dataCaso = $this->getCaso($caso_id);

            $data = DB::transaction(function () use ($caso_id) {
                // eliminar respuestas del formulario del caso
                $formId2 = DB::table('crm.caso')
                    ->where('id', $caso_id)
                    ->value('form_id2');

                // Proformas del caso: aportes, productos y proforma
                $delete_dproforma_aporte = DB::delete("DELETE FROM ventas.dproforma_aporte where dproforma_id in (SELECT d.id FROM ventas.dproforma d inner join ventas.cproforma c on c.id = d.cproforma_id where c.caso_id = ?)", [$caso_id]);
                $delete_dproforma = DB::delete("DELETE FROM ventas.dproforma where cproforma_id in (SELECT id FROM ventas.cproforma where caso_id = ?)", [$caso_id]);
                $delete_cproforma = DB::delete("DELETE FROM ventas.cproforma where caso_id = ?", [$caso_id]);

                // Precalifica: primero se suelta del caso, porque los dos se apuntan entre sí
                $update_caso_precalifica = DB::update("UPDATE crm.caso SET precalifica_id = null where id = ?", [$caso_id]);
                $delete_precalifica_motivo_rechazo = DB::delete("DELETE FROM ventas.precalifica_motivo_rechazo where precalifica_id in (SELECT id FROM ventas.precalifica where caso_id = ?)", [$caso_id]);
                $delete_precalifica = DB::delete("DELETE FROM ventas.precalifica where caso_id = ?", [$caso_id]);

                // Solicitud de crédito
                $delete_solicitud_credito = DB::delete("DELETE FROM crm.solicitud_credito where caso_id = ?", [$caso_id]);
                $delete_solicitudes_credito_telefonos = DB::delete("DELETE FROM crm.solicitudes_credito_telefonos where solicitud_credito_id in (SELECT id FROM crm.solicitudes_credito where caso_id = ?)", [$caso_id]);
                $delete_solicitudes_credito_direcciones = DB::delete("DELETE FROM crm.solicitudes_credito_direcciones where solicitud_credito_id in (SELECT id FROM crm.solicitudes_credito where caso_id = ?)", [$caso_id]);
                $delete_solicitudes_credito_referencias = DB::delete("DELETE FROM crm.solicitudes_credito_referencias where solicitud_credito_id in (SELECT id FROM crm.solicitudes_credito where caso_id = ?)", [$caso_id]);
                $delete_solicitudes_credito = DB::delete("DELETE FROM crm.solicitudes_credito where caso_id = ?", [$caso_id]);

                // Formularios
                $delete_form_campo_valor = DB::delete("DELETE FROM crm.form_campo_valor where valor_id in (SELECT id FROM crm.form_valor where caso_id = ?)", [$caso_id]);
                $delete_form_valor = DB::delete("DELETE FROM crm.form_valor where caso_id = ?", [$caso_id]);
                $delete_formulario_estatico = DB::delete("DELETE FROM crm.formulario_estatico where caso_id = ?", [$caso_id]);

                $delete_cliente_enrolamiento = DB::delete("DELETE FROM crm.cliente_enrolamiento where caso_id = ?", [$caso_id]);
                $delete_temp_enrolamiento_cliente = DB::delete("DELETE FROM crm.temp_enrolamiento_cliente where caso_id = ?", [$caso_id]);
                $delete_requerimientos_caso = DB::delete("DELETE FROM crm.requerimientos_caso where caso_id = ?", [$caso_id]);
                $delete_estados_formulas_respuestas = DB::delete("DELETE FROM crm.estados_formulas_respuestas where caso_id = ?", [$caso_id]);

                // Las fotos de salud (10) y tutoriales (11) no se borran: solo se sueltan del caso
                $update_galerias = DB::update("UPDATE crm.galerias SET caso_id = null where tipo_gal_id IN (10, 11) and caso_id = ?", [$caso_id]);
                $delete_galerias = DB::delete("DELETE FROM crm.galerias where caso_id = ?", [$caso_id]);
                $delete_archivos = DB::delete("DELETE FROM crm.archivos where caso_id = ?", [$caso_id]);
                $delete_archivo_cliente = DB::delete("DELETE FROM crm.archivo_cliente where caso_id = ?", [$caso_id]);
                $delete_notificaciones = DB::delete("DELETE FROM crm.notificaciones where caso_id = ?", [$caso_id]);
                $delete_tareas = DB::delete("DELETE FROM crm.tareas where caso_id = ?", [$caso_id]);
                $delete_tareas2 = DB::delete("DELETE FROM crm.tareas2 where caso_id = ?", [$caso_id]);
                $delete_actividad = DB::delete("DELETE FROM crm.actividad where caso_id = ?", [$caso_id]);
                $delete_dtipo_actividad = DB::delete("DELETE FROM crm.dtipo_actividad where caso_id = ?", [$caso_id]);
                $delete_gestion_caso = DB::delete("DELETE FROM crm.gestion_caso where caso_id = ?", [$caso_id]);
                $delete_miembros = DB::delete("DELETE FROM crm.miembros where caso_id = ?", [$caso_id]);
                $delete_comentarios = DB::delete("DELETE FROM crm.comentarios where caso_id = ?", [$caso_id]);
                $delete_etiquetas = DB::delete("DELETE FROM crm.etiquetas where caso_id = ?", [$caso_id]);
                $delete_nota = DB::delete("DELETE FROM crm.nota where caso_id = ?", [$caso_id]);

                // Solo el enlace con la factura; la factura no se toca
                $delete_caso_comprobante = DB::delete("DELETE FROM crm.caso_comprobante where caso_id = ?", [$caso_id]);

                // La consulta al proveedor se conserva: solo se suelta del caso
                $update_proveedor_respuestas = DB::update("UPDATE crm.proveedor_respuestas SET caso_id = null where caso_id = ?", [$caso_id]);

                $delete_caso = DB::delete("DELETE FROM crm.caso where id = ?", [$caso_id]);
                $delete_audits = DB::delete("DELETE FROM crm.audits where caso_id = ?", [$caso_id]);
                $delete_control_tiempos_caso = DB::delete("DELETE FROM crm.control_tiempos_caso where caso_id = ?", [$caso_id]);

                // El formulario se borra si no es el protegido (1) y ningún otro caso lo usa
                if ($formId2 && $formId2 != 1 && !DB::table('crm.caso')->where('form_id2', $formId2)->exists()) {
                    // Eliminar primero las respuestas (dform)
                    DB::table('crm.dform')->where('cform_id', $formId2)->delete();

                    // Luego eliminar el formulario (cform)
                    DB::table('crm.cform')->where('id', $formId2)->delete();
                }

                return 'ok';
            });

            $dataCaso->descripcion = "DELETED_BY_SUPER_USER";

            broadcast(new TableroEvent($dataCaso));

            $log->logInfo(CasoController::class, 'Se elimino con exito el caso con el ID: ' . $caso_id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se elimino con éxito', $dataCaso));
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al eliminar el caso con el ID: ' . $caso_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function listCasosRechazadosTerminados($fechaInicio, $fechaFin, $tableroId)
    {
        try {
            // con el metodo now()->subDays(5) me filtra los ultimos 5 dias (5 dias atras desde la fecha actual)
            // $fechaLimite = now()->subDays(5);
            // ->where('created_at', '>=', $fechaLimite)

            // $data = ControlTiemposCaso::where(function ($query) {
            //     $query->where('estado_caso', 'ilike', '%RECHAZADO%')
            //         ->orWhere('estado_caso', 'ilike', '%TERMINADO%');
            // })
            //     ->whereBetween('created_at', [$fechaInicio, $fechaFin])
            //     ->whereIn('caso_id', function ($query) use ($tableroId) {
            //         $query->select('caso_id')
            //             ->from('crm.control_tiempos_caso')
            //             ->where('tab_id', $tableroId);
            //     })
            //     ->orderBy('id', 'desc')
            //     ->with('caso.clienteCrm')
            //     ->get(); // Obtén el primer registro después de ordenar

            // // Especificar las propiedades que representan fechas en tu objeto
            // $dateFields = ['created_at', 'updated_at'];
            // // Utilizar la función map para transformar y obtener una nueva colección
            // $data->map(function ($item) use ($dateFields) {
            //     $funciones = new Funciones();
            //     $funciones->formatoFechaItem($item, $dateFields);
            //     return $item;
            // });

            // return response()->json(RespuestaApi::returnResultado('success', 'Se listo con exito', $data));
            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con exito', null));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }


    public function crearFormularioSoporte(Request $request)
    {
        DB::transaction(function () use ($request) {
            $data = $request->all();
            foreach ($data as $key => $item) {

                $campoValor = DB::selectOne("SELECT * FROM crm.form_campo WHERE nombre = ?;", [$item["control"]]);
                $dataValor = (object) [
                    // "valor_texto"=> $item["value"],
                    // "valor_entero"=>,
                    // "valor_decimal"=>,
                    // "valor_boolean"=>,
                    // "valor_json"=>,
                    // "valor_array"=>,
                    // "valor_date"=>,
                    // "created_at"=>,
                    // "updated_at"=>,
                    // "deleted_at"=>,
                    // "user_id"=>,
                    // "orden"=>,
                    // "pac_id"=>,
                    // "caso_id"=>,
                    // "key"=>,
                ];
                //echo ('$a->id: '.json_encode($a->id));
                return;
                // $dataCV = (object)[
                //     "campo_id"=> $campoValor->id,
                //     "valor_id"=> $campoValor->,
                //     "fcl_id"=> ,
                //     "created_at"=> ,
                //     "updated_at"=> ,
                //     "deleted_at"=> ,
                // ];






                // $data = FormCampoValor::create([]);
            }
        });
    }




    // *************************************************
    // JGSJ START CALENDARIO CLIENTES - ACTIVIDADES CLIENTES
    // *************************************************

    // end point para listar todos los casos del cliente (1 Caso, 2 Actividad, 3 Recordatorio)
    public function listCasosPendientesByCliente($identificacion)
    {
        try {
            // $data = Caso::where('identificacion', $identificacion)
            //     ->with('estadodos', 'tipocaso', 'user', 'tiempo_caso')
            //     ->get();

            // $tabId = 230; // esta variable tengo que revisar que hace

            $data = Caso::where('identificacion', $identificacion)
                // 07-nov: el front elige esta ruta o la de usuario común según el usu_tipo de su sesión; el back no le
                // cree: si el usuario del token es tipo 4 (leído de la base), solo ve los casos públicos, como en
                // listUsuarioComunCasosPendienteByCliente.
                ->when($this->esUsuarioComunActor(), function ($query) {
                    $query->where('acc_publico', false);
                })
                // ->selectRaw("*, (CASE WHEN crm.caso.acc_publico = false THEN 'PUBLICO' ELSE 'PRIVADO' END) AS acceso_caso")
                ->with([
                    // 'user',
                    // 'userCreador',
                    // 'clienteCrm',
                    // 'resumen',
                    // 'tareas' => function ($query) use ($tabId) {
                    //     $query->where('tab_id', $tabId->id);
                    // },
                    // 'actividad',
                    // 'Etiqueta',
                    // 'miembros.usuario.departamento',
                    // 'Galeria',
                    // 'Archivo',
                    // 'req_caso' => function ($query) {
                    //     $query->orderBy('id', 'asc')->orderBy('orden', 'asc');
                    // },
                    // 'tablero',
                    'fase.tablero',
                    'estadodos',
                    'tipocaso',
                    // 'tiempo_caso',
                ])
                ->whereHas('estadodos', function ($query) {
                    // QUITADO 12-dic: $query->where('nombre', '!=', 'TERMINADO');
                    $query->noTerminado(); // 12-dic: por marca
                })
                ->orderBy('id', 'desc')->get();

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    public function listCasosTerminadosByCliente($identificacion)
    {
        try {
            // $data = Caso::where('identificacion', $identificacion)
            //     ->with('estadodos', 'tipocaso', 'user', 'tiempo_caso')
            //     ->get();

            // $tabId = 230; // esta variable tengo que revisar que hace

            $data = Caso::where('identificacion', $identificacion)
                // 07-nov: igual que en listCasosPendientesByCliente: el tipo 4 (de la base) solo ve los casos públicos
                ->when($this->esUsuarioComunActor(), function ($query) {
                    $query->where('acc_publico', false);
                })
                // ->selectRaw("*, (CASE WHEN crm.caso.acc_publico = false THEN 'PUBLICO' ELSE 'PRIVADO' END) AS acceso_caso")
                ->with([
                    // 'user',
                    // 'userCreador',
                    // 'clienteCrm',
                    // 'resumen',
                    // 'tareas' => function ($query) use ($tabId) {
                    //     $query->where('tab_id', $tabId->id);
                    // },
                    // 'actividad',
                    // 'Etiqueta',
                    // 'miembros.usuario.departamento',
                    // 'Galeria',
                    // 'Archivo',
                    // 'req_caso' => function ($query) {
                    //     $query->orderBy('id', 'asc')->orderBy('orden', 'asc');
                    // },
                    // 'tablero',
                    'fase.tablero',
                    'estadodos',
                    'tipocaso',
                    // 'tiempo_caso',
                ])
                ->whereHas('estadodos', function ($query) {
                    // QUITADO 12-dic: $query->where('nombre', 'TERMINADO');
                    $query->terminado(); // 12-dic: por marca
                })
                ->orderBy('id', 'desc')->get();

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    public function listUsuarioComunCasosPendienteByCliente($identificacion)
    {
        try {
            // $data = Caso::where('identificacion', $identificacion)
            //     ->with('estadodos', 'tipocaso', 'user', 'tiempo_caso')
            //     ->get();

            // $tabId = 230; // esta variable tengo que revisar que hace

            $data = Caso::where('identificacion', $identificacion)
                ->where('acc_publico', false)
                // ->selectRaw("*, (CASE WHEN crm.caso.acc_publico = false THEN 'PUBLICO' ELSE 'PRIVADO' END) AS acceso_caso")
                ->with([
                    // 'user',
                    // 'userCreador',
                    // 'clienteCrm',
                    // 'resumen',
                    // 'tareas' => function ($query) use ($tabId) {
                    //     $query->where('tab_id', $tabId->id);
                    // },
                    // 'actividad',
                    // 'Etiqueta',
                    // 'miembros.usuario.departamento',
                    // 'Galeria',
                    // 'Archivo',
                    // 'req_caso' => function ($query) {
                    //     $query->orderBy('id', 'asc')->orderBy('orden', 'asc');
                    // },
                    // 'tablero',
                    'fase.tablero',
                    'estadodos',
                    'tipocaso',
                    // 'tiempo_caso',
                ])->orderBy('id', 'desc')->get();

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    public function listUsuarioComunCasosTerminadosByCliente($identificacion)
    {
        try {
            // $data = Caso::where('identificacion', $identificacion)
            //     ->with('estadodos', 'tipocaso', 'user', 'tiempo_caso')
            //     ->get();

            // $tabId = 230; // esta variable tengo que revisar que hace

            $data = Caso::where('identificacion', $identificacion)
                ->where('acc_publico', false)
                // ->selectRaw("*, (CASE WHEN crm.caso.acc_publico = false THEN 'PUBLICO' ELSE 'PRIVADO' END) AS acceso_caso")
                ->with([
                    // 'user',
                    // 'userCreador',
                    // 'clienteCrm',
                    // 'resumen',
                    // 'tareas' => function ($query) use ($tabId) {
                    //     $query->where('tab_id', $tabId->id);
                    // },
                    // 'actividad',
                    // 'Etiqueta',
                    // 'miembros.usuario.departamento',
                    // 'Galeria',
                    // 'Archivo',
                    // 'req_caso' => function ($query) {
                    //     $query->orderBy('id', 'asc')->orderBy('orden', 'asc');
                    // },
                    // 'tablero',
                    'fase.tablero',
                    'estadodos',
                    'tipocaso',
                    // 'tiempo_caso',
                ])->orderBy('id', 'desc')->get();

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    // LISTA PARA EL CALENDARIO CASOS CATEGORIA 2 y 3 (1 CASOS, 2 ACTIVIDAD, 3 RECORDATORIO)
    public function listActividadesCategoria2ByUserId($user_id)
    {
        try {
            //    $tabId = 230; // esta variable tengo que revisar que hace

            $data = Caso::where('user_id', $user_id)
                ->whereHas('tipocaso', function ($q) {
                    $q->where('categoria_caso', 2)
                        ->orWhere('categoria_caso', 3);
                })

                ->whereHas('estadodos', function ($query) {
                    // QUITADO 12-dic: $query->where('nombre', 'PENDIENTE');
                    $query->where('tipo_estado_id', Estados::TIPO_INICIAL); // 12-dic: por marca
                })
                ->with([
                    'user',
                    'userCreador',
                    'clienteCrm',
                    // 'resumen',
                    'actividad',
                    'Etiqueta',
                    // 'miembros.usuario.departamento',
                    'Galeria',
                    'Archivo',
                    'req_caso' => function ($query) {
                        $query->orderBy('id', 'asc')->orderBy('orden', 'asc');
                    },
                    'tablero',
                    'fase.tablero',
                    'estadodos' => function ($query) {
                        // QUITADO 12-dic: $query->where('nombre', 'PENDIENTE');
                        $query->where('tipo_estado_id', Estados::TIPO_INICIAL); // 12-dic: por marca
                    },
                    'tipocaso' => function ($query) {
                        $query->select('*', DB::raw("
                            CASE 
                                WHEN categoria_caso = 2 THEN 'ACTIVIDAD'
                                WHEN categoria_caso = 3 THEN 'RECORDATORIO'
                                ELSE 'TABLERO'
                            END as categoria_caso_nombre"));
                    },
                    'tiempo_caso',
                ])
                ->orderBy('id', 'desc')
                ->get();

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    // end point para actualizar la fecha de inicio y fecha de vencimiento del caso categoria 2 desde el calendario actividades clientes
    public function editDuracionCaso(Request $request)
    {
        try {
            $caso = Caso::findOrFail($request->caso_id);

            DB::transaction(function () use ($caso, $request) {
                $caso->update([
                    "fecha_inicio" => Carbon::parse($request->fecha_inicio)->setTimezone('America/Guayaquil'),
                    "fecha_vencimiento" => Carbon::parse($request->fecha_vencimiento)->setTimezone('America/Guayaquil')
                ]);
            });

            $data = $this->getCaso($request->caso_id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se actualizó con éxito', $data));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    // listado de actividades y recordatorios
    public function listAllActividadesByUserId($user_id)
    {
        try {
            //    $tabId = 230; // esta variable tengo que revisar que hace

            // 07-nov: "mis pendientes" (Lista de pendientes de clientes): el usuario sale del token; el {user_id} de la
            // URL se ignora (la pantalla siempre manda el suyo y ninguna pantalla de administrador la usa para otro).
            $user_id = auth('api')->id();

            $data = Caso::where('user_id', $user_id)
                ->whereHas('tipocaso', function ($q) {
                    $q->where('categoria_caso', 2)
                        ->orWhere('categoria_caso', 3);
                })
                ->with([
                    'user',
                    'userCreador',
                    'clienteCrm',
                    // 'resumen',
                    'actividad',
                    'Etiqueta',
                    // 'miembros.usuario.departamento',
                    'Galeria',
                    'Archivo',
                    'req_caso' => function ($query) {
                        $query->orderBy('id', 'asc')->orderBy('orden', 'asc');
                    },
                    'tablero',
                    'fase.tablero',
                    'estadodos',
                    'tipocaso' => function ($query) {
                        $query->select('*', DB::raw("
                            CASE 
                                WHEN categoria_caso = 2 THEN 'ACTIVIDAD'
                                WHEN categoria_caso = 3 THEN 'RECORDATORIO'
                                ELSE 'TABLERO'
                            END as categoria_caso_nombre"));
                    },
                    'tiempo_caso',
                ])
                ->orderBy('id', 'desc')
                ->get();

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    // *************************************************
    // JGSJ END CALENDARIO CLIENTES - ACTIVIDADES CLIENTES
    // *************************************************


    public function reasignarCasosMasivo(Request $request)
    {
        $log = new Funciones();
        $error = null;
        $exitoso = null;

        try {
            DB::transaction(function () use ($request, $log, &$error, &$exitoso) {
                $items = $request->all(); // obtenemos el array del cuerpo

                foreach ($items as $item) {
                    $casoAudit = $this->getCaso($item['caso_id']);
                    $caso = Caso::find($item['caso_id']);

                    // Auditoría
                    $audit = new Audits();
                    $audit->old_values = json_encode($casoAudit);

                    if ($caso) {
                        // Agrega usuarios que no estén en el tablero
                        $tabl = TableroUsuario::where('tab_id', $item['tab_id'])
                            ->where('user_id', $item['user_id'])
                            ->first();

                        if (!$tabl) {
                            DB::insert(
                                'INSERT INTO crm.tablero_user (user_id, tab_id, permisos) VALUES (?, ?, ?)',
                                [$item['user_id'], $item['tab_id'], false]
                            );
                        }

                        // Actualiza el caso
                        $caso->update([
                            'user_anterior_id' => $caso->user_id,
                            'user_id' => $item['user_id'],
                        ]);

                        $tipo = 1;

                        $this->calcularTiemposCaso(
                            $caso,
                            $caso->id,
                            $caso->estado_2,
                            $caso->fas_id,
                            $tipo,
                            $caso->user_id
                        );

                        $data = $this->getCaso($item['caso_id']);
                        $robot = new RobotCasoController();
                        $robot->addMiembro($data->user_id, $item['caso_id'], $item['tab_id']);
                        broadcast(new TableroEvent($data));

                        $log->logInfo(CasoController::class, 'Se actualizó con éxito el caso #' . $item['caso_id']);

                        $audit->user_id = Auth::id();
                        $audit->event = 'updated';
                        $audit->auditable_type = Caso::class;
                        $audit->auditable_id = $item['caso_id'];
                        $audit->user_type = User::class;
                        $audit->ip_address = $request->ip();
                        $audit->url = $request->fullUrl();
                        $audit->user_agent = $request->header('User-Agent');
                        $audit->accion = 'reasignarCaso';
                        $audit->caso_id = $item['caso_id'];
                        $audit->new_values = json_encode($data);
                        $audit->save();

                        // Guardamos el último caso procesado exitosamente
                        $exitoso = $data;
                    } else {
                        $log->logError(CasoController::class, 'El caso #' . $item['caso_id'] . ' no existe');
                        $error = 'El caso #' . $item['caso_id'] . ' no existe';
                    }
                }
            });

            if ($error) {
                return response()->json(RespuestaApi::returnResultado('error', $error, ''));
            } else {
                return response()->json(RespuestaApi::returnResultado('success', 'Se actualizó con éxito', $exitoso));
            }
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al actualizar los casos masivamente', $e);
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    public function editAccesoPublico(Request $request, $caso_id)
    {
        try {
            $caso = Caso::findOrFail($caso_id);

            DB::transaction(function () use ($caso, $request) {
                $caso->update([
                    "acc_publico" => $request->acc_publico
                ]);
            });

            $data = VistaTodosLosCasos::where('caso_id', $caso_id)
                ->with([
                    'estadodos'
                ])->get();

            // Especificar las propiedades que representan fechas en tu objeto
            $dateFields = ['created_at'];
            // Utilizar la función map para transformar y obtener una nueva colección
            $data->map(function ($item) use ($dateFields) {
                $funciones = new Funciones();
                $funciones->formatoFechaItem($item, $dateFields);
                return $item;
            });

            return response()->json(RespuestaApi::returnResultado('success', 'Se actualizó con éxito', $data));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    public function editAccesoPublicoActividadCliente(Request $request, $caso_id)
    {
        try {
            $caso = Caso::findOrFail($caso_id);

            DB::transaction(function () use ($caso, $request) {
                $caso->update([
                    "acc_publico" => $request->acc_publico
                ]);
            });

            $data = $this->getCaso($caso_id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se actualizó con éxito', $data));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    public function addCaso2(Request $request)
    {
        $log = new Funciones();

        $casoInput = $request->all();

        // ESTO SE EJECUTA CUANDO DEL FRONT VIENE EN NULL, ES PORQUE NO TIENE PERMISOS DE ACCESS.CREATE EN EL TABLERO KANBAN
        if ($casoInput['fecha_inicio'] === null && $casoInput['fecha_vencimiento'] === null) {

            $fechaActual = now();
            $casoInput['fecha_inicio'] = $fechaActual;

            $tipo_caso = TipoCaso::find($casoInput['tc_id']);

            if ($tipo_caso && $tipo_caso->tiempo_vencimiento) {
                // Separar la hora, minutos y segundos
                list($horas, $minutos, $segundos) = explode(':', $tipo_caso->tiempo_vencimiento);

                // Clonar la fecha actual y sumarle el tiempo
                $fechaVencimiento = $fechaActual
                    ->copy()
                    ->addHours((int)$horas)
                    ->addMinutes((int)$minutos)
                    ->addSeconds((int)$segundos);

                $casoInput['fecha_vencimiento'] = $fechaVencimiento;
            }
        }

        $miembros2 = $request->input('miembros');
        // Verificar si $miembros2 es un string
        if (is_string($miembros2)) {
            // Convertir la cadena en un array usando la coma como delimitador
            $miembros = array_map('intval', explode(',', $miembros2));
        } else {
            $miembros = $miembros2;
        }
        // id del formulario dinámico (cform) creado en el request previo addCDFormulario
        $formId2 = $request->input('form_id2');
        // 11-dic: Nuevo Caso al consultar: la consulta de la lupa con la que nace el caso (null en el resto de altas).
        $consultaId = $request->input('cliente_consulta_id');
        unset($casoInput['cliente_consulta_id']);
        // 30-dic: las respuestas de YUPANA de la lupa (crm.proveedor_respuestas) con las que nace el caso.
        $respuestasYupana = $request->input('proveedor_respuestas');
        unset($casoInput['proveedor_respuestas']);

        // 9-dic: sin sesión del CRM solo se crean casos de formularios externos. Va antes del try: si se rechaza no se borra nada.
        $mensajeSinSesion = Form::mensajeSinSesion($formId2 ? CForm::where('id', $formId2)->value('form_id') : null);
        if ($mensajeSinSesion) {
            return response()->json(RespuestaApi::returnResultado('error', $mensajeSinSesion, null));
        }

        try {
            // 07-nov: con usuario autenticado (Nuevo caso del tablero; formulario externo abierto con sesión), el creador,
            // el anterior, el departamento, la agencia y la zona salen de la base y se ignora lo que mande el front
            // (ver contextoCreadorCaso). Sin usuario autenticado (formulario externo sin sesión) queda como hoy.
            // Va dentro del try para que, si falla, el catch borre el formulario dinámico que ya se guardó.
            $actor = auth('api')->user();
            if ($actor) {
                $casoInput = array_merge($casoInput, $this->contextoCreadorCaso($actor));
            }

            $casoCreado = DB::transaction(function () use ($casoInput, $miembros, $request, $consultaId, $respuestasYupana) {

                $caso = new Caso($casoInput);
                $caso->fecha_ingreso_fase = now(); // orden de llegada: entra a su primera fase ahora
                $caso->save();

                // QUITADO 12-dic: $estadoInicial = Estados::where('tab_id', $caso->tablero_creacion_id)->where('tipo_estado_id', 1)->first();
                $estadoInicial = Estados::where('tab_id', $caso->tablero_creacion_id)->where('tipo_estado_id', Estados::TIPO_INICIAL)->orderBy('id')->first(); // 12-dic: el Inicial, por id

                //--------------------
                $caso->estado_2 = $estadoInicial->id;
                $caso->nombre = 'CASO # ' . $caso->id;
                // DESACTIVADO 07-nov: $caso->user_creador_id = $request->user_creador_id;
                // 07-nov: de $casoInput: el de la base con usuario autenticado; sin él, el del body como hoy
                $caso->user_creador_id = $casoInput['user_creador_id'] ?? null;

                // cliente/entidad por defecto (este flujo no maneja solicitud de crédito)
                $caso->cliente_id = 29; // ID del cliente default del crm
                $caso->ent_id = 999; // ID del cliente default de dynamo

                // Buscar id_zona_agencia por codigo_agencia
                if ($caso->codigo_agencia) {
                    $agencia = Agencia::where('codigo', $caso->codigo_agencia)->first();
                    if ($agencia) {
                        $caso->id_zona_agencia = $agencia->id_zona_agencia;
                    }
                }

                $caso->save();

                // 11-dic: con la consulta de la lupa, el caso queda con ESA (antes de calificar); si no sirve, no se crea el caso.
                if ($consultaId !== null && $consultaId !== '') {
                    DB::selectOne('SELECT crm.fn_caso_consulta_asignar(?, ?) AS consulta_id', [(int) $caso->id, $consultaId]);
                }
                // 27-oct: casa la consulta GaranCheck vigente del cliente con el caso (crm.caso.cliente_consulta_id).
                // $this->vincularConsultaGarancheck($caso->id); // QUITADO 30-dic
                // 30-dic: un caso de YUPANA lleva las respuestas de YUPANA y no la consulta de GaranCheck; los demás, como antes.
                if (!$respuestasYupana || !ProveedorRespuestasService::vincularCaso($respuestasYupana, (int) $caso->id, $caso->identificacion, ConsultasService::PROVEEDOR_YUPANA)) {
                    $this->vincularConsultaGarancheck($caso->id);
                }
                // 19-nov: si el tipo de caso pide precalifica, se precalifica (después de la calificación). Nunca tumba el alta.
                app(PrecalificaController::class)->calcular((int) $caso->id, true);

                // El caso es nuevo: no tiene miembros previos, así que no hace falta consultar
                // duplicados (esa consulta escaneaba toda la tabla miembros). Basta deduplicar el array.
                foreach (array_unique($miembros) as $userId) {
                    $miembro = new Miembros();
                    $miembro->user_id = $userId;
                    $caso->miembros()->save($miembro);
                }

                // addRequerimientosFase se traga su error y devuelve un JsonResponse; si pasa eso,
                // lanzamos excepción para que la transacción revierta todo.
                $resReq = $this->addRequerimientosFase($caso->id, $caso->fas_id, $caso->user_creador_id, $caso->tc_id);
                if ($resReq instanceof \Illuminate\Http\JsonResponse) {
                    throw new \Exception('Fallo al agregar los requerimientos de la fase');
                }

                $ccm_id_input = $request->input('ccm_id');
                if ($ccm_id_input) {
                    CasoComprobante::create([
                        'caso_id' => $caso->id,
                        'ccm_id' => $ccm_id_input,
                    ]);
                }

                // getCaso también se traga su error y devuelve un JsonResponse; lo relanzamos.
                $casoCreado = $this->getCaso($caso->id);
                if ($casoCreado instanceof \Illuminate\Http\JsonResponse) {
                    throw new \Exception('Fallo al obtener el caso creado');
                }

                // START Bloque de código que genera un registro de auditoría manualmente
                $audit = new Audits();
                $audit->user_id = Auth::id();
                $audit->event = 'created';
                $audit->auditable_type = Caso::class;
                $audit->auditable_id = $casoCreado->id;
                $audit->user_type = User::class;
                $audit->ip_address = $request->ip(); // Obtener la dirección IP del cliente
                $audit->url = $request->fullUrl();
                // Establecer old_values y new_values
                $audit->old_values = json_encode($casoCreado); // json_encode para convertir en string ese array
                $audit->new_values = json_encode([]); // json_encode para convertir en string ese array
                $audit->user_agent = $request->header('User-Agent'); // Obtener el valor del User-Agent
                $audit->estado_caso = $casoCreado->estadodos->nombre;
                $audit->estado_caso_id = $casoCreado->estado_2;
                $audit->accion = 'addCaso';
                $audit->caso_id = $casoCreado->id;
                $audit->save();
                // END Auditoria

                // le mando uno porque es la primera vez q se crea el caso
                $tipo = 1; // 1 reasignacion manual // 2 automatica por formulas // 3 cambio de fase
                // calcularTiemposCaso se traga su error y devuelve un JsonResponse; si pasa eso,
                // lanzamos excepción para que la transacción revierta todo.
                $resTiempo = $this->calcularTiemposCaso($casoCreado, $casoCreado->id, $casoCreado->estado_2, $casoCreado->fas_id, $tipo, $casoCreado->user_id);
                if ($resTiempo instanceof \Illuminate\Http\JsonResponse) {
                    throw new \Exception('Fallo al calcular los tiempos del caso');
                }

                // Broadcast como ÚLTIMO paso DENTRO de la transacción: si el WebSocket falla,
                // la excepción revierte TODO el caso (y el catch revierte el formulario dinámico).
                broadcast(new TableroEvent($casoCreado));

                return $casoCreado;
            });
        } catch (\Throwable $e) {
            // La creación falló: la transacción ya revirtió las filas del caso.
            // El formulario dinámico (cform/dform) se guardó en un request previo (addCDFormulario)
            // y quedó huérfano -> lo borramos aquí (rollback compensatorio).
            // El guard evita romper la FK si otro caso comparte el mismo cform.
            if ($formId2 && $formId2 != 1) {
                $compartido = DB::table('crm.caso')->where('form_id2', $formId2)->exists();
                if (!$compartido) {
                    DB::table('crm.dform')->where('cform_id', $formId2)->delete();
                    DB::table('crm.cform')->where('id', $formId2)->delete();
                }
            }

            $log->logError(CasoController::class, 'Error al crear el caso; se revirtió el formulario dinámico (cform ' . $formId2 . ')', $e);

            // 11-dic: los códigos de crm.fn_caso_consulta_asignar salen con su mensaje; el resto, como antes.
            // return response()->json(RespuestaApi::returnResultado('error', 'No se pudo crear el caso: ' . $e->getMessage(), null)); // QUITADO 11-dic
            return response()->json(RespuestaApi::returnResultado('error', $this->mensajeConsultaCaso($e) ?? 'No se pudo crear el caso: ' . $e->getMessage(), null));
        }

        $log->logInfo(CasoController::class, 'Se guardo con exito el caso');

        return response()->json(RespuestaApi::returnResultado('success', 'Se guardó con éxito', $casoCreado));
    }

    public function getEstadoActualCaso(Request $request, $caso_id)
    {
        try {
            $data = Caso::where('id', $caso_id)->with('estadodos.tablero')->first();

            // 18-dic: el botón Acciones manda el tablero, el tipo, la fase y el estado con que se abrió el caso: van sus respuestas.
            if ($data && $request->filled('tableroId')) {
                $tipoTablero = TipoCasoTablero::conRespuestas((int) $request->input('tableroId'), (int) $request->input('tipoCasoId'),
                    (int) $request->input('faseId'), (int) $request->input('estadoId'))->first();
                $data->setAttribute('respuestas', optional($tipoTablero)->estado_formula);
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }



    // *************************************************
    // JGSJ START MOVER CASOS MASIVAMENTE
    // *************************************************

    public function respuestaCasoMasivo(Request $request)
    {
        $log = new Funciones();

        $estadoFormId = $request->input('estadoFormId');
        $casosIds = $request->input('casosIds'); // Array de IDs de casos
        // 10-dic: lo que pide la fórmula al responder se contesta una vez y vale para todos los casos.
        $datos = ['observacion' => $request->input('observacion'), 'opcion' => $request->input('opcion')];

        try {
            $formula = EstadosFormulas::find($estadoFormId);
            if (!$formula) {
                return response()->json(RespuestaApi::returnResultado('error', 'Error', 'La fórmula no existe.'));
            }

            if (!is_array($casosIds) || empty($casosIds)) {
                return response()->json(RespuestaApi::returnResultado('error', 'Error', 'Debe existir al menos un caso.'));
            }

            // 10-dic: si faltan los datos que pide, no se mueve ninguno.
            $errorDatos = RobotCasoController::validarDatosRespuesta($estadoFormId, $datos);
            if ($errorDatos !== null) {
                return response()->json(RespuestaApi::returnResultado('error', $errorDatos, $errorDatos));
            }

            $result = DB::transaction(function () use ($estadoFormId, $casosIds, $log, $datos) {
                $robot = new RobotCasoController();
                $casosActualizados = [];
                $casosConError = [];

                foreach ($casosIds as $casoId) {
                    try {
                        $caso = Caso::find($casoId);
                        if (!$caso) {
                            $casosConError[] = [
                                'caso_id' => $casoId,
                                'error' => 'El caso no existe'
                            ];
                            continue;
                        }

                        // Obtener el tablero actual del caso
                        $tableroActualId = DB::selectOne('SELECT t.id FROM crm.caso c
                                                            INNER JOIN crm.fase f ON f.id = c.fas_id
                                                            INNER JOIN crm.tablero t ON t.id = f.tab_id
                                                            WHERE c.id = ?', [$casoId])->id;

                        $casoModificado = $robot->validacionReasignacionUsuario($estadoFormId, $casoId, $tableroActualId, $datos);

                        // Desbloquear el caso
                        $casoModificado->bloqueado = false;
                        $casoModificado->bloqueado_user = '';
                        $casoModificado->save();

                        $data = $this->getCaso($casoModificado->id);
                        broadcast(new ReasignarCasoEvent($data));

                        $casosActualizados[] = $casoId;

                        $log->logInfo(CasoController::class, 'Se movio con exito el caso #' . $casoId);
                    } catch (Exception $e) {
                        $casosConError[] = [
                            'caso_id' => $casoId,
                            'error' => $e->getMessage()
                        ];
                        $log->logError(CasoController::class, 'Error al mover el caso #' . $casoId, $e);
                    }
                }

                return [
                    'casos_actualizados' => $casosActualizados,
                    'casos_con_error' => $casosConError,
                    'total_actualizados' => count($casosActualizados),
                    'total_errores' => count($casosConError)
                ];
            });

            $mensaje = $result['total_actualizados'] . ' casos actualizados correctamente';
            if ($result['total_errores'] > 0) {
                $mensaje .= ', ' . $result['total_errores'] . ' casos con errores';
            }

            return response()->json(RespuestaApi::returnResultado('success', $mensaje, $result));
        } catch (Exception $e) {
            $log->logError(CasoController::class, 'Error al mover casos masivamente', $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    // *************************************************
    // JGSJ END MOVER CASOS MASIVAMENTE
    // *************************************************

}
