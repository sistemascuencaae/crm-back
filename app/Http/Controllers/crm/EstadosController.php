<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use App\Http\Resources\crm\Funciones;
use App\Http\Resources\RespuestaApi;
use App\Http\Traits\AuditoriaForenseTrait;
use App\Models\crm\Estados;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EstadosController extends Controller
{
    use AuditoriaForenseTrait;

    // 12-dic: textos de los códigos que levantan crm.fn_estados_caso_crear, _modificar y _eliminar (los mismos de Flujos).
    private const MENSAJES_ERROR = [
        'TABLERO_NO_EXISTE' => 'El tablero no existe.',
        'REQUIERE_NOMBRE' => 'Escribe el nombre.',
        'NOMBRE_ESTADO_MUY_LARGO' => 'El nombre del estado no puede pasar de 250 caracteres.',
        'ESTADO_NO_EXISTE' => 'El estado no existe.',
        'ESTADO_DUPLICADO' => 'Ya existe un estado con ese nombre en el tablero.',
        'ESTADO_EN_USO' => 'El estado está en uso y no se puede desactivar ni eliminar:',
        'TIPO_ESTADO_NO_EXISTE' => 'La marca de inicio y fin elegida no existe.',
        'RESULTADO_ESTADO_NO_EXISTE' => 'El resultado elegido no existe.',
        'ESTADO_INICIAL_INACTIVO' => 'El estado Inicial no se puede desactivar.',
        'REQUIERE_ESTADO_INICIAL' => 'El tablero necesita un estado Inicial: para cambiarlo, marca otro estado como Inicial.',
        'REQUIERE_ESTADO_FINAL' => 'El tablero necesita al menos un estado Final activo.',
        'ESTADO_FINAL_CON_CASOS' => 'Al quitarle la marca Final, se reabren los casos que están en este estado. Casos:',
        'ESTADO_INICIAL' => 'El estado Inicial no se puede eliminar.',
    ];

    public function __construct()
    {
        $this->middleware('auth:api');
    }

    public function listEstadosActivoByTablero($id)
    {
        $log = new Funciones();
        try {
            $estado = Estados::where('tab_id', $id)->where('estado', true)->get();

            $log->logInfo(EstadosController::class, 'Se listo con exito los estados activos del tablero con el ID: ' . $id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $estado));
        } catch (Exception $e) {
            $log->logError(EstadosController::class, 'Error al listar los estados activos del tablero con el ID: ' . $id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    public function listEstadosByTablero($id)
    {
        $log = new Funciones();
        try {
            $estado = Estados::where('tab_id', $id)->get();

            $log->logInfo(EstadosController::class, 'Se listo con exito los estados del tablero con el ID: ' . $id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $estado));
        } catch (Exception $e) {
            $log->logError(EstadosController::class, 'Error al listar los estados del tablero con el ID: ' . $id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    // Version 1.0 (12-dic): catálogo «Inicio y fin» de los estados (crm.fn_tipo_estado_listar). data = [{id, nombre, descripcion}].
    public function listTipoEstado()
    {
        $log = new Funciones();
        try {
            $fila = DB::selectOne('SELECT crm.fn_tipo_estado_listar() AS lista');

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $fila && $fila->lista ? json_decode($fila->lista) : []));
        } catch (Exception $e) {
            $log->logError(EstadosController::class, 'Error al listar el catálogo de inicio y fin de los estados', $e);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo leer el catálogo.', $e->getMessage()));
        }
    }

    // Version 1.0 (12-dic): catálogo «Resultado» de los estados (crm.fn_resultado_estado_listar). data = [{id, nombre, descripcion}].
    public function listResultadoEstado()
    {
        $log = new Funciones();
        try {
            $fila = DB::selectOne('SELECT crm.fn_resultado_estado_listar() AS lista');

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $fila && $fila->lista ? json_decode($fila->lista) : []));
        } catch (Exception $e) {
            $log->logError(EstadosController::class, 'Error al listar el catálogo de resultados de los estados', $e);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo leer el catálogo.', $e->getMessage()));
        }
    }

    // QUITADO 12-dic: crear, editar y borrar sin reglas ni auditoría (Estados::create, update y delete). Ahora van por las
    // funciones SQL de Flujos, con origen TABLERO.
    // public function addEstado(Request $request)
    // {
    //     $log = new Funciones();
    //     try {
    //         $data = DB::transaction(function () use ($request) {
    //             $estado = Estados::create($request->all());
    //
    //             return Estados::where('tab_id', $estado->tab_id)->orderBy('estado', 'DESC')->orderBy('id', 'DESC')->get();
    //         });
    //
    //         $log->logInfo(EstadosController::class, 'Se guardo con exito el estado');
    //
    //         return response()->json(RespuestaApi::returnResultado('success', 'Se guardo con éxito', $data));
    //     } catch (Exception $e) {
    //         $log->logError(EstadosController::class, 'Error al guardar el estado', $e);
    //
    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }
    //
    // public function editEstado(Request $request, $id)
    // {
    //     $log = new Funciones();
    //     try {
    //         $data = DB::transaction(function () use ($request, $id) {
    //             $estado = Estados::findOrFail($id);
    //
    //             $estado->update($request->all());
    //
    //             return Estados::where('id', $estado->id)->first();
    //         });
    //
    //         $log->logInfo(EstadosController::class, 'Se actualizo con exito el estado con el ID: ' . $id);
    //
    //         return response()->json(RespuestaApi::returnResultado('success', 'Se actualizo con éxito', $data));
    //     } catch (Exception $e) {
    //         $log->logError(EstadosController::class, 'Error al actualizar el estado con el Id: ' . $id, $e);
    //
    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }
    //
    // public function deleteEstado($id)
    // {
    //     $log = new Funciones();
    //     try {
    //         $data = DB::transaction(function () use ($id) {
    //             $estado = Estados::findOrFail($id);
    //
    //             $estado->delete();
    //
    //             return $estado;
    //         });
    //
    //         $log->logInfo(EstadosController::class, 'Se elimino con exito el estado con el ID: ' . $id);
    //
    //         return response()->json(RespuestaApi::returnResultado('success', 'Se elimino con éxito', $data));
    //     } catch (Exception $e) {
    //         $log->logError(EstadosController::class, 'Error al eliminar el estado con el Id: ' . $id, $e);
    //
    //         return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
    //     }
    // }

    // Version 2.0 (12-dic): crea el estado con crm.fn_estados_caso_crear (las reglas de Flujos y la auditoría).
    // Responde como antes: los estados del tablero.
    public function addEstado(Request $request)
    {
        $log = new Funciones();
        try {
            $estado = $this->llamarFuncionEstado($request, 'fn_estados_caso_crear', [
                'tab_id' => $request->input('tab_id'),
                'nombre' => $request->input('nombre'),
                'estado' => $request->input('estado'),
            ], ['tipo_estado_id', 'resultado_estado_id']);
            $data = Estados::where('tab_id', $estado->tab_id)->orderBy('estado', 'DESC')->orderBy('id', 'DESC')->get();

            $log->logInfo(EstadosController::class, 'Se guardo con exito el estado');

            return response()->json(RespuestaApi::returnResultado('success', 'Se guardo con éxito', $data));
        } catch (QueryException $e) {
            return $this->respuestaError($e, 'No se pudo guardar el estado.', 'Error al guardar el estado');
        } catch (Exception $e) {
            $log->logError(EstadosController::class, 'Error al guardar el estado', $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    // Version 2.0 (12-dic): guarda el estado con crm.fn_estados_caso_modificar; las marcas y «confirmar» van solo si llegan.
    // Responde como antes: el estado guardado.
    public function editEstado(Request $request, $id)
    {
        $log = new Funciones();
        try {
            $this->llamarFuncionEstado($request, 'fn_estados_caso_modificar', [
                'id' => (int) $id,
                'nombre' => $request->input('nombre'),
                'estado' => $request->input('estado'),
            ], ['tipo_estado_id', 'resultado_estado_id', 'confirmar']);
            $data = Estados::where('id', $id)->first();

            $log->logInfo(EstadosController::class, 'Se actualizo con exito el estado con el ID: ' . $id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se actualizo con éxito', $data));
        } catch (QueryException $e) {
            return $this->respuestaError($e, 'No se pudo guardar el estado.', 'Error al actualizar el estado con el Id: ' . $id);
        } catch (Exception $e) {
            $log->logError(EstadosController::class, 'Error al actualizar el estado con el Id: ' . $id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    // Version 2.0 (12-dic): borra el estado con crm.fn_estados_caso_eliminar (no borra el Inicial, el último Final ni uno en uso).
    public function deleteEstado(Request $request, $id)
    {
        $log = new Funciones();
        try {
            $data = $this->llamarFuncionEstado($request, 'fn_estados_caso_eliminar', ['id' => (int) $id]);

            $log->logInfo(EstadosController::class, 'Se elimino con exito el estado con el ID: ' . $id);

            return response()->json(RespuestaApi::returnResultado('success', 'Se elimino con éxito', $data));
        } catch (QueryException $e) {
            return $this->respuestaError($e, 'No se pudo eliminar el estado.', 'Error al eliminar el estado con el Id: ' . $id);
        } catch (Exception $e) {
            $log->logError(EstadosController::class, 'Error al eliminar el estado con el Id: ' . $id, $e);

            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    // 12-dic: llama a la función del estado con origen TABLERO (sin tipo de caso) y la auditoría. Los opcionales van solo si
    // llegan, aunque sea en null: así la función distingue «no tocar» de «quitar la marca».
    private function llamarFuncionEstado(Request $request, string $funcion, array $datos, array $opcionales = [])
    {
        $datos['origen'] = 'TABLERO';
        foreach ($opcionales as $campo) {
            if ($request->has($campo)) {
                $datos[$campo] = $request->input($campo);
            }
        }
        $datos['auditoria'] = $this->contextoAuditoriaForense($request);
        $fila = DB::selectOne('SELECT crm.' . $funcion . '(?::jsonb) AS resultado', [json_encode($datos, JSON_UNESCAPED_UNICODE)]);

        return $fila && $fila->resultado ? json_decode($fila->resultado) : null;
    }

    // 12-dic: el texto del código que levantó la función (como palabra entera, igual que Flujos) con su detalle. data = {codigo}
    // y, al quitar el Final a un estado con casos, {casos} para que la pantalla pida confirmar.
    private function respuestaError(QueryException $e, string $porDefecto, string $paraElLog)
    {
        $mensajeBd = (string) ($e->errorInfo[2] ?? $e->getMessage());
        foreach (self::MENSAJES_ERROR as $codigo => $mensaje) {
            if (preg_match('/\b' . preg_quote($codigo, '/') . '\b/', $mensajeBd)) {
                $data = ['codigo' => $codigo];
                if (preg_match('/DETAIL:\s*([^\r\n]+)/u', $mensajeBd, $detalle)) {
                    $mensaje = rtrim($mensaje) . ' ' . trim($detalle[1]) . '.';
                    if ($codigo === 'ESTADO_FINAL_CON_CASOS') {
                        $data['casos'] = (int) trim($detalle[1]);
                    }
                }

                return response()->json(RespuestaApi::returnResultado('error', $mensaje, $data));
            }
        }
        (new Funciones())->logError(EstadosController::class, $paraElLog, $e);

        return response()->json(RespuestaApi::returnResultado('error', $porDefecto, $e->getMessage()));
    }
}