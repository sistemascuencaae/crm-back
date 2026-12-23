<?php

namespace App\Http\Controllers\multinivel;

use App\Http\Controllers\Controller;
use App\Http\Resources\RespuestaApi;
use App\Http\Traits\PermisoMenuTrait;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Multinivel > Árbol: el árbol de socios (multinivel.multinivel_arbol) y mover socios entre árboles.
// Las funciones están en database/sql/MULTINIVEL (multinivel_arbol_mover.sql) y el menú en multinivel_menu_arbol.sql.
class ArbolMultinivelController extends Controller
{
    use PermisoMenuTrait;

    private const MENU = 'ARBOL-SOCIOS';

    // Códigos que levanta multinivel.fn_arbol_mover y su mensaje para el usuario.
    private const MENSAJES_ERROR = [
        'MOVER_SOLO_EMPRESA' => 'Los socios no pueden mover socios en el árbol.',
        'SOCIO_NO_EXISTE' => 'El socio que se quiere mover ya no está en el árbol.',
        'PADRE_NO_EXISTE' => 'El destino no es un socio del árbol.',
        'PATROCINADOR_ES_EL_MISMO' => 'Un socio no puede colgar de sí mismo (ni de otro usuario de la misma persona).',
        'PATROCINADOR_EN_SU_RED' => 'No se puede mover un socio dentro de su propia familia.',
        'REQUIERE_USUARIO' => 'No se pudo identificar al usuario de la sesión.',
        'AUDITORIA_SOLO_EMPRESA' => 'Los socios no pueden ver la auditoría del árbol.',
    ];

    public function __construct()
    {
        $this->middleware('auth:api');
    }

    // El árbol de una vez, en orden de camino (cada hijo debajo de su padre).
    // La base decide qué ve el usuario de la sesión: un socio, solo su red (sin cédulas); la empresa, el árbol completo
    // o, con ?raiz=user_id, el árbol de ese socio. Filtros opcionales: busqueda (path), nivel, estado, con_hijos.
    public function arbol(Request $request)
    {
        try {
            if (!$this->tienePermiso(self::MENU, 'ejecutar')) {
                return response()->json(RespuestaApi::returnResultado('error', 'El perfil no tiene permiso para ver el árbol de socios.', null));
            }

            $raiz = $request->filled('raiz') ? (int) $request->query('raiz') : null;
            $filtros = [
                'busqueda' => trim((string) $request->query('busqueda', '')),
                'nivel' => $request->filled('nivel') ? (int) $request->query('nivel') : null,
                'estado' => $request->query('estado'),
                'con_hijos' => $request->boolean('con_hijos'),
            ];

            $data = DB::selectOne(
                'SELECT multinivel.fn_arbol_listar(?, ?, ?::jsonb) AS data',
                [auth('api')->user()->id, $raiz, json_encode($filtros)]
            )->data;

            return response()->json(RespuestaApi::returnResultado('success', 'Árbol listado con éxito', json_decode($data)));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo listar el árbol de socios', $th->getMessage()));
        }
    }

    // Mueve un socio con toda su familia a colgar de otro socio (destino_id) o lo sube a N1 (destino_id vacío).
    // Solo con permiso de editar el menú; la base valida (no dentro de su familia, no un socio en la sesión) y audita.
    public function mover(Request $request)
    {
        try {
            if (!$this->tienePermiso(self::MENU, 'edit')) {
                return response()->json(RespuestaApi::returnResultado('error', 'El perfil no tiene permiso para mover socios.', null));
            }

            $accion = DB::selectOne('SELECT multinivel.fn_arbol_mover(?::jsonb) AS accion', [json_encode([
                'user_id' => (int) $request->input('user_id'),
                'destino_id' => $request->filled('destino_id') ? (int) $request->input('destino_id') : null,
                'auditoria' => $this->contextoAuditoriaForense($request),
            ])])->accion;

            $mensaje = $accion === 'SIN_CAMBIOS' ? 'El socio ya estaba en ese lugar' : 'Socio movido con éxito';

            return response()->json(RespuestaApi::returnResultado('success', $mensaje, ['accion' => $accion]));
        } catch (QueryException $e) {
            foreach (self::MENSAJES_ERROR as $codigo => $mensaje) {
                if (strpos($e->getMessage(), $codigo) !== false) {
                    return response()->json(RespuestaApi::returnResultado('error', $mensaje, null));
                }
            }

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo mover el socio', $e->getMessage()));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo mover el socio', $th->getMessage()));
        }
    }

    // Auditoría de UN socio (modal de la pestaña Árbol, como el de clientes): resumen y eventos de auditoria.logs_cambios
    // (altas y ediciones desde Usuarios y movimientos en el árbol). Solo con permiso audit; un socio no la ve (la base).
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
                return response()->json(RespuestaApi::returnResultado('error', 'Socio no válido', null));
            }

            $resumen = DB::selectOne('SELECT * FROM multinivel.fn_arbol_auditoria_resumen(?, ?)', [auth('api')->user()->id, $userId]);
            $eventos = DB::select('SELECT * FROM multinivel.fn_arbol_auditoria_listar_paginacion(?, ?, ?, ?)', [$userId, $pagina, $tamanio, $busqueda]);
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

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar la auditoría del socio', $e->getMessage()));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar la auditoría del socio', $th->getMessage()));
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
