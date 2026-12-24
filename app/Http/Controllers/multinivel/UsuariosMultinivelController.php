<?php

namespace App\Http\Controllers\multinivel;

use App\Http\Controllers\Controller;
use App\Http\Controllers\User\UserController;
use App\Http\Resources\RespuestaApi;
use App\Http\Traits\PermisoMenuTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Multinivel > usuarios: registrar corredores desde Árbol de corredores (botón + de cada fila), editarlos (botón Editar) y
// las listas de su formulario.
// Crear el usuario usa la MISMA lógica de Configuración > Usuarios (UserController::crearUsuario): crm.users, horario,
// multinivel.fn_corredor_registrar, auditoría y correo; aquí solo se fija lo que es de un corredor.
class UsuariosMultinivelController extends Controller
{
    use PermisoMenuTrait;

    private const MENU = 'ARBOL-CORREDORES';
    private const PERFIL_MULTINIVEL = 'MULTINIVEL';
    // Tipo de usuario USUARIO COMÚN (el mismo que pone el formulario de Usuarios a DROPSHIPPING y MULTINIVEL)
    private const USUARIO_COMUN = 4;

    public function __construct()
    {
        $this->middleware('auth:api');
    }

    // Registra un corredor debajo de otro, con perfil MULTINIVEL y tipo USUARIO COMÚN fijos, sin Dynamo, departamento,
    // agencia, bodega ni tableros. Solo se toman los campos del formulario de corredor (lo demás que llegue se descarta).
    // Si registra un corredor, el padre es siempre él (se ignora la cédula que llegue).
    public function registrarCorredor(Request $request)
    {
        if (!$this->tienePermiso(self::MENU, 'create')) {
            return response()->json(RespuestaApi::returnResultado('error', 'No tiene permiso para registrar corredores', ''));
        }

        $perfilId = DB::table('crm.profiles')->whereRaw('upper(btrim(name)) = ?', [self::PERFIL_MULTINIVEL])->value('id');
        if (!$perfilId) {
            return response()->json(RespuestaApi::returnResultado('error', 'No existe el perfil MULTINIVEL', ''));
        }

        // Con documentos llega como multipart: 'datos' (JSON) y 'documentos[]'; los archivos siguen en el request
        UserController::leerFormularioConArchivos($request);

        $sesion = auth()->user();
        $corredor = array_intersect_key((array) $request->input('corredor', []), array_flip(['banco', 'banco_otro', 'cuenta', 'tipo_cuenta', 'patrocinador_cedula']));

        // Un corredor en la sesión registra siempre debajo de él: se ignora la cédula del padre que llegue
        $esCorredor = DB::selectOne('SELECT multinivel.fn_corredor_buscar(?) IS NOT NULL AS es', [$sesion->id])->es;
        if ($esCorredor) {
            $corredor['patrocinador_cedula'] = trim((string) $sesion->cedula);
        }

        $request->replace($request->only(['cedula', 'name', 'surname', 'phone', 'email', 'usu_alias', 'password', 'enviar_credenciales']) + [
            'profile_id' => $perfilId,
            'usu_tipo' => self::USUARIO_COMUN,
            'usu_tipo_analista' => 1,
            'estado' => true,
            'dep_id' => null,
            'alm_id' => null,
            'bod_id' => null,
            'crear_dynamo' => false,
            'corredor' => $corredor,
        ]);

        // Sin la lista de usuarios en la respuesta: un corredor no debe verla
        return app(UserController::class)->crearUsuario($request, false);
    }

    // Datos para el formulario Editar corredor (botón Editar de cada fila): los del usuario, los de corredor y los documentos.
    // La base revisa que un corredor solo edite a él y a los de su red.
    public function corredorParaEditar($userId)
    {
        if (!$this->tienePermiso(self::MENU, 'edit')) {
            return response()->json(RespuestaApi::returnResultado('error', 'No tiene permiso para editar corredores', ''));
        }

        try {
            $data = json_decode(DB::selectOne('SELECT multinivel.fn_corredor_datos(?, ?) AS data', [auth()->id(), (int) $userId])->data);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', $this->mensajeError($th, 'No se pudieron cargar los datos del corredor'), ''));
        }
    }

    // Edita un corredor con la MISMA lógica de Configuración > Usuarios > Editar (UserController::actualizarUsuario). Solo se
    // toman los campos del formulario de corredor; la cédula, el perfil y el padre se quedan como están (el padre se cambia
    // moviendo en el árbol), y lo demás del usuario (estado, agencia, bodega, tableros) no se toca.
    // La contraseña vacía no se cambia.
    public function editarCorredor(Request $request, $userId)
    {
        if (!$this->tienePermiso(self::MENU, 'edit')) {
            return response()->json(RespuestaApi::returnResultado('error', 'No tiene permiso para editar corredores', ''));
        }

        try {
            $actual = json_decode(DB::selectOne('SELECT multinivel.fn_corredor_datos(?, ?) AS data', [auth()->id(), (int) $userId])->data);
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', $this->mensajeError($th, 'No se pudo editar el corredor'), ''));
        }

        UserController::leerFormularioConArchivos($request);

        $corredor = array_intersect_key((array) $request->input('corredor', []), array_flip(['banco', 'banco_otro', 'cuenta', 'tipo_cuenta']));
        $corredor['patrocinador_cedula'] = $actual->corredor->patrocinador_cedula ?? null;

        $campos = ['name', 'surname', 'phone', 'email', 'usu_alias', 'enviar_credenciales', 'documentos_quitados'];
        if ($request->filled('password')) {
            $campos[] = 'password';
        }

        $request->replace($request->only($campos) + [
            'cedula' => $actual->cedula,
            'profile_id' => $actual->profile_id,
            'corredor' => $corredor,
        ]);

        return app(UserController::class)->actualizarUsuario($request, (int) $userId);
    }

    // Errores de la base con mensaje para la pantalla
    private function mensajeError(\Throwable $th, string $porDefecto): string
    {
        foreach ([
            'CORREDOR_FUERA_DE_RED' => 'Solo puede editar a los corredores de su red.',
            'CORREDOR_NO_EXISTE' => 'El usuario no es corredor del árbol.',
        ] as $codigo => $mensaje) {
            if (strpos($th->getMessage(), $codigo) !== false) {
                return $mensaje;
            }
        }

        return $porDefecto;
    }

    // Precarga del formulario por cédula, igual que en Usuarios (crm.fn_usuario_buscar_por_cedula: si es válida, la persona
    // de Dynamo, su empleado y los usuarios del CRM con esa cédula), con el permiso crear de ARBOL-CORREDORES.
    public function buscarPorCedula($cedula)
    {
        if (!$this->tienePermiso(self::MENU, 'create')) {
            return response()->json(RespuestaApi::returnResultado('error', 'No tiene permiso para registrar corredores', ''));
        }

        try {
            $data = json_decode(DB::selectOne('SELECT crm.fn_usuario_buscar_por_cedula(?) AS data', [$cedula])->data);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'Error', $th->getMessage()));
        }
    }

    // Listas del bloque de corredor (bancos y tipos de cuenta) para el formulario de registrar corredor: con el permiso crear de
    // ARBOL-CORREDORES (las de Usuarios piden el permiso de Usuarios, que los corredores no tienen).
    public function catalogos()
    {
        try {
            if (!$this->tienePermiso(self::MENU, 'create')) {
                return response()->json(RespuestaApi::returnResultado('error', 'El perfil no tiene permiso para registrar corredores.', null));
            }

            $data = json_decode(DB::selectOne('SELECT multinivel.fn_corredor_catalogos() AS data')->data);

            return response()->json(RespuestaApi::returnResultado('success', 'Se listo con éxito', $data));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron cargar las listas de multinivel', $th->getMessage()));
        }
    }
}
