<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use App\Http\Resources\crm\Funciones;
use App\Http\Resources\RespuestaApi;
use App\Servicios\Consultas\ConsultasService;
use App\Servicios\Consultas\ProveedorRespuestasService;
use App\Servicios\Consultas\YupanaService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Throwable;

// 11-dic: el ACEPTAR de Nuevo Caso al consultar. El correo y el celular del formulario van al cliente, a las respuestas
// del formulario del caso y a su texto de búsqueda (crm.fn_caso_cliente_contacto_modificar).
class CasoClienteContactoController extends Controller
{
    // Los códigos de crm.fn_caso_cliente_contacto_modificar y de crm.fn_clientes_contacto_modificar.
    private const MENSAJES_ERROR = [
        'TELEFONO_INVALIDO' => 'El celular debe tener 10 dígitos y empezar con 09.',
        'EMAIL_INVALIDO' => 'El correo no es válido.',
        'CLIENTE_NO_EXISTE' => 'El cliente no existe; consulte la identificación otra vez.',
        'CASO_NO_EXISTE' => 'El caso no existe.',
    ];

    public function __construct()
    {
        $this->middleware('auth:api');
    }

    // Version 1.0
    // POST /api/crm/casoClienteContacto/{caso_id}: email y telefono, los que tenga el formulario (vacío = no se toca).
    public function modificar(Request $request, $casoId)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'nullable|string|max:200',
            'telefono' => 'nullable|string|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', $validator->errors()->first(), null));
        }

        try {
            $contexto = ConsultasService::contextoAuditoria($request, null, null);
            $payload = ['caso_id' => (int) $casoId]
                + array_filter($validator->validated(), fn ($valor) => $valor !== null)
                + ['usuario_auditoria' => $contexto['usuario_auditoria'], 'auditoria' => $contexto['auditoria']];

            $fila = DB::transaction(fn () => DB::selectOne(
                'SELECT crm.fn_caso_cliente_contacto_modificar(?::jsonb) AS resultado',
                [json_encode($payload, JSON_UNESCAPED_UNICODE)]
            ));

            // return response()->json(RespuestaApi::returnResultado('success', 'Datos del cliente guardados.', json_decode($fila->resultado, true))); // QUITADO 30-dic
            $datos = json_decode($fila->resultado, true);
            // 30-dic: lo nuestro ya quedó guardado; si el caso es de YUPANA, también allá (null si no lo es).
            $datos['yupana'] = $this->actualizarEnYupana((int) $casoId, $datos);

            return response()->json(RespuestaApi::returnResultado('success', 'Datos del cliente guardados.', $datos));
        } catch (Throwable $e) {
            (new Funciones())->logError(CasoClienteContactoController::class, 'No se pudo guardar el contacto del caso #' . $casoId, $e);

            return response()->json(RespuestaApi::returnResultado('error', $this->mensajeError($e), null));
        }
    }

    // 30-dic: el correo y el celular al cliente de YUPANA. Si falla, el usuario sigue: sale el aviso con el código de su fila.
    private function actualizarEnYupana(int $casoId, array $datos): ?array
    {
        try {
            $resultado = (new YupanaService(config('services.yupana.cod_tienda')))->actualizarContactoDelCaso(
                $casoId,
                $datos['email'] ?? null,
                $datos['telefono'] ?? null,
                ['canal' => ProveedorRespuestasService::CANAL_NUEVO_CASO, 'usu_id' => auth('api')->id()]
            );
        } catch (Throwable $e) {
            (new Funciones())->logError(CasoClienteContactoController::class, 'No se pudo actualizar en YUPANA al cliente del caso #' . $casoId, $e);
            $resultado = ['actualizado' => false, 'codigo_respuesta' => null];
        }

        if ($resultado !== null && !$resultado['actualizado']) {
            $resultado['mensaje'] = 'Los datos se guardaron, pero no se pudo actualizar al cliente en el proveedor externo.'
                . ($resultado['codigo_respuesta'] !== null ? ' Cód. ' . $resultado['codigo_respuesta'] : '');
        }

        return $resultado;
    }

    // El mensaje del código que levantó la función (sin el SQL ni los datos), o uno genérico.
    private function mensajeError(Throwable $e): string
    {
        $texto = $e instanceof QueryException && $e->getPrevious() ? $e->getPrevious()->getMessage() : $e->getMessage();
        foreach (self::MENSAJES_ERROR as $codigo => $mensaje) {
            if (strpos($texto, $codigo) !== false) {
                return $mensaje;
            }
        }

        return 'No se pudieron guardar los datos del cliente.';
    }
}
