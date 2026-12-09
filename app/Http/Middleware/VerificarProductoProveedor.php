<?php

namespace App\Http\Middleware;

use App\Http\Resources\RespuestaApi;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Dropshipping: el usuario de un proveedor solo puede tocar el contenido (imágenes, ficha, vista 360°, descripción) de
 * los productos de SU proveedor. Un usuario interno sigue como siempre. La base decide
 * (inventarios.fn_dropshipping_producto_acceso; database/sql/dropshipping/dropshipping_instalacion.sql).
 *
 * Uso en la ruta: ->middleware('proveedor.producto:id')   el producto es el {id} de la ruta
 *                 ->middleware('proveedor.producto:pro_id') el producto viene en pro_id (query o cuerpo)
 *                 ->middleware('proveedor.producto:pim')    el {id} de la ruta es una imagen (pim_id): se busca su producto
 */
class VerificarProductoProveedor
{
    public function handle(Request $request, Closure $next, string $origen = 'pro_id')
    {
        $userId = auth('api')->id();
        if ($userId === null) {
            return $next($request);
        }

        $proId = match ($origen) {
            'id' => (int) $request->route('id'),
            'pim' => (int) (DB::table('inventarios.producto_imagenes')->where('pim_id', (int) $request->route('id'))->value('pro_id') ?? 0),
            default => (int) $request->input('pro_id', 0),
        };

        $puede = (bool) DB::selectOne('SELECT inventarios.fn_dropshipping_producto_acceso(?, ?) AS ok', [$userId, $proId])->ok;
        if (!$puede) {
            return response()->json(RespuestaApi::returnResultado('error', 'Solo puede modificar los productos de su proveedor.', null));
        }

        return $next($request);
    }
}
