<?php

namespace App\Models\ventas\cotizador;

use Illuminate\Database\Eloquent\Model;

// Version 1.0
// Motivos por los que una línea de la precalifica salió RECHAZADO (ventas.precalifica_motivo_rechazo), para reportería. Los guarda
// ventas.fn_precalifica_calcular al crear el caso y en el Reintentar; la pantalla solo muestra los de GaranCheck.
// origen = BURO o FUENTES (reglas duras de GaranCheck) o LINEA. 18-dic-2026.
class PrecalificaMotivoRechazo extends Model
{
    protected $table = 'ventas.precalifica_motivo_rechazo';

    protected $fillable = [
        'precalifica_id',
        'origen',
        'motivo',
        'valor',
        'referencia',
    ];
}
