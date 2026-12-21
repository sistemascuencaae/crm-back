<?php

namespace App\Http\Controllers\ecommerce;

use App\Http\Controllers\Controller;
use App\Http\Controllers\paginaWeb\ConfiguracionTiendaController;
use App\Http\Resources\RespuestaApi;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

// Configuración de la tienda (ecommerce.configuraciones_tienda, una sola fila): el número de WhatsApp, los documentos que
// se aceptan en el checkout y el registro (términos y política de datos; database/sql/aceptacion_documentos.sql), a dónde lleva
// "Más información" del aviso de cookies. Ver, guardar y auditoría. La publicidad y el video de inicio tienen su propia
// pantalla (VentanasEmergentesController y VideosInicioController); las cintas del detalle del producto, la suya
// (paginaWeb/ProductoDetalleController).
// Las reglas viven en ecommerce.fn_configuracion_tienda_* (database/sql/configuracion_tienda*.sql); lo que pide la
// tienda está en paginaWeb/ConfiguracionTiendaController.
class ConfiguracionController extends Controller
{
    // Código que lanza la función PG -> mensaje para el usuario.
    private const MENSAJES_ERROR = [
        'REQUIERE_USUARIO' => 'No se pudo identificar al usuario. Vuelva a iniciar sesión.',
        'CONFIG_WHATSAPP_INVALIDO' => 'El número de WhatsApp no es válido: escríbalo con el código del país, por ejemplo 593991234567.',
        'CONFIG_WHATSAPP_ECUADOR' => 'Un número de Ecuador debe ser un celular: 593 seguido de 9 dígitos que empiezan con 9 (por ejemplo 593991234567).',
        'DESTINO_INVALIDO' => 'El enlace de "Más información" no es válido: elíjalo de la lista (las direcciones web empiezan con https://).',
        'DESTINO_NO_EXISTE' => 'El enlace de "Más información" ya no existe o está en la papelera: elija otro.',
        'CONFIG_COOKIES_NO_DISPONIBLE' => 'Ese enlace no abre nada en la tienda hoy (por ejemplo, un documento inactivo): elija otro o actívelo primero.',
        'CARPETA_NO_PRINCIPAL' => 'En "Más información" solo se pueden enlazar carpetas de primer nivel.',
    ];

    private const MENSAJES_FORMULARIO = [
        'cfg_whatsapp_numero.max' => 'El número de WhatsApp es demasiado largo.',
        'cfg_cookies_destino.array' => 'El enlace de "Más información" no es válido: elíjalo de la lista.',
        'cfg_terminos_destino.array' => 'El documento de términos y condiciones no es válido: elíjalo de la lista.',
        'cfg_politica_destino.array' => 'El documento de la política de datos no es válido: elíjalo de la lista.',
    ];

    // Lo único que se acepta del formulario.
    private const CAMPOS_PAYLOAD = [
        'cfg_whatsapp_numero',
        'cfg_cookies_destino',
        'cfg_terminos_destino',
        'cfg_politica_destino',
        ...self::CAMPOS_TEXTO,
    ];

    // Los textos editables del aviso de cookies: obligatorios; el largo de cada uno lo revisa la base
    // (ecommerce.fn_configuracion_tienda_textos).
    private const CAMPOS_TEXTO = [
        'cfg_cookies_titulo',
        'cfg_cookies_texto',
        'cfg_aceptacion_texto',
    ];

    public function __construct()
    {
        $this->middleware('auth:api');
    }

    // La configuración y quién la cambió por última vez.
    public function ver()
    {
        try {
            return response()->json(RespuestaApi::returnResultado('success', 'Configuración cargada con éxito', $this->configuracion()));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar la configuración', $th->getMessage()));
        }
    }

    // Guarda -> ecommerce.fn_configuracion_tienda_edit. Body: { cfg_whatsapp_numero?, cfg_cookies_destino? }: lo que
    // llegue (el número null o '' lo borra; el destino null = /documentos).
    public function editar(Request $request)
    {
        // Si el número llega como número (sin comillas), se trata como texto: la base lo limpia y lo valida.
        if (is_int($request->input('cfg_whatsapp_numero'))) {
            $request->merge(['cfg_whatsapp_numero' => (string) $request->input('cfg_whatsapp_numero')]);
        }
        $reglas = [
            'cfg_whatsapp_numero' => 'nullable|string|max:30',
            'cfg_cookies_destino' => 'nullable|array',
            'cfg_terminos_destino' => 'nullable|array',
            'cfg_politica_destino' => 'nullable|array',        ];
        foreach (self::CAMPOS_TEXTO as $campo) {
            $reglas[$campo] = 'sometimes|nullable|string|max:1000';
        }
        $validator = Validator::make($request->all(), $reglas, self::MENSAJES_FORMULARIO + ['max' => 'Un texto es demasiado largo.', 'string' => 'Un texto no es válido.']);
        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', 'Datos inválidos: ' . $validator->errors()->first(), $validator->errors()));
        }

        try {
            DB::selectOne('SELECT ecommerce.fn_configuracion_tienda_edit(?::jsonb) AS id', [json_encode($request->only(self::CAMPOS_PAYLOAD) + ['auditoria' => $this->contextoAuditoriaForense($request)])]);
            ConfiguracionTiendaController::limpiarCache();

            return response()->json(RespuestaApi::returnResultado('success', 'Configuración guardada con éxito', $this->configuracion()));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'Error al guardar la configuración');
        }
    }

    // POST ecommerce/validarWhatsappConfiguracionTienda {numero}   Sin guardar: el número como lo guardaría la base
    // (ecommerce.fn_configuracion_whatsapp_normalizar) → {numero} (null = vacío); si no sirve, el mensaje del error.
    // Lo usan el aviso debajo del campo y "Probar".
    public function validarWhatsapp(Request $request)
    {
        $numero = $request->input('numero');
        if (!is_null($numero) && !is_string($numero) && !is_int($numero)) {
            return response()->json(RespuestaApi::returnResultado('error', self::MENSAJES_ERROR['CONFIG_WHATSAPP_INVALIDO'], null));
        }
        if (mb_strlen((string) $numero) > 30) {
            return response()->json(RespuestaApi::returnResultado('error', self::MENSAJES_FORMULARIO['cfg_whatsapp_numero.max'], null));
        }

        try {
            $fila = DB::selectOne('SELECT ecommerce.fn_configuracion_whatsapp_normalizar(?) AS n', [(string) $numero]);

            return response()->json(RespuestaApi::returnResultado('success', 'Número válido', ['numero' => $fila->n]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'No se pudo revisar el número');
        }
    }

    // Auditoría: {resumen, eventos, total, pagina, tamanio}. GET ?pagina=&tamanio=&busqueda=
    public function auditoria(Request $request)
    {
        try {
            $pagina = max((int) $request->query('pagina', 1), 1);
            $tamanio = min(max((int) $request->query('tamanio', 10), 1), 100);
            $busqueda = trim((string) $request->query('busqueda', ''));

            $resumen = DB::selectOne('SELECT * FROM ecommerce.fn_configuracion_tienda_auditoria_resumen()');
            $eventos = DB::select('SELECT * FROM ecommerce.fn_configuracion_tienda_auditoria_listar_paginacion(?, ?, ?)', [$pagina, $tamanio, $busqueda]);

            return response()->json(RespuestaApi::returnResultado('success', 'Auditoría cargada con éxito', [
                'resumen' => $resumen,
                'eventos' => $eventos,
                'total' => (int) ($eventos[0]->total_registros ?? 0),
                'pagina' => $pagina,
                'tamanio' => $tamanio,
            ]));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar la auditoría de la configuración', $th->getMessage()));
        }
    }

    // ================= Internos =================

    // La fila de fn_configuracion_tienda_ver: { cfg_whatsapp_numero, cfg_cookies_destino, cfg_fecha_modificacion,
    // modificado_por } (el destino, ya como objeto).
    private function configuracion(): object
    {
        $c = DB::selectOne('SELECT * FROM ecommerce.fn_configuracion_tienda_ver()') ?? (object) [];
        $c->cfg_cookies_destino = isset($c->cfg_cookies_destino) ? json_decode($c->cfg_cookies_destino) : null;
        $c->cfg_terminos_destino = isset($c->cfg_terminos_destino) ? json_decode($c->cfg_terminos_destino) : null;
        $c->cfg_politica_destino = isset($c->cfg_politica_destino) ? json_decode($c->cfg_politica_destino) : null;

        return $c;
    }

    // errorInfo[2] trae solo el mensaje de PG (getMessage() incluye el SQL con el payload).
    private function errorTraducido(QueryException $e, string $porDefecto)
    {
        $texto = $e->errorInfo[2] ?? $e->getMessage();

        // Textos: CONFIG_TEXTO_VACIO:<nombre> y CONFIG_TEXTO_LARGO:<nombre>:<máximo> (la base dice cuál).
        if (preg_match('/CONFIG_TEXTO_VACIO:([^\r\n:]+)/u', $texto, $m)) {
            return response()->json(RespuestaApi::returnResultado('error', '"' . trim($m[1]) . '" no puede quedar vacío.', null));
        }
        if (preg_match('/CONFIG_TEXTO_LARGO:([^\r\n:]+):(\d+)/u', $texto, $m)) {
            return response()->json(RespuestaApi::returnResultado('error', trim($m[1]) . ': hasta ' . $m[2] . ' caracteres.', null));
        }

        // Documentos que se aceptan (checkout y registro): el código trae cuál es. DESTINO_INVALIDO:terminos...
        if (preg_match('/(DESTINO_INVALIDO|DESTINO_NO_EXISTE|CONFIG_DOCUMENTO_NO_DISPONIBLE):(terminos|politica)/', $texto, $m)) {
            $nombre = $m[2] === 'terminos' ? 'términos y condiciones' : 'la política de datos';
            $mensaje = $m[1] === 'DESTINO_INVALIDO'
                ? "El documento de {$nombre} no es válido: elija un documento de la lista."
                : "El documento de {$nombre} ya no existe, está inactivo o en la papelera: elija otro o actívelo primero.";

            return response()->json(RespuestaApi::returnResultado('error', $mensaje, null));
        }

        foreach (self::MENSAJES_ERROR as $codigo => $mensaje) {
            if (preg_match('/\b' . preg_quote($codigo, '/') . '\b/', $texto)) {
                return response()->json(RespuestaApi::returnResultado('error', $mensaje, null));
            }
        }

        return response()->json(RespuestaApi::returnResultado('error', $porDefecto, $e->getMessage()));
    }

    // Contexto del usuario para la auditoría forense (auditoria.fn_registrar_evento).
    private function contextoAuditoriaForense(Request $request): array
    {
        $u = auth('api')->user();

        return [
            'usuario_id' => $u->id ?? null,
            'usuario_login' => $u->usu_alias ?? null,
            'usuario_nombre' => $u ? trim(trim($u->surname ?? '') . ' ' . trim($u->name ?? '')) : null,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'request_id' => (string) Str::uuid(),
        ];
    }
}
