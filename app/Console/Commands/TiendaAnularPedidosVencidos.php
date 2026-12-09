<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Anula los pedidos de la tienda que no se pagaron a tiempo: la base decide cuáles (ecommerce.fn_pedido_anular_vencidos:
 * POR_PAGAR con más de ecommerce.fn_pedido_horas_por_pagar() horas). Corre cada hora desde el scheduler.
 *
 *   php artisan tienda:anular-pedidos-vencidos
 */
class TiendaAnularPedidosVencidos extends Command
{
    protected $signature = 'tienda:anular-pedidos-vencidos';

    protected $description = 'Anula los pedidos de la tienda que quedaron sin pagar (24 horas).';

    public function handle(): int
    {
        $anulados = (int) DB::selectOne('SELECT ecommerce.fn_pedido_anular_vencidos() AS n')->n;
        $this->info(now()->format('Y-m-d H:i:s') . " pedidos sin pagar anulados: {$anulados}");

        return self::SUCCESS;
    }
}
