<?php

namespace App\Models\crm;

// use App\Models\crm\TipoCaso;

use App\Models\crm\formularios2\Form;
use App\Models\Formulario\FormularioTipoCaso;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use App\Models\configuracion\TipoCasoTablero;

class TipoCaso extends Model
{

    use HasFactory;

    protected $table = 'crm.tipo_caso';

    // 27-oct: cotiza_contado, cotiza_credito y cotiza_tarjeta = las formas de cotizar del tipo de caso (checks de Tipos de caso)
    // 30-oct: requiere_calificacion = el switch "Pide calificación" (los casos nuevos lo copian y muestran su calificación en el kanban)
    // 19-nov: requiere_precalifica = el switch "Pide precalifica del cliente" (los casos nuevos lo copian y se precalifican)
    // 8-dic: crear_caso_al_actualizar_cliente = el switch "Crear el caso al actualizar el cliente" (Nuevo Caso)
    // 31-dic: consultar_cedula_primero = el switch "Consultar primero la cédula" (Nuevo Caso)
    protected $fillable = ["nombre", "estado", "form_id", "tab", "categoria_caso", "tiempo_vencimiento",
        "cotiza_contado", "cotiza_credito", "cotiza_tarjeta", "requiere_calificacion", "requiere_precalifica",
        "crear_caso_al_actualizar_cliente", "consultar_cedula_primero"];

    protected $casts = [
        "cotiza_contado" => "boolean",
        "cotiza_credito" => "boolean",
        "cotiza_tarjeta" => "boolean",
        "requiere_calificacion" => "boolean",
        "requiere_precalifica" => "boolean",
        "crear_caso_al_actualizar_cliente" => "boolean",
        "consultar_cedula_primero" => "boolean",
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

    // public function cTipoTarea()
    // {
    //     return $this->belongsTo(CTipoTarea::class, 'ctt_id');
    // }

    public function tipoCasoCTipoTarea()
    {
        return $this->belongsTo(TipoCasoCTipoTarea::class, 'id','tipo_caso_id');
    }

    public function formTipoCaso()
    {
        return $this->belongsTo(FormularioTipoCaso::class, 'id', 'tc_id');
    }

    public function form()
    {
        return $this->belongsTo(Form::class, 'form_id', 'id');
    }

    public function tipo_caso_tablero()
    {
        return $this->hasMany(TipoCasoTablero::class, 'tipo_caso_id');
    }

}
