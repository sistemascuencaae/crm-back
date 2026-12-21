<?php

namespace App\Models\crm;

use Illuminate\Database\Eloquent\Model;

// 10-dic: lo que pide una fórmula al responder (observación y/o una opción de su lista). Se guarda con
// crm.fn_estados_formulas_datos_respuesta_guardar; aquí solo se lee.
class EstadosFormulasDatosRespuesta extends Model
{
    protected $table = 'crm.estados_formulas_datos_respuesta';

    protected $fillable = [
        'estado',
        'estados_formulas_id',
        'pide_observacion',
        'observacion_requerida',
        'pide_lista',
        'lista_requerida',
        'valor_lista',
        'created_by',
        'updated_by',
    ];

    protected $appends = ['opciones'];

    // 'A;B;C' -> ['A', 'B', 'C'], sin vacíos.
    public function getOpcionesAttribute()
    {
        return array_values(array_filter(array_map('trim', explode(';', (string) ($this->attributes['valor_lista'] ?? ''))), 'strlen'));
    }

    public function formula()
    {
        return $this->belongsTo(EstadosFormulas::class, 'estados_formulas_id');
    }
}
