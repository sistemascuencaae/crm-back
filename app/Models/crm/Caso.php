<?php

namespace App\Models\crm;

use App\Models\configuracion\Agencia;
use App\Models\crm\CTipoTarea;
use App\Models\crm\Fase;
use App\Models\crm\formularios2\CForm;
use App\Models\User;
use App\Models\crm\Entidad;
use App\Models\crm\AVResumenCaso;
use App\Models\Formulario\FormValor;
use App\Models\ventas\cotizador\Precalifica;
use App\Models\views\ProductoClienteView;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Auditable as AuditableTrait;

class Caso extends Model
{

    use HasFactory;

    protected $table = 'crm.caso';

    protected $fillable = [
        "fas_id",
        "nombre",
        "descripcion",
        "estado",
        "orden",
        "created_at",
        "updated_at",
        "deleted_at",
        "ent_id",
        "user_id",
        "fecha_vencimiento",
        "prioridad",
        "bloqueado",
        "bloqueado_user",
        "ctt_id",
        "fase_anterior_id",
        "tc_id",
        "user_anterior_id",
        "user_creador_id",
        "estado_2",
        "fase_creacion_id",
        "tablero_creacion_id",
        "dep_creacion_id",
        "fase_anterior_id_reasigna",
        "acc_publico",
        "cliente_id",
        "cpp_id",
        "form_id",
        "form_id2",
        "datos_formulario",
        "fecha_inicio",
        // "categoria",
        "comprobante",

        "tipo_identificacion",
        "identificacion",
        "cliente",
        "estado_civil",
        "email",
        "sexo",
        "pais",
        "provincia",
        "canton",
        "parroquia",
        "direccion",
        "telefono_domicilio",
        "celulares",
        "acc_publico",

        "edit_fecha_inicio",

        "codigo_agencia",
        "id_zona_agencia",
    ];

    // fecha_ingreso_fase (orden de llegada a la fase) NO va en $fillable: solo la escriben crear y mover
    // el caso, nunca el front. Como fecha sale en JSON igual que created_at (ISO, UTC).
    protected $casts = [
        'fecha_ingreso_fase' => 'datetime',
        // 30-oct: copia del switch del tipo de caso; la escribe crm.fn_caso_calificacion_iniciar (no va en $fillable).
        'requiere_calificacion' => 'boolean',
        // 19-nov: copia del switch del tipo de caso; la escribe ventas.fn_precalifica_calcular (no va en $fillable).
        'requiere_precalifica' => 'boolean',
        // 20-nov: la novedad de su última proforma; la escribe ventas.fn_cproforma_registrar (no va en $fillable).
        'tiene_novedad' => 'boolean',
    ];

    // 23-nov: el texto de las novedades no viaja con el caso (tablero, getCaso, websocket): pesa. Solo lo entrega
    // CproformaController@novedadesProformaCaso, cuando el usuario pulsa «NOVEDADES PROFORMA».
    protected $hidden = [
        'texto_novedad',
    ];

    // 26-nov: perfil (NN, R1...) y comportamiento (ORO...) del cliente, para la tarjeta del Kanban y la lista.
    // No son columnas: los pone ponerPerfilComportamiento(); en los demás JSON del caso salen en null.
    protected $appends = [
        'perfil_cliente',
        'comportamiento_cliente',
        // 18-dic: APROBADO / RECHAZADO de cada línea de la precalifica (ELECTRO, MOTO), para la tarjeta del Kanban
        'resultados_precalifica',
        // 18-dic: la última respuesta que recibió el caso, para la tarjeta y la ventana del caso
        'ultima_respuesta',
    ];

    private ?array $perfilComportamiento = null;

    public function getPerfilClienteAttribute(): ?string
    {
        return $this->perfilComportamiento['perfil_cliente'] ?? null;
    }

    public function getComportamientoClienteAttribute(): ?string
    {
        return $this->perfilComportamiento['comportamiento_cliente'] ?? null;
    }

    public function getResultadosPrecalificaAttribute(): ?array
    {
        return $this->perfilComportamiento['resultados_precalifica'] ?? null;
    }

    public function getUltimaRespuestaAttribute(): ?object
    {
        return $this->perfilComportamiento['ultima_respuesta'] ?? null;
    }

    // Una sola consulta para todos los casos (los mismos lectores de requerimientos que usa el cotizador)
    public static function ponerPerfilComportamiento($casos): void
    {
        $casos = collect($casos instanceof self ? [$casos] : $casos)->filter();
        if ($casos->isEmpty()) {
            return;
        }

        $filas = collect(DB::select(
            'SELECT * FROM crm.fn_caso_perfil_comportamiento_listar(?::integer[])',
            ['{' . $casos->pluck('id')->map(fn ($id) => (int) $id)->implode(',') . '}']
        ))->keyBy('caso_id');

        // 18-dic: la precalifica vigente de cada caso; los casos sin resultado guardado no traen nada
        $resultados = Precalifica::whereIn('caso_id', $casos->pluck('id'))
            ->where('es_vigente', true)
            ->whereNotNull('resultado')
            ->orderBy('id')
            ->get(['caso_id', 'linea', 'resultado'])
            ->groupBy('caso_id');
        $respuestas = EstadosFormulasRespuestas::ultimasVigentes($casos->pluck('id')->all());

        foreach ($casos as $caso) {
            $fila = $filas->get($caso->id);
            $lineas = $resultados->get($caso->id);
            $caso->perfilComportamiento = [
                'perfil_cliente' => $fila->perfil_cliente ?? null,
                'comportamiento_cliente' => $fila->comportamiento_cliente ?? null,
                'resultados_precalifica' => $lineas ? $lineas->map->only(['linea', 'resultado'])->values()->all() : null,
                'ultima_respuesta' => $respuestas->get($caso->id),
            ];
        }
    }

    public function userCreador()
    {
        return $this->belongsTo(User::class, "user_creador_id", "id");
    }

    public function user()
    {
        return $this->belongsTo(User::class, "user_id", "id");
    }

    public function tipocaso()
    {
        return $this->belongsTo(TipoCaso::class, "tc_id", "id");
    }
    // public function entidad()
    // {
    //     return $this->belongsTo(Entidad::class, "ent_id");
    // }
    public function clienteCrm()
    {
        return $this->belongsTo(ClienteCrm::class, "cliente_id");
    }
    public function resumen()
    {
        return $this->belongsTo(AVResumenCaso::class, "id");
    }
    public function tareas()
    {
        return $this->hasMany(Tareas::class, "caso_id");
    }
    public function miembros()
    {
        return $this->hasMany(Miembros::class, "caso_id");
    }
    public function Actividad()
    {
        return $this->hasMany(Actividad::class, "caso_id");
    }
    public function Etiqueta()
    {
        return $this->hasMany(Etiqueta::class, "caso_id");
    }

    public function Galeria()
    {
        return $this->hasMany(Galeria::class, "caso_id");
    }

    public function Archivo()
    {
        return $this->hasMany(Archivo::class, "caso_id");
    }
    // public function requerimientosCaso()
    // {
    //     // return $this->hasMany(Requerimientos::class, "caso_id");
    // }
    // public function setfechaVencimientoAttribute($value)
    // {
    //     date_default_timezone_set("America/Guayaquil");
    //     $this->attributes["fecha_vencimiento"] = Carbon::now();
    // }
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

    public function dTipoActividades()
    {
        return $this->hasMany(DTipoActividad::class, "caso_id");
    }

    public function cTipoTarea()
    {
        return $this->belongsTo(CTipoTarea::class, "ctt_id", 'id');
    }

    public function user_anterior()
    {
        return $this->belongsTo(User::class, "user_anterior_id", "id");
    }
    public function req_caso()
    {
        return $this->hasMany(RequerimientoCaso::class, "caso_id", "id");
    }

    public function tablero()
    {
        return $this->belongsTo(Tablero::class, "tablero_creacion_id", "id");
    }

    public function fase()
    {
        return $this->belongsTo(Fase::class, "fas_id", "id");
    }
    public function estadodos()
    {
        return $this->belongsTo(Estados::class, "estado_2", "id");
    }
    public function productos_cliente()
    {
        return $this->hasMany(ProductoClienteView::class, "ent_id", "ent_id");
    }

    public function formValores()
    {
        return $this->hasMany(FormValor::class, 'caso_id', 'id');
    }

    public function tiempo_caso()
    {
        return $this->hasMany(ControlTiemposCaso::class, 'caso_id', 'id');
    }

    public function tareas2()
    {
        return $this->hasMany(Tareas2::class, "caso_id");
    }

    // sacar las respuestas del formulario
    public function cform() {
        return $this->belongsTo(CForm::class, 'form_id2');
    }

    public function agencia()
    {
        return $this->belongsTo(Agencia::class, "codigo_agencia", "codigo");
    }

}
