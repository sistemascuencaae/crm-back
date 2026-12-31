<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use App\Http\Resources\crm\Funciones;
use App\Models\crm\TipoCaso;
use App\Models\configuracion\TipoCasoTablero;
use App\Models\crm\TipoCasoCTipoTarea;
use App\Models\crm\TipoCasoFormulas;
use App\Models\Formulario\FormSeccion;
use App\Models\Formulario\Formulario;
use App\Models\Formulario\FormularioTipoCaso;
use App\Models\Formulario\Parametro;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\RespuestaApi;

class TipoCasoController extends Controller
{
    // 31-dic: los códigos que levanta crm.fn_tipo_caso_listar_por_cliente.
    private const MENSAJES_ERROR = [
        'IDENTIFICACION_INVALIDA' => 'La identificación ingresada no es válida.',
        'SIN_CALIFICADOR' => 'La agencia no tiene configurado el calificador de consulta.',
        'SIN_TIPOS_CASO' => 'No hay tipos de caso disponibles para este cliente.',
    ];

    // 27-oct: las formas de cotizar del tipo de caso (checks Contado, Crédito y Tarjeta de crédito). Si vienen tienen que
    // ser sí o no; si no vienen, al agregar quedan las de la base (solo crédito) y al editar no se tocan.
    // Devuelve el mensaje del primer error o null.
    private function validarFormasCotizar(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cotiza_contado' => 'sometimes|boolean',
            'cotiza_credito' => 'sometimes|boolean',
            'cotiza_tarjeta' => 'sometimes|boolean',
            // 30-oct: el switch "Pide calificación"
            'requiere_calificacion' => 'sometimes|boolean',
            // 19-nov: el switch "Pide precalifica"
            'requiere_precalifica' => 'sometimes|boolean',
            // 8-dic: el switch "Crear el caso al actualizar el cliente"
            'crear_caso_al_actualizar_cliente' => 'sometimes|boolean',
            // 31-dic: el switch "Consultar primero la cédula"
            'consultar_cedula_primero' => 'sometimes|boolean',
        ], [
            'boolean' => 'El valor de :attribute debe ser sí o no.',
        ], [
            'cotiza_contado' => 'Contado',
            'cotiza_credito' => 'Crédito',
            'cotiza_tarjeta' => 'Tarjeta de crédito',
            'requiere_calificacion' => 'Pide calificación',
            'requiere_precalifica' => 'Pide precalifica',
            'crear_caso_al_actualizar_cliente' => 'Crear el caso al actualizar el cliente',
            'consultar_cedula_primero' => 'Consultar primero la cédula',
        ]);

        return $validator->fails() ? $validator->errors()->first() : null;
    }

    public function addTipoCaso(Request $request)
    {
        try {
            $error = null;
            $exitoso = null;

            // 27-oct: formas de cotizar
            $errorFormasCotizar = $this->validarFormasCotizar($request);
            if ($errorFormasCotizar) {
                return response()->json(RespuestaApi::returnResultado('error', $errorFormasCotizar, ''));
            }

            // Validar si ya existe un registro con el mismo ctt_id
            DB::transaction(function () use ($request, &$error, &$exitoso) {
                $ctipo_tarea_id = $request->input('ctipo_tarea_id');

                // Añadir la cadena transformada al request
                $request->merge(['tab' => json_encode($request->tab)]);

                // Si no existe, crea un nuevo registro
                $tipoCaso = TipoCaso::create($request->all());

                // Inserción en la tabla 'tipo_caso_ctipo_tarea'
                if ($ctipo_tarea_id) {
                    TipoCasoCTipoTarea::create([
                        'tipo_caso_id' => $tipoCaso->id,
                        'ctipo_tarea_id' => $ctipo_tarea_id,
                    ]);
                }


                // Verificar que el array de tab_id esté presente
                if ($request->has('tab_id') && is_array($request->tab_id) && $tipoCaso->id) {
                    // Iteramos sobre el array de tab_id y creamos las relaciones en la tabla tipo_caso_tablero
                    foreach ($request->tab_id as $tabId) {
                        TipoCasoTablero::create([
                            'tipo_caso_id' => $tipoCaso->id, // Asegúrate de usar el ID de tipoCaso correspondiente
                            'tab_id' => $tabId,
                        ]);
                    }
                }


                $exitoso = TipoCaso::with('form', 'tipo_caso_tablero.tablero', 'tipoCasoCTipoTarea.cTipoTarea.dTipoTarea')
                            ->select('*', DB::raw("
                                CASE 
                                    WHEN categoria_caso = 2 THEN 'ACTIVIDAD'
                                    WHEN categoria_caso = 3 THEN 'RECORDATORIO'
                                    ELSE 'TABLERO'
                                END as categoria_caso_nombre
                            "))
                            ->orderBy('id', 'ASC')
                            ->get();

                return null;
            });

            if ($error) {
                return response()->json(RespuestaApi::returnResultado('error', $error, ''));
            } else {
                return response()->json(RespuestaApi::returnResultado('success', 'Se guardó con éxito', $exitoso));
            }

        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', $e->getMessage(), $e));
        }
    }

    public function listAllTipoCaso()
    {
        try {
            $resultado = TipoCaso::with('form', 'tipo_caso_tablero.tablero', 'tipoCasoCTipoTarea.cTipoTarea.dTipoTarea')
                            ->select('*', DB::raw("
                                CASE 
                                    WHEN categoria_caso = 2 THEN 'ACTIVIDAD'
                                    WHEN categoria_caso = 3 THEN 'RECORDATORIO'
                                    ELSE 'TABLERO'
                                END as categoria_caso_nombre
                            "))
                            ->orderBy('id', 'ASC')
                            ->get();

            return response()->json(RespuestaApi::returnResultado('success', 'Se listó con éxito', $resultado));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    public function listTipoCasoByIdTablero($tab_id)
    {
        try {
            // $resultado = TipoCaso::where('tab_id', $tab_id)
            //     ->with('tipoCasoCTipoTarea.cTipoTarea.dTipoTarea')
            //     ->orderBy('estado', 'DESC')
            //     ->orderBy('id', 'DESC')
            //     ->get();
    
            $resultado = TipoCasoTablero::where('tab_id', $tab_id)
                            ->with('tipo_caso')
                            ->orderBy('id', 'ASC')
                            ->get();

            return response()->json(RespuestaApi::returnResultado('success', 'Se listó con éxito', $resultado));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    public function listByIdTipoCasoActivo($tc_id)
    {
        try {
            $resultado = TipoCaso::where('id', $tc_id)->first();

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $resultado));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function listTipoCasoByIdTableroEstadoActivo($tab_id)
    {
        try {
            // $resultado = TipoCaso::where('tab_id', $tab_id)->with('cTipoTarea.dTipoTarea')->where('estado', true)->orderBy('id', 'DESC')->get();
            // $resultado = TipoCaso::where('tab_id', $tab_id)->where('estado', true)->orderBy('id', 'DESC')->get();

            $resultado = TipoCasoTablero::where('tab_id', $tab_id)
            ->whereHas('tipo_caso', fn ($q) => $q->where('estado', true))
            ->with('tipo_caso')
            ->orderBy('id', 'DESC')
            ->get();


            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $resultado));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    // 31-dic: lo único que pide Nuevo Caso al abrir: si el tablero consulta primero la cédula y los tipos de caso que no la
    // piden. Los que la piden salen después, con el cliente (listTipoCasoPorCliente).
    public function listTipoCasoNuevoCaso($tab_id)
    {
        try {
            $tipos = TipoCasoTablero::where('tab_id', $tab_id)
                ->whereHas('tipo_caso', fn ($q) => $q->where('estado', true))
                ->with('tipo_caso')
                ->orderBy('id', 'DESC')
                ->get()
                ->pluck('tipo_caso');
            $sinCedula = $tipos->where('consultar_cedula_primero', false)->values();

            return response()->json(RespuestaApi::returnResultado('success', 'Se listó con éxito', [
                'cedula_primero' => $sinCedula->count() < $tipos->count(),
                'tipos' => $sinCedula,
            ]));
        } catch (Exception $e) {
            (new Funciones())->logError(TipoCasoController::class, 'Error al listar los tipos de caso de Nuevo Caso', $e);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron consultar los tipos de caso.', null));
        }
    }

    // 31-dic: Nuevo Caso con «Consultar primero la cédula»: los tipos de caso del tablero para ese cliente, según el calificador
    // y los tipos de su agencia (MULTINIVEL o la del usuario). Solo lee nuestra base: no consulta al calificador.
    public function listTipoCasoPorCliente(Request $request)
    {
        try {
            $identificacion = $request->input('identificacion');
            $data = DB::select('SELECT * FROM crm.fn_tipo_caso_listar_por_cliente(?, ?, ?)', [
                (int) $request->input('tab_id'),
                is_string($identificacion) ? $identificacion : null,
                auth('api')->id(),
            ]);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listó con éxito', $data));
        } catch (QueryException $e) {
            foreach (self::MENSAJES_ERROR as $codigo => $mensaje) {
                if (strpos($e->getMessage(), $codigo) !== false) {
                    return response()->json(RespuestaApi::returnResultado('error', $mensaje, null));
                }
            }
            (new Funciones())->logError(TipoCasoController::class, 'Error al listar los tipos de caso del cliente', $e);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron consultar los tipos de caso.', null));
        }
    }

    public function editTipoCaso(Request $request, $id)
    {
        try {
            // 27-oct: formas de cotizar
            $errorFormasCotizar = $this->validarFormasCotizar($request);
            if ($errorFormasCotizar) {
                return response()->json(RespuestaApi::returnResultado('error', $errorFormasCotizar, ''));
            }

            $respuesta = DB::transaction(function () use ($request, $id) {
            $tipoCaso = TipoCaso::findOrFail($id);

            // Eliminar la relación si 'ctipo_tarea_id_eliminar' está presente
            if ($request->has('ctipo_tarea_id_eliminar') && $request->ctipo_tarea_id_eliminar != null) {
                // Eliminar la relación de la tabla intermedia si existe
                DB::table('crm.tipo_caso_ctipo_tarea')
                    ->where('tipo_caso_id', $tipoCaso->id)
                    ->where('ctipo_tarea_id', $request->ctipo_tarea_id_eliminar)
                    ->delete();
            }

            // Crear o actualizar la relación 'ctipo_tarea_id' si está presente
            if ($request->has('ctipo_tarea_id') && $request->ctipo_tarea_id != null) {
                // Verificar si ya existe una relación con este tipo de tarea, si no, insertarla
                DB::table('crm.tipo_caso_ctipo_tarea')->updateOrInsert(
                    ['tipo_caso_id' => $tipoCaso->id, 'ctipo_tarea_id' => $request->ctipo_tarea_id] // Aquí puedes agregar otros campos si es necesario
                );
            }


            // Eliminar la relación si 'tab_id_eliminar' está presente
            if ($request->has('tab_id_eliminar') && $request->tab_id_eliminar != null) {
                // Eliminar la relación de la tabla intermedia si existe
                foreach ($request->tab_id_eliminar as $tab_eliminar) {
                    DB::table('crm.tipo_caso_tablero')
                    ->where('tipo_caso_id', $tipoCaso->id)
                    ->where('tab_id', $tab_eliminar)
                    ->delete();
                }
            }

   

            // Verificar que el array de tab_id esté presente
            if ($request->has('tab_id') && is_array($request->tab_id) && $tipoCaso->id) {
                // Iteramos sobre el array de tab_id y creamos las relaciones en la tabla tipo_caso_tablero
                foreach ($request->tab_id as $tabId) {
                    TipoCasoTablero::create([
                        'tipo_caso_id' => $tipoCaso->id, // Asegúrate de usar el ID de tipoCaso correspondiente
                        'tab_id' => $tabId,
                    ]);
                }
            }

            $request->merge(['tab' => json_encode($request->tab)]);

            $tipoCaso->update($request->all());

            return TipoCaso::with('form', 'tipo_caso_tablero.tablero', 'tipoCasoCTipoTarea.cTipoTarea.dTipoTarea')
                        ->select('*', DB::raw("
                                CASE 
                                    WHEN categoria_caso = 2 THEN 'ACTIVIDAD'
                                    WHEN categoria_caso = 3 THEN 'RECORDATORIO'
                                    ELSE 'TABLERO'
                                END as categoria_caso_nombre
                            "))
                        ->orderBy('id', 'ASC')
                        ->get();
        });

            return response()->json(RespuestaApi::returnResultado('success', 'Se actualizó con éxito', $respuesta));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function deleteTipoCaso($id)
    {
        try {
            $respuesta = DB::transaction(function () use ($id) {
                $resultado = TipoCaso::findOrFail($id);

                $resultado->delete();

                return $resultado;
            });
            
            return response()->json(RespuestaApi::returnResultado('success', 'Se elimino con éxito', $respuesta));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', $e->getMessage(), $e));
        }
    }

    public function addFormularioTc($tab_id)
    {
        $log = new Funciones();

        try {
            $formularios = DB::select("SELECT * FROM crm.formulario fo
            inner join crm.formulario_tipo_caso ftc on ftc.form_id = fo.id
            where ftc.tab_id = $tab_id");

            $log->logInfo(CTareaController::class, 'Se listo con exito los formularios del tablero, con el ID: ' . $tab_id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $formularios));
        } catch (Exception $e) {
            $log->logError(
                CTareaController::class,
                'Error al listar las tareas del tablero, con el ID: ' . $tab_id,
                $e
            );

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function getByTipoCasIdFormu1($tcId)
    {
        $log = new Funciones();

        try {
            $formulario = DB::selectOne("SELECT * from crm.formulario_tipo_caso where tc_id = $tcId");

            //$log->logInfo(CTareaController::class, 'Se listo con exito los formularios del tablero, con el ID: ' . $tcId);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $formulario));
        } catch (Exception $e) {
            // $log->logError(
            //     CTareaController::class,
            //     'Error al listar las formulario del tablero, con el ID: ' . $tcId,
            //     $e
            // );

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function getByTipoCasIdFormu($tcId)
    {
        //try {
        $parametros = Parametro::with('parametroHijos')->get();
        $form = DB::selectOne("SELECT * from crm.formulario_tipo_caso where tc_id = $tcId");
        $formulario = Formulario::with([
            'campo.tipo',
            'campo.likert',
            'campo.parametro.parametroHijos',
            'campo.valor' => function ($query) use ($tcId) {
                $query->where('pac_id', 0);
            },
        ])->find($form->form_id);
        $secciones = FormSeccion::where('form_id', $form->form_id)
            ->where('estado', true)
            ->orderBy('orden', 'asc')
            ->get();

        //$campoController = new CampoController();

        //$totalesSecciones = $campoController->getTotalesSecciones($formId, $pacId);
        ///$totalGlobalForm = $campoController->getTotalGlobalForm($formId, $pacId);
        //$camposImprimir = $this->camposImprimir($formId, $pacId);
        $data = (object) [
            "secciones" => $secciones,
            "parametros" => $parametros,
            "formulario" => $formulario,
            "totalGlobalForm" => [],
            "totalesSecciones" => [],
            "camposImprimir" => []
        ];
        return response()->json(RespuestaApi::returnResultado('success', 'Listado con éxito.', $data));
        // } catch (\Throwable $th) {
        //     return response()->json(RespuestaApi::returnResultado('error', 'Error al listar.', $th));
        // }
    }

    public function getFormulaByTipoCasoId($tcId){
        try {
            $data = TipoCasoFormulas::where('tc_id', $tcId)->first();

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function listTipoCasoByCategoria($num_categoria){
        try {
            $data = TipoCaso::where('categoria_caso', $num_categoria)->get();

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }
}
