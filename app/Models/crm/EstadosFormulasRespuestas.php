<?php

namespace App\Models\crm;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// 10-dic: lo que contestaron al responder un caso (observación y opción), amarrado a la fila 'cambioEstado' de crm.audits.
// Se guarda con crm.fn_estados_formulas_respuestas_crear; aquí solo se lee. Sin relación con la fórmula: el historial
// queda aunque la borren.
class EstadosFormulasRespuestas extends Model
{
    protected $table = 'crm.estados_formulas_respuestas';

    protected $fillable = [
        'caso_id',
        'estados_formulas_id',
        'audits_id',
        'respuesta',
        'observacion',
        'opcion',
        'created_by',
        'updated_by',
    ];

    public function caso()
    {
        return $this->belongsTo(Caso::class, 'caso_id');
    }

    public function audit()
    {
        return $this->belongsTo(Audits::class, 'audits_id');
    }

    // 18-dic: la última respuesta de cada caso (de qué tablero fue, motivo y cuándo), por id de caso. Solo mientras el
    // caso siga en el estado en que lo dejó; una respuesta nueva reemplaza a la anterior.
    public static function ultimasVigentes(array $casoIds): Collection
    {
        return collect(DB::select(
            "SELECT u.caso_id, t.nombre AS tablero, u.respuesta, u.opcion AS motivo, u.observacion,
                    to_char(u.created_at, 'YYYY-MM-DD\"T\"HH24:MI:SS') AS fecha
               FROM (SELECT DISTINCT ON (r.caso_id) r.*
                       FROM crm.estados_formulas_respuestas r
                      WHERE r.caso_id = ANY (?::integer[])
                      ORDER BY r.caso_id, r.id DESC) u
               JOIN crm.caso c ON c.id = u.caso_id
               JOIN crm.estados_formulas f ON f.id = u.estados_formulas_id AND f.est_id_proximo = c.estado_2
               JOIN crm.tablero t ON t.id = f.tab_id",
            ['{' . implode(',', array_map('intval', $casoIds)) . '}']
        ))->keyBy('caso_id');
    }
}
