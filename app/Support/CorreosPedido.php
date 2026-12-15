<?php

namespace App\Support;

use App\Models\mail\SendMailPedido;
use App\Models\mail\SendMailPedidoProveedor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Envía los correos del pedido que la base dejó anotados (ecommerce.pedidos_correos):
 *   - al cliente: COMPRA (del pedido); ENVIADO, EN_REPARTO y ENTREGADO (de cada paquete);
 *   - al proveedor: PROVEEDOR_NUEVO (tiene un pedido). Le llega a cada usuario activo ligado al proveedor (el correo
 *     de su usuario del CRM); qué usuarios y qué datos ve lo decide la base (fn_pedido_correos_pendientes).
 * Se llama justo después de cada acción y en la revisión de cada hora (tienda:seguimiento-pedidos), que reintenta los
 * que fallaron (hasta 5 veces). Un correo que falla no detiene la acción: queda anotado con el error.
 */
class CorreosPedido
{
    // Pantalla de pedidos del CRM (el botón del correo): la misma para el proveedor y el admin; al proveedor solo le
    // salen los suyos
    private const RUTA_CRM_PROVEEDOR = '/ae/ecommerce/PEDIDOS-TIENDA';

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
            $pedido  = json_decode($c->pedido, true);
            $correos = json_decode($c->correos, true) ?: [];
            $error   = null;
            try {
                if ($correos === []) {
                    throw new \RuntimeException('El proveedor no tiene usuarios activos con correo.');
                }
                $datos = (object) [
                    'tipo'   => $c->tipo,
                    'nombre' => $c->nombre,
                    'pedido' => $pedido,
                    'envio'  => $c->envio !== null ? json_decode($c->envio, true) : null,
                ];
                if ($c->destino === 'PROVEEDOR') {
                    $datos->enlace = rtrim(config('app.crm_url'), '/') . self::RUTA_CRM_PROVEEDOR;
                    Mail::to($correos)->send(new SendMailPedidoProveedor($datos));
                } else {
                    // Hecho sin cuenta: su enlace privado (sirve sin iniciar sesión); con cuenta: "Mis pedidos"
                    $acceso = $pedido['enlace_acceso'] ?? null;
                    $datos->sin_cuenta = $acceso !== null;
                    $datos->enlace = rtrim(config('app.tienda_url'), '/') . ($acceso !== null ? '/pedido/' . $acceso : '/mis-pedidos/' . $pedido['ped_id']);
                    Mail::to($correos)->send(new SendMailPedido($datos));
                }
                $enviados++;
            } catch (Throwable $e) {
                // Sin las direcciones de correo en el log
                $error = preg_replace('/[^\s<>"\']+@[^\s<>"\']+/', '***', $e->getMessage());
                Log::error('No se pudo enviar el correo del pedido', ['ped_id' => $pedido['ped_id'] ?? null, 'tipo' => $c->tipo, 'error' => $error]);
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
