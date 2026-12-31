<?php

namespace App\Http\Controllers\consultas;

use App\Http\Controllers\Controller;
use App\Http\Resources\RespuestaApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Throwable;

// 29-oct (pedido del usuario): la pantalla de respuestas de proveedores (demo). Solo lee crm.proveedor_respuestas: cuántas
// consultas buenas y malas hubo por proveedor en un rango de fechas, la lista de cada una y su detalle (el error real que
// está detrás del "Cód. N" que ve el usuario en Nuevo Caso y en el formulario STS).
class ProveedorRespuestasController extends Controller
{
    private const TAMANIOS = [25, 50, 100];
    private const DIAS_MAXIMOS = 366;

    // 28-dic (pedido del usuario): GaranCheck respondió bien pero sin la evaluación que usa la precalifica: no cuenta como
    // correcta. Sale de la consulta guardada, por eso también marca las anteriores.
    private const SIN_EVALUACION = 'SIN_EVALUACION';
    // private const SQL_RESULTADO = "CASE WHEN r.resultado = 'OK' AND h.proveedor = 'GARANCHECK' AND h.evaluacion IS NULL
    //     THEN '" . self::SIN_EVALUACION . "' ELSE r.resultado END"; // QUITADO 30-dic
    // 30-dic: YUPANA respondió bien pero le falta algo: el perfil sin líneas (o una sin resultado), el cupo sin estado o los
    // datos sin el cliente. Solo las que tienen su respuesta guardada; un rechazo cuenta como correcta.
    private const INCOMPLETA = 'INCOMPLETA';
    private const SQL_YUPANA = "(CASE WHEN jsonb_typeof(r.respuesta -> 'data') = 'array' THEN r.respuesta -> 'data' ELSE '[]'::jsonb END)";
    private const SQL_RESULTADO = "CASE WHEN r.resultado = 'OK' AND h.proveedor = 'GARANCHECK' AND h.evaluacion IS NULL
        THEN '" . self::SIN_EVALUACION . "'
        WHEN r.resultado = 'OK' AND r.proveedor = 'YUPANA' AND r.http_status = 200 AND r.respuesta IS NOT NULL AND CASE r.servicio
            WHEN 'PERFIL' THEN jsonb_array_length(" . self::SQL_YUPANA . ") = 0
                OR EXISTS (SELECT 1 FROM jsonb_array_elements(" . self::SQL_YUPANA . ") AS l(linea) WHERE l.linea ->> 'flujoFinal' IS NULL)
            WHEN 'CUPO' THEN " . self::SQL_YUPANA . " -> 0 ->> 'estadoCupo' IS NULL
            WHEN 'DATOS' THEN upper(" . self::SQL_YUPANA . " -> 0 ->> 'estado') IS DISTINCT FROM 'EXISTE'
                OR concat(" . self::SQL_YUPANA . " -> 0 ->> 'primerNombre', " . self::SQL_YUPANA . " -> 0 ->> 'primerApellido') = ''
            ELSE false END
        THEN '" . self::INCOMPLETA . "' ELSE r.resultado END";
    // 28-dic: el cliente de la consulta se cruza con el del caso por los 10 primeros dígitos (cédula o su RUC).
    private const SQL_CEDULA = 'left(btrim(r.identificacion), 10)';

    // Version 1.0
    // POST /api/consultas/respuestas-proveedor/resumen {desde, hasta} — por proveedor y resultado: cantidad y porcentaje
    // (días en hora de Ecuador).
    public function resumen(Request $request)
    {
        try {
            $error = $this->validarRango($request);
            if ($error !== null) {
                return response()->json(RespuestaApi::returnResultado('error', $error, null));
            }

            // QUITADO 28-dic (no distingue las que vinieron sin evaluación):
            // $filas = DB::select('SELECT proveedor, resultado, cantidad, porcentaje FROM crm.fn_proveedor_respuestas_resumen(?::date, ?::date, NULL)', [
            //     $request->input('desde'),
            //     $request->input('hasta'),
            // ]);
            $filas = $this->enRango($this->tabla(), $request)
                ->selectRaw('r.proveedor, ' . self::SQL_RESULTADO . ' AS resultado, count(*) AS cantidad,
                    round(100.0 * count(*) / sum(count(*)) OVER (PARTITION BY r.proveedor), 2) AS porcentaje')
                ->groupByRaw('1, 2')
                ->orderByRaw('1, 3 DESC, 2')
                ->get()
                ->all();

            return response()->json(RespuestaApi::returnResultado('success', 'Se listó con éxito', array_map(fn($f) => [
                'proveedor' => $f->proveedor,
                'resultado' => $f->resultado,
                'cantidad' => (int) $f->cantidad,
                'porcentaje' => (float) $f->porcentaje,
            ], $filas)));
        } catch (Throwable $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar el resumen.', null));
        }
    }

    // Version 1.0
    // POST /api/consultas/respuestas-proveedor/listar {desde, hasta, proveedor?, resultado?, buscar?, pagina, tamanio} — las
    // consultas, de la más nueva a la más vieja, sin la respuesta cruda (va en el detalle). buscar = cédula/RUC, usuario,
    // corredor o número de caso (28-dic).
    public function listar(Request $request)
    {
        try {
            $error = $this->validarRango($request);
            if ($error !== null) {
                return response()->json(RespuestaApi::returnResultado('error', $error, null));
            }

            $tamanio = (int) $request->input('tamanio', 50);
            $tamanio = in_array($tamanio, self::TAMANIOS, true) ? $tamanio : 50;
            $pagina = max(1, (int) $request->input('pagina', 1));

            $consulta = $this->enRango($this->base(), $request);

            if ($request->filled('proveedor')) {
                $consulta->where('r.proveedor', (string) $request->input('proveedor'));
            }
            if ($request->filled('resultado')) {
                $consulta->whereRaw(self::SQL_RESULTADO . ' = ?', [(string) $request->input('resultado')]);
            }
            $buscar = trim((string) $request->input('buscar', ''));
            if ($buscar !== '') {
                $patron = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtoupper($buscar)) . '%';
                // 28-dic (pedido del usuario): con el número de un caso salen las consultas de su cliente.
                $cedulaCaso = ctype_digit($buscar) && strlen($buscar) <= 9
                    ? $this->cedula(DB::table('crm.caso')->where('id', (int) $buscar)->value('identificacion'))
                    : '';
                $consulta->where(function ($q) use ($buscar, $patron, $cedulaCaso) {
                    $q->where('r.identificacion', 'like', trim($buscar) . '%')
                        ->orWhereRaw("upper(coalesce(u.name, '') || ' ' || coalesce(u.surname, '')) LIKE ?", [$patron])
                        ->orWhereRaw('upper(coalesce(u.usu_alias, \'\')) LIKE ?', [$patron])
                        ->orWhereRaw('upper(coalesce(r.corredor, \'\')) LIKE ?', [$patron]);
                    if ($cedulaCaso !== '') {
                        $q->orWhereRaw(self::SQL_CEDULA . ' = ?', [$cedulaCaso]);
                    }
                });
            }

            $total = (clone $consulta)->count();
            $registros = $consulta->orderByDesc('r.id')
                ->offset(($pagina - 1) * $tamanio)
                ->limit($tamanio)
                ->get()
                ->map(fn($f) => $this->fila($f));

            return response()->json(RespuestaApi::returnResultado('success', 'Se listó con éxito', [
                'registros' => $registros,
                'total' => $total,
                'pagina' => $pagina,
                'tamanio' => $tamanio,
            ]));
        } catch (Throwable $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron cargar las consultas.', null));
        }
    }

    // Version 1.0
    // GET /api/consultas/respuestas-proveedor/{id} — una consulta con todo: el mensaje técnico, la respuesta cruda del
    // proveedor (solo en los errores) y el cliente. Es la búsqueda por el "Cód. N" que reporta el usuario.
    public function ver($id)
    {
        try {
            if (!ctype_digit((string) $id)) {
                return response()->json(RespuestaApi::returnResultado('error', 'El código debe ser un número.', null));
            }

            $f = $this->base()
                ->leftJoin('public.cliente as c', 'c.cli_id', '=', 'r.cli_id')
                ->addSelect('r.respuesta', 'c.ent_nombre_comercial as cliente_nombre')
                ->where('r.id', (int) $id)
                ->first();

            if (!$f) {
                return response()->json(RespuestaApi::returnResultado('error', 'No existe una consulta con el código ' . $id . '.', null));
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Se listó con éxito', $this->fila($f) + [
                'mensaje' => $this->mensajeDetalle($f),
                'respuesta' => $f->respuesta !== null ? json_decode($f->respuesta, true) : null,
                'cliente_nombre' => $f->cliente_nombre,
                'casos' => $this->casosDelCliente($f->identificacion),
                'consultas_cliente' => $this->consultasDelCliente($f),
            ]));
        } catch (Throwable $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar la consulta.', null));
        }
    }

    private function mensajeDetalle($f): ?string
    {
        if (!$f->sin_evaluacion) {
            return $f->mensaje;
        }

        return $f->mensaje === null
            ? 'GaranCheck respondió, pero sin la evaluación que usa la precalifica.'
            : $f->mensaje . ' Tampoco devolvió la evaluación que usa la precalifica.';
    }

    private function cedula($identificacion): string
    {
        return mb_substr(trim((string) $identificacion), 0, 10);
    }

    // 28-dic (pedido del usuario): los casos de ese cliente que tienen consulta de calificación. Ninguna llamada guarda el
    // caso (se consulta antes de crearlo) y dos casos del mismo cliente comparten la del mes.
    private function casosDelCliente($identificacion): array
    {
        $cedula = $this->cedula($identificacion);
        if ($cedula === '') {
            return [];
        }

        return DB::table('crm.caso')
            ->whereRaw('left(btrim(identificacion), 10) = ?', [$cedula])
            ->whereNotNull('cliente_consulta_id')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->pluck('id')
            ->all();
    }

    // 28-dic: todas las llamadas de ese cliente al mismo proveedor, de la primera a la última (también las que fallaron).
    private function consultasDelCliente($f): array
    {
        $cedula = $this->cedula($f->identificacion);
        if ($cedula === '') {
            return [];
        }

        return $this->base()
            ->where('r.proveedor', $f->proveedor)
            ->whereRaw(self::SQL_CEDULA . ' = ?', [$cedula])
            ->orderBy('r.id')
            ->get()
            ->map(fn($c) => $this->fila($c))
            ->all();
    }

    // Las respuestas con la consulta que guardó cada una (h), de donde sale si vino sin evaluación.
    private function tabla()
    {
        return DB::table('crm.proveedor_respuestas as r')
            ->leftJoin('crm.cliente_historial_consultas as h', 'h.id', '=', 'r.consulta_id');
    }

    private function enRango($consulta, Request $request)
    {
        return $consulta
            ->whereRaw("r.created_at >= (?::date::timestamp AT TIME ZONE 'America/Guayaquil')", [$request->input('desde')])
            ->whereRaw("r.created_at < ((?::date + 1)::timestamp AT TIME ZONE 'America/Guayaquil')", [$request->input('hasta')]);
    }

    private function base()
    {
        // 30-oct: también qué llamada fue (servicio: TOKEN / DATOS / PERFIL / CONSULTA), la agencia con cuyo calificador se
        // consultó, el tipo de identificación y el caso.
        return $this->tabla()
            ->leftJoin('crm.users as u', 'u.id', '=', 'r.usu_id')
            ->leftJoin('crm.agencia as a', 'a.codigo', '=', 'r.agencia_codigo')
            ->select(
                'r.id', 'r.proveedor', 'r.canal', 'r.identificacion', 'r.cli_id', 'r.usu_id', 'r.corredor',
                'r.http_status', 'r.duracion_ms', 'r.consulta_id', 'r.mensaje',
                'r.servicio', 'r.agencia_codigo', 'r.tipo_identificacion', 'r.caso_id', 'a.nombre as agencia_nombre',
                DB::raw(self::SQL_RESULTADO . ' as resultado'),
                DB::raw("coalesce(h.proveedor = 'GARANCHECK' AND h.evaluacion IS NULL, false) as sin_evaluacion"),
                DB::raw("to_char(r.created_at AT TIME ZONE 'America/Guayaquil', 'YYYY-MM-DD HH24:MI:SS') as fecha"),
                DB::raw("nullif(trim(coalesce(u.name, '') || ' ' || coalesce(u.surname, '')), '') as usuario"),
                DB::raw('r.respuesta IS NOT NULL as con_respuesta')
            );
    }

    private function fila($f): array
    {
        return [
            'id' => (int) $f->id,
            'fecha' => $f->fecha,
            'proveedor' => $f->proveedor,
            'canal' => $f->canal,
            'identificacion' => $f->identificacion,
            'cli_id' => $f->cli_id !== null ? (int) $f->cli_id : null,
            'usu_id' => $f->usu_id !== null ? (int) $f->usu_id : null,
            'usuario' => $f->usuario,
            'corredor' => $f->corredor,
            'resultado' => $f->resultado,
            'http_status' => $f->http_status !== null ? (int) $f->http_status : null,
            'duracion_ms' => $f->duracion_ms !== null ? (int) $f->duracion_ms : null,
            'consulta_id' => $f->consulta_id !== null ? (int) $f->consulta_id : null,
            'con_respuesta' => (bool) $f->con_respuesta,
            // 30-oct
            'servicio' => $f->servicio,
            'agencia_codigo' => $f->agencia_codigo,
            'agencia_nombre' => $f->agencia_nombre,
            'tipo_identificacion' => $f->tipo_identificacion,
            'caso_id' => $f->caso_id !== null ? (int) $f->caso_id : null,
            'sin_evaluacion' => (bool) $f->sin_evaluacion,
        ];
    }

    // Fechas obligatorias, desde <= hasta y a lo más un año.
    private function validarRango(Request $request): ?string
    {
        $validator = Validator::make($request->all(), [
            'desde' => 'required|date_format:Y-m-d',
            'hasta' => 'required|date_format:Y-m-d|after_or_equal:desde',
        ], [
            'desde.required' => 'Elija la fecha desde.',
            'desde.date_format' => 'La fecha desde no es válida.',
            'hasta.required' => 'Elija la fecha hasta.',
            'hasta.date_format' => 'La fecha hasta no es válida.',
            'hasta.after_or_equal' => 'La fecha hasta no puede ser menor que la fecha desde.',
        ]);

        if ($validator->fails()) {
            return $validator->errors()->first();
        }

        $dias = (new \DateTime($request->input('desde')))->diff(new \DateTime($request->input('hasta')))->days;

        return $dias > self::DIAS_MAXIMOS ? 'El rango de fechas no puede pasar de un año.' : null;
    }
}
