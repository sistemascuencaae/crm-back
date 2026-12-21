<?php

namespace App\Console\Commands;

use App\Support\CorreosPedido;
use App\Support\RastreoTransportista;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Seguimiento de los pedidos de la tienda. Corre cada hora desde el scheduler:
 *   1. Lee la página de rastreo de los envíos (paquetes) despachados o en reparto (la base dice cuáles:
 *      ecommerce.fn_pedido_rastreo_pendientes) y guarda lo leído; la base decide si pasan a "En reparto" o "Entregado"
 *      (ecommerce.fn_pedido_rastreo_aplicar), recalcula el pedido y anota sus correos.
 *   2. Envía los correos que falten, al cliente y a los proveedores (también reintenta los que fallaron).
 *
 *   php artisan tienda:seguimiento-pedidos
 */
class TiendaSeguimientoPedidos extends Command
{
    protected $signature = 'tienda:seguimiento-pedidos';

    protected $description = 'Revisa el rastreo de los pedidos despachados (En reparto / Entregado) y envía los correos pendientes.';

    public function handle(): int
    {
        $revisados = 0;
        $cambios = 0;
        foreach (DB::select('SELECT * FROM ecommerce.fn_pedido_rastreo_pendientes()') as $p) {
            $leido = RastreoTransportista::leer($p->lector, $p->url, RastreoTransportista::SEGUNDOS_REVISION);
            if ($leido === null) {
                continue;
            }
            try {
                $estado = DB::selectOne('SELECT ecommerce.fn_pedido_rastreo_guardar(?::jsonb) AS e', [json_encode([
                    'pen_id' => $p->pen_id, 'guia' => $p->guia, 'datos' => $leido,
                ], JSON_UNESCAPED_UNICODE)])->e;
                $revisados++;
                if (in_array($estado, ['EN_REPARTO', 'ENTREGADO'], true)) {
                    $cambios++;
                }
            } catch (Throwable $e) {
                Log::error('Seguimiento de pedidos: no se pudo guardar el rastreo', ['pen_id' => $p->pen_id, 'error' => $e->getMessage()]);
            }
        }

        $correos = CorreosPedido::enviarPendientes();
        $this->info(now()->format('Y-m-d H:i:s') . " rastreos leídos: {$revisados} · en reparto / entregados: {$cambios} · correos enviados: {$correos}");

        return self::SUCCESS;
    }
}
