<?php

namespace App\Models\mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

// Correo del pedido a los usuarios de un proveedor (dropshipping; App\Support\CorreosPedido): tiene un pedido nuevo. Una sola vista (mail.pedido_proveedor). No lleva la dirección del
// cliente: la ve en el CRM (Dropshipping > Pedidos), que pide usuario y contraseña.
class SendMailPedidoProveedor extends Mailable
{
    use Queueable, SerializesModels;

    // %s: el número del pedido
    private const ASUNTOS = [
        'PROVEEDOR_NUEVO'     => 'Tienes un pedido nuevo · %s',
    ];

    public $object;

    public function __construct($object)
    {
        $this->object = $object;
    }

    public function build()
    {
        return $this->subject(sprintf(self::ASUNTOS[$this->object->tipo], $this->object->pedido['numero']))
            ->view('mail.pedido_proveedor');
    }
}
