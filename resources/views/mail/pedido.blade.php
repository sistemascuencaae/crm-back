{{-- Correo del pedido al cliente de la tienda (App\Models\mail\SendMailPedido). Un solo diseño para los 5 tipos:
     COMPRA (del pedido completo); ENVIADO, EN_REPARTO y ENTREGADO (de un paquete: $object->envio, con su
     guía y sus productos; un pedido puede llegar en varios paquetes). Tablas y estilos en línea (Gmail y Outlook). --}}
@php
    $p = $object->pedido;
    $e = $p['entrega'];
    $g = $object->envio ?? null;                              // el paquete (solo enviado / en reparto / entregado)
    $variosPaquetes = (int) ($p['envios_total'] ?? 1) > 1;
    $paquete = $g && (int) ($g['de'] ?? 1) > 1 ? 'Paquete ' . $g['numero'] . ' de ' . $g['de'] : null;
    $dinero = fn ($v) => '$' . number_format((float) $v, 2, ',', '.');
    $textos = [
        'COMPRA'     => ['titulo' => '¡Gracias por tu compra!', 'texto' => $variosPaquetes
                            ? 'Recibimos tu pedido y tu pago. Tu pedido llegará en ' . $p['envios_total'] . ' paquetes: te avisaremos por correo cuando salga cada uno.'
                            : 'Recibimos tu pedido y tu pago. Te avisaremos por correo cuando tu paquete sea enviado.'],
        'ENVIADO'    => ['titulo' => 'Tu paquete ha sido enviado', 'texto' => 'Tu pedido ya va en camino. Puedes seguir cada movimiento con el número de guía.'],
        'EN_REPARTO' => ['titulo' => 'Tu paquete está en reparto', 'texto' => 'Tu paquete salió a entrega y llegará pronto. Ten a mano tu cédula para recibirlo.'],
        'ENTREGADO'  => ['titulo' => 'Tu paquete fue entregado', 'texto' => '¡Esperamos que disfrutes tu compra! Gracias por confiar en nosotros.'],
    ][$object->tipo];
    $conGuia = $g !== null && !empty($g['guia']);
    // En los correos de un paquete, solo sus productos (sin los totales del pedido)
    $items = $g !== null ? ($g['items'] ?? []) : $p['items'];
    $lugar = implode(', ', array_filter([$e['ciudad'] ?? null, $e['provincia'] ?? null]));
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta content="text/html; charset=utf-8" http-equiv="Content-Type" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>{{ $textos['titulo'] }}</title>
</head>

<body style="margin:0; padding:0; background-color:#F4F4F4; font-family:Arial, Helvetica, sans-serif; color:#1D1D1F;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#F4F4F4;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; background-color:#FFFFFF; border-radius:12px; overflow:hidden;">

                    {{-- Marca --}}
                    <tr>
                        <td style="background-color:#DF1122; padding:18px 24px; color:#FFFFFF; font-size:20px; font-weight:bold;">
                            Almacenes España
                        </td>
                    </tr>

                    {{-- Título y mensaje --}}
                    <tr>
                        <td style="padding:28px 24px 8px;">
                            <p style="margin:0 0 6px; font-size:14px; color:#6B7280;">Hola {{ $object->nombre }},</p>
                            <h1 style="margin:0 0 10px; font-size:24px; line-height:1.25; color:#1D1D1F;">{{ $textos['titulo'] }}</h1>
                            <p style="margin:0; font-size:15px; line-height:1.5;">{{ $textos['texto'] }}</p>
                        </td>
                    </tr>

                    {{-- Número de pedido --}}
                    <tr>
                        <td style="padding:16px 24px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#F4F4F4; border-radius:8px;">
                                <tr>
                                    <td style="padding:12px 16px; font-size:14px;">
                                        Pedido <strong>{{ $p['numero'] }}</strong>
                                        @if ($paquete)
                                            <span style="color:#6B7280;"> · {{ $paquete }}</span>
                                        @endif
                                        @if (!empty($p['pagado_en']))
                                            <span style="color:#6B7280;"> · {{ \Illuminate\Support\Carbon::parse($p['pagado_en'])->timezone('America/Guayaquil')->format('d/m/Y') }}</span>
                                        @endif
                                    </td>
                                    <td align="right" style="padding:12px 16px; font-size:16px; font-weight:bold;">{{ $dinero($p['total']) }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Envío: transportista, guía y rastreo --}}
                    @if ($conGuia)
                        <tr>
                            <td style="padding:16px 24px 0;">
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #E5E7EB; border-radius:8px;">
                                    <tr>
                                        <td style="padding:14px 16px; font-size:14px; line-height:1.5;">
                                            Enviado con <strong>{{ $g['transportista'] }}</strong><br>
                                            Número de guía: <strong>{{ $g['guia'] }}</strong>
                                        </td>
                                        @if (!empty($g['rastreo_url']) && $object->tipo !== 'ENTREGADO')
                                            <td align="right" style="padding:14px 16px;">
                                                <a href="{{ $g['rastreo_url'] }}" target="_blank"
                                                    style="display:inline-block; padding:10px 18px; border:1px solid #DF1122; border-radius:999px; color:#DF1122; font-size:13px; font-weight:bold; text-decoration:none;">Rastrear paquete</a>
                                            </td>
                                        @endif
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    @endif

                    {{-- Botón principal --}}
                    <tr>
                        <td align="center" style="padding:24px 24px 8px;">
                            <a href="{{ $object->enlace }}" target="_blank"
                                style="display:inline-block; padding:14px 28px; background-color:#DF1122; border-radius:999px; color:#FFFFFF; font-size:15px; font-weight:bold; text-decoration:none;">Ver pedido</a>
                        </td>
                    </tr>

                    {{-- Productos --}}
                    <tr>
                        <td style="padding:20px 24px 0;">
                            <h2 style="margin:0 0 8px; font-size:16px;">{{ $g !== null && $variosPaquetes ? 'Productos de este paquete' : 'Productos' }}</h2>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;">
                                @foreach ($items as $i)
                                    <tr>
                                        <td style="padding:10px 0; border-bottom:1px solid #E5E7EB; line-height:1.4;">
                                            {{ $i['nombre'] }}<br>
                                            <span style="color:#6B7280; font-size:13px;">{{ $i['cantidad'] }} × {{ $dinero($i['precio']) }}</span>
                                        </td>
                                        <td align="right" valign="top" style="padding:10px 0 10px 12px; border-bottom:1px solid #E5E7EB; white-space:nowrap; font-weight:bold;">{{ $dinero($i['subtotal']) }}</td>
                                    </tr>
                                @endforeach
                                @if ($g === null)
                                <tr>
                                    <td style="padding:10px 0 2px; color:#6B7280;">Subtotal</td>
                                    <td align="right" style="padding:10px 0 2px;">{{ $dinero($p['subtotal']) }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:2px 0; color:#6B7280;">Envío</td>
                                    <td align="right" style="padding:2px 0;">{{ (float) $p['envio'] > 0 ? $dinero($p['envio']) : 'Gratis' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0 0; font-weight:bold; font-size:16px;">Total</td>
                                    <td align="right" style="padding:8px 0 0; font-weight:bold; font-size:16px;">{{ $dinero($p['total']) }}</td>
                                </tr>
                                @endif
                            </table>
                        </td>
                    </tr>

                    {{-- Entrega --}}
                    <tr>
                        <td style="padding:20px 24px 0;">
                            <h2 style="margin:0 0 8px; font-size:16px;">Dirección de entrega</h2>
                            <p style="margin:0; font-size:14px; line-height:1.5;">
                                <strong>{{ $e['destinatario'] ?? $e['nombre'] }}</strong><br>
                                {{ $e['direccion'] }}<br>
                                @if (!empty($e['referencia']))
                                    <span style="color:#6B7280;">{{ $e['referencia'] }}</span><br>
                                @endif
                                {{ $lugar }}<br>
                                Celular: {{ $e['telefono'] }}
                            </p>
                        </td>
                    </tr>

                    {{-- Pie --}}
                    <tr>
                        <td style="padding:28px 24px 24px; font-size:12px; color:#6B7280; line-height:1.5; text-align:center;">
                            Este correo se envió automáticamente. Por favor, no lo respondas.<br>
                            Puedes ver el estado de tu pedido en cualquier momento en <a href="{{ $object->enlace }}" style="color:#DF1122;">{{ $object->sin_cuenta ? 'este enlace' : 'Mis pedidos' }}</a>.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
