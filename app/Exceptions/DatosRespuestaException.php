<?php

namespace App\Exceptions;

// 10-dic: lo que pide la fórmula al responder no está completo o no es válido; el mensaje (de la función SQL) es para el usuario.
class DatosRespuestaException extends \RuntimeException
{
}
