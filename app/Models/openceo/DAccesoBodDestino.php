<?php

namespace App\Models\openceo;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// Bodegas destino a las que tiene acceso cada usuario de Dynamo
class DAccesoBodDestino extends Model
{
    protected $table = 'public.daccesobod_destino';
    use HasFactory;
    protected $primaryKey = 'dacdes_id';
    public $timestamps = false;

    protected $fillable = [
        "usu_id",
        "bod_id_destino",
        "locked",
    ];

    protected $casts = [
        "locked" => "boolean",
    ];
}
