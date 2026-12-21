<?php

namespace App\Support;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Lee la página pública de rastreo de una transportista y devuelve el movimiento del envío:
 *   {estado_actual, origen, destino, movimientos: [{estado, fecha, detalle}]}   (movimientos del más reciente al más antiguo)
 * o null si no se pudo (página caída, guía que no existe, la página cambió). No es un servicio oficial: es la misma
 * página que vería el cliente con el enlace. El lector lo dice ecommerce.transportistas.tra_lector.
 */
class RastreoTransportista
{
    // Espera máxima: la tienda (el cliente está mirando) 15 s; la revisión de cada hora puede esperar más
    public const SEGUNDOS_TIENDA = 15;
    public const SEGUNDOS_REVISION = 30;

    public static function leer(string $lector, string $url, int $segundos = self::SEGUNDOS_TIENDA): ?array
    {
        return match ($lector) {
            'SERVIENTREGA' => self::servientrega($url, $segundos),
            default        => null,
        };
    }

    // Servientrega (servientrega.com.ec/Tracking/Index/?guia=N): HTML armado en el servidor.
    //   Origen / destino: .header-content p → "Origen: <b>CUENCA (Provincia: AZUAY)</b> / Destino : <b>…</b>"
    //   Estado actual:    .estimated-delivery span
    //   Movimientos:      .timeline-item .timeline-content → h6 = estado, p[1] = fecha 'YYYY-MM-DD HH:mm', p[2] = detalle
    // Una guía que no existe redirige (302) a otra página.
    private static function servientrega(string $url, int $segundos): ?array
    {
        try {
            $respuesta = Http::timeout($segundos)
                ->withOptions(['allow_redirects' => false])
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; TiendaRastreo/1.0)', 'Accept' => 'text/html'])
                ->get($url);
            if (!$respuesta->ok()) {
                return null;
            }

            $doc = new DOMDocument();
            libxml_use_internal_errors(true);
            $doc->loadHTML('<?xml encoding="UTF-8">' . $respuesta->body());
            libxml_clear_errors();
            $x = new DOMXPath($doc);
            $clase = fn (string $c) => "contains(concat(' ', normalize-space(@class), ' '), ' $c ')";
            $texto = fn ($nodo) => $nodo ? trim(preg_replace('/\s+/u', ' ', $nodo->textContent)) : null;

            $movimientos = [];
            foreach ($x->query("//div[{$clase('timeline-item')}]//div[{$clase('timeline-content')}]") as $item) {
                $p = $x->query('./p', $item);
                $estado = $texto($x->query('./h6', $item)->item(0));
                if ($estado === null || $estado === '') {
                    continue;
                }
                $movimientos[] = [
                    'estado'  => $estado,
                    'fecha'   => $texto($p->item(0)),
                    'detalle' => $texto($p->item(1)),
                ];
            }

            $estadoActual = $texto($x->query("//div[{$clase('estimated-delivery')}]//span")->item(0));
            $origenDestino = $x->query("//div[{$clase('header-content')}]//b");

            // Sin movimientos ni estado: la página cambió o no es la del rastreo
            if (!$movimientos && !$estadoActual) {
                return null;
            }

            return [
                'estado_actual' => $estadoActual ?: ($movimientos[0]['estado'] ?? null),
                'origen'        => $texto($origenDestino->item(0)),
                'destino'       => $texto($origenDestino->item(1)),
                'movimientos'   => $movimientos,
            ];
        } catch (Throwable $e) {
            Log::warning('Rastreo Servientrega: ' . $e->getMessage());

            return null;
        }
    }
}
