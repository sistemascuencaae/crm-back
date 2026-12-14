<?php

namespace App\Models\mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

// Correos del pedido al cliente de la tienda (App\Support\CorreosPedido): la compra y la cancelación (del pedido) y el
// envío, el reparto y la entrega (de cada paquete: $object->envio). $object->tipo elige el asunto; una sola vista
// (mail.pedido) con el diseño de la tienda.
class SendMailPedido extends Mailable
{
    use Queueable, SerializesModels;

    // %s: el número del pedido
    private const ASUNTOS = [
        'COMPRA'     => 'Gracias por tu compra · Pedido %s',
        'ENVIADO'    => 'Tu paquete ha sido enviado · Pedido %s',
        'EN_REPARTO' => 'Tu paquete está en reparto · Pedido %s',
        'ENTREGADO'  => 'Tu paquete fue entregado · Pedido %s',
    ];

    public $object;

    public function __construct($object)
    {
        $this->object = $object;
    }

    public function build()
    {
        $asunto = sprintf(self::ASUNTOS[$this->object->tipo], $this->object->pedido['numero']);
        // Pedido en varios paquetes: cuál
        $envio = $this->object->envio ?? null;
        if ($envio !== null && (int) ($envio['de'] ?? 1) > 1) {
            $asunto .= ' (paquete ' . $envio['numero'] . ' de ' . $envio['de'] . ')';
        }

        return $this->subject($asunto)->view('mail.pedido');
    }
}
