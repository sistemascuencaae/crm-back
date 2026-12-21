<?php

namespace App\Models\configuracion;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\crm\Tablero;
use App\Models\crm\TipoCaso;
use App\Models\crm\EstadosFormulas;
use App\Models\crm\RespuestasCaso;

class TipoCasoTablero extends Model
{
    use HasFactory;

    protected $table = 'crm.tipo_caso_tablero';
    protected $fillable = ["tipo_caso_id", "tab_id"];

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

    public function tablero()
    {
        return $this->belongsTo(Tablero::class, 'tab_id', 'id');
    }

    public function tipo_caso()
    {
        return $this->belongsTo(TipoCaso::class, 'tipo_caso_id', 'id');
    }

    public function estado_formula()
    {
        return $this->hasMany(EstadosFormulas::class, 'tipo_caso_id', 'tipo_caso_id');
    }

    // 18-dic: las respuestas de un tipo de caso en un tablero, con su destino y lo que pide cada una al responder.
    // Con la fase y el estado del caso trae solo las suyas (el botón Acciones); sin ellos, todas.
    public static function conRespuestas($tabId, $tipoCasoId, $faseId = null, $estadoId = null)
    {
        return self::where('tipo_caso_id', $tipoCasoId)->where('tab_id', $tabId)
            ->with([
                'estado_formula' => function ($query) use ($faseId, $estadoId) {
                    if ($faseId && $estadoId) {
                        $query->where('est_id_actual', $estadoId)
                            ->whereIn('resp_id', RespuestasCaso::where('fase_id', $faseId)->pluck('id'));
                    }
                },
                'estado_formula.estado_actual',
                'estado_formula.fase_actual',
                'estado_formula.respuesta_caso',
                'estado_formula.estado_proximo',
                'estado_formula.tablero_proximo',
                'estado_formula.fase_proxima',
                'estado_formula.tipoCaso',
                // 10-dic: lo que pide cada fórmula al responder (el modal del caso lo pregunta).
                'estado_formula.datos_respuesta',
            ])
            ->get();
    }

}
