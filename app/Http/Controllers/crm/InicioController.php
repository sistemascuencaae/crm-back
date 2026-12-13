<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use App\Http\Resources\crm\Funciones;
use App\Http\Resources\RespuestaApi;
use App\Models\configuracion\Agencia;
use App\Models\crm\Tablero;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// 12-dic: el Inicio por perfil (/ae/inicio) en una sola llamada: encabezado, franjas (Mis Casos, Mis tableros, accesos y
// servicios) y los bloques de indicadores que Sistemas marca en Perfiles, columna «Inicio» (crm.fn_menu_inicio_perfil).
class InicioController extends Controller
{
    private const URL_MIS_CASOS = 'ae/crm/TABLERO-MIS-CASOS';
    private const URL_TABLEROS = 'ae/crm/LISTA-TABLEROS';

    // Bloque (crm.menu.name) → su función y con qué se llama. Lista fija: el nombre nunca sale de la petición.
    // con: usuario = el del token; agencia = su almacén (sin almacén no se muestra); todos = sin filtro (NULL).
    private const BLOQUES = [
        'INICIO-INDICADORES-AUDITORIA' => ['funcion' => 'crm.fn_inicio_auditoria_listar', 'con' => null],
        'INICIO-INDICADORES-CAJERA' => ['funcion' => 'crm.fn_inicio_cajas_listar', 'con' => 'agencia'],
        'INICIO-INDICADORES-CONTROL-CAJAS' => ['funcion' => 'crm.fn_inicio_cajas_listar', 'con' => 'todas'],
        'INICIO-INDICADORES-FABRICA-CREDITO' => ['funcion' => 'crm.fn_inicio_credito_listar', 'con' => 'usuario'],
        'INICIO-INDICADORES-GERENTE-CREDITO' => ['funcion' => 'crm.fn_inicio_credito_listar', 'con' => 'todos'],
        'INICIO-INDICADORES-GERENTE-VENTAS' => ['funcion' => 'crm.fn_inicio_gerente_ventas_listar', 'con' => 'usuario'],
        'INICIO-INDICADORES-JEFE-ALMACEN' => ['funcion' => 'crm.fn_inicio_jefe_almacen_listar', 'con' => 'usuario'],
        'INICIO-INDICADORES-USUARIOS' => ['funcion' => 'crm.fn_inicio_usuarios_listar', 'con' => 'usuario'],
        'INICIO-INDICADORES-VENDEDOR' => ['funcion' => 'crm.fn_inicio_vendedor_listar', 'con' => 'usuario'],
    ];

    // 13-dic: «Ver el Inicio de»: códigos que levantan las funciones → mensaje para el usuario.
    private const MENSAJES_ERROR = [
        'INICIO_SIN_PERMISO' => 'No tiene permiso para ver el Inicio de otra persona.',
        'INICIO_PERSONA_NO_ENCONTRADA' => 'La persona no existe o está inactiva.',
    ];

    // Version 1.1 (13-dic: con ?ver=<user_id>, el Inicio de otra persona, solo para mirar y solo con el permiso)
    public function inicio(Request $request)
    {
        $log = new Funciones();
        $usuario = auth('api')->user();
        $ver = $request->query('ver');
        try {
            // 13-dic: con «ver», todo se arma con la otra persona; el permiso y la persona los valida crm.fn_inicio_persona_buscar.
            $persona = $usuario;
            $viendo = null;
            if ($ver !== null && $ver !== '') {
                // Solo un número entero mayor que 0 (ni texto, ni lista).
                $verId = is_string($ver) ? filter_var($ver, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
                if ($verId === false) {
                    return response()->json(RespuestaApi::returnResultado('error', self::MENSAJES_ERROR['INICIO_PERSONA_NO_ENCONTRADA'], ''));
                }
                if ($verId !== (int) $usuario->id) {
                    $fila = DB::selectOne('SELECT * FROM crm.fn_inicio_persona_buscar(?, ?)', [$usuario->id, $verId]);
                    $persona = User::findOrFail($fila->id);
                    $viendo = ['id' => (int) $fila->id, 'nombre' => $fila->nombre, 'perfil' => $fila->perfil];
                }
            }

            // El mes actual, del día 1 a hoy.
            $hoy = Carbon::now('America/Guayaquil');
            $desde = $hoy->copy()->startOfMonth()->toDateString();
            $hasta = $hoy->toDateString();

            $datos = [
                'periodo' => ['desde' => $desde, 'hasta' => $hasta],
                'usuario' => $this->encabezado($persona),
                'mis_casos' => null,
                'tableros' => null,
                'accesos' => [],
                'servicios' => [],
                'bloques' => [],
                'menu' => $this->menuBuscador($persona->profile_id),
                // 13-dic: si sale el buscador «Ver el Inicio de» (es de quien mira) y de quién es el Inicio que se ve (null = el suyo).
                'ver_persona' => $viendo !== null || $this->puedeVerPersona($usuario->id),
                'viendo' => $viendo,
            ];

            foreach (DB::select('SELECT * FROM crm.fn_menu_inicio_perfil(?)', [$persona->profile_id]) as $fila) {
                if ($fila->tipo === 'ACCESO') {
                    $url = ltrim(trim((string) $fila->url), '/');
                    if ($url === self::URL_MIS_CASOS) {
                        $datos['mis_casos'] = $this->misCasos($persona->id, $desde, $hasta, $fila->url);
                    } elseif ($url === self::URL_TABLEROS) {
                        $datos['tableros'] = $this->tableros($persona->id, $fila->url);
                    } else {
                        $datos['accesos'][] = ['id' => $fila->id, 'titulo' => $fila->titulo, 'url' => $fila->url, 'icon' => $fila->icon, 'modulo' => $fila->modulo];
                    }
                } elseif ($fila->tipo === 'SERVICIO') {
                    $datos['servicios'][] = ['id' => $fila->id, 'name' => $fila->name, 'titulo' => $fila->titulo, 'icon' => $fila->icon];
                } elseif (isset(self::BLOQUES[$fila->name])) {
                    $datos['bloques'][] = ['name' => $fila->name, 'titulo' => $fila->titulo, 'datos' => $this->bloque($fila->name, $persona, $desde, $hasta, $log)];
                }
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $datos));
        } catch (QueryException $e) {
            $mensaje = $this->mensajeError($e);
            if ($mensaje !== null) {
                return response()->json(RespuestaApi::returnResultado('error', $mensaje, ''));
            }
            $log->logError(InicioController::class, 'Error al cargar el Inicio, user_id: ' . ($usuario->id ?? '') . ', ver: ' . json_encode($ver), $e);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar el Inicio', ''));
        } catch (\Throwable $th) {
            $log->logError(InicioController::class, 'Error al cargar el Inicio, user_id: ' . ($usuario->id ?? '') . ', ver: ' . json_encode($ver), $th);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar el Inicio', ''));
        }
    }

    // 13-dic: «Ver el Inicio de»: las personas activas con su perfil y almacén. El permiso lo valida crm.fn_inicio_personas_listar.
    // Version 1.0
    public function personas()
    {
        $log = new Funciones();
        $usuario = auth('api')->user();
        try {
            $lista = DB::select('SELECT * FROM crm.fn_inicio_personas_listar(?)', [$usuario->id]);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $lista));
        } catch (QueryException $e) {
            $mensaje = $this->mensajeError($e);
            if ($mensaje !== null) {
                return response()->json(RespuestaApi::returnResultado('error', $mensaje, ''));
            }
            $log->logError(InicioController::class, 'Error al listar las personas del Inicio, user_id: ' . ($usuario->id ?? ''), $e);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar la lista de personas', ''));
        } catch (\Throwable $th) {
            $log->logError(InicioController::class, 'Error al listar las personas del Inicio, user_id: ' . ($usuario->id ?? ''), $th);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar la lista de personas', ''));
        }
    }

    // 13-dic: el código que levantó la función (MENSAJES_ERROR), o null si es otro error.
    private function mensajeError(QueryException $e): ?string
    {
        foreach (self::MENSAJES_ERROR as $codigo => $mensaje) {
            if (strpos($e->getMessage(), $codigo) !== false) {
                return $mensaje;
            }
        }

        return null;
    }

    // 13-dic: si su perfil tiene marcada la fila «Ver el Inicio de otra persona» (crm.fn_inicio_ver_persona_permiso).
    private function puedeVerPersona($userId): bool
    {
        return (bool) DB::selectOne('SELECT crm.fn_inicio_ver_persona_permiso(?) AS ok', [$userId])->ok;
    }

    // Nombres y apellidos tal como están guardados, y el almacén (alm_id → crm.agencia). Sin almacén, esa línea no sale.
    private function encabezado($usuario): array
    {
        $almacen = null;
        if ($usuario->alm_id !== null && trim((string) $usuario->alm_id) !== '') {
            $almacen = Agencia::whereRaw('codigo::text = ?', [trim((string) $usuario->alm_id)])->value('nombre');
        }

        return ['nombre' => trim(trim((string) $usuario->name) . ' ' . trim((string) $usuario->surname)), 'almacen' => $almacen];
    }

    // El menú del perfil para el buscador: la misma función del menú lateral (MenuController::menuLateral), solo lo que usa.
    private function menuBuscador($profileId): array
    {
        return DB::select('SELECT id, padre_id, titulo, url, icon, tiene_hijos FROM crm.fn_menu_arbol_perfil(?) ORDER BY posicion', [$profileId]);
    }

    // Los 3 números del mes, con la regla de la pantalla Mis Casos (crm.fn_mis_casos_contar).
    private function misCasos($userId, string $desde, string $hasta, string $url): array
    {
        $c = DB::selectOne('SELECT * FROM crm.fn_mis_casos_contar(?, ?, ?)', [$userId, $desde, $hasta]);

        return ['url' => $url, 'en_ejecucion' => (int) $c->en_ejecucion, 'terminados' => (int) $c->terminados, 'rechazados' => (int) $c->rechazados];
    }

    // Los tableros del usuario: la misma consulta de TableroController::listTableroByUser.
    private function tableros($userId, string $url): array
    {
        $lista = Tablero::whereHas('tableroUsuario', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })->where('estado', true)->orderBy('nombre', 'asc')->get(['id', 'nombre']);

        return ['url' => $url, 'lista' => $lista];
    }

    // Un bloque de indicadores. Si falla, sale con un aviso y los demás se ven igual.
    private function bloque(string $name, $usuario, string $desde, string $hasta, Funciones $log)
    {
        $b = self::BLOQUES[$name];
        try {
            if ($b['con'] === null) {
                $fila = DB::selectOne("SELECT {$b['funcion']}(?::date, ?::date) AS datos", [$desde, $hasta]);
            } elseif ($b['con'] === 'agencia') {
                $agencia = trim((string) $usuario->alm_id);
                if ($agencia === '') {
                    return ['aviso' => 'Su usuario no tiene un almacén asignado.'];
                }
                $fila = DB::selectOne("SELECT {$b['funcion']}(?::date, ?::date, ?::text) AS datos", [$desde, $hasta, $agencia]);
            } elseif ($b['con'] === 'todas') {
                $fila = DB::selectOne("SELECT {$b['funcion']}(?::date, ?::date, NULL::text) AS datos", [$desde, $hasta]);
            } elseif ($b['con'] === 'todos') {
                $fila = DB::selectOne("SELECT {$b['funcion']}(?::date, ?::date, NULL::bigint) AS datos", [$desde, $hasta]);
            } else {
                $fila = DB::selectOne("SELECT {$b['funcion']}(?::date, ?::date, ?::bigint) AS datos", [$desde, $hasta, $usuario->id]);
            }

            // Sin «true»: así los objetos vacíos siguen saliendo como {} y no como [].
            return json_decode($fila->datos);
        } catch (\Throwable $th) {
            $log->logError(InicioController::class, 'Error en el bloque ' . $name . ' del Inicio, user_id: ' . $usuario->id, $th);

            return ['aviso' => 'No se pudo cargar este indicador.'];
        }
    }
}
