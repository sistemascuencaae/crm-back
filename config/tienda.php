<?php

// Configuración de la tienda que depende del servidor (no del CRM).
return [
    // Pago simulado del checkout mientras no se elige la pasarela: el cliente ve "Aprobar pago" / "Rechazar pago".
    // SOLO en pruebas. En producción debe quedar en false (o sin la variable): con true cualquiera "paga" sin pagar.
    'pago_simulado' => (bool) env('TIENDA_PAGO_SIMULADO', false),
];
