<?php

namespace App\Models\crm;

use Illuminate\Database\Eloquent\Model;

// 10-dic: según el valor de un requerimiento (el que decide), otro (el afectado) cambia Visible, Requerido y No editable
// (editable = true es «No editable», como en los predefinidos). Se guarda con crm.fn_requerimientos_predefinidos_excepciones_guardar.
class RequerimientosPredefinidosExcepciones extends Model
{
    protected $table = 'crm.requerimientos_predefinidos_excepciones';

    protected $fillable = [
        'estado',
        'requerimientos_predefinidos_id',
        'condicion',
        'valor',
        'requerimientos_predefinidos_afectado_id',
        'visible',
        'requerido',
        'editable',
        'created_by',
        'updated_by',
    ];

    public function decide()
    {
        return $this->belongsTo(Requerimientos::class, 'requerimientos_predefinidos_id');
    }

    public function afectado()
    {
        return $this->belongsTo(Requerimientos::class, 'requerimientos_predefinidos_afectado_id');
    }
}
