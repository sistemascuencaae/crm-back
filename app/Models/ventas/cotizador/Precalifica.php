<?php

namespace App\Models\ventas\cotizador;

use Illuminate\Database\Eloquent\Model;

// Version 1.0
// Precalifica del caso (ventas.precalifica): una fila por línea de lo que devolvió ventas.fn_cliente_perfilamiento (de la otra
// persona, no se toca) para la cédula del caso. La guardan y la leen las funciones ventas.fn_precalifica_* (PLANES/COTIZADOR/
// produccion_precalifica.sql), que también llenan created_*/updated_*: el modelo no carga filas, es la fuente de los campos.
// es_vigente = la precalifica actual del caso; crm.caso.precalifica_id = la fila que eligió el TIPO CRÉDITO.
// 19-nov-2026.
// 30-dic: también la del formulario STS del corredor: sin caso (caso_id null), con el corredor y la consulta con que se calculó.
class Precalifica extends Model
{
    protected $table = 'ventas.precalifica';

    protected $fillable = [
        'caso_id',
        'identificacion',
        'cli_id',
        'linea',
        'perfil',
        'actividad',
        'comportamiento',
        'cuota',
        'plazo',
        'porcentaje_inicial',
        'tiene_inicial',
        'es_reiterativo',
        'score',
        'riesgo',
        // 24-nov: SI APLICA / NO APLICA de la línea (aplica_credito de la función)
        'aplica_credito',
        // 18-dic: APROBADO, RECHAZADO o SIN EVALUACION (GaranCheck no respondió); sus motivos, en PrecalificaMotivoRechazo
        'resultado',
        // 18-dic: el Identificador del cliente al precalificar: profesión, discapacidad y TC válida (validacionTC de GaranCheck)
        'profesion',
        'discapacidad',
        'tc_valida',
        // 30-dic: solo las del formulario STS: quién consultó y con qué consulta (null = el calificador no respondió)
        'corredor',
        'cliente_consulta_id',
        'es_vigente',
    ];
}
