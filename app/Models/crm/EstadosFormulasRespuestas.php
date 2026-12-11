<?php

namespace App\Models\crm;

use Illuminate\Database\Eloquent\Model;

// 10-dic: lo que contestaron al responder un caso (observación y opción), amarrado a la fila 'cambioEstado' de crm.audits.
// Se guarda con crm.fn_estados_formulas_respuestas_crear; aquí solo se lee. Sin relación con la fórmula: el historial
// queda aunque la borren.
class EstadosFormulasRespuestas extends Model
{
    protected $table = 'crm.estados_formulas_respuestas';

    protected $fillable = [
        'caso_id',
        'estados_formulas_id',
        'audits_id',
        'respuesta',
        'observacion',
        'opcion',
        'created_by',
        'updated_by',
    ];

    public function caso()
    {
        return $this->belongsTo(Caso::class, 'caso_id');
    }

    public function audit()
    {
        return $this->belongsTo(Audits::class, 'audits_id');
    }
}
