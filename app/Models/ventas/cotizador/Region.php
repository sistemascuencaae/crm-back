<?php

namespace App\Models\ventas\cotizador;

use Illuminate\Database\Eloquent\Model;

// Version 1.0
// Cotizador > Regiones (menú REGIONES): una región de Dynamo (public.region, también las inactivas) con su código y su nombre.
// De ella salen los márgenes y aportes de Cotizar (la región del punto de venta del usuario) y las promociones por región de
// Dynamo. Se crea y se cambia; no se borra: se desactiva. Las que Dynamo tiene en edición (locked) no se cambian. Guardar, validar
// y auditar lo hace ventas.fn_region_guardar: el modelo no carga filas, es la fuente de los campos que manda la pantalla.
// 30-nov-2026 (pedido del usuario: Regiones y sus puntos de venta).
class Region extends Model
{
    protected $table = 'public.region';

    protected $primaryKey = 'reg_id';

    public $timestamps = false;

    // Las columnas que cambia la pantalla (reg_reporta, reg_orden, reg_nivel y locked son de Dynamo).
    protected $fillable = [
        'reg_codigo',
        'reg_nombre',
        'reg_activo',
    ];

    // La clave de cada columna en el jsonb que recibe ventas.fn_region_guardar. reg_id no va aquí: al editar viene en la URL y al
    // agregar es null.
    public const CLAVES_FUNCION = [
        'reg_codigo' => 'codigo',
        'reg_nombre' => 'nombre',
        'reg_activo' => 'activo',
    ];
}
