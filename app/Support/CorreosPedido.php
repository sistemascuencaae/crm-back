<?php

namespace App\Support;

use App\Models\mail\SendMailPedido;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Envía los correos del pedido que la base dejó anotados (ecommerce.pedidos_correos): COMPRA, ENVIADO, EN_REPARTO,
 * ENTREGADO y CANCELADO. Se llama justo después de cada acción (pagar, despachar, entregar, rechazar, leer el rastreo)
 * y en la revisión de cada hora (tienda:seguimiento-pedidos), que reintenta los que fallaron (hasta 5 veces).
 * Un correo que falla no detiene la acción: queda anotado con el error.
 */
class CorreosPedido
{
    // $pedId: los de ese pedido; null: todos los pendientes. Devuelve cuántos salieron.
    public static function enviarPendientes(?int $pedId = null): int
    {
        $enviados = 0;
        try {
            $pendientes = DB::select('SELECT * FROM ecommerce.fn_pedido_correos_pendientes(?)', [$pedId]);
        } catch (Throwable $e) {
            Log::error('Correos de pedidos: no se pudo leer la cola', ['error' => $e->getMessage()]);

            return 0;
        }

        foreach ($pendientes as $c) {
            $pedido = json_decode($c->pedido, true);
            $error = null;
            try {
                Mail::to($c->correo)->send(new SendMailPedido((object) [
                    'tipo'   => $c->tipo,
                    'nombre' => $c->nombre,
                    'pedido' => $pedido,
                    'enlace' => rtrim(config('app.tienda_url'), '/') . '/mis-pedidos/' . $pedido['ped_id'],
                ]));
                $enviados++;
            } catch (Throwable $e) {
                // Sin la dirección del cliente en el log
                $error = preg_replace('/[^\s<>"\']+@[^\s<>"\']+/', '***', $e->getMessage());
                Log::error('No se pudo enviar el correo del pedido', ['ped_id' => $pedido['ped_id'], 'tipo' => $c->tipo, 'error' => $error]);
            }

            try {
                DB::selectOne('SELECT ecommerce.fn_pedido_correo_resultado(?::jsonb)', [json_encode([
                    'pco_id' => $c->pco_id, 'enviado' => $error === null, 'error' => $error,
                ], JSON_UNESCAPED_UNICODE)]);
            } catch (Throwable $e) {
                Log::error('Correos de pedidos: no se pudo anotar el resultado', ['pco_id' => $c->pco_id, 'error' => $e->getMessage()]);
            }
        }

        return $enviados;
    }
}
