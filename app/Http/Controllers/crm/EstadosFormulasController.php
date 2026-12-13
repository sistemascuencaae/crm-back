<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use App\Http\Resources\crm\Funciones;
use App\Http\Resources\RespuestaApi;
use App\Models\crm\EstadosFormulas;
use App\Models\configuracion\TipoCasoTablero;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EstadosFormulasController extends Controller
{
    // 12-dic-2026: los endpoints del editor de flujos (menú FLUJOS-TIPO-CASO) pasaron a FlujosTipoCasoController.

    public function __construct()
    {
        $this->middleware('auth:api');
    }

    public function listEstadosFormulasByTablero($id)
    {
        $log = new Funciones();
        try {
            // 10-dic: + lo que pide cada fórmula al responder.
            $respuestas = EstadosFormulas::where('tab_id', $id)->with('estado_actual', 'fase_actual', 'respuesta_caso', 'estado_proximo', 'tablero_proximo', 'fase_proxima', 'tipoCaso', 'datos_respuesta')->get();

            $log->logInfo(EstadosFormulasController::class, 'Se listo con exito los estados del tablero con el ID: ' . $id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $respuestas));
        } catch (Exception $e) {
            $log->logError(EstadosFormulasController::class, 'Error al listar los estados del tablero con el ID: ' . $id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function listEstadosFormulasByTabIdByTipoCasoId($tab_id, $tipo_caso_id)
    {
        $log = new Funciones();
        try {
            // original
            // $respuestas = EstadosFormulas::where('tab_id', $id)->with('estado_actual', 'fase_actual', 'respuesta_caso', 'estado_proximo', 'tablero_proximo', 'fase_proxima','tipoCaso')->get();

            // nuevo cambio
            $respuestas = TipoCasoTablero::where('tipo_caso_id', $tipo_caso_id)->where('tab_id', $tab_id)
                ->with(
                    'estado_formula.estado_actual',
                    'estado_formula.fase_actual',
                    'estado_formula.respuesta_caso',
                    'estado_formula.estado_proximo',
                    'estado_formula.tablero_proximo',
                    'estado_formula.fase_proxima',
                    'estado_formula.tipoCaso',
                    // 10-dic: lo que pide cada fórmula al responder (el modal del caso lo pregunta).
                    'estado_formula.datos_respuesta'
                )
                ->get();

            $log->logInfo(EstadosFormulasController::class, 'Se listo con exito los estados del tablero con el ID: ' . $tab_id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $respuestas));
        } catch (Exception $e) {
            $log->logError(EstadosFormulasController::class, 'Error al listar los estados del tablero con el ID: ' . $tab_id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function listarTiposCasoTablero($tabId)
    {
        try {

            $data = DB::select("SELECT * FROM crm.tipo_caso WHERE tab_id = ?", [$tabId]);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', $e->getMessage(), $e));
        }
    }

    public function addEstadosFormulas(Request $request)
    {
        $log = new Funciones();
        try {
            $error = null;
            $exitoso = null;

            DB::transaction(function () use ($request, &$error, &$exitoso) {
                // Validar si ya existe un registro con el mismo est_id_actual y resp_id
                $existingRecord = EstadosFormulas::where('est_id_actual', $request->est_id_actual)
                    ->where('resp_id', $request->resp_id)
                    ->where('tipo_caso_id', $request->tipo_caso_id)
                    ->with('estado_actual', 'fase_actual', 'respuesta_caso', 'estado_proximo', 'tablero_proximo', 'fase_proxima', 'tipoCaso')
                    ->first();

                if ($existingRecord) {
                    // Si ya existe un registro con los mismos valores, devuelve un error
                    $error = 'Ya EXISTE un registro con los valores tipo caso: ' . $existingRecord->tipoCaso->nombre . ', estado actual: ' . $existingRecord->estado_actual->nombre . ' y respuesta: ' . $existingRecord->respuesta_caso->nombre;
                    return null;
                } else {
                    // 10-dic: lo que pide al responder se revisa antes de crear nada.
                    $error = $this->validarDatosRespuesta($request);
                    if ($error) {
                        return null;
                    }

                    // Si no existe un registro con los mismos valores, crea el nuevo registro
                    $respuestas = EstadosFormulas::create($request->all());
                    $this->guardarDatosRespuesta($respuestas->id, $request);

                    $resultado = EstadosFormulas::where('tab_id', $respuestas->tab_id)
                        ->with('estado_actual', 'fase_actual', 'respuesta_caso', 'estado_proximo', 'tablero_proximo', 'fase_proxima', 'tipoCaso', 'datos_respuesta')
                        ->orderBy('id', 'DESC')
                        ->get();

                    $exitoso = $resultado;
                    return null;
                }
            });

            if ($error) {
                $log->logError(EstadosFormulasController::class, $error);

                return response()->json(RespuestaApi::returnResultado('error', $error, ''));
            } else {
                $log->logInfo(EstadosFormulasController::class, 'Se guardo con exito la formula del estado');

                return response()->json(RespuestaApi::returnResultado('success', 'Se guardó con éxito', $exitoso));
            }
        } catch (Exception $e) {
            $log->logError(EstadosFormulasController::class, 'Error al guardar en addEstadosFormulas', $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function editEstadosFormulas(Request $request, $id)
    {
        $log = new Funciones();
        try {
            $error = null;
            $exitoso = null;

            DB::transaction(function () use ($request, $id, &$error, &$exitoso) {
                $respuestas = EstadosFormulas::findOrFail($id);

                // Validar si la actualización resultaría en valores duplicados
                $existingRecord = EstadosFormulas::where('est_id_actual', $request->est_id_actual)
                    ->where('resp_id', $request->resp_id)
                    ->where('tipo_caso_id', $request->tipo_caso_id)
                    ->where('id', '!=', $id) // Excluir el registro actual de la consulta
                    ->first();

                if ($existingRecord) {
                    // Si la actualización resultaría en valores duplicados, devuelve un error
                    // $error = 'Ya EXISTE un registro con los valores estado actual: ' . $existingRecord->estado_actual->nombre . ' y respuesta: ' . $existingRecord->respuesta_caso->nombre;
                    $error = 'Ya EXISTE un registro con los valores tipo caso: ' . $existingRecord->tipoCaso->nombre . ', estado actual: ' . $existingRecord->estado_actual->nombre . ' y respuesta: ' . $existingRecord->respuesta_caso->nombre;
                    return null;
                } else {
                    // 10-dic: lo que pide al responder se revisa antes de cambiar nada.
                    $error = $this->validarDatosRespuesta($request);
                    if ($error) {
                        return null;
                    }

                    $respuestas->update($request->all());
                    $this->guardarDatosRespuesta($respuestas->id, $request);

                    $resultado = EstadosFormulas::where('id', $respuestas->id)
                        ->with('estado_actual', 'fase_actual', 'respuesta_caso', 'estado_proximo', 'tablero_proximo', 'fase_proxima', 'tipoCaso', 'datos_respuesta')
                        ->first();

                    $exitoso = $resultado;
                    return null;
                }
            });

            if ($error) {
                $log->logError(EstadosFormulasController::class, $error);

                return response()->json(RespuestaApi::returnResultado('error', $error, ''));
            } else {
                $log->logInfo(EstadosFormulasController::class, 'Se actualizo con exito la formula del estado con el estado ID: ' . $id);

                return response()->json(RespuestaApi::returnResultado('success', 'Se actualizo con éxito', $exitoso));
            }
        } catch (Exception $e) {
            $log->logError(EstadosFormulasController::class, 'Error al actualizar la formula del estado con el ID: ' . $id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function deleteEstadosFormulas($id)
    {
        $log = new Funciones();
        try {
            // 10-dic: no se borra una fórmula que pide datos al responder (primero se quitan).
            $bloquea = DB::selectOne('SELECT crm.fn_estados_formulas_datos_respuesta_bloquea(?) AS mensaje', [(int) $id])->mensaje;
            if ($bloquea !== null) {
                return response()->json(RespuestaApi::returnResultado('error', $bloquea, ''));
            }

            $data = DB::transaction(function () use ($id, &$error, &$exitoso) {
                $respuesta = EstadosFormulas::findOrFail($id);

                $respuesta->delete();

                return $respuesta;
            });

            $log->logInfo(EstadosFormulasController::class, 'Se elimino con exito la formula del estado con el estado ID: ' . $id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se elimino con éxito', $data));
        } catch (Exception $e) {
            $log->logError(EstadosFormulasController::class, 'Error al eliminar la formula del estado con el ID: ' . $id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }



    // 10-dic: el problema con lo que pide la fórmula al responder (datos_respuesta del request) o null; sin la llave, nada que revisar.
    private function validarDatosRespuesta(Request $request): ?string
    {
        if (!$request->has('datos_respuesta') || $request->input('datos_respuesta') === null) {
            return null;
        }

        return DB::selectOne('SELECT crm.fn_estados_formulas_datos_respuesta_validar(?::jsonb) AS error', [
            json_encode($request->input('datos_respuesta')),
        ])->error;
    }

    // 10-dic: guarda lo que pide la fórmula al responder (sin nada pedido, se quita); sin la llave, queda como estaba.
    private function guardarDatosRespuesta(int $formulaId, Request $request): void
    {
        if (!$request->has('datos_respuesta') || $request->input('datos_respuesta') === null) {
            return;
        }
        $usuario = auth('api')->user();
        $r = json_decode(DB::selectOne('SELECT crm.fn_estados_formulas_datos_respuesta_guardar(?::jsonb) AS resultado', [json_encode([
            'estados_formulas_id' => $formulaId,
            'datos_respuesta'     => $request->input('datos_respuesta'),
            'auditoria'           => ['usuario_login' => $usuario->usu_alias ?? null],
        ])])->resultado, true);
        if (!($r['success'] ?? false)) {
            // Ya se validó antes: si falla aquí es un error de Sistemas y se deshace la fórmula.
            throw new Exception($r['message'] ?? 'No se pudieron guardar los datos al responder.');
        }
    }

    //! START PARA LA PANTALLA DE MOVER CASOS MASIVAMENTE
    public function listRespuestasCaso($tab_id, $tipo_caso_id, $fas_id, $estado_id)
    {
        try {
            $respuestas = EstadosFormulas::where('tab_id', $tab_id)
                ->where('tipo_caso_id', $tipo_caso_id)
                ->where('est_id_actual', $estado_id)
                ->where('fase_id_actual', $fas_id)
                ->whereHas('respuesta_caso', function ($query) use ($fas_id) {
                    $query->where('fase_id', $fas_id);
                })
                ->with([
                    'estado_actual',
                    'fase_actual',
                    'respuesta_caso',
                    'estado_proximo',
                    'tablero_proximo',
                    'fase_proxima',
                    'tipoCaso',
                    // 10-dic: lo que pide al responder (el masivo lo pregunta una vez).
                    'datos_respuesta'
                ])
                ->get();

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $respuestas));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }
    //! END PARA LA PANTALLA DE MOVER CASOS MASIVAMENTE

}
