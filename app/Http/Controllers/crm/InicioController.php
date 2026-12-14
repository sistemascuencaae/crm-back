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
// 13-dic: los bloques salen por área (Ventas, Crédito, …) y se puede ver el Inicio de los perfiles que tiene a cargo.
class InicioController extends Controller
{
    private const URL_MIS_CASOS = 'ae/crm/TABLERO-MIS-CASOS';
    private const URL_TABLEROS = 'ae/crm/LISTA-TABLEROS';

    // Bloque (crm.menu.name) → su función y con qué se llama. Lista fija: el nombre nunca sale de la petición.
    // con: personas = la persona que se ve o todas las del perfil («Todos»); agencias = sus almacenes; equipo = los perfiles
    // que tiene a cargo (toda la cadena); usuario = la persona (NULL con «Todos»); todas = sin filtro; null = sin usuario.
    private const BLOQUES = [
        'INICIO-INDICADORES-AUDITORIA' => ['funcion' => 'crm.fn_inicio_auditoria_listar', 'con' => null],
        'INICIO-INDICADORES-CAJERA' => ['funcion' => 'crm.fn_inicio_cajas_listar', 'con' => 'agencias'],
        'INICIO-INDICADORES-CONTROL-CAJAS' => ['funcion' => 'crm.fn_inicio_cajas_listar', 'con' => 'todas'],
        'INICIO-INDICADORES-FABRICA-CREDITO' => ['funcion' => 'crm.fn_inicio_credito_listar', 'con' => 'personas'],
        'INICIO-INDICADORES-GERENTE-CREDITO' => ['funcion' => 'crm.fn_inicio_credito_listar', 'con' => 'equipo'],
        'INICIO-INDICADORES-GERENTE-VENTAS' => ['funcion' => 'crm.fn_inicio_gerente_ventas_listar', 'con' => 'personas'],
        'INICIO-INDICADORES-JEFE-ALMACEN' => ['funcion' => 'crm.fn_inicio_jefe_almacen_listar', 'con' => 'personas'],
        'INICIO-INDICADORES-USUARIOS' => ['funcion' => 'crm.fn_inicio_usuarios_listar', 'con' => 'usuario'],
        'INICIO-INDICADORES-VENDEDOR' => ['funcion' => 'crm.fn_inicio_vendedor_listar', 'con' => 'personas'],
    ];

    // 13-dic: códigos que levantan las funciones → mensaje para el usuario.
    private const MENSAJES_ERROR = [
        'INICIO_SIN_PERMISO' => 'No tiene permiso para ver el Inicio de otros perfiles.',
        'INICIO_PERSONA_NO_ENCONTRADA' => 'La persona no existe, está inactiva o no es de un perfil a su cargo.',
        'INICIO_PERFIL_NO_ENCONTRADO' => 'El perfil no existe, está inactivo o no está a su cargo.',
    ];

    // Version 1.2 (13-dic: ?perfil=<profile_id> = el Inicio de ese perfil con todas sus personas; con ?ver=<user_id>, el de
    // una de ellas. Solo con el permiso y solo perfiles de su cadena de «Tiene a cargo». Los bloques traen su área.)
    public function inicio(Request $request)
    {
        $log = new Funciones();
        $usuario = auth('api')->user();
        $perfil = $request->query('perfil');
        $ver = $request->query('ver');
        try {
            $permiso = $this->puedeVerPersona($usuario->id);

            // Lo que se ve: el suyo, un perfil entero («Todos», $persona = null) o una persona.
            $persona = $usuario;
            $perfilVisto = null;
            $listaPersonas = null;
            $viendo = null;

            if ($perfil !== null && $perfil !== '') {
                $perfilId = $this->enteroPositivo($perfil);
                if ($perfilId === null) {
                    return response()->json(RespuestaApi::returnResultado('error', self::MENSAJES_ERROR['INICIO_PERFIL_NO_ENCONTRADO'], ''));
                }
                // El permiso y la cadena los validan las funciones.
                $perfilVisto = DB::selectOne('SELECT * FROM crm.fn_inicio_perfil_buscar(?, ?)', [$usuario->id, $perfilId]);
                $listaPersonas = DB::select('SELECT * FROM crm.fn_inicio_personas_listar(?, ?)', [$usuario->id, $perfilId]);
                $persona = null;
            }

            if ($ver !== null && $ver !== '') {
                $verId = $this->enteroPositivo($ver);
                if ($verId === null) {
                    return response()->json(RespuestaApi::returnResultado('error', self::MENSAJES_ERROR['INICIO_PERSONA_NO_ENCONTRADA'], ''));
                }
                if ($verId === (int) $usuario->id) {
                    $persona = $usuario;
                } else {
                    $fila = DB::selectOne('SELECT * FROM crm.fn_inicio_persona_buscar(?, ?)', [$usuario->id, $verId]);
                    $persona = User::findOrFail($fila->id);
                    $viendo = ['tipo' => 'PERSONA', 'id' => (int) $fila->id, 'nombre' => $fila->nombre, 'perfil' => $fila->perfil, 'perfil_id' => (int) $persona->profile_id];
                }
                // Con ?perfil, la persona tiene que ser de ese perfil.
                if ($perfilVisto !== null && (int) $persona->profile_id !== (int) $perfilVisto->id) {
                    return response()->json(RespuestaApi::returnResultado('error', self::MENSAJES_ERROR['INICIO_PERSONA_NO_ENCONTRADA'], ''));
                }
            }

            if ($persona === null) {
                $viendo = ['tipo' => 'PERFIL', 'perfil_id' => (int) $perfilVisto->id, 'perfil' => $perfilVisto->nombre, 'personas' => (int) $perfilVisto->personas];
            }
            $perfilId = $persona !== null ? (int) $persona->profile_id : (int) $perfilVisto->id;

            // Con quién se llaman los bloques: la persona, o todas las del perfil y sus almacenes.
            $ctx = ['todos' => $persona === null, 'persona_id' => $persona->id ?? null, 'ids' => [], 'agencias' => [], 'equipo' => null, 'perfil_id' => $perfilId];
            if ($persona !== null) {
                $ctx['ids'] = [(int) $persona->id];
                $almacen = trim((string) $persona->alm_id);
                $ctx['agencias'] = $almacen === '' ? [] : [$almacen];
            } else {
                foreach ($listaPersonas as $p) {
                    $ctx['ids'][] = (int) $p->id;
                    if ($p->alm_id !== null && trim((string) $p->alm_id) !== '') {
                        $ctx['agencias'][trim((string) $p->alm_id)] = true;
                    }
                }
                $ctx['agencias'] = array_keys($ctx['agencias']);
            }

            // El mes actual, del día 1 a hoy.
            $hoy = Carbon::now('America/Guayaquil');
            $desde = $hoy->copy()->startOfMonth()->toDateString();
            $hasta = $hoy->toDateString();

            $datos = [
                'periodo' => ['desde' => $desde, 'hasta' => $hasta],
                'usuario' => $persona !== null ? $this->encabezado($persona) : ['nombre' => $perfilVisto->nombre, 'almacen' => null],
                'mis_casos' => null,
                'tableros' => null,
                'accesos' => [],
                'servicios' => [],
                'bloques' => [],
                'menu' => $this->menuBuscador($perfilId),
                // 13-dic: si salen las píldoras (permiso de quien mira), de quién es el Inicio que se ve (null = el suyo), los
                // perfiles que tiene a cargo el perfil que se ve (las píldoras del nivel) y sus personas (lista «Persona»).
                'ver_persona' => $permiso,
                'viendo' => $viendo,
                'hijos' => $permiso ? DB::select('SELECT * FROM crm.fn_profiles_a_cargo_hijos_listar(?)', [$perfilId]) : [],
                'personas' => $listaPersonas === null ? null : array_map(function ($p) {
                    return ['id' => (int) $p->id, 'nombre' => $p->nombre, 'almacen' => $p->almacen];
                }, $listaPersonas),
            ];

            foreach (DB::select('SELECT * FROM crm.fn_menu_inicio_perfil(?)', [$perfilId]) as $fila) {
                if ($fila->tipo === 'ACCESO') {
                    $url = ltrim(trim((string) $fila->url), '/');
                    if ($url === self::URL_MIS_CASOS) {
                        // 13-dic: con «Todos» no salen Mis Casos ni Mis tableros (son de una persona).
                        if ($persona !== null) {
                            $datos['mis_casos'] = $this->misCasos($persona->id, $desde, $hasta, $fila->url);
                        }
                    } elseif ($url === self::URL_TABLEROS) {
                        if ($persona !== null) {
                            $datos['tableros'] = $this->tableros($persona->id, $fila->url);
                        }
                    } else {
                        $datos['accesos'][] = ['id' => $fila->id, 'titulo' => $fila->titulo, 'url' => $fila->url, 'icon' => $fila->icon, 'modulo' => $fila->modulo];
                    }
                } elseif ($fila->tipo === 'SERVICIO') {
                    $datos['servicios'][] = ['id' => $fila->id, 'name' => $fila->name, 'titulo' => $fila->titulo, 'icon' => $fila->icon];
                } elseif (isset(self::BLOQUES[$fila->name])) {
                    if (self::BLOQUES[$fila->name]['con'] === 'equipo' && $ctx['equipo'] === null) {
                        $ctx['equipo'] = $this->equipo($perfilId);
                    }
                    $datos['bloques'][] = [
                        'name' => $fila->name,
                        'titulo' => $this->tituloBloque($fila, $ctx),
                        'area' => $fila->area_id === null ? null
                            : ['id' => (int) $fila->area_id, 'name' => $fila->area_name, 'titulo' => $fila->area_titulo, 'icon' => $fila->area_icon],
                        'datos' => $this->bloque($fila->name, $ctx, $desde, $hasta, $log),
                    ];
                }
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $datos));
        } catch (QueryException $e) {
            $mensaje = $this->mensajeError($e);
            if ($mensaje !== null) {
                return response()->json(RespuestaApi::returnResultado('error', $mensaje, ''));
            }
            $log->logError(InicioController::class, 'Error al cargar el Inicio, user_id: ' . ($usuario->id ?? '') . ', perfil: ' . json_encode($perfil) . ', ver: ' . json_encode($ver), $e);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar el Inicio', ''));
        } catch (\Throwable $th) {
            $log->logError(InicioController::class, 'Error al cargar el Inicio, user_id: ' . ($usuario->id ?? '') . ', perfil: ' . json_encode($perfil) . ', ver: ' . json_encode($ver), $th);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar el Inicio', ''));
        }
    }

    // 13-dic: las personas activas de un perfil de su cadena de «Tiene a cargo» (?perfil=). El permiso y la cadena los valida
    // crm.fn_inicio_personas_listar.
    // Version 1.1 (antes: todas las personas activas, sin ?perfil)
    public function personas(Request $request)
    {
        $log = new Funciones();
        $usuario = auth('api')->user();
        try {
            $perfilId = $this->enteroPositivo($request->query('perfil'));
            if ($perfilId === null) {
                return response()->json(RespuestaApi::returnResultado('error', self::MENSAJES_ERROR['INICIO_PERFIL_NO_ENCONTRADO'], ''));
            }
            $lista = DB::select('SELECT id, nombre, alias, perfil, almacen FROM crm.fn_inicio_personas_listar(?, ?)', [$usuario->id, $perfilId]);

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

    // 13-dic: solo un número entero entre 1 y el máximo de un integer de la base (ni texto, ni lista).
    private function enteroPositivo($valor): ?int
    {
        if (!is_string($valor)) {
            return null;
        }
        $n = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);

        return $n === false ? null : $n;
    }

    // 13-dic: si su perfil tiene marcada la fila «Ver el Inicio de otros perfiles» (crm.fn_inicio_ver_persona_permiso).
    private function puedeVerPersona($userId): bool
    {
        return (bool) DB::selectOne('SELECT crm.fn_inicio_ver_persona_permiso(?) AS ok', [$userId])->ok;
    }

    // 13-dic: «Crédito › Su equipo»: los perfiles de la cadena, sus nombres y cuántas personas tienen.
    private function equipo(int $perfilId): array
    {
        $e = DB::selectOne('SELECT array_to_json(e.perfiles) AS perfiles, array_to_json(e.nombres) AS nombres, e.personas
                              FROM crm.fn_profiles_a_cargo_equipo_buscar(?) e', [$perfilId]);

        return ['perfiles' => json_decode($e->perfiles, true) ?: [], 'nombres' => json_decode($e->nombres, true) ?: [], 'personas' => (int) $e->personas];
    }

    // 13-dic: el título de la fila; con «Todos» suma cuántas personas y en «Su equipo», qué perfiles y cuántas personas.
    private function tituloBloque($fila, array $ctx): string
    {
        $titulo = (string) $fila->titulo;
        $con = self::BLOQUES[$fila->name]['con'];
        if ($con === 'equipo' && count($ctx['equipo']['nombres']) > 0) {
            $nombres = array_slice($ctx['equipo']['nombres'], 0, 3);
            $resto = count($ctx['equipo']['nombres']) - count($nombres);
            $n = $ctx['equipo']['personas'];
            $titulo .= ': ' . implode(', ', $nombres) . ($resto > 0 ? ' y ' . $resto . ' más' : '')
                . ' (' . $n . ($n === 1 ? ' persona' : ' personas') . ' a cargo)';
        } elseif ($ctx['todos'] && in_array($con, ['personas', 'agencias'], true)) {
            $n = count($ctx['ids']);
            $titulo .= $n === 1 ? ' · 1 persona' : ' · las ' . $n . ' personas';
        }

        return $titulo;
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

    // 13-dic: un arreglo de enteros para la base ('{1,2,3}'); solo números, nunca texto de la petición.
    private function arregloEnteros(array $ids): string
    {
        return '{' . implode(',', array_map('intval', $ids)) . '}';
    }

    // Un bloque de indicadores. Si falla, sale con un aviso y los demás se ven igual.
    // 13-dic: con la persona o con todas las del perfil, sus almacenes o los perfiles que tiene a cargo (ver BLOQUES).
    private function bloque(string $name, array $ctx, string $desde, string $hasta, Funciones $log)
    {
        $b = self::BLOQUES[$name];
        try {
            if ($b['con'] === null) {
                $fila = DB::selectOne("SELECT {$b['funcion']}(?::date, ?::date) AS datos", [$desde, $hasta]);
            } elseif ($b['con'] === 'agencias') {
                if (count($ctx['agencias']) === 0) {
                    return ['aviso' => $ctx['todos'] ? 'Las personas de este perfil no tienen un almacén asignado.' : 'Su usuario no tiene un almacén asignado.'];
                }
                $fila = DB::selectOne("SELECT {$b['funcion']}(?::date, ?::date, ARRAY(SELECT jsonb_array_elements_text(?::jsonb))) AS datos",
                    [$desde, $hasta, json_encode(array_values($ctx['agencias']))]);
            } elseif ($b['con'] === 'todas') {
                $fila = DB::selectOne("SELECT {$b['funcion']}(?::date, ?::date, NULL::text[]) AS datos", [$desde, $hasta]);
            } elseif ($b['con'] === 'equipo') {
                if (count($ctx['equipo']['perfiles']) === 0) {
                    return ['aviso' => 'Este perfil todavía no tiene perfiles a cargo.'];
                }
                $fila = DB::selectOne("SELECT {$b['funcion']}(?::date, ?::date, NULL::bigint[], ?::integer[]) AS datos",
                    [$desde, $hasta, $this->arregloEnteros($ctx['equipo']['perfiles'])]);
            } elseif ($b['con'] === 'usuario') {
                $fila = DB::selectOne("SELECT {$b['funcion']}(?::date, ?::date, ?::bigint) AS datos", [$desde, $hasta, $ctx['persona_id']]);
            } else {
                if (count($ctx['ids']) === 0) {
                    return ['aviso' => 'Este perfil no tiene personas activas.'];
                }
                $fila = DB::selectOne("SELECT {$b['funcion']}(?::date, ?::date, ?::bigint[]) AS datos", [$desde, $hasta, $this->arregloEnteros($ctx['ids'])]);
            }

            // Sin «true»: así los objetos vacíos siguen saliendo como {} y no como [].
            return json_decode($fila->datos);
        } catch (\Throwable $th) {
            $log->logError(InicioController::class, 'Error en el bloque ' . $name . ' del Inicio, perfil_id: ' . $ctx['perfil_id'] . ', persona: ' . json_encode($ctx['persona_id']), $th);

            return ['aviso' => 'No se pudo cargar este indicador.'];
        }
    }
}
