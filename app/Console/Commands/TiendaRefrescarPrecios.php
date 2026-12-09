<?php

namespace App\Console\Commands;

use App\Http\Controllers\paginaWeb\CategoriasTiendaController;
use App\Http\Controllers\paginaWeb\ProductosTiendaController;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Copia los precios de la vista oficial del ERP (public.av_producto_tipoproducto_ecommerce_api) a ecommerce.precios_erp,
 * que es de donde la tienda saca el precio en listados, buscador y tarjetas. La base decide todo
 * (ecommerce.fn_precios_erp_refrescar): si la vista del ERP falla o viene vacía, la copia queda como estaba y el error
 * queda en ecommerce.precios_erp_refrescos. Corre cada 10 minutos desde el scheduler (app/Console/Kernel.php).
 * SQL: database/sql/precios_erp.sql.
 *
 *   php artisan tienda:refrescar-precios
 */
class TiendaRefrescarPrecios extends Command
{
    protected $signature = 'tienda:refrescar-precios';

    protected $description = 'Copia los precios de la vista del ERP a la tienda (ecommerce.precios_erp).';

    public function handle(): int
    {
        $r = json_decode(DB::selectOne('SELECT ecommerce.fn_precios_erp_refrescar() AS r')->r, true);
        $hora = now()->format('Y-m-d H:i:s');

        if (!($r['ok'] ?? false)) {
            // EN_CURSO: otro refresco todavía corre; no es un error.
            if (($r['error'] ?? '') === 'EN_CURSO') {
                $this->info("{$hora} otro refresco todavía está en curso");

                return self::SUCCESS;
            }
            Log::warning('Precios del ERP: no se pudo refrescar la copia de la tienda', $r);
            $this->error("{$hora} ERROR: " . ($r['error'] ?? 'desconocido') . ' (la tienda sigue con los últimos precios)');

            return self::FAILURE;
        }

        // Solo si cambió algo: la caché de la tienda se arma de nuevo con los precios nuevos.
        if (($r['cambios'] ?? 0) + ($r['borrados'] ?? 0) > 0) {
            ProductosTiendaController::limpiarCache();
            CategoriasTiendaController::limpiarCache();
        }

        $this->info("{$hora} productos: {$r['filas']}, cambios: {$r['cambios']}, quitados: {$r['borrados']}, {$r['duracion_ms']} ms");

        return self::SUCCESS;
    }
}
