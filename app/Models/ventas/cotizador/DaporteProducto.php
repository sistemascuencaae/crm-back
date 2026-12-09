<?php

namespace App\Models\ventas\cotizador;

use Illuminate\Database\Eloquent\Model;

// Ventas > Margen y aportes, pestaña Aportes (V01): un producto de un detalle (regla) de aporte; sin filas, la regla aplica a
// todos los productos del aporte. Viaja en el detalle como lista final de pro_id ('productos'); daporte_id lo pone
// ventas.fn_daporte_guardar_lote. 7-dic-2026 (pedido del usuario).
class DaporteProducto extends Model
{
    protected $table = 'ventas.daporte_producto';

    protected $fillable = [
        'pro_id',
    ];
}
