<?php

namespace App\Models\mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

// Correos del pedido al cliente de la tienda (App\Support\CorreosPedido): la compra, el envío, el reparto, la entrega y
// la cancelación. $object->tipo elige el asunto; una sola vista (mail.pedido) con el diseño de la tienda.
class SendMailPedido extends Mailable
{
    use Queueable, SerializesModels;

    // %s: el número del pedido
    private const ASUNTOS = [
        'COMPRA'     => 'Gracias por tu compra · Pedido %s',
        'ENVIADO'    => 'Tu paquete ha sido enviado · Pedido %s',
        'EN_REPARTO' => 'Tu paquete está en reparto · Pedido %s',
        'ENTREGADO'  => 'Tu paquete fue entregado · Pedido %s',
        'CANCELADO'  => 'Tu pedido %s fue cancelado',
    ];

    public $object;

    public function __construct($object)
    {
        $this->object = $object;
    }

    public function build()
    {
        return $this->subject(sprintf(self::ASUNTOS[$this->object->tipo], $this->object->pedido['numero']))
            ->view('mail.pedido');
    }
}
