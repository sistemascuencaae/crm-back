<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use App\Http\Resources\crm\Funciones;
use App\Http\Resources\RespuestaApi;
use App\Models\crm\ActividadesFormulas;
use App\Models\crm\CondicionesFaseMover;
use App\Models\crm\CTipoResultadoCierre;
use App\Models\crm\Estados;
use App\Models\crm\Fase;
use App\Models\crm\Tablero;
use App\Models\crm\TableroUsuario;
use App\Models\crm\VistaMisCasos;
use App\Models\crm\VistaTodosLosCasos;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TableroController extends Controller
{
    // Tope del Excel de Todos los casos (tamanio = 0).
    private const TOPE_EXCEL_TODOS_LOS_CASOS = 10000;
    // 9-dic: tope del Excel de Mis Casos (tamanio = 0), el mismo del Modo Lista.
    private const TOPE_EXCEL_MIS_CASOS = 5000;

    public function __construct()
    {
        $this->middleware('auth:api', ['except' =>
        [
            // 'listTableroByUser',
        ]]);
    }

    public function listAllTablerosWithFases()
    {
        $log = new Funciones();
        try {
            $tableros = Tablero::where('estado', true)->with('fase', 'estados')->orderBy('nombre', 'asc')->get();

            $log->logInfo(TableroController::class, 'Se listo con exito todos los tableros con sus fases');

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $tableros));
        } catch (Exception $e) {
            $log->logError(TableroController::class, 'Error al listar todos los tableros con sus fases', $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function usuariosTablero($tabId)
    {
        try {
            $usuariosTablero = DB::select("SELECT u.*, u.usu_alias || ' - ' || u.surname || ' ' || u.name as full_name from crm.tablero_user tu
            left join crm.users u on u.id = tu.user_id
            where tu.tab_id = ?", [$tabId]);
            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $usuariosTablero));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function listByTablerosIdWithFases($tab_id)
    {
        $log = new Funciones();
        try {
            $tablero = Tablero::where('id', $tab_id)->where('estado', true)->with('fase.respuestas')->first();

            $log->logInfo(TableroController::class, 'Se listo con exito el tablero con el tab_id: ' . $tab_id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $tablero));
        } catch (Exception $e) {
            $log->logError(TableroController::class, 'Error al listar el tablero con el tab_id: ' . $tab_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    //LISTA DE TODOS LOS TABLEROS
    public function listAll()
    {
        $log = new Funciones();
        try {
            $tableros = Tablero::with('tableroUsuario')->orderBy('nombre', 'asc')->get();

            $log->logInfo(TableroController::class, 'Se listo con exito todos los tableros');

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $tableros));
        } catch (Exception $e) {
            $log->logError(TableroController::class, 'Error al listar todos los tableros', $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    // start para superUsuario
    public function listAllTablerosActivos()
    {
        $log = new Funciones();
        try {
            $tableros = Tablero::where('estado', true)->orderBy("nombre", "asc")->get();

            $log->logInfo(TableroController::class, 'Se listo con exito todos los tableros activos');

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $tableros));
        } catch (Exception $e) {
            $log->logError(TableroController::class, 'Error al listar todos los tableros activos', $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function listAllTablerosInactivos()
    {
        $log = new Funciones();
        try {
            // DESACTIVADO 07-nov: $tableros = Tablero::where('estado', false)->orderBy("nombre", "asc")->get();
            // 07-nov: "el superusuario ve todos los tableros inactivos" lo decidía solo el front (Lista de tableros la pide
            // si el usu_tipo de su sesión es 3). Ahora decide el usu_tipo de la base: el 3 ve todos; los demás, solo los
            // inactivos donde son miembros. Ninguna otra pantalla usa esta ruta.
            $usuario = auth('api')->user();
            $tableros = Tablero::where('estado', false)
                ->when((int) $usuario->usu_tipo !== 3, function ($query) use ($usuario) {
                    $query->whereHas('tableroUsuario', function ($sub) use ($usuario) {
                        $sub->where('user_id', $usuario->id);
                    });
                })
                ->orderBy("nombre", "asc")->get();

            $log->logInfo(TableroController::class, 'Se listo con exito todos los tableros inactivos');

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $tableros));
        } catch (Exception $e) {
            $log->logError(TableroController::class, 'Error al listar todos los tableros inactivos', $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }
    // end para superUsuario

    public function listTableroByUser($user_id)
    {
        $log = new Funciones();
        try {
            $tableros = Tablero::whereHas('tableroUsuario', function ($query) use ($user_id) {
                $query->where('user_id', $user_id);
            })->where('estado', true)->orderBy('nombre', 'asc')->get();

            $log->logInfo(TableroController::class, 'Se listo con exito los tableros por user_id: ' . $user_id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $tableros));
        } catch (Exception $e) {
            $log->logError(TableroController::class, 'Error al listar los tableros por user_id: ' . $user_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function addTablero(Request $request)
    {
        $log = new Funciones();
        try {
            $tab = $request->all();

            $t = DB::transaction(function () use ($tab) {
                $tablero = Tablero::create($tab);
                for ($i = 0; $i < sizeof($tab['usuarios']); $i++) {
                    DB::insert('INSERT INTO crm.tablero_user (user_id, tab_id, permisos) values (?, ?, ?)', [$tab['usuarios'][$i]['id'], $tablero['id'], $tab['usuarios'][$i]['permisos']]);
                }

                $condicion = CondicionesFaseMover::create([
                    "parametro" => '[]',
                ]);

                Estados::create([
                    "nombre" => 'PENDIENTE',
                    "estado" => true,
                    "tab_id" => $tablero->id,
                    "tipo_estado_id" => 1
                ]);

                Estados::create([
                    "nombre" => 'TERMINADO',
                    "estado" => true,
                    "tab_id" => $tablero->id,
                    // QUITADO 12-dic: "tipo_estado_id" => 1 (la misma marca que PENDIENTE)
                    "tipo_estado_id" => Estados::TIPO_FINAL // 12-dic: nace como Final
                ]);

                DB::insert("INSERT INTO crm.fase
                (tab_id, nombre, descripcion, estado, orden, created_at, updated_at, generar_caso, color_id, fase_tipo, cnd_mover_id)
                VALUES(?, 'BANDEJA DE ENTRADA', 'SE CARGARAN TODOS LOS CASOS SIN ASIGNAR', true, 1, ?, ?, true, 22, 1, ?);", [$tablero->id, $tablero->created_at, $tablero->updated_at, $condicion->id]);

                DB::insert("INSERT INTO crm.users
                (name, estado, surname, usu_alias, email,
                password, created_at, updated_at, phone, fecha_nacimiento,
                address, usu_tipo_analista, dep_id, usu_tipo, tab_id, en_linea, alm_id)
                VALUES('USUARIO GENERAL {$tablero->nombre} {$tablero->id}', true, 'USUARIO GENERAL {$tablero->nombre} {$tablero->id}', 'USUARIOGENERAL{$tablero->id}', 'usuariogeneral{$tablero->id}@gmail.com',
                '123456', '{$tablero->created_at}', '{$tablero->updated_at}', '9999999999', '{$tablero->created_at}',
                'USUARIO GENERAL', NULL, $tablero->dep_id, 1, $tablero->id,true, 1);");

                // Insert de resultados de la Actividad cuando se crea el tablero Iniciado , Cerrado , Cerrado y Reagendado

                // DB::insert("INSERT INTO crm.ctipo_resultado_cierre
                // (estado, nombre, created_at, updated_at, tab_id)
                // VALUES(true, 'Iniciado', ?, ?, ?);", [$tablero->created_at, $tablero->updated_at, $tablero->id]);

                // DB::insert("INSERT INTO crm.ctipo_resultado_cierre
                // (estado, nombre, created_at, updated_at, tab_id)
                // VALUES(true, 'Cerrado', ?, ?, ?);", [$tablero->created_at, $tablero->updated_at, $tablero->id]);

                // DB::insert("INSERT INTO crm.ctipo_resultado_cierre
                // (estado, nombre, created_at, updated_at, tab_id)
                // VALUES(true, 'Cerrado y Reagendado', ?, ?, ?);", [$tablero->created_at, $tablero->updated_at, $tablero->id]);

                CTipoResultadoCierre::create([
                    "estado" => true,
                    "nombre" => 'Iniciado',
                    "tab_id" => $tablero->id
                ]);

                CTipoResultadoCierre::create([
                    "estado" => true,
                    "nombre" => 'Cerrado',
                    "tab_id" => $tablero->id
                ]);

                CTipoResultadoCierre::create([
                    "estado" => true,
                    "nombre" => 'Cerrado y Reagendado',
                    "tab_id" => $tablero->id
                ]);

                // CONSULTAS actividades
                $resultadoIniciado = CTipoResultadoCierre::where('tab_id', $tablero->id)->where('nombre', 'Iniciado')->first();
                $resultadoCerrado = CTipoResultadoCierre::where('tab_id', $tablero->id)->where('nombre', 'Cerrado')->first();
                $resultadoCerradoReagendado = CTipoResultadoCierre::where('tab_id', $tablero->id)->where('nombre', 'Cerrado y Reagendado')->first();

                // Insert de actividades_Formulas cuando se crea el tablero

                // // Iniciado , Cerrado , Cerrado
                // DB::insert("INSERT INTO crm.actividades_formulas
                // (tab_id, result_id_actual, result_id, result_id_proximo, created_at, updated_at)
                // VALUES(?, ?, ?, ?, ?, ?);",
                //     [$tablero->id, $resultadoIniciado->id, $resultadoCerrado->id, $resultadoCerrado->id, $tablero->created_at, $tablero->updated_at]
                // );

                // // Iniciado , Cerrado y Reagendado, Cerrado y Reagendado
                // DB::insert("INSERT INTO crm.actividades_formulas
                // (tab_id, result_id_actual, result_id, result_id_proximo, created_at, updated_at)
                // VALUES(?, ?, ?, ?, ?, ?);",
                //     [$tablero->id, $resultadoIniciado->id, $resultadoCerradoReagendado->id, $resultadoCerradoReagendado->id, $tablero->created_at, $tablero->updated_at]
                // );

                ActividadesFormulas::create([
                    "tab_id" => $tablero->id,
                    "result_id_actual" => $resultadoIniciado->id,
                    "result_id" => $resultadoCerrado->id,
                    "result_id_proximo" => $resultadoCerrado->id,
                ]);

                ActividadesFormulas::create([
                    "tab_id" => $tablero->id,
                    "result_id_actual" => $resultadoIniciado->id,
                    "result_id" => $resultadoCerradoReagendado->id,
                    "result_id_proximo" => $resultadoCerradoReagendado->id,
                ]);

                $usuGeneral = DB::select("SELECT * FROM crm.users WHERE name = 'USUARIO GENERAL {$tablero->nombre} {$tablero->id}'");

                DB::insert('INSERT INTO crm.tablero_user (user_id, tab_id, permisos) values (?, ?, ?)', [$usuGeneral[0]->id, $tablero->id, true]);

                return $tablero;
            });

            $log->logInfo(TableroController::class, 'Se guardo con exito el tablero con el ID: ' . $t->id);

            // Obtener el tablero con los usuarios y sus permisos
            $dataRe = Tablero::with([
                'tableroUsuario.usuario' => function ($query) {
                    $query->leftJoin('crm.tablero_user', 'users.id', '=', 'tablero_user.user_id');
                },
                'tableroUsuario.usuario.departamento'
            ])->where('id', $t->id)->first();

            return response()->json(RespuestaApi::returnResultado('success', 'Se guardo con éxito', $dataRe));
        } catch (Exception $e) {
            $log->logError(TableroController::class, 'Error al guardar un tablero', $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function editTablero(Request $request, $id)
    {
        $log = new Funciones();
        try {
            $eliminados = $request->input('eliminados');
            $usuarios = $request->input('usuarios');
            $tablero = $request->all();

            $tab = DB::transaction(function () use ($tablero, $id, $eliminados, $usuarios) {
                // Actualiza la información del tablero
                Tablero::where('id', $id)
                    ->update([
                        'dep_id' => $tablero['dep_id'],
                        'nombre' => $tablero['nombre'],
                        'descripcion' => $tablero['descripcion'],
                        'estado' => $tablero['estado'],
                    ]);

                // Elimina usuarios según la información proporcionada
                for ($i = 0; $i < sizeof($eliminados); $i++) {
                    if ($id && $eliminados[$i]['id']) {
                        DB::delete("DELETE FROM crm.tablero_user WHERE tab_id = " . $id . " and user_id = " . $eliminados[$i]['id']);
                    }
                }

                // Agrega usuarios según la información proporcionada
                for ($i = 0; $i < sizeof($usuarios); $i++) {

                    DB::update(
                        "UPDATE crm.tablero_user SET user_id = ?, tab_id = ?, permisos = ?
                    WHERE tab_id = ? AND user_id = ?",
                        [
                            $usuarios[$i]['id'],
                            $id,
                            $usuarios[$i]['permisos'],
                            $id,
                            $usuarios[$i]['id']
                        ]
                    );


                    $tabl = TableroUsuario::where('tab_id', $id)->where('user_id', $usuarios[$i])->first();
                    if (!$tabl) {
                        DB::insert('INSERT INTO crm.tablero_user (user_id, tab_id, permisos) values (?, ?, ?)', [$usuarios[$i]['id'], $id, $usuarios[$i]['permisos']]);
                    }
                }

                return $tablero;
            });

            $log->logInfo(TableroController::class, 'Se actualizo con exito el tablero con el ID: ' . $id);

            $dataRe = Tablero::where('id', $tab['id'])->first();

            return response()->json(RespuestaApi::returnResultado('success', 'Se actualizó con éxito', $dataRe));
        } catch (Exception $e) {
            $log->logError(TableroController::class, 'Error al actualizar el tablero: ' . $id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error al actualizar el tablero', $e->getMessage()));
        }
    }

    public function editMiembrosByTableroId($id)
    {
        $log = new Funciones();
        try {
            $tablero = Tablero::where('id', $id)->with('tableroUsuario.usuario.departamento')->first();

            $log->logInfo(TableroController::class, 'Se listo con exito los miembros del tablero con el ID: ' . $id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $tablero));
        } catch (Exception $e) {
            $log->logError(TableroController::class, 'Error al listar los miembros del tablero con el ID: ' . $id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function listTableroByDepId($dep_id)
    {
        $log = new Funciones();
        try {
            $data = Tablero::where('dep_id', $dep_id)->where('estado', true)->with('fase')->get();

            $log->logInfo(TableroController::class, 'Se listo con exito los tableros, por departamento ID: ' . $dep_id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (Exception $e) {
            $log->logError(TableroController::class, 'Error al listar los tableros, por departamento ID: ' . $dep_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    public function permisoTableroUsuario($tab_id, $user_id)
    {
        $log = new Funciones();
        try {
            // 07-nov: el permiso es el del usuario del token; el {user_id} de la URL se ignora
            $user_id = auth('api')->id();
            $tablero = TableroUsuario::where('tab_id', $tab_id)->where('user_id', $user_id)->first();

            $log->logInfo(TableroController::class, 'Se listo con exito el permiso del usuario ID: ' . $user_id . ' y del tablero con ID: ' . $tab_id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $tablero));
        } catch (Exception $e) {
            $log->logError(TableroController::class, 'Error al listar el permiso del usuario ID: ' . $user_id . ' y del tablero con ID: ' . $tab_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function listTablerosByUserId($user_id)
    {
        try {
            $tablerosUsuario = TableroUsuario::where('user_id', $user_id)
                ->with(['tableros' => function ($query) {
                    $query->where('estado', true);
                }])->get();

            // array que va a guardar los tableros del usuario
            $todosLosTableros = [];

            foreach ($tablerosUsuario as $tu) {
                foreach ($tu->tableros as $tablero) {
                    $todosLosTableros[] = $tablero;
                }
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $todosLosTableros));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }





    // !START EndPoint para la tabla o pantalla de MIS CASOS
    // QUITADO 9-dic: los 6 métodos de abajo leían crm.av_mis_casos (15-30 s); los reemplaza listarMisCasos.
    // // ?START filtros por fechas
    // public function listTableroMisCasosPendientes($fechaInicio, $fechaFin, $user_id)
    // {
    //     $log = new Funciones();
    //     try {
    //         // 07-nov: "Mis casos" son los del usuario del token; el {user_id} de la URL se ignora (solo lo manda
    //         // tablero-mis-casos con el id propio; ninguna pantalla de administrador la usa para ver a otro)
    //         $user_id = auth('api')->id();

    //         $fechaInicio = Carbon::parse($fechaInicio)->startOfDay(); // Opcional: incluye todo el día
    //         $fechaFin = Carbon::parse($fechaFin)->endOfDay();         // Opcional: incluye todo el día

    //         $data = VistaMisCasos::where(function ($query) use ($user_id) {
    //             $query->where('id_usuario_miembro', $user_id);
    //         })
    //             ->whereBetween('fecha_inicio', [$fechaInicio, $fechaFin])
    //             // ->with(['miembros.usuario.departamento', 'estadodos'])
    //             ->with(['estadodos'])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->whereNotIn('nombre', ['TERMINADO', 'Rechazado']);
    //             })
    //             ->get();

    //         $log->logInfo(TableroController::class, 'Se listo con exito los casos para el tablero mis casos, con el user_id: ' . $user_id);

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         $log->logError(TableroController::class, 'Error al listar los casos para el tablero mis casos, con el user_id: ' . $user_id, $e);

    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }

    // public function listTableroMisCasosTerminados($fechaInicio, $fechaFin, $user_id)
    // {
    //     $log = new Funciones();
    //     try {
    //         $user_id = auth('api')->id(); // 07-nov: el del token, no el de la URL (ver listTableroMisCasosPendientes)

    //         $fechaInicio = Carbon::parse($fechaInicio)->startOfDay(); // Opcional: incluye todo el día
    //         $fechaFin = Carbon::parse($fechaFin)->endOfDay();         // Opcional: incluye todo el día

    //         $data = VistaMisCasos::where(function ($query) use ($user_id) {
    //             $query->where('id_usuario_miembro', $user_id);
    //         })
    //             ->whereBetween('fecha_inicio', [$fechaInicio, $fechaFin])
    //             //->with(['miembros.usuario.departamento', 'estadodos'])
    //             ->with(['estadodos'])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->where('nombre', 'TERMINADO');
    //             })
    //             ->get();

    //         $log->logInfo(TableroController::class, 'Se listo con exito los casos para el tablero mis casos, con el user_id: ' . $user_id);

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         $log->logError(TableroController::class, 'Error al listar los casos para el tablero mis casos, con el user_id: ' . $user_id, $e);

    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }

    // public function listTableroMisCasosRechazados($fechaInicio, $fechaFin, $user_id)
    // {
    //     $log = new Funciones();
    //     try {
    //         $user_id = auth('api')->id(); // 07-nov: el del token, no el de la URL (ver listTableroMisCasosPendientes)

    //         $fechaInicio = Carbon::parse($fechaInicio)->startOfDay(); // Opcional: incluye todo el día
    //         $fechaFin = Carbon::parse($fechaFin)->endOfDay();         // Opcional: incluye todo el día

    //         $data = VistaMisCasos::where(function ($query) use ($user_id) {
    //             $query->where('id_usuario_miembro', $user_id);
    //         })
    //             ->whereBetween('fecha_inicio', [$fechaInicio, $fechaFin])
    //             //->with(['miembros.usuario.departamento', 'estadodos'])
    //             ->with(['estadodos'])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->where('nombre', 'Rechazado');
    //             })
    //             ->get();

    //         $log->logInfo(TableroController::class, 'Se listo con exito los casos para el tablero mis casos, con el user_id: ' . $user_id);

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         $log->logError(TableroController::class, 'Error al listar los casos para el tablero mis casos, con el user_id: ' . $user_id, $e);

    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }
    // // ?END filtros por fechas



    // // ?START filtros por campo específico
    // public function listTableroMisCasosPendientesPorCampo($tipo_campo, $valor, $user_id)
    // {
    //     $log = new Funciones();
    //     try {
    //         $user_id = auth('api')->id(); // 07-nov: el del token, no el de la URL (ver listTableroMisCasosPendientes)

    //         $data = VistaMisCasos::where(function ($query) use ($user_id) {
    //             $query->where('id_usuario_miembro', $user_id);
    //         })
    //             ->where($tipo_campo, 'ILIKE', '%' . $valor . '%')
    //             ->with(['estadodos'])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->whereNotIn('nombre', ['TERMINADO', 'Rechazado']);
    //             })
    //             ->get();

    //         $log->logInfo(TableroController::class, 'Se listo con exito los casos para el tablero mis casos por campo: ' . $tipo_campo . ', valor: ' . $valor . ', user_id: ' . $user_id);

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         $log->logError(TableroController::class, 'Error al listar los casos para el tablero mis casos por campo, user_id: ' . $user_id, $e);

    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }

    // public function listTableroMisCasosTerminadosPorCampo($tipo_campo, $valor, $user_id)
    // {
    //     $log = new Funciones();
    //     try {
    //         $user_id = auth('api')->id(); // 07-nov: el del token, no el de la URL (ver listTableroMisCasosPendientes)

    //         $data = VistaMisCasos::where(function ($query) use ($user_id) {
    //             $query->where('id_usuario_miembro', $user_id);
    //         })
    //             ->where($tipo_campo, 'ILIKE', '%' . $valor . '%')
    //             ->with(['estadodos'])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->where('nombre', 'TERMINADO');
    //             })
    //             ->get();

    //         $log->logInfo(TableroController::class, 'Se listo con exito los casos terminados para el tablero mis casos por campo: ' . $tipo_campo . ', valor: ' . $valor . ', user_id: ' . $user_id);

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         $log->logError(TableroController::class, 'Error al listar los casos terminados para el tablero mis casos por campo, user_id: ' . $user_id, $e);

    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }

    // public function listTableroMisCasosRechazadosPorCampo($tipo_campo, $valor, $user_id)
    // {
    //     $log = new Funciones();
    //     try {
    //         $user_id = auth('api')->id(); // 07-nov: el del token, no el de la URL (ver listTableroMisCasosPendientes)

    //         $data = VistaMisCasos::where(function ($query) use ($user_id) {
    //             $query->where('id_usuario_miembro', $user_id);
    //         })
    //             ->where($tipo_campo, 'ILIKE', '%' . $valor . '%')
    //             ->with(['estadodos'])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->where('nombre', 'Rechazado');
    //             })
    //             ->get();

    //         $log->logInfo(TableroController::class, 'Se listo con exito los casos rechazados para el tablero mis casos por campo: ' . $tipo_campo . ', valor: ' . $valor . ', user_id: ' . $user_id);

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         $log->logError(TableroController::class, 'Error al listar los casos rechazados para el tablero mis casos por campo, user_id: ' . $user_id, $e);

    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }
    // // ?END filtros por campo específico

    // 9-dic: Mis Casos paginado: los casos donde el usuario del token es miembro, una pestaña a la vez
    // (crm.fn_mis_casos_listar_paginado). tamanio = 0 es el Excel: todo lo filtrado, con tope. Reemplaza a los 6 de arriba.
    public function listarMisCasos(Request $request)
    {
        $log = new Funciones();
        $userId = auth('api')->id();
        try {
            $pagina = max((int) $request->query('pagina', 1), 1);
            $tamanio = (int) $request->query('tamanio', 10);
            if ($tamanio <= 0 || $tamanio > self::TOPE_EXCEL_MIS_CASOS) {
                $tamanio = self::TOPE_EXCEL_MIS_CASOS;
            }

            // Por campo no cuentan las fechas, como antes; las fechas van por día completo
            $campo = in_array($request->query('campo'), ['identificacion', 'cliente_caso', 'caso_id'], true) ? $request->query('campo') : null;
            $desde = $campo || !$request->query('desde') ? null : Carbon::parse($request->query('desde'))->toDateString();
            $hasta = $campo || !$request->query('hasta') ? null : Carbon::parse($request->query('hasta'))->toDateString();

            $registros = DB::select('SELECT * FROM crm.fn_mis_casos_listar_paginado(?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $userId,
                (string) $request->query('pestana', 'EJECUCION'),
                $desde,
                $hasta,
                $campo,
                $campo ? trim((string) $request->query('valor', '')) : null,
                trim((string) $request->query('busqueda', '')),
                $pagina,
                $tamanio,
            ]);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', [
                'registros' => $registros,
                'total' => (int) ($registros[0]->total_registros ?? 0),
                'pagina' => $pagina,
                'tamanio' => $tamanio,
            ]));
        } catch (\Throwable $th) {
            $log->logError(TableroController::class, 'Error al listar Mis Casos, user_id: ' . $userId, $th);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron listar los casos', $th->getMessage()));
        }
    }
    // !END EndPoint para la tabla o pantalla de MIS CASOS
    //





    //
    // !START EndPoint para la tabla o pantalla de TODOS LOS CASOS
    // // ?START filtros por fechas

    // // * START SuperUsuario
    // public function listTodosLosCasosPendientesSuperUsuario($fechaInicio, $fechaFin)
    // {
    //     try {
    //         $fechaInicio = Carbon::parse($fechaInicio)->startOfDay(); // Opcional: incluye todo el día
    //         $fechaFin = Carbon::parse($fechaFin)->endOfDay();         // Opcional: incluye todo el día

    //         $data = VistaTodosLosCasos::whereBetween('fecha_inicio', [$fechaInicio, $fechaFin])
    //             ->with([
    //                 'estadodos'
    //             ])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->whereNotIn('nombre', ['TERMINADO', 'Rechazado']);
    //             })
    //             ->get();

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }

    // public function listTodosLosCasosTerminadosSuperUsuario($fechaInicio, $fechaFin)
    // {
    //     try {
    //         $fechaInicio = Carbon::parse($fechaInicio)->startOfDay(); // Opcional: incluye todo el día
    //         $fechaFin = Carbon::parse($fechaFin)->endOfDay();         // Opcional: incluye todo el día

    //         $data = VistaTodosLosCasos::whereBetween('fecha_inicio', [$fechaInicio, $fechaFin])
    //             ->with([
    //                 'estadodos'
    //             ])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->where('nombre', 'TERMINADO');
    //             })
    //             ->get();

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }

    // public function listTodosLosCasosRechazadosSuperUsuario($fechaInicio, $fechaFin)
    // {
    //     try {
    //         $fechaInicio = Carbon::parse($fechaInicio)->startOfDay(); // Opcional: incluye todo el día
    //         $fechaFin = Carbon::parse($fechaFin)->endOfDay();         // Opcional: incluye todo el día

    //         $data = VistaTodosLosCasos::whereBetween('fecha_inicio', [$fechaInicio, $fechaFin])
    //             ->with([
    //                 'estadodos'
    //             ])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->where('nombre', 'Rechazado');
    //             })
    //             ->get();

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }
    // // * END SuperUsuario



    // // * START Administrador
    // public function listTodosLosCasosPendientesAdministrador($fechaInicio, $fechaFin, $tab_id)
    // {
    //     try {
    //         $fechaInicio = Carbon::parse($fechaInicio)->startOfDay(); // Opcional: incluye todo el día
    //         $fechaFin = Carbon::parse($fechaFin)->endOfDay();         // Opcional: incluye todo el día

    //         $data = VistaTodosLosCasos::where('tab_id', $tab_id)
    //             ->whereBetween('fecha_inicio', [$fechaInicio, $fechaFin])
    //             ->with([
    //                 'estadodos'
    //             ])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->whereNotIn('nombre', ['TERMINADO', 'Rechazado']);
    //             })
    //             ->get();

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }

    // public function listTodosLosCasosTerminadosAdministrador($fechaInicio, $fechaFin, $tab_id)
    // {
    //     try {
    //         $fechaInicio = Carbon::parse($fechaInicio)->startOfDay(); // Opcional: incluye todo el día
    //         $fechaFin = Carbon::parse($fechaFin)->endOfDay();         // Opcional: incluye todo el día

    //         $data = VistaTodosLosCasos::where('tab_id', $tab_id)
    //             ->whereBetween('fecha_inicio', [$fechaInicio, $fechaFin])
    //             ->with([
    //                 'estadodos'
    //             ])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->where('nombre', 'TERMINADO');
    //             })
    //             ->get();

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }

    // public function listTodosLosCasosRechazadosAdministrador($fechaInicio, $fechaFin, $tab_id)
    // {
    //     try {
    //         $fechaInicio = Carbon::parse($fechaInicio)->startOfDay(); // Opcional: incluye todo el día
    //         $fechaFin = Carbon::parse($fechaFin)->endOfDay();         // Opcional: incluye todo el día

    //         $data = VistaTodosLosCasos::where('tab_id', $tab_id)
    //             ->whereBetween('fecha_inicio', [$fechaInicio, $fechaFin])
    //             ->with([
    //                 'estadodos'
    //             ])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->where('nombre', 'Rechazado');
    //             })
    //             ->get();

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }
    // // * END Administrador



    // // * START Usuario Comun
    // public function listTodosLosCasosPendientesUsuarioComun($fechaInicio, $fechaFin, $tab_id)
    // {
    //     try {
    //         $fechaInicio = Carbon::parse($fechaInicio)->startOfDay(); // Opcional: incluye todo el día
    //         $fechaFin = Carbon::parse($fechaFin)->endOfDay();         // Opcional: incluye todo el día

    //         $data = VistaTodosLosCasos::where('tab_id', $tab_id)
    //             ->where('acc_publico', false)
    //             ->whereBetween('fecha_inicio', [$fechaInicio, $fechaFin])
    //             ->with([
    //                 'estadodos'
    //             ])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->whereNotIn('nombre', ['TERMINADO', 'Rechazado']);
    //             })
    //             ->get();

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }

    // public function listTodosLosCasosTerminadosUsuarioComun($fechaInicio, $fechaFin, $tab_id)
    // {
    //     try {
    //         $fechaInicio = Carbon::parse($fechaInicio)->startOfDay(); // Opcional: incluye todo el día
    //         $fechaFin = Carbon::parse($fechaFin)->endOfDay();         // Opcional: incluye todo el día

    //         $data = VistaTodosLosCasos::where('tab_id', $tab_id)
    //             ->where('acc_publico', false)
    //             ->whereBetween('fecha_inicio', [$fechaInicio, $fechaFin])
    //             ->with([
    //                 'estadodos'
    //             ])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->where('nombre', 'TERMINADO');
    //             })
    //             ->get();

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }

    // public function listTodosLosCasosRechazadosUsuarioComun($fechaInicio, $fechaFin, $tab_id)
    // {
    //     try {
    //         $fechaInicio = Carbon::parse($fechaInicio)->startOfDay(); // Opcional: incluye todo el día
    //         $fechaFin = Carbon::parse($fechaFin)->endOfDay();         // Opcional: incluye todo el día

    //         $data = VistaTodosLosCasos::where('tab_id', $tab_id)
    //             ->where('acc_publico', false)
    //             ->whereBetween('fecha_inicio', [$fechaInicio, $fechaFin])
    //             ->with([
    //                 'estadodos'
    //             ])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->where('nombre', 'Rechazado');
    //             })
    //             ->get();

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }
    // // * END Usuario Comun
    // // ?END filtros por fechas





    // // ?START filtros por campo específico
    // // * START SuperUsuario
    // public function listTodosLosCasosPendientesSuperUsuarioPorCampo($tipo_campo, $valor)
    // {
    //     try {
    //         $data = VistaTodosLosCasos::where($tipo_campo, 'ILIKE', '%' . $valor . '%')
    //             ->with(['estadodos'])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->whereNotIn('nombre', ['TERMINADO', 'Rechazado']);
    //             })
    //             ->get();

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }

    // public function listTodosLosCasosTerminadosSuperUsuarioPorCampo($tipo_campo, $valor)
    // {
    //     try {
    //         $data = VistaTodosLosCasos::where($tipo_campo, 'ILIKE', '%' . $valor . '%')
    //             ->with(['estadodos'])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->where('nombre', 'TERMINADO');
    //             })
    //             ->get();

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }

    // public function listTodosLosCasosRechazadosSuperUsuarioPorCampo($tipo_campo, $valor)
    // {
    //     try {
    //         $data = VistaTodosLosCasos::where($tipo_campo, 'ILIKE', '%' . $valor . '%')
    //             ->with(['estadodos'])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->where('nombre', 'Rechazado');
    //             })
    //             ->get();

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }
    // // * END SuperUsuario



    // // * START Administrador
    // public function listTodosLosCasosPendientesAdministradorPorCampo($tipo_campo, $valor, $tab_id)
    // {
    //     try {
    //         $data = VistaTodosLosCasos::where('tab_id', $tab_id)
    //             ->where($tipo_campo, 'ILIKE', '%' . $valor . '%')
    //             ->with([
    //                 'estadodos'
    //             ])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->whereNotIn('nombre', ['TERMINADO', 'Rechazado']);
    //             })
    //             ->get();

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }

    // public function listTodosLosCasosTerminadosAdministradorPorCampo($tipo_campo, $valor, $tab_id)
    // {
    //     try {
    //         $data = VistaTodosLosCasos::where('tab_id', $tab_id)
    //             ->where($tipo_campo, 'ILIKE', '%' . $valor . '%')
    //             ->with([
    //                 'estadodos'
    //             ])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->where('nombre', 'TERMINADO');
    //             })
    //             ->get();

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }

    // public function listTodosLosCasosRechazadosAdministradorPorCampo($tipo_campo, $valor, $tab_id)
    // {
    //     try {
    //         $data = VistaTodosLosCasos::where('tab_id', $tab_id)
    //             ->where($tipo_campo, 'ILIKE', '%' . $valor . '%')
    //             ->with([
    //                 'estadodos'
    //             ])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->where('nombre', 'Rechazado');
    //             })
    //             ->get();

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }
    // // * END Administrador



    // // * START Usuario Comun
    // public function listTodosLosCasosPendientesUsuarioComunPorCampo($tipo_campo, $valor, $tab_id)
    // {
    //     try {
    //         $data = VistaTodosLosCasos::where('tab_id', $tab_id)
    //             ->where('acc_publico', false)
    //             ->where($tipo_campo, 'ILIKE', '%' . $valor . '%')
    //             ->with([
    //                 'estadodos'
    //             ])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->whereNotIn('nombre', ['TERMINADO', 'Rechazado']);
    //             })
    //             ->get();

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }

    // public function listTodosLosCasosTerminadosUsuarioComunPorCampo($tipo_campo, $valor, $tab_id)
    // {
    //     try {
    //         $data = VistaTodosLosCasos::where('tab_id', $tab_id)
    //             ->where('acc_publico', false)
    //             ->where($tipo_campo, 'ILIKE', '%' . $valor . '%')
    //             ->with([
    //                 'estadodos'
    //             ])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->where('nombre', 'TERMINADO');
    //             })
    //             ->get();

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }

    // public function listTodosLosCasosRechazadosUsuarioComunPorCampo($tipo_campo, $valor, $tab_id)
    // {
    //     try {
    //         $data = VistaTodosLosCasos::where('tab_id', $tab_id)
    //             ->where('acc_publico', false)
    //             ->where($tipo_campo, 'ILIKE', '%' . $valor . '%')
    //             ->with([
    //                 'estadodos'
    //             ])
    //             ->whereHas('estadodos', function ($query) {
    //                 $query->where('nombre', 'Rechazado');
    //             })
    //             ->get();

    //         return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
    //     } catch (Exception $e) {
    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }
    // // * END Usuario Comun
    // // ?END filtros por campo específico
    // !END EndPoint para la tabla o pantalla de TODOS LOS CASOS

    // Todos los casos (pantalla de auditores): el superusuario ve todo; el resto, los casos de los tipos de caso
    // marcados en su perfil (crm.perfil_tipo_caso), sin ser miembro del tablero ni del caso.
    // Sin busqueda -> crm.fn_todos_los_casos_listar_paginacion | con busqueda -> crm.fn_todos_los_casos_buscar_paginacion
    // tamanio = 0 es el Excel: todo lo filtrado, con tope. Reemplaza a los 18 métodos de arriba (comentados).
    public function listarTodosLosCasos(Request $request)
    {
        try {
            $user = auth()->user();
            $pagina = max((int) $request->query('pagina', 1), 1);
            $tamanio = (int) $request->query('tamanio', 10);
            $busqueda = trim((string) $request->query('busqueda', ''));

            if ($tamanio <= 0 || $tamanio > self::TOPE_EXCEL_TODOS_LOS_CASOS) {
                $tamanio = self::TOPE_EXCEL_TODOS_LOS_CASOS;
            }

            // Perfil sin tipos de caso marcados: no ve nada y la pantalla lo avisa.
            $sinTipos = (int) $user->usu_tipo !== 3
                && !DB::table('crm.perfil_tipo_caso')->where('profile_id', $user->profile_id)->exists();

            if ($sinTipos) {
                $registros = [];
            } elseif ($busqueda !== '') {
                $registros = DB::select('SELECT * FROM crm.fn_todos_los_casos_buscar_paginacion(?, ?, ?, ?)', [$user->id, $pagina, $tamanio, $busqueda]);
            } else {
                $registros = DB::select('SELECT * FROM crm.fn_todos_los_casos_listar_paginacion(?, ?, ?)', [$user->id, $pagina, $tamanio]);
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', [
                'registros' => $registros,
                'total' => (int) ($registros[0]->total_registros ?? 0),
                'pagina' => $pagina,
                'tamanio' => $tamanio,
                'sin_tipos' => $sinTipos,
            ]));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron listar los casos', $th->getMessage()));
        }
    }
    //





    //
    // !START EndPoint para la tabla o pantalla de REASIGNAR CASOS
    // Para SuperUsuario Pendientes
    public function listReasignarCasosPendientesSuperUsuario($fechaInicio, $fechaFin)
    {
        try {
            $fechaInicio = Carbon::parse($fechaInicio)->startOfDay(); // Opcional: incluye todo el día
            $fechaFin = Carbon::parse($fechaFin)->endOfDay();         // Opcional: incluye todo el día

            // DESACTIVADO 07-nov (el alcance lo decide reasignarCasosPendientesPorUsuTipo con el usu_tipo de la base):
            // $data = VistaTodosLosCasos::whereBetween('fecha_inicio', [$fechaInicio, $fechaFin])
            //     ->with([
            //         'estadodos'
            //     ])
            //     ->whereHas('estadodos', function ($query) {
            //         $query->where('nombre', '!=', 'TERMINADO');
            //     })
            //     ->get();
            $data = $this->reasignarCasosPendientesPorUsuTipo($fechaInicio, $fechaFin, null);

            // // Especificar las propiedades que representan fechas en tu objeto
            // $dateFields = ['created_at'];
            // // Utilizar la función map para transformar y obtener una nueva colección
            // $data->map(function ($item) use ($dateFields) {
            //     $funciones = new Funciones();
            //     $funciones->formatoFechaItem($item, $dateFields);
            //     return $item;
            // });

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    // Para administrador reasignacion de casos pendientes
    public function listReasignarCasosPendientesAdministrador($fechaInicio, $fechaFin, $tab_id)
    {
        try {
            $fechaInicio = Carbon::parse($fechaInicio)->startOfDay(); // Opcional: incluye todo el día
            $fechaFin = Carbon::parse($fechaFin)->endOfDay();         // Opcional: incluye todo el día

            // DESACTIVADO 07-nov (el alcance lo decide reasignarCasosPendientesPorUsuTipo con el usu_tipo de la base):
            // $data = VistaTodosLosCasos::where('tab_id', $tab_id)
            //     ->whereBetween('fecha_inicio', [$fechaInicio, $fechaFin])
            //     ->with([
            //         'estadodos'
            //     ])
            //     ->whereHas('estadodos', function ($query) {
            //         $query->where('nombre', '!=', 'TERMINADO');
            //     })
            //     ->get();
            $data = $this->reasignarCasosPendientesPorUsuTipo($fechaInicio, $fechaFin, $tab_id);

            // // Especificar las propiedades que representan fechas en tu objeto
            // $dateFields = ['created_at'];
            // // Utilizar la función map para transformar y obtener una nueva colección
            // $data->map(function ($item) use ($dateFields) {
            //     $funciones = new Funciones();
            //     $funciones->formatoFechaItem($item, $dateFields);
            //     return $item;
            // });

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    // Para usuario comun reasignacion de casos pendientes
    public function listReasignarCasosPendientesUsuarioComun($fechaInicio, $fechaFin, $tab_id, $user_id)
    {
        try {
            $fechaInicio = Carbon::parse($fechaInicio)->startOfDay(); // Opcional: incluye todo el día
            $fechaFin = Carbon::parse($fechaFin)->endOfDay();         // Opcional: incluye todo el día

            // DESACTIVADO 07-nov (el alcance lo decide reasignarCasosPendientesPorUsuTipo con el usu_tipo de la base y el
            // usuario sale del token; el {user_id} de la URL se ignora):
            // $data = VistaTodosLosCasos::where('tab_id', $tab_id)
            //     ->where('user_id', $user_id)
            //     ->whereBetween('fecha_inicio', [$fechaInicio, $fechaFin])
            //     ->with([
            //         'estadodos'
            //     ])
            //     ->whereHas('estadodos', function ($query) {
            //         $query->where('nombre', '!=', 'TERMINADO');
            //     })
            //     ->get();
            $data = $this->reasignarCasosPendientesPorUsuTipo($fechaInicio, $fechaFin, $tab_id);

            // // Especificar las propiedades que representan fechas en tu objeto
            // $dateFields = ['created_at'];
            // // Utilizar la función map para transformar y obtener una nueva colección
            // $data->map(function ($item) use ($dateFields) {
            //     $funciones = new Funciones();
            //     $funciones->formatoFechaItem($item, $dateFields);
            //     return $item;
            // });

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    // 07-nov: casos pendientes de Reasignar casos y Mover casos. El front elige la ruta (SuperUsuario, Administrador o
    // UsuarioComun) con el usu_tipo de su sesión; el back no le cree y decide con el usu_tipo de la base:
    //   3 (superusuario)          -> todos los tableros, o el tablero que llegó (como hoy);
    //   2 y 5 (admin, moderador)  -> el tablero que llegó; sin tablero (ruta de superusuario), los tableros donde es miembro;
    //   4 y los demás             -> solo los casos asignados a él (del tablero que llegó, si llegó).
    // Con la sesión al día da lo mismo que hoy; cambia solo si la sesión del front está vieja o alguien pide otra ruta.
    private function reasignarCasosPendientesPorUsuTipo($fechaInicio, $fechaFin, $tab_id = null)
    {
        $usuario = auth('api')->user();
        $usuTipo = (int) $usuario->usu_tipo;

        $query = VistaTodosLosCasos::whereBetween('fecha_inicio', [$fechaInicio, $fechaFin])
            ->with([
                'estadodos'
            ])
            ->whereHas('estadodos', function ($query) {
                // QUITADO 12-dic: $query->where('nombre', '!=', 'TERMINADO');
                $query->noTerminado(); // 12-dic: por marca
            });

        if ($tab_id !== null) {
            $query->where('tab_id', $tab_id);
        }

        if ($usuTipo === 3) {
            // ve todo (o el tablero que llegó)
        } elseif ($usuTipo === 2 || $usuTipo === 5) {
            if ($tab_id === null) {
                $query->whereIn('tab_id', function ($sub) use ($usuario) {
                    $sub->select('tab_id')->from('crm.tablero_user')->where('user_id', $usuario->id);
                });
            }
        } else {
            $query->where('user_id', $usuario->id);
        }

        return $query->get();
    }
    // !END EndPoint para la tabla o pantalla de REASIGNAR CASOS





    //! START PARA LA PANTALLA DE MOVER CASOS MASIVAMENTE
    public function listFasesByTableroId($tab_id)
    {
        try {
            $data = Fase::where('tab_id', $tab_id)
                ->orderBy('orden', 'asc')
                ->get();

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function listTiposCasoByTableroId($tab_id)
    {
        try {
            $data = DB::select("SELECT DISTINCT tc.*
                                FROM crm.tipo_caso tc
                                    INNER JOIN crm.tipo_caso_tablero tct ON tc.id = tct.tipo_caso_id
                                WHERE tct.tab_id = ?
                                ORDER BY tc.nombre ASC", [$tab_id]);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function listEstadosByTableroId($tab_id)
    {
        try {
            $data = Estados::where('tab_id', $tab_id)
                ->where('estado', true)
                ->orderBy('nombre', 'asc')
                ->get();

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function listCasosByFiltros($tab_id, $fase_id, $tipo_caso_id, $estado_id, $fechaInicio, $fechaFin)
    {
        try {
            $fechaInicio = Carbon::parse($fechaInicio)->startOfDay();
            $fechaFin = Carbon::parse($fechaFin)->endOfDay();

            $query = VistaTodosLosCasos::where('tab_id', $tab_id)
                ->where('fas_id', $fase_id)
                ->where('tc_id', $tipo_caso_id)
                ->where('estado_2', $estado_id)
                ->whereBetween('fecha_inicio', [$fechaInicio, $fechaFin])
                ->with(['estadodos'])
                ->whereHas('estadodos', function ($query) {
                    // QUITADO 12-dic: $query->where('nombre', '!=', 'TERMINADO');
                    $query->noTerminado(); // 12-dic: por marca
                });

            $data = $query->get();

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function listCasosByFaseId($fase_id, $fechaInicio, $fechaFin)
    {
        try {

            $fechaInicio = Carbon::parse($fechaInicio)->startOfDay(); // Opcional: incluye todo el día
            $fechaFin = Carbon::parse($fechaFin)->endOfDay();         // Opcional: incluye todo el día

            $data = VistaTodosLosCasos::where('fas_id', $fase_id)
                ->whereBetween('fecha_inicio', [$fechaInicio, $fechaFin])
                ->with([
                    'estadodos'
                ])
                ->whereHas('estadodos', function ($query) {
                    // QUITADO 12-dic: $query->where('nombre', '!=', 'TERMINADO');
                    $query->noTerminado(); // 12-dic: por marca
                })
                ->get();

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }
    //! END PARA LA PANTALLA DE MOVER CASOS MASIVAMENTE

}
