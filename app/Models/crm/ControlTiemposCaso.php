<?php

namespace App\Models\crm;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ControlTiemposCaso extends Model
{
    use HasFactory;

    protected $table = 'crm.control_tiempos_caso';
    protected $fillable = [
        "caso_id",
        "est_caso_id",
        "estado_caso",
        "tiempo_cambio",
        "fase",
        "fase_id",
        "tipo",
        "user_id",
        "usuario",
        "tab_id",
        "tablero",
        "resultado_estado_id", // 12-dic: el resultado del estado en ese momento
    ];

    public function setCreatedAtAttribute($value)
    {
        date_default_timezone_set("America/Guayaquil");
        $this->attributes["created_at"] = Carbon::now();
    }
    public function setUpdatedAtAttribute($value)
    {
        date_default_timezone_set("America/Guayaquil");
        $this->attributes["updated_at"] = Carbon::now();
    }

    public function caso()
    {
        return $this->belongsTo(Caso::class, "caso_id");
    } 

    // 12-dic: resultado guardado en el historial (Aprobado o Rechazado)
    public function resultadoEstado()
    {
        return $this->belongsTo(ResultadoEstado::class, "resultado_estado_id", "id");
    }

}