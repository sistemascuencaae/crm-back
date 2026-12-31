<?php

namespace App\Http\Controllers\multinivel;

use App\Http\Controllers\Controller;
use App\Http\Controllers\User\UserController;
use App\Http\Resources\RespuestaApi;
use App\Http\Traits\PermisoMenuTrait;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// Multinivel > Árbol: el árbol de corredores (multinivel.multinivel_arbol) y mover corredores entre árboles.
// Las funciones están en database/sql/MULTINIVEL (multinivel_arbol_mover.sql) y el menú en multinivel_menu_arbol.sql.
class ArbolMultinivelController extends Controller
{
    use PermisoMenuTrait;

    private const MENU = 'ARBOL-CORREDORES';

    // Códigos que levanta multinivel.fn_corredor_mover y su mensaje para el usuario.
    private const MENSAJES_ERROR = [
        'MOVER_SOLO_EMPRESA' => 'Los corredores no pueden mover corredores en el árbol.',
        'CORREDOR_NO_EXISTE' => 'El corredor que se quiere mover ya no está en el árbol.',
        'PADRE_NO_EXISTE' => 'El destino no es un corredor del árbol.',
        'PATROCINADOR_ES_EL_MISMO' => 'Un corredor no puede colgar de sí mismo (ni de otro usuario de la misma persona).',
        'PATROCINADOR_EN_SU_RED' => 'No se puede mover un corredor dentro de su propia familia.',
        'REQUIERE_USUARIO' => 'No se pudo identificar al usuario de la sesión.',
        'AUDITORIA_FUERA_DE_RED' => 'Solo puede ver la auditoría de los corredores de su red.',
        'CORREDOR_FUERA_DE_RED' => 'Solo puede ver y aprobar a los corredores de su red.',
        'DOCUMENTO_NO_EXISTE' => 'El documento ya no existe.',
    ];

    public function __construct()
    {
        $this->middleware('auth:api');
    }

    // El árbol de una vez, en orden de camino (cada hijo debajo de su padre).
    // La base decide qué ve el usuario de la sesión: un corredor, solo su red; la empresa, el árbol completo
    // o, con ?raiz=user_id, el árbol de ese corredor. Filtros opcionales: busqueda (path), nivel, estado, con_hijos y
    // hasta (Ver hasta: 0 = solo el corredor, 1 = él y sus hijos...).
    public function arbol(Request $request)
    {
        try {
            // Ver el árbol: permiso Ejecutar (con él el menú aparece, como en todo el CRM)
            if (!$this->tienePermiso(self::MENU, 'ejecutar')) {
                return response()->json(RespuestaApi::returnResultado('error', 'El perfil no tiene permiso para ver el árbol de corredores.', null));
            }

            $raiz = $request->filled('raiz') ? (int) $request->query('raiz') : null;
            $filtros = [
                'busqueda' => trim((string) $request->query('busqueda', '')),
                'nivel' => $request->filled('nivel') ? (int) $request->query('nivel') : null,
                'estado' => $request->query('estado'),
                'con_hijos' => $request->boolean('con_hijos'),
                'hasta' => $request->filled('hasta') ? (int) $request->query('hasta') : null,
            ];

            $data = DB::selectOne(
                'SELECT multinivel.fn_arbol_listar(?, ?, ?::jsonb) AS data',
                [auth('api')->user()->id, $raiz, json_encode($filtros)]
            )->data;

            return response()->json(RespuestaApi::returnResultado('success', 'Árbol listado con éxito', json_decode($data)));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo listar el árbol de corredores', $th->getMessage()));
        }
    }

    // Corredores del combo «Árbol de» (pestaña Gráfico), de 10 en 10 y buscando por nombre o cédula
    // (multinivel.fn_corredores_buscar): la empresa, todo el árbol; un corredor, él y su red.
    public function corredores(Request $request)
    {
        try {
            if (!$this->tienePermiso(self::MENU, 'ejecutar')) {
                return response()->json(RespuestaApi::returnResultado('error', 'El perfil no tiene permiso para ver el árbol de corredores.', null));
            }

            $data = DB::selectOne('SELECT multinivel.fn_corredores_buscar(?::jsonb) AS data', [json_encode([
                'sesion' => auth('api')->user()->id,
                'busqueda' => trim((string) $request->query('busqueda', '')),
                'pagina' => (int) $request->query('pagina', 1),
                'tamanio' => (int) $request->query('tamanio', 10),
            ])])->data;

            return response()->json(RespuestaApi::returnResultado('success', 'Corredores listados con éxito', json_decode($data)));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron listar los corredores', $th->getMessage()));
        }
    }

    // Mueve un corredor con toda su familia a colgar de otro corredor (destino_id) o lo sube a N1 (destino_id vacío).
    // Solo con permiso de editar el menú; la base valida (no dentro de su familia, no un corredor en la sesión) y audita.
    public function mover(Request $request)
    {
        try {
            if (!$this->tienePermiso(self::MENU, 'edit')) {
                return response()->json(RespuestaApi::returnResultado('error', 'El perfil no tiene permiso para mover corredores.', null));
            }

            $accion = DB::selectOne('SELECT multinivel.fn_corredor_mover(?::jsonb) AS accion', [json_encode([
                'user_id' => (int) $request->input('user_id'),
                'destino_id' => $request->filled('destino_id') ? (int) $request->input('destino_id') : null,
                'auditoria' => $this->contextoAuditoriaForense($request),
            ])])->accion;

            $mensaje = $accion === 'SIN_CAMBIOS' ? 'El corredor ya estaba en ese lugar' : 'Corredor movido con éxito';

            return response()->json(RespuestaApi::returnResultado('success', $mensaje, ['accion' => $accion]));
        } catch (QueryException $e) {
            foreach (self::MENSAJES_ERROR as $codigo => $mensaje) {
                if (strpos($e->getMessage(), $codigo) !== false) {
                    return response()->json(RespuestaApi::returnResultado('error', $mensaje, null));
                }
            }

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo mover el corredor', $e->getMessage()));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo mover el corredor', $th->getMessage()));
        }
    }

    // Modal Ver (botón del ojo): datos del corredor, de multinivel, el aprobado y los documentos. Permiso Ver; un corredor,
    // solo él y los de su red (la base).
    public function verCorredor($userId)
    {
        if (!$this->tienePermiso(self::MENU, 'view')) {
            return response()->json(RespuestaApi::returnResultado('error', 'El perfil no tiene permiso para ver corredores.', null));
        }

        try {
            $data = DB::selectOne('SELECT multinivel.fn_corredor_datos(?, ?) AS data', [auth('api')->id(), (int) $userId])->data;

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', json_decode($data)));
        } catch (\Throwable $th) {
            return $this->respuestaError($th, 'No se pudieron cargar los datos del corredor');
        }
    }

    // Botones Aprobar y Quitar aprobado de la fila (aprobado = true / false). Permiso Aprobar del perfil (crm.access.aprobado); la base revisa la red
    // y audita.
    public function aprobar(Request $request)
    {
        if (!$this->tienePermiso(self::MENU, 'aprobado')) {
            return response()->json(RespuestaApi::returnResultado('error', 'El perfil no tiene permiso para aprobar corredores.', null));
        }

        try {
            $accion = DB::selectOne('SELECT multinivel.fn_corredor_aprobar(?::jsonb) AS accion', [json_encode([
                'sesion' => auth('api')->id(),
                'user_id' => (int) $request->input('user_id'),
                'aprobado' => $request->boolean('aprobado'),
                'auditoria' => $this->contextoAuditoriaForense($request),
            ])])->accion;

            $aprobado = $request->boolean('aprobado');
            $mensaje = $accion === 'SIN_CAMBIOS'
                ? ($aprobado ? 'El corredor ya estaba aprobado' : 'El corredor ya estaba sin aprobar')
                : ($aprobado ? 'Corredor aprobado' : 'Se quitó el aprobado del corredor');

            return response()->json(RespuestaApi::returnResultado('success', $mensaje, ['accion' => $accion]));
        } catch (\Throwable $th) {
            return $this->respuestaError($th, 'No se pudo cambiar el estado del corredor');
        }
    }

    // Un documento del corredor para verlo en el modal Ver (imagen dentro del modal, PDF en otra pestaña). Se entrega desde
    // aquí, con permiso Ver y revisando la red, en lugar del enlace directo a la carpeta.
    public function documento($cdoId)
    {
        if (!$this->tienePermiso(self::MENU, 'view')) {
            return response()->json(RespuestaApi::returnResultado('error', 'El perfil no tiene permiso para ver corredores.', null));
        }

        try {
            $doc = json_decode(DB::selectOne('SELECT multinivel.fn_corredor_documento_obtener(?, ?) AS data', [auth('api')->id(), (int) $cdoId])->data);

            // Donde esté: el disco activo y, con el NAS activo, también local
            $disco = UserController::discoDeDocumento($doc->ruta);
            if ($disco === null) {
                return response()->json(RespuestaApi::returnResultado('error', 'No se encontró el archivo del documento.', null));
            }

            $tipo = str_ends_with(strtolower($doc->ruta), '.pdf') ? 'application/pdf' : (str_ends_with(strtolower($doc->ruta), '.png') ? 'image/png' : 'image/jpeg');

            return response(Storage::disk($disco)->get($doc->ruta), 200, [
                'Content-Type' => $tipo,
                'Content-Disposition' => 'inline; filename="' . str_replace('"', '', $doc->nombre) . '"',
                'Cache-Control' => 'no-store',
            ]);
        } catch (\Throwable $th) {
            return $this->respuestaError($th, 'No se pudo abrir el documento');
        }
    }

    // Errores de la base con su mensaje para la pantalla
    private function respuestaError(\Throwable $th, string $porDefecto)
    {
        foreach (self::MENSAJES_ERROR as $codigo => $mensaje) {
            if (strpos($th->getMessage(), $codigo) !== false) {
                return response()->json(RespuestaApi::returnResultado('error', $mensaje, null));
            }
        }

        return response()->json(RespuestaApi::returnResultado('error', $porDefecto, $th->getMessage()));
    }

    // Auditoría de UN corredor (modal de la pestaña Árbol, como el de clientes): resumen y eventos de auditoria.logs_cambios
    // (altas y ediciones desde Usuarios y movimientos en el árbol). Solo con permiso audit; un corredor no la ve (la base).
    public function auditoria(Request $request)
    {
        try {
            if (!$this->tienePermiso(self::MENU, 'audit')) {
                return response()->json(RespuestaApi::returnResultado('error', 'El perfil no tiene permiso para ver la auditoría del árbol.', null));
            }

            $userId = (int) $request->query('user_id', 0);
            $pagina = max((int) $request->query('pagina', 1), 1);
            $tamanio = max((int) $request->query('tamanio', 10), 1);
            $busqueda = trim((string) $request->query('busqueda', ''));

            if ($userId <= 0) {
                return response()->json(RespuestaApi::returnResultado('error', 'Corredor no válido', null));
            }

            $resumen = DB::selectOne('SELECT * FROM multinivel.fn_corredor_auditoria_resumen(?, ?)', [auth('api')->user()->id, $userId]);
            $eventos = DB::select('SELECT * FROM multinivel.fn_corredor_auditoria_listar_paginacion(?, ?, ?, ?)', [$userId, $pagina, $tamanio, $busqueda]);
            $total = $eventos[0]->total_registros ?? 0;

            return response()->json(RespuestaApi::returnResultado('success', 'Auditoría cargada con éxito', [
                'resumen' => $resumen,
                'eventos' => $eventos,
                'total' => (int) $total,
                'pagina' => $pagina,
                'tamanio' => $tamanio,
            ]));
        } catch (QueryException $e) {
            foreach (self::MENSAJES_ERROR as $codigo => $mensaje) {
                if (strpos($e->getMessage(), $codigo) !== false) {
                    return response()->json(RespuestaApi::returnResultado('error', $mensaje, null));
                }
            }

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar la auditoría del corredor', $e->getMessage()));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar la auditoría del corredor', $th->getMessage()));
        }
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
