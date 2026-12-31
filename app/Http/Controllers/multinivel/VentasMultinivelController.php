<?php

namespace App\Http\Controllers\multinivel;

use App\Http\Controllers\Controller;
use App\Http\Resources\RespuestaApi;
use App\Http\Traits\PermisoMenuTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Multinivel > Ventas: ventas y notas de crédito de los corredores del árbol, por rango de fechas (sin comisiones).
// Todo lo calcula la base (multinivel.fn_ventas_listar, database/sql/MULTINIVEL/multinivel_ventas.sql): qué corredores ve
// la sesión (un corredor, solo su red), los niveles, el resumen, las notas sin clasificar y el detalle de cada corredor.
class VentasMultinivelController extends Controller
{
    use PermisoMenuTrait;

    private const MENU = 'VENTAS-CORREDORES';

    // La función de notas de crédito del ERP tarda ~25 s: la consulta completa necesita más que el límite de PHP (30 s)
    private const SEGUNDOS_MAXIMOS = 180;

    // Códigos que levanta la base y su mensaje para el usuario
    private const MENSAJES_ERROR = [
        'FECHAS_REQUERIDAS' => 'Ingrese las fechas desde y hasta.',
        'RANGO_INVALIDO' => 'La fecha desde no puede ser mayor que la fecha hasta.',
        'CORREDOR_FUERA_DE_RED' => 'Solo puede ver las ventas de los corredores de su red.',
        'CORREDOR_NO_EXISTE' => 'El corredor ya no está en el árbol.',
        'REQUIERE_USUARIO' => 'No se pudo identificar al usuario de la sesión.',
    ];

    public function __construct()
    {
        $this->middleware('auth:api');
    }

    // Resumen por nivel, notas sin clasificar y ventas por corredor (con su detalle), entre desde y hasta.
    // raiz = user_id del corredor elegido (opcional): él es Nivel 1 y se ve su red. busqueda (nombre o cédula) y nivel
    // (0 = Nivel 1), opcionales: los filtra la base.
    public function ventas(Request $request)
    {
        try {
            // Ver la pantalla: permiso Ejecutar (con él el menú aparece, como en todo el CRM)
            if (!$this->tienePermiso(self::MENU, 'ejecutar')) {
                return response()->json(RespuestaApi::returnResultado('error', 'El perfil no tiene permiso para ver las ventas de los corredores.', null));
            }

            $desde = trim((string) $request->query('desde', ''));
            $hasta = trim((string) $request->query('hasta', ''));
            if ($desde === '' || $hasta === '') {
                return response()->json(RespuestaApi::returnResultado('error', self::MENSAJES_ERROR['FECHAS_REQUERIDAS'], null));
            }

            set_time_limit(self::SEGUNDOS_MAXIMOS);

            $data = DB::selectOne('SELECT multinivel.fn_ventas_listar(?::jsonb) AS data', [json_encode([
                'sesion' => auth('api')->user()->id,
                'desde' => $desde,
                'hasta' => $hasta,
                'raiz' => $request->filled('raiz') ? (int) $request->query('raiz') : null,
                'busqueda' => trim((string) $request->query('busqueda', '')),
                'nivel' => $request->filled('nivel') ? (int) $request->query('nivel') : null,
                // Ver hasta: corta la red del corredor elegido en ese nivel (0 = solo él)
                'hasta_nivel' => $request->filled('hasta_nivel') ? (int) $request->query('hasta_nivel') : null,
            ])])->data;

            return response()->json(RespuestaApi::returnResultado('success', 'Ventas listadas con éxito', json_decode($data)));
        } catch (\Throwable $th) {
            return $this->respuestaError($th, 'No se pudieron listar las ventas de los corredores');
        }
    }

    // Corredores para el filtro "Corredor", de 10 en 10 y buscando por nombre o cédula (multinivel.fn_corredores_buscar):
    // la empresa, todo el árbol; un corredor, él y su red.
    public function corredores(Request $request)
    {
        try {
            if (!$this->tienePermiso(self::MENU, 'ejecutar')) {
                return response()->json(RespuestaApi::returnResultado('error', 'El perfil no tiene permiso para ver las ventas de los corredores.', null));
            }

            $data = DB::selectOne('SELECT multinivel.fn_corredores_buscar(?::jsonb) AS data', [json_encode([
                'sesion' => auth('api')->user()->id,
                'busqueda' => trim((string) $request->query('busqueda', '')),
                'pagina' => (int) $request->query('pagina', 1),
                'tamanio' => (int) $request->query('tamanio', 10),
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
}
