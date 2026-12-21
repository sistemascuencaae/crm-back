<?php

namespace App\Http\Controllers\paginaWeb;

use App\Http\Controllers\Controller;
use App\Http\Resources\RespuestaApi;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

// Carrito de la tienda, con sesión (el del cliente) y sin sesión (invitado: sirve de cotización).
// Las reglas viven en ecommerce.fn_carrito_* (database/sql/carritos.sql): qué producto entra, de 1 a 10 unidades, sin
// pasar el stock, el precio de la vista web, los avisos, unir al iniciar sesión y la limpieza de abandonados. Aquí solo
// se decide de quién es el carrito y se genera el token del invitado.
//   - Con sesión (Authorization: Bearer, guard 'cliente'): el carrito del cliente. El middleware cliente.sesion:opcional
//     deja el perfil en el request.
//   - Sin sesión: el invitado manda su token en la cabecera X-Carrito. Si no tiene, al agregar el primer producto se le
//     genera uno y va en la respuesta (carrito_token): la tienda lo guarda y lo manda siempre. A la base va solo su sha256.
//   - Venta asistida (database/sql/venta_asistida.sql): con la cabecera X-Carrito-Compartido (la clave del enlace) se
//     trabaja sobre el carrito compartido, el mismo para todos los que tienen el enlace. El dueño se sigue mandando.
//     Además: código de vendedor, compartir y nuevo carrito.
// Cada operación responde el carrito completo, listo para pintar. Sin auditoría (decisión del usuario).
// Respuesta de siempre (RespuestaApi, HTTP 200); los errores llevan además 'codigo' y 'campo'.
class CarritoTiendaController extends Controller
{
    private const CABECERA_INVITADO = 'X-Carrito';
    private const CABECERA_COMPARTIDO = 'X-Carrito-Compartido';

    // Código que lanza la función PG -> mensaje para la tienda. %s: el número del código (máximo o stock)
    private const MENSAJES_ERROR = [
        'PRODUCTO_NO_DISPONIBLE' => 'Este producto ya no está disponible.',
        'PRODUCTO_SOLO_WHATSAPP' => 'Este producto se pide por WhatsApp.',
        'CANTIDAD_INVALIDA'      => 'Elige una cantidad válida.',
        'CANTIDAD_MAXIMA'        => 'Puedes llevar hasta %s unidades de cada producto.',
        'STOCK_INSUFICIENTE'     => 'Solo hay %s unidades disponibles.',
        'LINEA_NO_EXISTE'        => 'Ese producto ya no está en tu carrito.',
        'CARRITO_SIN_DUENO'      => 'No encontramos tu carrito.',
        'CARRITO_INVALIDO'       => 'No encontramos tu carrito.',
        'CLIENTE_NO_EXISTE'      => 'Tu sesión venció. Vuelve a ingresar.',
        'VENDEDOR_NO_EXISTE'     => 'Ese código de vendedor no existe o no está activo.',
        'CARRITO_COMPARTIDO_NO_EXISTE' => 'Ese carrito compartido ya no existe.',
        'CARRITO_COMPARTIDO_COMPRADO' => 'Ese carrito compartido ya se compró. Seguimos con tu carrito: vuelve a intentarlo.',
    ];

    // Aviso de una línea (lo decide la base) -> texto para la tienda
    private const AVISOS = [
        'NO_DISPONIBLE'      => 'Ya no está disponible. Quítalo para continuar.',
        'STOCK_INSUFICIENTE' => 'Solo hay %s unidades disponibles. Baja la cantidad para continuar.',
    ];

    // GET public/pagina-web/carrito → {lineas, total, unidades, hay_avisos}
    public function ver(Request $request)
    {
        $dueno = $this->dueno($request);
        if ($dueno === null) {
            return $this->respuesta($this->vacio(), 'Tu carrito');
        }

        try {
            return $this->respuesta($this->carrito($dueno), 'Tu carrito');
        } catch (QueryException $e) {
            return $this->respuestaError($e, 'No se pudo cargar el carrito');
        }
    }

    // POST public/pagina-web/carrito/lineas   {pro_id, cantidad, cli_id?}  (si ya estaba, suma). cli_id elige la oferta
    // (null = la nuestra) cuando la tienda muestra todas; sin cli_id, la predeterminada.
    public function agregar(Request $request)
    {
        [$dueno, $token] = $this->duenoParaAgregar($request);

        return $this->escribir('fn_carrito_agregar', $dueno, $this->linea($request), 'Producto agregado al carrito', 'No se pudo agregar el producto', $token);
    }

    // PUT public/pagina-web/carrito/lineas/{linea}   {cantidad}   (linea = la de fn_carrito_ver)
    public function cambiarCantidad(Request $request, int $linea)
    {
        $dueno = $this->dueno($request);
        if ($dueno === null) {
            return $this->errorCarrito('LINEA_NO_EXISTE');
        }

        return $this->escribir('fn_carrito_cambiar_cantidad', $dueno, ['cit_id' => $linea, 'cantidad' => $request->input('cantidad')], 'Cantidad actualizada', 'No se pudo cambiar la cantidad');
    }

    // DELETE public/pagina-web/carrito/lineas/{linea}
    public function quitar(Request $request, int $linea)
    {
        $dueno = $this->dueno($request);
        if ($dueno === null) {
            return $this->respuesta($this->vacio(), 'Producto quitado del carrito');
        }

        return $this->escribir('fn_carrito_quitar', $dueno, ['cit_id' => $linea], 'Producto quitado del carrito', 'No se pudo quitar el producto');
    }

    // DELETE public/pagina-web/carrito
    public function vaciar(Request $request)
    {
        $dueno = $this->dueno($request);
        if ($dueno === null) {
            return $this->respuesta($this->vacio(), 'Carrito vacío');
        }

        return $this->escribir('fn_carrito_vaciar', $dueno, [], 'Carrito vacío', 'No se pudo vaciar el carrito');
    }

    // POST public/pagina-web/carrito/unir   (con sesión y la cabecera X-Carrito) — justo después de ingresar o registrarse:
    // las líneas del carrito de invitado pasan al del cliente. Después la tienda borra su token de invitado.
    public function unir(Request $request)
    {
        $token = $this->tokenInvitado($request);
        $dueno = ['clw_id' => (int) $request->attributes->get('cliente_perfil')->clw_id];
        if ($token === null) {
            return $this->ver($request);
        }

        return $this->escribir('fn_carrito_unir', $dueno, ['huella' => hash('sha256', $token)], 'Tu carrito', 'No se pudo unir el carrito');
    }

    // POST public/pagina-web/carrito/compartido/{clave}   Abrir el enlace de un carrito compartido: responde ese carrito
    // (un invitado sin token recibe uno). Desde ahí la tienda manda la clave en X-Carrito-Compartido.
    public function abrirCompartido(Request $request, string $clave)
    {
        [$dueno, $token] = $this->duenoParaAgregar($request);

        try {
            return $this->respuesta($this->carrito(['enlace' => $clave] + $dueno), 'Carrito compartido', $token);
        } catch (QueryException $e) {
            return $this->respuestaError($e, 'No se pudo abrir el carrito compartido');
        }
    }

    // PUT public/pagina-web/carrito/vendedor   {codigo}   Poner o cambiar el código de vendedor (emp_abreviacion)
    public function ponerVendedor(Request $request)
    {
        [$dueno, $token] = $this->duenoParaAgregar($request);

        return $this->escribir('fn_carrito_vendedor', $dueno, ['codigo' => (string) $request->input('codigo', '')], 'Código de vendedor guardado', 'No se pudo guardar el código', $token);
    }

    // DELETE public/pagina-web/carrito/vendedor
    public function quitarVendedor(Request $request)
    {
        $dueno = $this->dueno($request);
        if ($dueno === null) {
            return $this->respuesta($this->vacio(), 'Código de vendedor quitado');
        }

        return $this->escribir('fn_carrito_vendedor', $dueno, ['codigo' => ''], 'Código de vendedor quitado', 'No se pudo quitar el código');
    }

    // POST public/pagina-web/carrito/compartir   La clave del enlace (en el carrito: enlace). Se genera la primera vez.
    public function compartir(Request $request)
    {
        [$dueno, $token] = $this->duenoParaAgregar($request);

        return $this->escribir('fn_carrito_compartir', $dueno, ['enlace_nuevo' => Str::random(48)], 'Carrito listo para compartir', 'No se pudo compartir el carrito', $token);
    }

    // POST public/pagina-web/carrito/nuevo   Carrito vacío y sin código. Sale del compartido: responde el carrito propio
    // (la tienda deja de mandar X-Carrito-Compartido).
    public function nuevo(Request $request)
    {
        $dueno = $this->dueno($request);
        unset($dueno['enlace']);
        if (empty($dueno)) {
            return $this->respuesta($this->vacio(), 'Nuevo carrito');
        }

        return $this->escribir('fn_carrito_nuevo', $dueno, [], 'Nuevo carrito', 'No se pudo empezar un carrito nuevo');
    }

    // POST public/pagina-web/carrito/dejar   (con la cabecera X-Carrito-Compartido) — dejar el carrito compartido: si es
    // el propio (se compartió desde aquí) la base lo suelta. Responde el carrito propio (ya sin el enlace).
    public function dejar(Request $request)
    {
        $dueno = $this->dueno($request);
        $propio = $dueno;
        unset($propio['enlace']);
        if (empty($propio)) {
            return $this->respuesta($this->vacio(), 'Dejaste el carrito compartido');
        }
        if (!isset($dueno['enlace'])) {
            return $this->respuesta($this->carrito($propio), 'Dejaste el carrito compartido');
        }

        try {
            DB::selectOne('SELECT ecommerce.fn_carrito_dejar(?::jsonb) AS id', [json_encode($dueno, JSON_UNESCAPED_UNICODE)]);

            return $this->respuesta($this->carrito($propio), 'Dejaste el carrito compartido');
        } catch (QueryException $e) {
            return $this->respuestaError($e, 'No se pudo dejar el carrito compartido');
        }
    }

    // -----------------------------------------------------------------

    // Llama a la escritura con {dueño + datos} y responde el carrito del dueño (y el token nuevo del invitado, si se generó)
    private function escribir(string $funcion, array $dueno, array $datos, string $mensaje, string $mensajeGenerico, ?string $tokenNuevo = null)
    {
        try {
            DB::selectOne("SELECT ecommerce.{$funcion}(?::jsonb) AS id", [json_encode($dueno + $datos, JSON_UNESCAPED_UNICODE)]);

            return $this->respuesta($this->carrito($dueno), $mensaje, $tokenNuevo);
        } catch (QueryException $e) {
            return $this->respuestaError($e, $mensajeGenerico);
        }
    }

    // El carrito armado por la base, con las fotos con la dirección de este servidor y el texto de cada aviso
    private function carrito(array $dueno): array
    {
        $c = json_decode(DB::selectOne('SELECT ecommerce.fn_carrito_ver(?::jsonb) AS c', [json_encode($dueno)])->c, true);
        foreach ($c['lineas'] as $i => $l) {
            $c['lineas'][$i]['imagenes'] = array_map(fn ($ruta) => url($ruta), is_array($l['imagenes']) ? $l['imagenes'] : []);
            $c['lineas'][$i]['aviso_mensaje'] = isset(self::AVISOS[$l['aviso'] ?? ''])
                ? sprintf(self::AVISOS[$l['aviso']], $l['stock'])
                : null;
            // El precio cambió desde que lo agregó (el precio lo pone el ERP): se le avisa con los dos valores.
            $c['lineas'][$i]['precio_mensaje'] = !empty($l['precio_cambio'])
                ? sprintf('El precio cambió de $%s a $%s.', number_format((float) $l['precio_agregado'], 2), number_format((float) $l['precio'], 2))
                : null;
        }

        return $c;
    }

    private function vacio(): array
    {
        return ['lineas' => [], 'total' => 0, 'unidades' => 0, 'hay_avisos' => false, 'hay_cambios_precio' => false,
                'vendedor' => null, 'enlace' => null, 'comprado' => false, 'ajeno' => false, 'pedido_acceso' => null];
    }

    // De quién es el carrito: {clw_id} con sesión, {huella} del invitado con token, o null (invitado sin token).
    // Con X-Carrito-Compartido va además {enlace} (la base valida la clave).
    private function dueno(Request $request): ?array
    {
        $perfil = $request->attributes->get('cliente_perfil');
        if ($perfil) {
            $dueno = ['clw_id' => (int) $perfil->clw_id];
        } else {
            $token = $this->tokenInvitado($request);
            $dueno = $token === null ? null : ['huella' => hash('sha256', $token)];
        }

        return $dueno === null ? null : $dueno + $this->enlace($request);
    }

    // Al agregar, un invitado sin token recibe uno nuevo: [dueño, token nuevo o null]
    private function duenoParaAgregar(Request $request): array
    {
        $dueno = $this->dueno($request);
        if ($dueno !== null) {
            return [$dueno, null];
        }
        $token = Str::random(64);

        return [['huella' => hash('sha256', $token)] + $this->enlace($request), $token];
    }

    // {enlace} si vino la cabecera del carrito compartido
    private function enlace(Request $request): array
    {
        $enlace = trim((string) $request->header(self::CABECERA_COMPARTIDO, ''));

        return $enlace === '' ? [] : ['enlace' => $enlace];
    }

    // El token del invitado (cabecera X-Carrito). Uno que no tenga la forma de los que genera este back no cuenta.
    private function tokenInvitado(Request $request): ?string
    {
        $token = trim((string) $request->header(self::CABECERA_INVITADO, ''));

        return preg_match('/^[A-Za-z0-9]{64}$/', $token) ? $token : null;
    }

    // Lo único que se acepta de una línea (los tipos los revisa la base)
    private function linea(Request $request): array
    {
        $linea = ['pro_id' => $request->input('pro_id'), 'cantidad' => $request->input('cantidad', 1)];
        // La oferta elegida solo si vino (null = la nuestra); sin ella, la predeterminada
        if ($request->exists('cli_id')) {
            $linea['cli_id'] = $request->input('cli_id');
        }

        return $linea;
    }

    private function respuesta(array $carrito, string $mensaje, ?string $tokenNuevo = null)
    {
        return response()->json(RespuestaApi::returnResultado('success', $mensaje, $carrito + ($tokenNuevo ? ['carrito_token' => $tokenNuevo] : [])));
    }

    // Error de un código de la base. Desconocido → mensaje genérico con codigo null (el detalle queda en el log).
    // El código viene después de "ERROR:", con el campo y a veces un número:  ERROR:  STOCK_INSUFICIENTE:cantidad:3
    private function respuestaError(QueryException $e, string $mensajeGenerico)
    {
        if (preg_match('/ERROR:\s+([A-Z_]+)(?::([a-z0-9_.]+))?(?::(\d+))?/', $e->getMessage(), $m) && isset(self::MENSAJES_ERROR[$m[1]])) {
            return $this->errorCarrito($m[1], $m[2] ?? null, $m[3] ?? null);
        }

        Log::error($mensajeGenerico, ['error' => $e->getMessage()]);

        return response()->json(RespuestaApi::returnResultado('error', $mensajeGenerico, null) + ['codigo' => null, 'campo' => null]);
    }

    // {code: 500, status: 'error', message, data: null, codigo, campo}
    private function errorCarrito(string $codigo, ?string $campo = null, $numero = null)
    {
        $mensaje = sprintf(self::MENSAJES_ERROR[$codigo], $numero ?? '');

        return response()->json(
            ['code' => 500] + RespuestaApi::returnResultado('error', $mensaje, null) + ['codigo' => $codigo, 'campo' => $campo ?: null]
        );
    }
}
