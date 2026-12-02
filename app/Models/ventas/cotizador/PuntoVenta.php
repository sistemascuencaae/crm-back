<?php

namespace App\Models\ventas\cotizador;

use Illuminate\Database\Eloquent\Model;

// Version 1.0
// Cotizador > Regiones (menú REGIONES): un punto de venta de Dynamo (public.puntoventa). Desde el CRM solo se cambia su región
// (reg_id; vacío = sin región): no se crean ni se borran puntos de venta. Validar, guardar y auditar cada cambio lo hace
// ventas.fn_region_puntos_venta_guardar: el modelo no carga filas, es la fuente de los campos que manda la pantalla.
// 30-nov-2026 (pedido del usuario: Regiones y sus puntos de venta).
class PuntoVenta extends Model
{
    protected $table = 'public.puntoventa';

    protected $primaryKey = 'pve_id';

    public $timestamps = false;

    // La única columna que cambia la pantalla.
    protected $fillable = [
        'reg_id',
    ];

    // La clave de cada columna en cada cambio que recibe ventas.fn_region_puntos_venta_guardar (pve_id dice cuál es).
    public const CLAVES_FUNCION = [
        'reg_id' => 'reg_id',
    ];
}
