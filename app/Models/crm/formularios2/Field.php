<?php

namespace App\Models\crm\formularios2;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Field extends Model
{
    use HasFactory;

    protected $table = 'crm.field';
    protected $fillable = [
        "form_id",
        "label",
        "type",
        "required",
        "description",
        "order",
        "isactive",
        "opcion",
        "form_control_name",
        "url",
        "seccion_id",
        "group",
        "margin_top",
        "margin_bottom",
        "visible",
        "editable",
        "width", // 9-dic: ancho de la columna (3, 4, 6 o 12; vacío = 12)
    ];

    // 9-dic: vacío o cualquier otra cosa = null (todo el ancho); el CHECK de la BD solo acepta 3, 4, 6 y 12.
    public function setWidthAttribute($value)
    {
        $this->attributes["width"] = in_array((int) $value, [3, 4, 6, 12], true) ? (int) $value : null;
    }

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

    public function dform()
    {
        // return $this->belongsTo(DForm::class, "id", "field_id");
        return $this->hasMany(DForm::class, "field_id", "id");
    }

}
