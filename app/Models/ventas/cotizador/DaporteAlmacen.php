<?php

namespace App\Models\ventas\cotizador;

use Illuminate\Database\Eloquent\Model;

// Ventas > Margen y aportes, pestaña Aportes (V01): un almacén de un detalle (regla) de aporte; sin filas, la regla aplica a
// toda la región. Viaja en el detalle como lista final de alm_id ('almacenes'), solo almacenes con puntos de venta activos
// en la región; daporte_id lo pone ventas.fn_daporte_guardar_lote. 7-dic-2026 (pedido del usuario).
class DaporteAlmacen extends Model
{
    protected $table = 'ventas.daporte_almacen';

    protected $fillable = [
        'alm_id',
    ];
}
