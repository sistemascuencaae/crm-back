<?php

namespace App\Models\crm;

use Illuminate\Database\Eloquent\Model;

// 12-dic: catálogo de inicio y fin de los estados (1 Inicial, 2 Final). Se lista con crm.fn_tipo_estado_listar.
class TipoEstado extends Model
{
    protected $table = 'crm.tipo_estado';

    protected $fillable = ["nombre", "descripcion"];

    public function estados()
    {
        return $this->hasMany(Estados::class, "tipo_estado_id", "id");
    }
}
