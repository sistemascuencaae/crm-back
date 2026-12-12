<?php

namespace App\Models\crm;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class RequerimientoCaso extends Model
{
    use HasFactory;

    use SoftDeletes;
    protected $table = 'crm.requerimientos_caso';

    // 10-dic: la copia de las excepciones que recibió al nacer (fuera del $fillable: desde el caso no se cambia).
    protected $casts = ['excepciones' => 'array'];

    // 10-dic: cómo queda cada requerimiento con excepciones, calculado una vez por caso (se borra al leer o guardar sus filas).
    private static $excepcionesPorCaso = [];

    // 11-dic: va en el JSON para que el caso sepa si el «No editable» lo puso una excepción.
    protected $appends = ['editable_por_excepcion'];

    // 06-nov: los tipos de campo que llena el sistema (crm.fn_requerimientos_caso_automaticos_calcular). Su configuración va en
    // valor_lista y su valor no se edita desde el caso.
    // QUITADO 17-nov-2026 (perfil y actividad cliente): public const TIPOS_AUTOMATICOS = ['comportamiento cliente', 'tipo cliente', 'formal informal'];
    // QUITADO 27-nov (ya no hay requerimientos automáticos): public const TIPOS_AUTOMATICOS = ['comportamiento cliente', 'perfil cliente', 'actividad cliente'];

    protected $fillable = [
        "descripcion",
        "caso_id",
        "marcado",
        "estado",
        "tipo_req_id",
        "user_requiere_id",
        "titulo",
        "tipo_campo",
        "requerido",
        "valor_date",
        "valor_int",
        "valor_boolean",
        "valor_varchar",
        "valor_decimal",
        "html_render",
        "valor",
        "form_control_name",
        "valor_multiple",
        "orden",
        "valor_lista",
        'esimagen',
        'galerias_id',
        'archivos_id',
        'desc_requerida',
        'tab_id',
        'acc_publico',
        'cfa_id',
        'cfa_id_2',
        'cfa_id_3',
        'cfa_id_4',
        'cfa_id_5',
        'cfa_id_6',
        'cfa_id_7',
        'cfa_id_8',
        'cfa_id_9',
        'cfa_id_10',
        'pro_id',
        'pro_id_2',
        'pro_id_3',
        'pro_id_4',
        'pro_id_5',
        'pro_id_6',
        'pro_id_7',
        'pro_id_8',
        'pro_id_9',
        'pro_id_10',
        "minimo",
        "maximo",
        "valor_2",
        "valor_varchar_2",
        "editable",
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
    public function setDeletedAtAttribute($value)
    {
        date_default_timezone_set("America/Guayaquil");
        $this->attributes["deleted_at"] = Carbon::now();
    }

    // 28-oct: integer[] de PostgreSQL ('{536,540}') -> [536, 540]; null se queda null (como hoy: solo su fase).
    public function getFasesHabilitadasAttribute($value)
    {
        return Requerimientos::fasesDesdePostgres($value);
    }

    protected static function booted()
    {
        $limpiar = function (RequerimientoCaso $requerimiento) {
            unset(self::$excepcionesPorCaso[(int) $requerimiento->caso_id]);
        };
        static::retrieved($limpiar);
        static::saved($limpiar);
        static::deleted($limpiar);
    }

    // 10-dic: lo que dice crm.fn_requerimientos_caso_excepciones_calcular de esta fila; null si no recibió excepciones.
    private function excepcionCalculada()
    {
        if (empty($this->attributes['excepciones']) || empty($this->attributes['id']) || empty($this->attributes['caso_id'])) {
            return null;
        }
        $casoId = (int) $this->attributes['caso_id'];
        if (!array_key_exists($casoId, self::$excepcionesPorCaso)) {
            self::$excepcionesPorCaso[$casoId] = collect(DB::select(
                'SELECT * FROM crm.fn_requerimientos_caso_excepciones_calcular(?)',
                [$casoId]
            ))->keyBy('id')->all();
        }
        return self::$excepcionesPorCaso[$casoId][(int) $this->attributes['id']] ?? null;
    }

    public function getVisibleAttribute($value)
    {
        $calculada = $this->excepcionCalculada();
        return $calculada ? (bool) $calculada->visible : $value !== false;
    }

    // Un oculto nunca se pide; sin excepciones ni oculto, el valor de siempre.
    public function getRequeridoAttribute($value)
    {
        $calculada = $this->excepcionCalculada();
        if ($calculada) {
            return (bool) $calculada->requerido;
        }
        return ($this->attributes['visible'] ?? null) === false ? false : $value;
    }

    // true = «No editable», como en los predefinidos.
    public function getEditableAttribute($value)
    {
        $calculada = $this->excepcionCalculada();
        return $calculada ? (bool) $calculada->editable : $value;
    }

    // 11-dic: true si una excepción le cambió el «No editable». Ese bloquea en todas sus fases habilitadas; el de su
    // configuración solo en la fase donde nace (lo decide list-req-caso).
    public function getEditablePorExcepcionAttribute()
    {
        $calculada = $this->excepcionCalculada();
        return $calculada !== null && (bool) $calculada->editable !== (bool) ($this->attributes['editable'] ?? false);
    }
}
