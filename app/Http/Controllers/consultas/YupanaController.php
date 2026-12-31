<?php

namespace App\Http\Controllers\consultas;

use App\Http\Controllers\Controller;
use App\Http\Controllers\formularios2\Formulario2Controller;
use App\Http\Resources\RespuestaApi;
use App\Servicios\Consultas\ConsultasService;
use App\Servicios\Consultas\ProveedorRespuestasService;
use App\Servicios\Consultas\YupanaService;
use App\Servicios\ValidacionCedulaRucService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use LogicException;
use PDOException;
use RuntimeException;
use Throwable;

// 30-dic: la lupa del campo IDENTIFICACION CLIENTE YUPANA de los formularios dinámicos: el precalifica de YUPANA y nuestro
// cliente (si no existe, se crea con lo que manda YUPANA). No depende de la agencia ni de GaranCheck.
class YupanaController extends Controller
{
    private const MSG_PROVEEDOR_EXTERNO = 'No se pudo obtener datos del proveedor externo.';
    private const MSG_CLIENTE = 'No se pudo crear al cliente con los datos del proveedor externo.';

    // Version 1.0
    // POST /api/consultas/yupana/precalifica {identificacion}: valida la cédula o el RUC y, solo si es correcta, consulta a YUPANA
    // tal como se escribió. Devuelve las líneas tal cual las manda, nuestro cliente y los ids de las respuestas
    // guardadas (Nuevo Caso los manda al crear el caso).
    public function precalifica(Request $request)
    {
        $identificacion = is_string($request->input('identificacion')) ? trim($request->input('identificacion')) : '';
        $tipo = strlen($identificacion) === 13 ? 2 : 1;
        if (!DB::selectOne('SELECT crm.fn_validar_identificacion_ecuador(?, ?) AS valida', [$identificacion, $tipo])->valida) {
            return response()->json(RespuestaApi::returnResultado('error', 'La identificación ingresada no es válida.', null));
        }

        $yupana = new YupanaService(config('services.yupana.cod_tienda'));

        try {
            $precalifica = $yupana->precalifica($identificacion, [
                'canal' => ProveedorRespuestasService::CANAL_NUEVO_CASO,
                'usu_id' => auth('api')->id(),
                'tipo_identificacion' => $tipo === 1 ? 'CEDULA' : 'RUC',
            ]);
        } catch (Throwable $e) {
            // El detalle de la llamada queda en crm.proveedor_respuestas con ese código.
            Log::warning('Precalifica de YUPANA: ' . $e->getMessage());

            return $this->error(self::MSG_PROVEEDOR_EXTERNO, $yupana->idUltimaRespuesta());
        }

        $codigoDatos = $precalifica['codigo_datos'];
        try {
            $cliente = $this->cliente($request, $identificacion, $tipo, $yupana, $precalifica['datos']);
        } catch (Throwable $e) {
            // YUPANA no mandó los datos del cliente.
            if ($e instanceof RuntimeException && !$e instanceof PDOException) {
                return $this->error(self::MSG_PROVEEDOR_EXTERNO, $codigoDatos);
            }
            // Los mandó, pero no se pudo crear: el motivo queda en su fila.
            while ($e->getPrevious()) {
                $e = $e->getPrevious();
            }
            Log::warning('Cliente de YUPANA: ' . $e->getMessage());
            ProveedorRespuestasService::modificar($codigoDatos, ['mensaje' => 'No se creó al cliente: ' . $e->getMessage()]);

            return $this->error(self::MSG_CLIENTE, $codigoDatos);
        }

        foreach ($yupana->idsRespuestas() as $id) {
            ProveedorRespuestasService::modificar($id, ['cli_id' => $cliente['cli_id']]);
        }

        return response()->json(RespuestaApi::returnResultado('success', 'Precalifica obtenida.', [
            'identificacion' => $identificacion,
            'lineas' => $precalifica['lineas'],
            'cupo' => $precalifica['cupo'],
            'cliente' => $cliente,
            'respuestas' => $yupana->idsRespuestas(),
        ]));
    }

    // Nuestro cliente, con la ficha que usan los formularios. Si no existe, se crea con lo de YUPANA; si existe, no se le cambia
    // nada: solo se completan en la pantalla el correo y el celular que no tenga.
    private function cliente(Request $request, string $identificacion, int $tipo, YupanaService $yupana, ?array $datosYupana): array
    {
        $fila = DB::selectOne('SELECT datos FROM crm.fn_cliente_buscar_por_identificacion(?, ?)', [$identificacion, $tipo]);
        $foto = $fila && !empty($fila->datos) ? json_decode($fila->datos, true) : null;
        $tipoSujeto = ValidacionCedulaRucService::tipoSujetoPorIdentificacion($identificacion, $tipo) ?: 'N';

        try {
            $datos = $yupana->extraerDatosPrecarga(['datos' => $datosYupana], $tipoSujeto);
        } catch (RuntimeException $e) {
            $datos = null;
            if (empty($foto['cli_id'])) {
                throw $e;
            }
        }

        if (empty($foto['cli_id'])) {
            $this->crearCliente($request, $datos + [
                'identificacion' => $identificacion,
                'tipo_identificacion' => $tipo,
                'proveedor' => $yupana->nombre(),
                'demografico' => self::demografico($datosYupana, $tipoSujeto),
            ], $foto);
        }

        $ficha = app(Formulario2Controller::class)->listCliente_byIdentificacion($identificacion)->getData(true);
        if (($ficha['status'] ?? '') !== 'success' || empty($ficha['data']['cli_id'])) {
            throw new LogicException('No se encontró la ficha del cliente.');
        }

        $cliente = $ficha['data'];
        $celular = fn($valor) => preg_match('/^09\d{8}$/', $numero = preg_replace('/\D+/', '', (string) $valor)) ? $numero : '';
        $cliente['email'] = trim((string) ($cliente['email'] ?? '')) ?: ($datos['email'] ?? '');
        $cliente['telefono_domicilio'] = $celular($cliente['telefono_domicilio'] ?? '') ?: $celular($datos['telefono'] ?? '');

        return $cliente;
    }

    // El mismo alta de la lupa de GaranCheck: una persona que ya estaba (proveedor, garante) conserva lo suyo.
    private function crearCliente(Request $request, array $datos, ?array $foto): void
    {
        $sellar = !ConsultasService::tieneNombresPropios($foto, $datos)
            || ConsultasService::nombresIguales($foto['ent_apellidos'] ?? null, $foto['ent_nombres'] ?? null, $datos);
        $datos = ConsultasService::direccionDelCanal(ConsultasService::conNombresDeLaEntidad($datos, $foto), false);

        try {
            DB::transaction(fn() => ConsultasService::registrarCliente($datos, $foto, ConsultasService::contextoAuditoria($request, null, null), $sellar, true));
        } catch (Throwable $e) {
            throw new LogicException('No se pudo crear al cliente.', 0, $e);
        }
    }

    // El género y las cargas familiares de la ficha; lo que YUPANA no manda queda con el valor por defecto del alta. También la
    // usa el formulario STS (DynamoClienteController).
    public static function demografico(?array $datosYupana, string $tipoSujeto): array
    {
        $genero = strtoupper(trim((string) ($datosYupana['generoId'] ?? '')));
        $cargas = $datosYupana['cargasFamiliares'] ?? null;

        return array_filter([
            'pane_id_sex' => $tipoSujeto === 'N' && $genero !== ''
                ? DB::table('public.parametro_anexo')->where('pane_grupo_nombre', 'SEXO')->where('pane_cod_dinardap', $genero)->value('pane_id')
                : null,
            'cliane_num_cargas_familiares' => is_numeric($cargas) && $cargas >= 0 ? (int) $cargas : null,
        ], fn($valor) => $valor !== null);
    }

    private function error(string $mensaje, ?int $codigo)
    {
        return response()->json(RespuestaApi::returnResultado(
            'error',
            $mensaje . ($codigo !== null ? ' Cód. ' . $codigo : ''),
            ['codigo_respuesta' => $codigo]
        ));
    }
}
