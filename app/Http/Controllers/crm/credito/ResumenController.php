<?php

namespace App\Http\Controllers\crm\credito;

use App\Http\Controllers\Controller;
use App\Http\Resources\RespuestaApi;
use App\Models\crm\Caso;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ResumenController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:api');
    }

    public function listResumenCasosClienteByIdentificacion(Request $request)
    {
        try {
            // QUITADO 17-dic: ahora va paginado y cruza por los 10 primeros dígitos (también los casos guardados con RUC).
            // $data = null;
            //
            // // Solo si identificacion tiene valor (no null, no vacío)
            // if ($request->filled('identificacion')) {
            //     $data = Caso::where('identificacion', $request->identificacion)
            //         ->select('id', 'fecha_inicio')
            //         ->orderBy('id', 'desc')
            //         ->get();
            // }
            //
            // return response()->json(RespuestaApi::returnResultado('success', 'Se listó con éxito', $data));

            $pagina = max(1, (int) $request->input('pagina', 1));
            $tamanio = max(1, (int) $request->input('tamanio', 10));
            $registros = [];

            // Solo si identificacion tiene valor (no null, no vacío)
            if ($request->filled('identificacion')) {
                $registros = DB::select(
                    'SELECT * FROM crm.fn_caso_historial_cliente_listar_paginacion(?, ?, ?)',
                    [trim((string) $request->input('identificacion')), $pagina, $tamanio]
                );
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Se listó con éxito', [
                'registros' => $registros,
                'total' => (int) ($registros[0]->total_registros ?? 0),
                'pagina' => $pagina,
                'tamanio' => $tamanio,
            ]));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }
}
