<?php

namespace App\Models\crm;

use Illuminate\Database\Eloquent\Model;

// 12-dic: catálogo del resultado de los estados (1 Aprobado, 2 Rechazado). Se lista con crm.fn_resultado_estado_listar.
class ResultadoEstado extends Model
{
    protected $table = 'crm.resultado_estado';

    protected $fillable = ["nombre", "descripcion"];

    public function estados()
    {
        return $this->hasMany(Estados::class, "resultado_estado_id", "id");
    }

    // El historial guarda el resultado del momento
    public function controlTiemposCaso()
    {
        return $this->hasMany(ControlTiemposCaso::class, "resultado_estado_id", "id");
    }
}
