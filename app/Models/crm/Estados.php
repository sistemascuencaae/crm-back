<?php

namespace App\Models\crm;

use App\Models\crm\TipoEstado;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Estados extends Model
{
    use HasFactory;

    protected $table = 'crm.estados_caso';

    // 12-dic: ids de los catálogos crm.tipo_estado y crm.resultado_estado
    public const TIPO_INICIAL = 1;
    public const TIPO_FINAL = 2;
    public const RESULTADO_APROBADO = 1;
    public const RESULTADO_RECHAZADO = 2;

    // QUITADO 12-dic: protected $fillable = ["nombre", "estado", "tab_id","tipo_estado_id"];
    protected $fillable = ["nombre", "estado", "tab_id", "tipo_estado_id", "resultado_estado_id"];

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
        return $this->belongsTo(Tablero::class, "tab_id", "id");
    }

    // 12-dic: marca de inicio y fin (Inicial o Final)
    public function tipoEstado()
    {
        return $this->belongsTo(TipoEstado::class, "tipo_estado_id", "id");
    }

    // 12-dic: resultado que marca el estado (Aprobado o Rechazado)
    public function resultadoEstado()
    {
        return $this->belongsTo(ResultadoEstado::class, "resultado_estado_id", "id");
    }

    // 12-dic: lo que antes era TERMINADO por nombre: Final sin resultado Rechazado
    public function scopeTerminado($query)
    {
        return $query->where('tipo_estado_id', self::TIPO_FINAL)
            ->where(function ($q) {
                $q->whereNull('resultado_estado_id')->orWhere('resultado_estado_id', '<>', self::RESULTADO_RECHAZADO);
            });
    }

    // 12-dic: lo contrario (antes «distinto de TERMINADO»): no es Final, o es Final con Rechazado
    public function scopeNoTerminado($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('tipo_estado_id')
                ->orWhere('tipo_estado_id', '<>', self::TIPO_FINAL)
                ->orWhere('resultado_estado_id', self::RESULTADO_RECHAZADO);
        });
    }
}
