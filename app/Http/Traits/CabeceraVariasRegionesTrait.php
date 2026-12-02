<?php

namespace App\Http\Traits;

use App\Models\ventas\cotizador\Region;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

// 1-dic-2026 (pedido del usuario): Margen y Aportes crean de una sola vez una cabecera por cada región elegida; después se
// editan una por una. Lo usan CmargenController y CaporteController: el negocio sigue en sus fn_*_crear y en su catálogo.
trait CabeceraVariasRegionesTrait
{
    // Las regiones elegidas (reg_ids como lista o "1,2,3"), sin repetidas y en el orden en que llegaron.
    private function regionesElegidas(Request $request, bool $delQuery = false): array
    {
        $valor = $delQuery ? $request->query('reg_ids') : $request->input('reg_ids');
        $lista = is_array($valor) ? $valor : explode(',', (string) $valor);
        $ids = [];
        foreach ($lista as $v) {
            $v = trim((string) $v);
            if ($v !== '' && ctype_digit($v)) {
                $ids[(int) $v] = (int) $v;
            }
        }

        return array_values($ids);
    }

    // reg_id => nombre de la región, para los mensajes.
    private function nombresRegiones(array $regIds): array
    {
        return Region::whereIn('reg_id', $regIds)->pluck('reg_nombre', 'reg_id')->map(fn ($n) => trim((string) $n))->all();
    }

    // La misma cabecera (con sus detalles y productos) en cada región, todo o nada: si una región falla no se guarda ninguna
    // y el mensaje dice cuál. Devuelve [status, message, data]. Los mensajes dicen «margen»/«aporte» (no «cabecera»).
    private function crearEnVariasRegiones(string $funcion, array $payload, array $regIds, string $tipo, string $plural): array
    {
        $nombres = $this->nombresRegiones($regIds);
        $ids = [];
        DB::beginTransaction();
        try {
            foreach ($regIds as $regId) {
                $payload['reg_id'] = $regId;
                $fila = DB::selectOne("SELECT ventas.{$funcion}(?::jsonb) AS resultado", [json_encode($payload, JSON_UNESCAPED_UNICODE)]);
                $respuesta = json_decode($fila->resultado, true);
                if (empty($respuesta['success'])) {
                    DB::rollBack();

                    return ['error', 'Región ' . ($nombres[$regId] ?? $regId) . ': ' . rtrim($respuesta['message'] ?? 'no se pudo crear', '.')
                        . ". No se creó ningún {$tipo}.", null];
                }
                $ids[] = $respuesta['id'] ?? null;
            }
            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $lista = array_map(fn ($r) => $nombres[$r] ?? (string) $r, $regIds);
        $ultima = array_pop($lista);
        $texto = $lista ? implode(', ', $lista) . ' y ' . $ultima : $ultima;

        return ['success', 'Se crearon ' . count($regIds) . " {$plural}, uno por región: {$texto}.", ['id' => $ids[0] ?? null, 'ids' => $ids]];
    }

    // El catálogo de productos con varias regiones: el de cada región junto; el conflicto lleva el nombre de su región.
    private function catalogoVariasRegiones(string $funcion, ?int $cabeceraId, array $regIds, ?int $conceptoId): array
    {
        $nombres = $this->nombresRegiones($regIds);
        $filas = [];
        $conflictos = [];
        foreach ($regIds as $regId) {
            $registros = DB::select("SELECT * FROM ventas.{$funcion}(?::integer, ?::integer, ?::integer)", [$cabeceraId, $regId, $conceptoId]);
            foreach ($registros as $r) {
                $clave = (int) $r->pro_id;
                if (!isset($filas[$clave])) {
                    $filas[$clave] = $r;
                    $conflictos[$clave] = [];
                } else {
                    $filas[$clave]->asignado = $filas[$clave]->asignado || $r->asignado;
                }
                if ($r->conflicto !== null && trim((string) $r->conflicto) !== '') {
                    $conflictos[$clave][] = ($nombres[$regId] ?? $regId) . ': ' . $r->conflicto;
                }
            }
        }
        foreach ($filas as $clave => $r) {
            $r->conflicto = $conflictos[$clave] ? implode('; ', $conflictos[$clave]) : null;
        }

        return array_values($filas);
    }
}
