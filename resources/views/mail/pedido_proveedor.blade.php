{{-- Correo del pedido a los usuarios de un proveedor (App\Models\mail\SendMailPedidoProveedor): PROVEEDOR_NUEVO (tiene
     un pedido: sus productos, cantidades y su costo; nada de lo que envían otros). Sin la dirección del cliente: la ve
     en el CRM. Tablas y estilos en línea (así lo leen Gmail y Outlook), con el mismo diseño que el correo al cliente. --}}
@php
    $p = $object->pedido;
    $g = $object->envio ?? [];
    $dinero = fn ($v) => '$' . number_format((float) $v, 2, ',', '.');
    $fecha = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->timezone('America/Guayaquil')->format('d/m/Y H:i') : '';
    $textos = [
        'PROVEEDOR_NUEVO' => ['titulo' => 'Tienes un pedido nuevo', 'texto' => 'Un cliente de Almacenes España compró productos que envías tú. Acéptalo en el CRM y despáchalo con la transportista y el número de guía.'],
    ][$object->tipo];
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
                            Almacenes España <span style="font-size:13px; font-weight:normal;">· Proveedores</span>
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
                                        @if (!empty($p['pagado_en']))
                                            <span style="color:#6B7280;"> · {{ $fecha($p['pagado_en']) }}</span>
                                        @endif
                                    </td>
                                    @if (isset($g['costo_total']))
                                        <td align="right" style="padding:12px 16px; font-size:16px; font-weight:bold;">{{ $dinero($g['costo_total']) }}</td>
                                    @endif
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Botón --}}
                    <tr>
                        <td align="center" style="padding:24px 24px 8px;">
                            <a href="{{ $object->enlace }}" target="_blank"
                                style="display:inline-block; padding:14px 28px; background-color:#DF1122; border-radius:999px; color:#FFFFFF; font-size:15px; font-weight:bold; text-decoration:none;">Ver el pedido en el CRM</a>
                        </td>
                    </tr>

                    {{-- Productos (en el nuevo, con su código y su costo) --}}
                    <tr>
                        <td style="padding:20px 24px 0;">
                            <h2 style="margin:0 0 8px; font-size:16px;">Productos</h2>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;">
                                @foreach ($g['items'] ?? [] as $i)
                                    <tr>
                                        <td style="padding:10px 0; border-bottom:1px solid #E5E7EB; line-height:1.4;">
                                            {{ $i['nombre'] }}<br>
                                            <span style="color:#6B7280; font-size:13px;">
                                                @if (!empty($i['proveedor_codigo']))
                                                    Tu código: {{ $i['proveedor_codigo'] }} ·
                                                @endif
                                                {{ $i['cantidad'] }} {{ (int) $i['cantidad'] === 1 ? 'unidad' : 'unidades' }}
                                                @if (isset($i['costo']))
                                                    × {{ $dinero($i['costo']) }}
                                                @endif
                                            </span>
                                        </td>
                                        @if (isset($i['costo_subtotal']))
                                            <td align="right" valign="top" style="padding:10px 0 10px 12px; border-bottom:1px solid #E5E7EB; white-space:nowrap; font-weight:bold;">{{ $dinero($i['costo_subtotal']) }}</td>
                                        @endif
                                    </tr>
                                @endforeach
                                @if (isset($g['costo_total']))
                                    <tr>
                                        <td style="padding:8px 0 0; font-weight:bold; font-size:16px;">Total a tu costo</td>
                                        <td align="right" style="padding:8px 0 0; font-weight:bold; font-size:16px;">{{ $dinero($g['costo_total']) }}</td>
                                    </tr>
                                @endif
                            </table>
                        </td>
                    </tr>

                    {{-- Pie --}}
                    <tr>
                        <td style="padding:28px 24px 24px; font-size:12px; color:#6B7280; line-height:1.5; text-align:center;">
                            Este correo se envió automáticamente. Por favor, no lo respondas.<br>
                            Los datos de entrega del cliente están en el CRM, en Dropshipping &gt; Pedidos.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
