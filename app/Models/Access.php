<?php

namespace App\Models;

use App\Models\Menu;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Access extends Model
{
    use HasFactory;
    protected $table = 'crm.access';

    protected $fillable = [
        'profile_id',
        'menu_id',
        'view',
        'create',
        'edit',
        'delete',
        'report',
        'cerrar_actividad',
        'cerrar_reagendar_actividad',
        'audit',
        'solicitud_credito',
        'ejecutar',
        'revertir',
        'rutaje',
        'canal_cliente',
        'ver_costos',
        'aprobado', // 24-dic: permiso Aprobar
        // 12-dic: acceso directo en el Inicio del perfil (solo cuenta con Ejecutar) o bloque INICIO-* marcado.
        'inicio',
    ];

    // protected $hidden = [
    //     'created_at',
    //     'updated_at',
    // ];

    // protected $casts = [
    //     'id' => 'integer',
    // ];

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

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }

}
