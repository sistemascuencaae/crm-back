<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// 13-dic: Perfiles › Inicio: los perfiles que cada perfil tiene a cargo. Se guarda con crm.fn_profiles_a_cargo_reemplazar.
class ProfileACargo extends Model
{
    protected $table = 'crm.profiles_a_cargo';

    protected $fillable = ['profile_id', 'profile_a_cargo_id', 'created_by', 'updated_by'];

    public function perfil()
    {
        return $this->belongsTo(Profile::class, 'profile_id', 'id');
    }

    public function perfilACargo()
    {
        return $this->belongsTo(Profile::class, 'profile_a_cargo_id', 'id');
    }
}
