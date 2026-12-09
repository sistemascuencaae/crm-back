<?php

namespace App\Models\crm\formularios2;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Form extends Model
{
    use HasFactory;

    protected $table = 'crm.form';
    protected $fillable = [
        "name",
        "description",
        "header",
        "footer",
        "color",
        "image",
        "image_company",
        "isactive",
        "externo", // 9-dic: se puede abrir por link sin sesión
    ];

    protected $casts = [
        "externo" => "boolean",
    ];

    // 9-dic: la columna es NOT NULL; lo que no venga marcado queda en false.
    public function setExternoAttribute($value)
    {
        $this->attributes["externo"] = (bool) $value;
    }

    // 9-dic: hay un usuario del CRM en el token (un token de cliente de la tienda no cuenta).
    public static function hayUsuarioCrm(): bool
    {
        try {
            return auth('api')->user() !== null && auth('api')->payload()->get('tipo') !== 'cliente';
        } catch (\Throwable $e) {
            return false;
        }
    }

    // 9-dic: sin usuario del CRM solo se aceptan formularios externos y activos (regla en crm.fn_form_validar_externo).
    // Devuelve el mensaje para el usuario o null si puede seguir.
    public static function mensajeSinSesion($formId): ?string
    {
        if (self::hayUsuarioCrm()) {
            return null;
        }

        try {
            DB::select('SELECT crm.fn_form_validar_externo(?)', [$formId]);
            return null;
        } catch (\Throwable $e) {
            return 'Este formulario no está disponible.';
        }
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
    
    public function seccion()
    {
        return $this->hasMany(Seccion::class, "form_id", "id");
    }

    public function formUser()
    {
        return $this->hasMany(FormUser::class, "form_id", "id");
    }

    public function field(){
        return $this->hasMany(Field::class, 'form_id');
    }
}
