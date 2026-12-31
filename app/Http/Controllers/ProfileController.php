<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Resources\crm\Funciones;
use App\Http\Resources\RespuestaApi;
use App\Http\Traits\FormatResponseTrait;
use App\Models\Menu;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\Profile;
use App\Models\Access;


class ProfileController extends Controller
{
    use FormatResponseTrait;

    // 13-dic: códigos de crm.fn_profiles_a_cargo_reemplazar (Perfiles › Inicio) → mensaje para el usuario.
    private const MENSAJES_ERROR = [
        'PERFIL_A_CARGO_CICLO' => 'Uno de los perfiles a cargo ya está por encima de este perfil en la cadena.',
        'PERFIL_A_CARGO_MISMO' => 'Un perfil no puede estar a cargo de sí mismo.',
        'PERFIL_A_CARGO_NO_EXISTE' => 'Uno de los perfiles a cargo no existe.',
    ];
    //  public function __construct() {
    //       $this->middleware('auth:api');
    // }

    public function list()
    {
        try {
            //$data = \App\Models\Profile::where('isactive', '1')->get();
            $sql = "SELECT * FROM hclinico.profiles where  isactive=1";
            $data = DB::select($sql);

            return $this->getOk($data);
        } catch (Exception $e) {
            return $this->getErrCustom($e->getMessage(), 'Error: la información no se logro conseguir: ');
        }
    }

    public function findById($id)
    {

        $profile = Profile::with(['access', 'access.menu'])->find($id);
        if (is_object($profile)) {
            $data = array(
                'code' => 200,
                'status' => 'success',
                // 'profile' => $profile,
                'data' => $profile,
            );
        } else {
            $data = array(
                'code' => 404,
                'status' => 'error',
                'message' => 'Error: Profile no existe',
            );
        }
        return response()->json($data, $data['code']);
    }

    // Version 2.0: el permiso se revisa con el perfil ACTUAL del usuario autenticado, el mismo con el que se arma el menú lateral, y no con
    // el que el navegador guardó al iniciar sesión: si le cambian el perfil, el menú y la validación no se contradicen.
    public function findByProgram($profile, $program)
    {
        $profile = auth('api')->user()->profile_id ?? $profile;

        /*$profile = Access::where([
                    ['profile_id','=',$profile],
                    ['menu_id','=',$program]
            ])->get();*/
        $profile = Access::with('menu')->whereHas('menu', function ($query) use ($program) {
            $query->where('name', $program);
        })->where([
                    ['profile_id', $profile]
                ])->get();

        if (is_object($profile)) {
            $data = array(
                'code' => 200,
                'status' => 'success',
                'profile' => $profile,
            );
        } else {
            $data = array(
                'code' => 404,
                'status' => 'error',
                'message' => 'Error: Profile no existe',
            );
        }
        return response()->json($data, $data['code']);
    }

    public function findByUser($userid)
    {
        $sql = "SELECT u.id,u.name,u.surname,u.login,u.profile_id,
                    a.menu_id,
                    m.module,m.name,m.url,m.icon,
                    a.create,a.edit,a.delete,a.report,a.cerrar_actividad,a.cerrar_reagendar_actividad,a.audit,a.solicitud_credito,a.revertir,a.rutaje,a.canal_cliente,a.ejecutar,a.ver_costos
                FROM crm.users u
                INNER JOIN access a on u.profile_id=a.profile_id
                INNER JOIN menu m on a.menu_id=m.id
                where  u.id=?
                ORDER BY m.orden, m.id";

        try {
            $accesos = DB::select($sql, [$userid]);
            $data = array(
                'code' => 200,
                'status' => 'success',
                'data' => $accesos
            );
        } catch (Exception $e) {
            $data = array(
                'code' => 400,
                'status' => 'error',
                'message' => 'Error: No se obtener los permisos del usuario',
                'error' => $e,
            );
        }
        return response()->json($data, $data['code']);
    }

    // JUAN PERFILES

    public function all()
    {
        try {
            $data = Profile::orderBy('name', 'asc')->get();

            // Especificar las propiedades que representan fechas en tu objeto
            $dateFields = ['created_at', 'updated_at'];
            // Utilizar la función map para transformar y obtener una nueva colección
            $data->map(function ($item) use ($dateFields) {
                $funciones = new Funciones();
                $funciones->formatoFechaItem($item, $dateFields);
                return $item;
            });

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con exito', $data));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    public function create(Request $request)
    {
        if (!$this->tienePermisoPerfiles('create')) {
            return response()->json(RespuestaApi::returnResultado('error', 'No tiene permiso para crear perfiles', ''));
        }

        try {
            $error = null;
            $exitoso = null;

            DB::transaction(function () use ($request, &$error, &$exitoso) {

                // Verificamos si ya existe un perfil con el mismo nombre
                $existingProfile = Profile::where('name', $request->name)->first();

                if ($existingProfile) {
                    $error = 'Ya EXISTE un perfil con el mismo nombre';
                    return null;
                } else {
                    $profile = Profile::create([
                        'name' => $request->name,
                        'isactive' => $request->isactive,
                    ]);

                    // Crear los accesos del perfil
                    foreach ($request->access as $accessData) {
                        $accessData['profile_id'] = $profile->id;
                        Access::create($accessData);
                    }

                    $this->guardarTiposCasoPerfil($request, $profile->id);
                    $this->guardarPerfilesACargo($request, $profile->id);
                    $this->registrarAuditoriaPerfil($request, $profile->id, 'INSERT', null);

                    $exitoso = Profile::orderBy('id', 'asc')->get();

                    // Especificar las propiedades que representan fechas en tu objeto
                    $dateFields = ['created_at', 'updated_at'];
                    // Utilizar la función map para transformar y obtener una nueva colección
                    $exitoso->map(function ($item) use ($dateFields) {
                        $funciones = new Funciones();
                        $funciones->formatoFechaItem($item, $dateFields);
                        return $item;
                    });

                    return null;
                }
            });

            if ($error) {
                return response()->json(RespuestaApi::returnResultado('error', $error, ''));
            } else {
                return response()->json(RespuestaApi::returnResultado('success', 'Se guardó con éxito', $exitoso));
            }
        } catch (Exception $e) {
            // 13-dic: si lo frenó la función de perfiles a cargo, su mensaje.
            $mensaje = $this->mensajeError($e);
            if ($mensaje !== null) {
                return response()->json(RespuestaApi::returnResultado('error', $mensaje, ''));
            }
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    // Version 2.0: los menús traen padre_id, orden y es_grupo para el árbol de la matriz. Un grupo no tiene permisos: va
    // solo para armar el árbol y el front no le pone switches ni lo manda al guardar. Una sola consulta de accesos.
    public function buscarAccesosByProfileId(Request $request, $profile_id)
    {
        try {
            $menus = Menu::fromQuery('SELECT * FROM crm.fn_menu_arbol_listar() ORDER BY posicion');
            // Si un perfil tiene dos filas del mismo menú, manda la más antigua (keyBy se queda con la última).
            $accesos = Access::where('profile_id', $profile_id)->orderBy('id', 'desc')->get()->keyBy('menu_id');

            $accesosPerfil = [];

            foreach ($menus as $menuData) {
                $acceso = $accesos->get($menuData['id']);

                if ($acceso) {
                    // Agregamos el acceso al array, como hacer un push en el front angular
                    $acceso->setRelation('menu', $menuData);
                    $accesosPerfil[] = $acceso;
                } else {
                    // Si no se encuentra un acceso de un menu, creamos uno default
                    $defaultAccess = [
                        'id' => null,
                        'profile_id' => $profile_id,
                        'menu_id' => $menuData['id'],
                        'view' => 0,
                        'create' => 0,
                        'edit' => 0,
                        'delete' => 0,
                        'report' => 0,
                        'ejecutar' => 0,
                        'cerrar_actividad' => 0,
                        'cerrar_reagendar_actividad' => 0,
                        'audit' => 0,
                        'solicitud_credito' => 0,
                        'revertir' => 0,
                        'rutaje' => 0,
                        'canal_cliente' => 0,
                        'activo_inactivo' => 0,
                        'lista_negra' => 0,
                        'ver_costos' => 0,
                        'aprobado' => 0,
                        'inicio' => 0,
                        'created_at' => null,
                        'updated_at' => null,
                        'menu' => $menuData // Agregar el objeto Menu relacionado
                    ];
                    $accesosPerfil[] = (object) $defaultAccess;
                }
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con exito', $accesosPerfil));
        } catch (Exception $e) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    public function edit(Request $request, $id)
    {
        if (!$this->tienePermisoPerfiles('edit')) {
            return response()->json(RespuestaApi::returnResultado('error', 'No tiene permiso para editar perfiles', ''));
        }

        try {
            $error = null;
            $exitoso = null;

            DB::transaction(function () use ($id, $request, &$error, &$exitoso) {

                // Verificar si ya existe un perfil con el mismo nombre
                $existingProfile = Profile::where('name', $request->name)
                    ->where('id', '!=', $id) // Excluye el perfil que estás editando
                    ->first();

                if ($existingProfile) {
                    $error = 'Ya EXISTE un perfil con el mismo nombre';
                    return null;
                    // return response()->json(RespuestaApi::returnResultado('error', 'El Perfil ya existe', ''));
                } else {

                    $perfil = Profile::findOrFail($id);

                    // Foto antes de tocar nada, para el diff de la auditoría.
                    $fotoAntes = $this->fotoAuditoriaPerfil($perfil->id);

                    $perfil->update($request->all());

                    //eliminos los access actuales
                    Access::where('profile_id', $id)->delete();

                    // Crear los accesos del perfil
                    foreach ($request->access as $accessData) {
                        $accessData['profile_id'] = $perfil->id;
                        Access::create($accessData);
                    }

                    $this->guardarTiposCasoPerfil($request, $perfil->id);
                    $this->guardarPerfilesACargo($request, $perfil->id);
                    $this->registrarAuditoriaPerfil($request, $perfil->id, 'UPDATE', $fotoAntes);

                    $exitoso = Profile::orderBy('id', 'asc')->get();

                    // Especificar las propiedades que representan fechas en tu objeto
                    $dateFields = ['created_at', 'updated_at'];
                    // Utilizar la función map para transformar y obtener una nueva colección
                    $exitoso->map(function ($item) use ($dateFields) {
                        $funciones = new Funciones();
                        $funciones->formatoFechaItem($item, $dateFields);
                        return $item;
                    });

                    return null;
                }
            });

            if ($error) {
                return response()->json(RespuestaApi::returnResultado('error', $error, ''));
            } else {
                return response()->json(RespuestaApi::returnResultado('success', 'Se guardó con éxito', $exitoso));
            }

        } catch (Exception $e) {
            // 13-dic: si lo frenó la función de perfiles a cargo, su mensaje.
            $mensaje = $this->mensajeError($e);
            if ($mensaje !== null) {
                return response()->json(RespuestaApi::returnResultado('error', $mensaje, ''));
            }
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e->getMessage()));
        }
    }

    // Los perfiles no se eliminan, solo se desactivan (el botón Eliminar del listado quedó comentado).
    public function deleteProfile(Request $request, $id)
    {
        return response()->json(RespuestaApi::returnResultado('error', 'Los perfiles no se eliminan: desactívelo desde Editar.', ''));

        // try {
        //     $data = DB::transaction(function () use ($id) {
        //         $profile = Profile::findOrFail($id);

        //         // Verificar si existen usuarios relacionados con este perfil
        //         if (User::where('profile_id', $profile->id)->exists()) {
        //             return response()->json(RespuestaApi::returnResultado('error', 'No se puede eliminar este perfil porque ya esta asignado a un usuario', ''));
        //         }

        //         // Elimina el perfil y sus registros relacionados
        //         $profile->access()->delete();
        //         $profile->delete();

        //         return $profile;
        //     });
        //     return response()->json(RespuestaApi::returnResultado('success', 'Se eliminó con éxito', $data));
        // } catch (Exception $e) {
        //     return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        // }
    }

    public function clonProfile(Request $request)
    {
        if (!$this->tienePermisoPerfiles('create')) {
            return response()->json(RespuestaApi::returnResultado('error', 'No tiene permiso para clonar perfiles', ''));
        }

        try {
            $error = null;
            $exitoso = null;

            DB::transaction(function () use ($request, &$error, &$exitoso) {

                // Verificar si ya existe un perfil con el mismo nombre
                $existingProfile = Profile::where('name', $request->name)->first();

                if ($existingProfile) {
                    $error = 'Ya EXISTE un perfil con el mismo nombre';
                    return null;
                } else {

                    $profile = Profile::create([
                        'name' => $request->name,
                        'isactive' => $request->isactive,
                    ]);

                    // Crear los accesos del perfil
                    foreach ($request->access as $accessData) {
                        $accessData['profile_id'] = $profile->id;
                        Access::create($accessData);
                    }

                    // El request trae el id del perfil de origen: la auditoría anota de cuál salió.
                    $this->guardarTiposCasoPerfil($request, $profile->id);
                    $this->guardarPerfilesACargo($request, $profile->id);
                    $this->registrarAuditoriaPerfil($request, $profile->id, 'INSERT', null, (int) $request->input('id') ?: null);

                    $exitoso = Profile::orderBy('id', 'asc')->get();

                    // Especificar las propiedades que representan fechas en tu objeto
                    $dateFields = ['created_at', 'updated_at'];
                    // Utilizar la función map para transformar y obtener una nueva colección
                    $exitoso->map(function ($item) use ($dateFields) {
                        $funciones = new Funciones();
                        $funciones->formatoFechaItem($item, $dateFields);
                        return $item;
                    });

                    return null;
                }
            });

            if ($error) {
                return response()->json(RespuestaApi::returnResultado('error', $error, ''));
            } else {
                return response()->json(RespuestaApi::returnResultado('success', 'Se guardó con éxito', $exitoso));
            }

        } catch (Exception $e) {
            // 13-dic: si lo frenó la función de perfiles a cargo, su mensaje.
            $mensaje = $this->mensajeError($e);
            if ($mensaje !== null) {
                return response()->json(RespuestaApi::returnResultado('error', $mensaje, ''));
            }
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $e));
        }
    }

    // Listado paginado de perfiles (grid de profile-list), mismo estándar que el de usuarios.
    // Sin busqueda -> crm.fn_perfil_listar_paginacion | con busqueda -> crm.fn_perfil_buscar_paginacion
    public function listarPerfiles(Request $request)
    {
        try {
            $pagina = max((int) $request->query('pagina', 1), 1);
            $tamanio = max((int) $request->query('tamanio', 10), 1);
            $busqueda = trim((string) $request->query('busqueda', ''));

            if ($busqueda !== '') {
                $registros = DB::select('SELECT * FROM crm.fn_perfil_buscar_paginacion(?, ?, ?)', [$pagina, $tamanio, $busqueda]);
            } else {
                $registros = DB::select('SELECT * FROM crm.fn_perfil_listar_paginacion(?, ?)', [$pagina, $tamanio]);
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Perfiles listados con éxito', [
                'registros' => $registros,
                'total' => (int) ($registros[0]->total_registros ?? 0),
                'pagina' => $pagina,
                'tamanio' => $tamanio,
            ]));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron listar los perfiles', $th->getMessage()));
        }
    }

    // Tipos de caso con la marca del perfil, para la fila "Todos los casos" de la matriz. Perfil 0 = Nuevo.
    public function tiposCasoPerfil($profile_id)
    {
        try {
            $tipos = DB::select('SELECT * FROM crm.fn_perfil_tipo_caso_listar(?)', [(int) $profile_id]);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $tipos));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron listar los tipos de caso', $th->getMessage()));
        }
    }

    // 13-dic: Perfiles › Inicio: los perfiles que puede tener a cargo (con su marca), los que harían un círculo y de quién
    // está a cargo (crm.fn_profiles_a_cargo_listar). Perfil 0 = Nuevo.
    // Version 1.0
    public function perfilesACargo($profile_id)
    {
        try {
            $id = (int) $profile_id;
            $fila = DB::selectOne('SELECT crm.fn_profiles_a_cargo_listar(?::integer) AS datos', [$id > 0 ? $id : null]);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', json_decode($fila->datos)));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron listar los perfiles a cargo', $th->getMessage()));
        }
    }

    // 13-dic: Configuración › Jerarquía de perfiles: los perfiles activos con sus personas, a quiénes tienen a cargo y si ven
    // el Inicio de los de abajo (crm.fn_profiles_a_cargo_arbol_listar).
    // Version 1.0
    public function jerarquia()
    {
        try {
            if (!$this->tienePermisoJerarquia('ejecutar')) {
                return response()->json(RespuestaApi::returnResultado('error', 'No tiene permiso para ver la jerarquía de perfiles.', null));
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $this->arbolJerarquia()));
        } catch (\Throwable $th) {
            (new Funciones())->logError(ProfileController::class, 'Error al listar la jerarquía de perfiles', $th);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar la jerarquía de perfiles.', null));
        }
    }

    // 13-dic: Jerarquía de perfiles: un perfil (jefes, quiénes lo pueden ver y sus personas) y en candidatos los perfiles que
    // puede tener a cargo con su marca, así la pantalla hace una sola petición por perfil elegido.
    // Version 1.0
    public function jerarquiaDetalle($id)
    {
        try {
            if (!$this->tienePermisoJerarquia('ejecutar')) {
                return response()->json(RespuestaApi::returnResultado('error', 'No tiene permiso para ver la jerarquía de perfiles.', null));
            }
            $perfilId = $this->perfilJerarquia($id);
            if ($perfilId === null) {
                return response()->json(RespuestaApi::returnResultado('error', 'El perfil no existe.', null));
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $this->detalleJerarquia($perfilId)));
        } catch (\Throwable $th) {
            (new Funciones())->logError(ProfileController::class, 'Error al buscar la jerarquía del perfil: ' . json_encode($id), $th);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar la jerarquía del perfil.', null));
        }
    }

    // 13-dic: Jerarquía de perfiles: solo las personas activas de un perfil, para abrirlas en «Tiene a cargo»
    // (crm.fn_profiles_a_cargo_personas_listar).
    // Version 1.0
    public function jerarquiaPersonas($id)
    {
        try {
            if (!$this->tienePermisoJerarquia('ejecutar')) {
                return response()->json(RespuestaApi::returnResultado('error', 'No tiene permiso para ver la jerarquía de perfiles.', null));
            }
            $perfilId = $this->perfilJerarquia($id);
            if ($perfilId === null) {
                return response()->json(RespuestaApi::returnResultado('error', 'El perfil no existe.', null));
            }
            $fila = DB::selectOne('SELECT crm.fn_profiles_a_cargo_personas_listar(?::integer) AS datos', [$perfilId]);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', json_decode($fila->datos)));
        } catch (\Throwable $th) {
            (new Funciones())->logError(ProfileController::class, 'Error al listar las personas del perfil: ' . json_encode($id), $th);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron cargar las personas del perfil.', null));
        }
    }

    // 13-dic: Jerarquía de perfiles: reemplaza los perfiles a cargo (círculos y él mismo los frena crm.fn_profiles_a_cargo_reemplazar),
    // deja la auditoría del perfil y devuelve el árbol y el detalle ya guardados.
    // Version 1.0
    public function jerarquiaGuardar(Request $request, $id)
    {
        try {
            if (!$this->tienePermisoJerarquia('edit')) {
                return response()->json(RespuestaApi::returnResultado('error', 'No tiene permiso para modificar la jerarquía de perfiles.', null));
            }
            $perfilId = $this->perfilJerarquia($id);
            if ($perfilId === null) {
                return response()->json(RespuestaApi::returnResultado('error', 'El perfil no existe.', null));
            }
            if (!is_array($request->input('a_cargo'))) {
                return response()->json(RespuestaApi::returnResultado('error', 'Faltan los perfiles a cargo.', null));
            }

            // 13-dic: el árbol y el detalle se leen dentro de la transacción: si algo falla, no queda nada guardado.
            $datos = DB::transaction(function () use ($request, $perfilId) {
                $fotoAntes = $this->fotoAuditoriaPerfil($perfilId);
                $this->guardarPerfilesACargo($request, $perfilId);
                $this->registrarAuditoriaPerfil($request, $perfilId, 'UPDATE', $fotoAntes);

                return ['arbol' => $this->arbolJerarquia(), 'detalle' => $this->detalleJerarquia($perfilId)];
            });

            return response()->json(RespuestaApi::returnResultado('success', 'Se guardó con éxito', $datos));
        } catch (\Throwable $th) {
            // 13-dic: si lo frenó la función de perfiles a cargo, su mensaje; si no, el error al log y un mensaje genérico.
            $mensaje = $th instanceof Exception ? $this->mensajeError($th) : null;
            if ($mensaje !== null) {
                return response()->json(RespuestaApi::returnResultado('error', $mensaje, null));
            }
            (new Funciones())->logError(ProfileController::class, 'Error al guardar la jerarquía del perfil: ' . json_encode($id), $th);

            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo guardar la jerarquía.', null));
        }
    }

    // Auditoría de UN perfil (modal del listado): resumen y eventos de auditoria.logs_cambios, módulo PERFILES.
    public function perfilAuditoria(Request $request)
    {
        if (!$this->tienePermisoPerfiles('audit')) {
            return response()->json(RespuestaApi::returnResultado('error', 'No tiene permiso para ver la auditoría de perfiles', null));
        }

        try {
            $profileId = (int) $request->query('profile_id', 0);
            $pagina = max((int) $request->query('pagina', 1), 1);
            $tamanio = max((int) $request->query('tamanio', 10), 1);
            $busqueda = trim((string) $request->query('busqueda', ''));

            if ($profileId <= 0) {
                return response()->json(RespuestaApi::returnResultado('error', 'Perfil no válido', null));
            }

            $resumen = DB::selectOne('SELECT * FROM crm.fn_perfil_auditoria_resumen(?)', [$profileId]);
            $eventos = DB::select('SELECT * FROM crm.fn_perfil_auditoria_listar_paginacion(?, ?, ?, ?)', [$profileId, $pagina, $tamanio, $busqueda]);

            return response()->json(RespuestaApi::returnResultado('success', 'Auditoría cargada con éxito', [
                'resumen' => $resumen,
                'eventos' => $eventos,
                'total' => (int) ($eventos[0]->total_registros ?? 0),
                'pagina' => $pagina,
                'tamanio' => $tamanio,
            ]));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar la auditoría del perfil', $th->getMessage()));
        }
    }

    // Permisos del menú Perfiles (crm.menu.name = 'PROFILES') del usuario que hace la petición.
    private function tienePermisoPerfiles($accion)
    {
        return Access::where('profile_id', auth()->user()->profile_id)
            ->where($accion, 1)
            ->whereHas('menu', function ($query) {
                $query->where('name', 'PROFILES');
            })
            ->exists();
    }

    // Sin tipos_caso en el request no se tocan, así nada los borra por accidente.
    private function guardarTiposCasoPerfil(Request $request, $profileId)
    {
        if (!$request->has('tipos_caso')) {
            return;
        }

        $ids = array_values(array_unique(array_map('intval', (array) $request->input('tipos_caso', []))));

        DB::select('SELECT crm.fn_perfil_tipo_caso_reemplazar(?, ?::jsonb)', [$profileId, json_encode($ids)]);
    }

    // 13-dic: Perfiles › Inicio: sin a_cargo en el request no se tocan. Las validaciones (círculos, él mismo) van en la función.
    private function guardarPerfilesACargo(Request $request, $profileId)
    {
        if (!$request->has('a_cargo')) {
            return;
        }

        $ids = array_values(array_unique(array_map('intval', (array) $request->input('a_cargo', []))));

        DB::select('SELECT crm.fn_profiles_a_cargo_reemplazar(?, ?::jsonb, ?::jsonb)', [
            $profileId,
            json_encode($ids),
            json_encode($this->contextoAuditoriaForense($request)),
        ]);
    }

    // 13-dic: el código que levantó la función (MENSAJES_ERROR), o null si es otro error.
    private function mensajeError(Exception $e): ?string
    {
        foreach (self::MENSAJES_ERROR as $codigo => $mensaje) {
            if (strpos($e->getMessage(), $codigo) !== false) {
                return $mensaje;
            }
        }

        return null;
    }

    // 13-dic: Jerarquía de perfiles: la bandera (ejecutar o edit) del menú JERARQUIA-PERFILES del usuario, con crm.fn_access_verificar.
    private function tienePermisoJerarquia(string $bandera): bool
    {
        $fila = DB::selectOne('SELECT crm.fn_access_verificar(?::bigint, ?::text, ?::text) AS ok', [auth('api')->user()->id, 'JERARQUIA-PERFILES', $bandera]);

        return $fila !== null && $fila->ok === true;
    }

    // 13-dic: el id de la ruta si es un entero positivo (hasta 2147483647) de un perfil que existe; si no, null.
    private function perfilJerarquia($id): ?int
    {
        if (!ctype_digit((string) $id) || (int) $id < 1 || (int) $id > 2147483647) {
            return null;
        }

        return Profile::whereKey((int) $id)->exists() ? (int) $id : null;
    }

    // 13-dic: sin «true» en json_decode, así los objetos siguen saliendo como objetos y los arreglos vacíos como [].
    private function arbolJerarquia()
    {
        return json_decode(DB::selectOne('SELECT crm.fn_profiles_a_cargo_arbol_listar() AS datos')->datos);
    }

    // 13-dic: el detalle del perfil más candidatos (los perfiles de crm.fn_profiles_a_cargo_listar), en una sola consulta.
    private function detalleJerarquia(int $perfilId)
    {
        $fila = DB::selectOne("SELECT crm.fn_profiles_a_cargo_detalle_buscar(?::integer) || jsonb_build_object('candidatos', crm.fn_profiles_a_cargo_listar(?::integer) -> 'perfiles') AS datos", [$perfilId, $perfilId]);

        return json_decode($fila->datos);
    }

    // Foto del perfil (nombre, estado, permisos por menú y tipos de caso) para la auditoría; null si no existe.
    private function fotoAuditoriaPerfil($profileId)
    {
        return DB::selectOne('SELECT crm.fn_perfil_auditoria_armar_foto(?) AS foto', [$profileId])->foto;
    }

    // Una fila por alta, clon o edición en auditoria.logs_cambios (módulo PERFILES); la foto de después la arma la función.
    private function registrarAuditoriaPerfil(Request $request, $profileId, $operacion, $fotoAntes, $clonadoDe = null)
    {
        DB::select('SELECT crm.fn_perfil_auditoria_registrar(?, ?, ?::jsonb, ?::integer, ?::jsonb)', [
            $profileId,
            $operacion,
            $fotoAntes,
            $clonadoDe,
            json_encode($this->contextoAuditoriaForense($request)),
        ]);
    }

    // Quién, desde dónde y en qué request, igual que en usuarios y clientes.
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
