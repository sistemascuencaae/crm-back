<?php

namespace App\Http\Controllers\inventarios;

use App\Http\Controllers\Controller;
use App\Http\Resources\RespuestaApi;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

// Inventarios > Proveedores (dropshipping, primer paso): en qué tipos de producto puede ofrecer cada proveedor.
// Los proveedores son los del ERP (public.cliente con cli_tipocli = 2, solo se leen). Las reglas y la auditoría
// (auditoria.logs_cambios, módulo PROVEEDORES) viven en las funciones inventarios.fn_proveedor*
// (database/sql/ProveedorController/proveedores_tipos_producto.sql y proveedores_por_tipo.sql).
// La pantalla va por tipo: árbol de tipos a la izquierda, proveedores del tipo a la derecha; en un tipo transaccional
// se agregan o quitan proveedores. Los tipos de un proveedor también se editan en su modal (árbol con casillas).
class ProveedorController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:api');
    }

    // Código que lanza la función PG -> mensaje para el usuario.
    private const MENSAJES_ERROR = [
        'REQUIERE_USUARIO' => 'No se identificó al usuario que realiza el cambio.',
        'CAMPO_INVALIDO:cli_id' => 'El proveedor no es válido.',
        'PROVEEDOR_NO_EXISTE' => 'El proveedor no existe.',
        'PROVEEDOR_INACTIVO' => 'El proveedor está inactivo: solo se le pueden quitar tipos.',
        'CAMPO_INVALIDO:tpr_ids' => 'La lista de tipos de producto no es válida.',
        'TIPO_NO_EXISTE' => 'Uno de los tipos de producto no existe.',
        'TIPO_NO_TRANSACCIONAL' => 'Solo se pueden asignar tipos transaccionales (último nivel, activos y con movimiento).',
        'CAMPO_INVALIDO:tpr_id' => 'El tipo de producto no es válido.',
        'CAMPO_INVALIDO:cli_ids' => 'Elija al menos un proveedor.',
        // Al cambiar sus tipos se recalcula el costo de negociación de sus productos (dropshipping).
        'PRODUCTO_BLOQUEADO' => 'Un producto del proveedor está abierto en edición en Dynamo. Intente de nuevo en unos minutos.',
        'USUARIO_SIN_DYNAMO' => 'Su usuario no tiene usuario en Dynamo: no se puede registrar la bitácora del costo de negociación.',
    ];

    private const REGLAS_TIPOS = [
        'tpr_ids' => 'present|array|max:1000',
        'tpr_ids.*' => 'integer|min:1',
    ];

    // Árbol de todos los tipos (diseño de Inventarios > Productos) con cuántos proveedores tiene cada rama y si es
    // transaccional (ahí se agregan proveedores).
    public function arbolTiposProveedores()
    {
        try {
            $registros = DB::select('SELECT * FROM inventarios.fn_proveedores_tipos_arbol()');

            return response()->json(RespuestaApi::returnResultado('success', 'Árbol de tipos cargado con éxito', ['registros' => $registros]));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar el árbol de tipos', $th->getMessage()));
        }
    }

    // Proveedores asignados al tipo elegido (toda su rama; sin tpr_id, los asignados a cualquier tipo).
    // GET ?tpr_id=&pagina=&tamanio=&busqueda=
    public function listProveedoresPorTipo(Request $request)
    {
        try {
            [$pagina, $tamanio, $busqueda] = $this->paginacion($request, 20);
            $tprId = (int) $request->query('tpr_id', 0);

            $registros = DB::select('SELECT * FROM inventarios.fn_proveedores_por_tipo_listar_paginacion(?, ?, ?, ?)', [$tprId > 0 ? $tprId : null, $pagina, $tamanio, $busqueda]);

            return $this->respuestaLista($registros, $pagina, $tamanio);
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron listar los proveedores', $th->getMessage()));
        }
    }

    // Modal "Añadir proveedor": proveedores activos que todavía no tienen el tipo. GET ?tpr_id=&pagina=&tamanio=&busqueda=
    public function listProveedoresDisponiblesTipo(Request $request)
    {
        try {
            [$pagina, $tamanio, $busqueda] = $this->paginacion($request, 10);
            $tprId = (int) $request->query('tpr_id', 0);

            if ($tprId <= 0) {
                return response()->json(RespuestaApi::returnResultado('error', 'Elija un tipo de producto.', null));
            }

            $registros = DB::select('SELECT * FROM inventarios.fn_proveedores_disponibles_tipo_listar_paginacion(?, ?, ?, ?)', [$tprId, $pagina, $tamanio, $busqueda]);

            return $this->respuestaLista($registros, $pagina, $tamanio);
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron listar los proveedores', $th->getMessage()));
        }
    }

    // Agrega los proveedores elegidos a un tipo transaccional. { cli_ids: [...] }
    public function agregarProveedoresTipo(Request $request, $tprId)
    {
        $validator = Validator::make($request->all(), [
            'cli_ids' => 'required|array|min:1|max:200',
            'cli_ids.*' => 'integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', 'Datos inválidos: ' . $validator->errors()->first(), $validator->errors()));
        }

        try {
            $resultado = DB::selectOne('SELECT inventarios.fn_proveedores_tipo_agregar(?::jsonb) AS agregados', [json_encode([
                'tpr_id' => (int) $tprId,
                'cli_ids' => array_map('intval', $request->input('cli_ids', [])),
                'auditoria' => $this->contextoAuditoriaForense($request),
            ])]);

            $n = (int) $resultado->agregados;

            return response()->json(RespuestaApi::returnResultado('success', $n === 1 ? 'Se agregó 1 proveedor' : "Se agregaron {$n} proveedores", ['agregados' => $n]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'Error al agregar los proveedores');
        }
    }

    // Quita un proveedor de un tipo.
    public function quitarProveedorTipo(Request $request, $tprId, $cliId)
    {
        try {
            $resultado = DB::selectOne('SELECT inventarios.fn_proveedor_tipo_quitar(?::jsonb) AS quitado', [json_encode([
                'tpr_id' => (int) $tprId,
                'cli_id' => (int) $cliId,
                'auditoria' => $this->contextoAuditoriaForense($request),
            ])]);

            return response()->json(RespuestaApi::returnResultado('success', $resultado->quitado ? 'Proveedor quitado del tipo' : 'El proveedor ya no tenía ese tipo', null));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'Error al quitar el proveedor');
        }
    }

    private function paginacion(Request $request, int $tamanioPorDefecto): array
    {
        return [
            max((int) $request->query('pagina', 1), 1),
            min(max((int) $request->query('tamanio', $tamanioPorDefecto), 1), 100),
            trim((string) $request->query('busqueda', '')),
        ];
    }

    private function respuestaLista(array $registros, int $pagina, int $tamanio)
    {
        return response()->json(RespuestaApi::returnResultado('success', 'Proveedores listados con éxito', [
            'registros' => $registros,
            'total' => (int) ($registros[0]->total_registros ?? 0),
            'pagina' => $pagina,
            'tamanio' => $tamanio,
        ]));
    }

    // Un proveedor con sus tipos asignados (cada uno con su ruta).
    public function buscarProveedor($cliId)
    {
        try {
            $fila = DB::selectOne('SELECT inventarios.fn_proveedor_buscar(?) AS datos', [(int) $cliId]);

            if (!$fila || $fila->datos === null) {
                return response()->json(RespuestaApi::returnResultado('error', 'El proveedor no existe.', null));
            }

            return response()->json(RespuestaApi::returnResultado('success', 'Proveedor cargado con éxito', json_decode($fila->datos)));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar el proveedor', $th->getMessage()));
        }
    }

    // El árbol de tipos para elegir los del proveedor: cuáles se pueden marcar (transaccionales) y cuáles ya tiene.
    public function arbolTiposProveedor($cliId)
    {
        try {
            $registros = DB::select('SELECT * FROM inventarios.fn_proveedor_tipos_arbol(?)', [(int) $cliId]);

            return response()->json(RespuestaApi::returnResultado('success', 'Tipos de producto cargados con éxito', ['registros' => $registros]));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudieron cargar los tipos de producto', $th->getMessage()));
        }
    }

    // Guarda los tipos del proveedor: llega la lista completa ({ tpr_ids: [...] }, vacía = sin tipos).
    public function editarTiposProveedor(Request $request, $cliId)
    {
        $validator = Validator::make($request->all(), self::REGLAS_TIPOS);

        if ($validator->fails()) {
            return response()->json(RespuestaApi::returnResultado('error', 'Datos inválidos: ' . $validator->errors()->first(), $validator->errors()));
        }

        $payload = [
            'cli_id' => (int) $cliId,
            'tpr_ids' => array_map('intval', $request->input('tpr_ids', [])),
        ];

        try {
            $resultado = DB::selectOne('SELECT inventarios.fn_proveedor_tipos_modificar(?::jsonb) AS cli_id', [json_encode($payload + ['auditoria' => $this->contextoAuditoriaForense($request)])]);

            return response()->json(RespuestaApi::returnResultado('success', 'Tipos de producto del proveedor guardados con éxito', ['cli_id' => $resultado->cli_id]));
        } catch (QueryException $e) {
            return $this->errorTraducido($e, 'Error al guardar los tipos de producto del proveedor');
        }
    }

    // Auditoría de UN proveedor: quién le asignó tipos primero y por último, y su historial paginado.
    public function auditoriaProveedor(Request $request)
    {
        try {
            $cliId = (int) $request->query('cli_id', 0);
            $pagina = max((int) $request->query('pagina', 1), 1);
            $tamanio = min(max((int) $request->query('tamanio', 10), 1), 100);
            $busqueda = trim((string) $request->query('busqueda', ''));

            if ($cliId <= 0) {
                return response()->json(RespuestaApi::returnResultado('error', 'Proveedor no válido', null));
            }

            $resumen = DB::selectOne('SELECT * FROM inventarios.fn_proveedor_auditoria_resumen(?)', [$cliId]);
            $eventos = DB::select('SELECT * FROM inventarios.fn_proveedor_auditoria_listar_paginacion(?, ?, ?, ?)', [$cliId, $pagina, $tamanio, $busqueda]);
            $total = $eventos[0]->total_registros ?? 0;

            return response()->json(RespuestaApi::returnResultado('success', 'Auditoría cargada con éxito', [
                'resumen' => $resumen,
                'eventos' => $eventos,
                'total' => (int) $total,
                'pagina' => $pagina,
                'tamanio' => $tamanio,
            ]));
        } catch (\Throwable $th) {
            return response()->json(RespuestaApi::returnResultado('error', 'No se pudo cargar la auditoría del proveedor', $th->getMessage()));
        }
    }

    private function errorTraducido(QueryException $e, string $porDefecto)
    {
        $texto = $e->errorInfo[2] ?? $e->getMessage();

        foreach (self::MENSAJES_ERROR as $codigo => $mensaje) {
            if (strpos($texto, $codigo) !== false) {
                return response()->json(RespuestaApi::returnResultado('error', $mensaje, null));
            }
        }

        return response()->json(RespuestaApi::returnResultado('error', $porDefecto, $e->getMessage()));
    }

    // Contexto del usuario para la auditoría forense: viaja dentro del jsonb y no se guarda como dato del proveedor.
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
