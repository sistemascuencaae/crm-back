<?php

namespace App\Http\Controllers\multinivel;

use App\Http\Controllers\Controller;
use App\Http\Resources\RespuestaApi;
use App\Http\Traits\PermisoMenuTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Multinivel > Clientes: listado de los clientes vinculados a los corredores. Solo lectura.
// La función está en database/sql/MULTINIVEL/multinivel_listados.sql y el menú en database/sql/MULTINIVEL/multinivel_menu.sql.
class ClientesMultinivelController extends Controller
{
    use PermisoMenuTrait;

    private const MENU = 'CLIENTES-MULTINIVEL';
    private const TAMANIO_MAXIMO = 100;

    public function __construct()
    {
        $this->middleware('auth:api');
    }

    // Clientes de todos los corredores, paginados (grid de list-clientes-multinivel).
    public function clientes(Request $request)
    {
        try {
            if (!$this->tienePermiso(self::MENU, 'ejecutar')) {
                return response()->json(RespuestaApi::returnResultado('error', 'El perfil no tiene permiso para ver los clientes.', null));
            }

            $pagina = max((int) $request->query('pagina', 1), 1);
            $tamanio = min(max((int) $request->query('tamanio', 10), 1), self::TAMANIO_MAXIMO);
            $busqueda = trim((string) $request->query('busqueda', ''));

            // Corredor en null = todos
            $registros = DB::select(
                'SELECT * FROM crm.fn_cliente_corredor_listar_paginacion_v2(?, ?, ?, ?)',
                [null, $busqueda, $pagina, $tamanio]
            );

            return response()->json(RespuestaApi::returnResultado('success', 'Clientes listados con éxito', [
                'registros' => $registros,
                'total' => (int) ($registros[0]->total_registros ?? 0),
                'pagina' => $pagina,
                'tamanio' => $tamanio,
            ]));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron listar los clientes', $th->getMessage()));
        }
    }
}
