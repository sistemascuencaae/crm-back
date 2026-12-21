<?php

namespace App\Http\Controllers\ventas\cotizador;

use App\Http\Controllers\Controller;
use App\Http\Resources\RespuestaApi;
use App\Http\Traits\AuditoriaForenseTrait;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

// Parámetros pre-califica cliente, pestaña 5 «Política pagos»: las políticas activas de clientes y su Pagos Recs
// (crm.fn_politica_pagos_recs_*). Solo se edita pol_pagos_recs.
class PoliticaPagosRecsController extends Controller
{
    use AuditoriaForenseTrait;

    private const MENSAJES_ERROR = [
        'FILAS_INVALIDAS' => 'Las filas no tienen un formato válido.',
        'REQUIERE_PAGOS_RECS' => 'Pagos Recs es obligatorio.',
        'PAGOS_RECS_INVALIDO' => 'Pagos Recs debe ser un número entero desde 0.',
        'POLITICA_NO_EXISTE' => 'La política ya no existe o no está activa.',
    ];

    public function __construct()
    {
        $this->middleware('auth:api');
    }

    // Version 1.0
    // GET /api/ventas/listPoliticaPagosRecs?busqueda — la grilla de la pestaña (todas, sin paginar).
    public function listPoliticaPagosRecs(Request $request)
    {
        try {
            $busqueda = trim((string) $request->query('busqueda', ''));
            $registros = DB::select('SELECT * FROM crm.fn_politica_pagos_recs_listar(?)', [$busqueda]);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', [
                'registros' => $registros,
                'total' => (int) ($registros[0]->total_registros ?? 0),
            ]));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron listar las políticas', $e->getMessage()));
        }
    }

    // Version 1.0
    // POST /api/ventas/guardarPoliticaPagosRecs { filas: [{pol_id, pol_pagos_recs}] } — todo o nada; devuelve cuántas cambió.
    public function guardarPoliticaPagosRecs(Request $request)
    {
        try {
            $filas = array_map(fn ($fila) => Arr::only((array) $fila, ['pol_id', 'pol_pagos_recs']), (array) $request->input('filas', []));
            $payload = ['filas' => $filas, 'auditoria' => $this->contextoAuditoriaForense($request)];

            $resultado = DB::selectOne('SELECT crm.fn_politica_pagos_recs_guardar_lote(?::jsonb) AS cantidad', [json_encode($payload, JSON_UNESCAPED_UNICODE)]);

            return response()->json(RespuestaApi::returnResultado('success', 'Se guardo con éxito', $resultado->cantidad));
        } catch (QueryException $e) {
            foreach (self::MENSAJES_ERROR as $codigo => $mensaje) {
                if (preg_match('/\b' . preg_quote($codigo, '/') . '\b/', $e->getMessage())) {
                    return response()->json(RespuestaApi::returnResultado('error', $mensaje, null));
                }
            }
            return response()->json(RespuestaApi::returnResultado('error', 'Error al guardar Pagos Recs', $e->getMessage()));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error al guardar Pagos Recs', $e->getMessage()));
        }
    }

    // Version 1.0
    // GET /api/ventas/politicaPagosRecsAuditoria?pagina&tamanio&busqueda — quién cambió Pagos Recs de las políticas de
    // clientes y cuándo (desde esta pestaña o desde el modal de políticas).
    public function politicaPagosRecsAuditoria(Request $request)
    {
        try {
            $pagina = max((int) $request->query('pagina', 1), 1);
            $tamanio = max((int) $request->query('tamanio', 10), 1);
            $busqueda = trim((string) $request->query('busqueda', ''));

            $resumen = DB::selectOne('SELECT * FROM crm.fn_politica_pagos_recs_auditoria_resumen()');
            $eventos = DB::select('SELECT * FROM crm.fn_politica_pagos_recs_auditoria_paginacion(?, ?, ?)', [$pagina, $tamanio, $busqueda]);

            return response()->json(RespuestaApi::returnResultado('success', 'Auditoría cargada con éxito', [
                'resumen' => $resumen,
                'eventos' => $eventos,
                'total' => (int) ($eventos[0]->total_registros ?? 0),
                'pagina' => $pagina,
                'tamanio' => $tamanio,
            ]));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar la auditoría de Pagos Recs', $e->getMessage()));
        }
    }
}
