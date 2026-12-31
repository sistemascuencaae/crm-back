<?php

namespace App\Http\Controllers\multinivel;

use App\Http\Controllers\Controller;
use App\Http\Resources\RespuestaApi;
use App\Http\Traits\PermisoMenuTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

// Multinivel > Configuración de comisiones (menú COMISIONES-CONFIGURACION): las reglas generales (días desde la
// vinculación, qué facturas cuentan, cuántos niveles comisionan) y el % por nivel y grupo, iguales para todos los
// corredores. La base valida, guarda y audita (multinivel.fn_comision_configuracion_*,
// database/sql/MULTINIVEL/multinivel_comision_configuracion_pantalla.sql).
// Multinivel > Comisiones (menú COMISIONES-CORREDORES): las comisiones de un corredor en un mes, calculadas en vivo con
// la configuración actual, por nivel y grupo (multinivel.fn_comisiones_corredor_ver,
// database/sql/MULTINIVEL/multinivel_comisiones_sin_cierres.sql).
class ComisionesMultinivelController extends Controller
{
    use PermisoMenuTrait;

    private const MENU = 'COMISIONES-CONFIGURACION';
    private const MENU_COMISIONES = 'COMISIONES-CORREDORES';

    // Igual que VENTAS-CORREDORES: la función de notas de crédito del ERP tarda ~25 s y el cálculo completo necesita
    // más que el límite de PHP (30 s)
    private const SEGUNDOS_MAXIMOS = 180;

    // Lo único que se manda a la base al guardar
    private const CAMPOS_PAYLOAD = ['dias_vinculacion', 'modo_facturas', 'niveles_comisionan', 'porcentajes'];

    // Códigos que levanta la base y su mensaje para el usuario
    private const MENSAJES_ERROR = [
        'DIAS_INVALIDOS' => 'Los días desde la vinculación deben ser un número entero entre 1 y 3650.',
        'MODO_INVALIDO' => 'Elija qué facturas cuentan: todas las del plazo o solo la primera.',
        'NIVELES_INVALIDOS' => 'Los niveles que comisionan deben ser un número entero entre 1 y 20.',
        'PORCENTAJES_INCOMPLETOS' => 'Falta el porcentaje de algún nivel que comisiona.',
        'PORCENTAJE_REQUERIDO' => 'Complete los tres porcentajes (Contado, Corto Plazo y Largo Plazo) de todos los niveles.',
        'PORCENTAJE_INVALIDO' => 'Cada porcentaje debe estar entre 0 y 100, con hasta 3 decimales.',
        'MES_INVALIDO' => 'Elija un mes válido.',
        'SIN_CONFIGURACION' => 'Todavía no hay configuración de comisiones.',
        'CORREDOR_FUERA_DE_RED' => 'Solo puede ver las comisiones de los corredores de su red.',
        'CORREDOR_NO_EXISTE' => 'Ese corredor no está en el árbol.',
        'REQUIERE_USUARIO' => 'No se pudo identificar al usuario de la sesión.',
        'NIVEL_INVALIDO' => 'Elija un nivel válido.',
        'NIVEL_NO_ES_ULTIMO' => 'Solo se puede mandar a la papelera el último nivel.',
        'UNICO_NIVEL' => 'Debe quedar al menos un nivel que comisione.',
        'NIVEL_NO_EN_PAPELERA' => 'Ese nivel ya no está en la papelera.',
        'NIVEL_NO_ES_SIGUIENTE' => 'Solo se puede restaurar el nivel que sigue al último; restaure primero los niveles de arriba.',
    ];

    public function __construct()
    {
        $this->middleware('auth:api');
    }

    // La configuración para la pantalla (multinivel.fn_comision_configuracion_obtener). Ver la pantalla: permiso Ejecutar.
    public function configuracion()
    {
        try {
            if (!$this->tienePermiso(self::MENU, 'ejecutar')) {
                return response()->json(RespuestaApi::returnResultado('error', 'El perfil no tiene permiso para ver la configuración de comisiones.', null));
            }

            $data = DB::selectOne('SELECT multinivel.fn_comision_configuracion_obtener() AS data')->data;

            return response()->json(RespuestaApi::returnResultado('success', 'Configuración cargada con éxito', json_decode($data)));
        } catch (\Throwable $th) {
            return $this->respuestaError($th, 'No se pudo cargar la configuración de comisiones');
        }
    }

    // Guardar reglas y porcentajes juntos (multinivel.fn_comision_configuracion_modificar). Permiso Editar.
    public function modificarConfiguracion(Request $request)
    {
        try {
            if (!$this->tienePermiso(self::MENU, 'edit')) {
                return response()->json(RespuestaApi::returnResultado('error', 'El perfil no tiene permiso para modificar la configuración de comisiones.', null));
            }

            // Solo la forma de los datos; los rangos y las reglas los revisa la base
            $validador = Validator::make($request->all(), [
                'dias_vinculacion' => 'required',
                'modo_facturas' => 'required|string',
                'niveles_comisionan' => 'required',
                'porcentajes' => 'required|array',
            ], [
                'dias_vinculacion.required' => self::MENSAJES_ERROR['DIAS_INVALIDOS'],
                'modo_facturas.required' => self::MENSAJES_ERROR['MODO_INVALIDO'],
                'niveles_comisionan.required' => self::MENSAJES_ERROR['NIVELES_INVALIDOS'],
                'porcentajes.required' => self::MENSAJES_ERROR['PORCENTAJES_INCOMPLETOS'],
                'porcentajes.array' => self::MENSAJES_ERROR['PORCENTAJES_INCOMPLETOS'],
            ]);
            if ($validador->fails()) {
                return response()->json(RespuestaApi::returnResultado('error', $validador->errors()->first(), null));
            }

            // Agregar niveles (subir «Niveles que comisionan») pide además el permiso Crear
            $actual = json_decode(DB::selectOne('SELECT multinivel.fn_comision_configuracion_obtener() AS data')->data);
            if ((int) $request->input('niveles_comisionan') > (int) ($actual->niveles_comisionan ?? 0) && !$this->tienePermiso(self::MENU, 'create')) {
                return response()->json(RespuestaApi::returnResultado('error', 'El perfil no tiene permiso para agregar niveles de comisión.', null));
            }

            $payload = $request->only(self::CAMPOS_PAYLOAD) + ['auditoria' => $this->contextoAuditoriaForense($request)];
            $resultado = DB::selectOne('SELECT multinivel.fn_comision_configuracion_modificar(?::jsonb) AS resultado', [json_encode($payload)])->resultado;

            $mensaje = $resultado === 'SIN_CAMBIOS' ? 'No hubo cambios que guardar.' : 'Configuración de comisiones guardada con éxito';
            $data = json_decode(DB::selectOne('SELECT multinivel.fn_comision_configuracion_obtener() AS data')->data);

            return response()->json(RespuestaApi::returnResultado('success', $mensaje, $data));
        } catch (\Throwable $th) {
            return $this->respuestaError($th, 'No se pudo guardar la configuración de comisiones');
        }
    }

    // Papelera de porcentajes (multinivel_comision_porcentajes_papelera.sql): solo el último nivel va a la papelera y
    // solo el siguiente se restaura; «Niveles que comisionan» baja o sube en 1. Mandar y restaurar: permiso Eliminar.
    public function eliminarPorcentaje(Request $request, int $nivel)
    {
        return $this->cambiarPapelera($request, $nivel, 'fn_comision_porcentaje_eliminar', 'Nivel enviado a la papelera', 'No se pudo enviar el nivel a la papelera');
    }

    public function restaurarPorcentaje(Request $request, int $nivel)
    {
        return $this->cambiarPapelera($request, $nivel, 'fn_comision_porcentaje_restaurar', 'Nivel restaurado con éxito', 'No se pudo restaurar el nivel');
    }

    // Los niveles en la papelera (multinivel.fn_comision_porcentaje_papelera). Ver la pantalla: permiso Ejecutar.
    public function papeleraPorcentajes()
    {
        try {
            if (!$this->tienePermiso(self::MENU, 'ejecutar')) {
                return response()->json(RespuestaApi::returnResultado('error', 'El perfil no tiene permiso para ver la configuración de comisiones.', null));
            }

            $data = DB::selectOne('SELECT multinivel.fn_comision_porcentaje_papelera() AS data')->data;

            return response()->json(RespuestaApi::returnResultado('success', 'Papelera listada con éxito', json_decode($data)));
        } catch (\Throwable $th) {
            return $this->respuestaError($th, 'No se pudo listar la papelera de porcentajes');
        }
    }

    // Auditoría de un nivel (modal, como el de corredores): resumen y eventos de auditoria.logs_cambios. Permiso Auditoría.
    public function auditoriaPorcentaje(Request $request)
    {
        try {
            if (!$this->tienePermiso(self::MENU, 'audit')) {
                return response()->json(RespuestaApi::returnResultado('error', 'El perfil no tiene permiso para ver la auditoría de los porcentajes.', null));
            }

            $nivel = (int) $request->query('nivel', -1);
            $pagina = max((int) $request->query('pagina', 1), 1);
            $tamanio = max((int) $request->query('tamanio', 10), 1);
            $busqueda = trim((string) $request->query('busqueda', ''));
            if ($nivel < 0) {
                return response()->json(RespuestaApi::returnResultado('error', self::MENSAJES_ERROR['NIVEL_INVALIDO'], null));
            }

            $resumen = DB::selectOne('SELECT * FROM multinivel.fn_comision_porcentaje_auditoria_resumen(?)', [$nivel]);
            $eventos = DB::select('SELECT * FROM multinivel.fn_comision_porcentaje_auditoria_listar_paginacion(?, ?, ?, ?)', [$nivel, $pagina, $tamanio, $busqueda]);

            return response()->json(RespuestaApi::returnResultado('success', 'Auditoría cargada con éxito', [
                'resumen' => $resumen,
                'eventos' => $eventos,
                'total' => (int) ($eventos[0]->total_registros ?? 0),
                'pagina' => $pagina,
                'tamanio' => $tamanio,
            ]));
        } catch (\Throwable $th) {
            return $this->respuestaError($th, 'No se pudo cargar la auditoría del nivel');
        }
    }

    private function cambiarPapelera(Request $request, int $nivel, string $funcion, string $exito, string $porDefecto)
    {
        try {
            if (!$this->tienePermiso(self::MENU, 'delete')) {
                return response()->json(RespuestaApi::returnResultado('error', 'El perfil no tiene permiso para mandar ni restaurar niveles de la papelera.', null));
            }

            // Devuelve la configuración ya cambiada, para pintarla
            $data = DB::selectOne("SELECT multinivel.{$funcion}(?::jsonb) AS data", [json_encode([
                'nivel' => $nivel,
                'auditoria' => $this->contextoAuditoriaForense($request),
            ])])->data;

            return response()->json(RespuestaApi::returnResultado('success', $exito, json_decode($data)));
        } catch (\Throwable $th) {
            return $this->respuestaError($th, $porDefecto);
        }
    }

    // Las comisiones de un mes (multinivel.fn_comisiones_corredor_ver): sin periodo y mes, el mes anterior. user_id
    // (opcional): el corredor; sin él, la base devuelve el de la sesión si es corredor. hasta (opcional, Ver hasta): 0 =
    // solo él, 1 = él y sus hijos... Qué corredores y niveles ve la sesión lo decide la base (un corredor, su red y solo
    // los niveles que comisionan).
    public function listar(Request $request)
    {
        try {
            if (!$this->tienePermiso(self::MENU_COMISIONES, 'ejecutar')) {
                return response()->json(RespuestaApi::returnResultado('error', 'El perfil no tiene permiso para ver las comisiones de los corredores.', null));
            }

            set_time_limit(self::SEGUNDOS_MAXIMOS);

            $data = DB::selectOne('SELECT multinivel.fn_comisiones_corredor_ver(?::jsonb) AS data', [json_encode([
                'sesion' => auth('api')->user()->id,
                'periodo' => trim((string) $request->query('periodo', '')),
                'mes' => trim((string) $request->query('mes', '')),
                'user_id' => $request->filled('user_id') ? (int) $request->query('user_id') : null,
                'hasta' => $request->filled('hasta') ? (int) $request->query('hasta') : null,
            ])])->data;

            return response()->json(RespuestaApi::returnResultado('success', 'Comisiones listadas con éxito', json_decode($data)));
        } catch (\Throwable $th) {
            return $this->respuestaError($th, 'No se pudieron listar las comisiones de los corredores');
        }
    }

    // Corredores para el filtro «Corredor» de Comisiones, de 10 en 10 y buscando por nombre o cédula
    // (multinivel.fn_corredores_buscar, la misma de VENTAS-CORREDORES): la empresa, todo el árbol; un corredor, él y su red.
    public function corredores(Request $request)
    {
        try {
            if (!$this->tienePermiso(self::MENU_COMISIONES, 'ejecutar')) {
                return response()->json(RespuestaApi::returnResultado('error', 'El perfil no tiene permiso para ver las comisiones de los corredores.', null));
            }

            $data = DB::selectOne('SELECT multinivel.fn_corredores_buscar(?::jsonb) AS data', [json_encode([
                'sesion' => auth('api')->user()->id,
                'busqueda' => trim((string) $request->query('busqueda', '')),
                'pagina' => (int) $request->query('pagina', 1),
                'tamanio' => (int) $request->query('tamanio', 10),
                // La profundidad de cada corredor (filtro Ver hasta): a un corredor, solo hasta los niveles que comisionan
                'tope_comisiones' => true,
            ])])->data;

            return response()->json(RespuestaApi::returnResultado('success', 'Corredores listados con éxito', json_decode($data)));
        } catch (\Throwable $th) {
            return $this->respuestaError($th, 'No se pudieron listar los corredores');
        }
    }

    private function respuestaError(\Throwable $th, string $porDefecto)
    {
        foreach (self::MENSAJES_ERROR as $codigo => $mensaje) {
            if (strpos($th->getMessage(), $codigo) !== false) {
                return response()->json(RespuestaApi::returnResultado('error', $mensaje, null));
            }
        }

        return response()->json(RespuestaApi::returnResultado('error', $porDefecto, $th->getMessage()));
    }

    // Quién, desde dónde y cuándo (auditoria.logs_cambios), igual que los demás controladores.
    private function contextoAuditoriaForense(Request $request): array
    {
        $u = auth('api')->user();

        return [
            'usuario_id' => $u->id ?? null,
            'usuario_login' => $u->usu_alias ?? null,
            'usuario_nombre' => $u ? trim(trim($u->surname ?? '') . ' ' . trim($u->name ?? '')) : null,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'request_id' => (string) Str::uuid(),
        ];
    }
}
