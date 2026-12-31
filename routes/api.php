<?php

use App\Http\Controllers\activos\ActasController;
use App\Http\Controllers\activos\ActivosController;
use App\Http\Controllers\api\ApiController;
use App\Http\Controllers\api\ApiClientController;
use App\Http\Controllers\api\ApiColaboracionController;
use App\Http\Controllers\api\ApiColeccionController; // 30-oct F2
use App\Http\Controllers\api\ApiEjemploController; // 30-oct F3
use App\Http\Controllers\api\ApiProxyController;
use App\Http\Controllers\pinpad\PinpadController;
use App\Http\Controllers\pinpadjar\PinpadJarController;
use App\Http\Controllers\appreact\ReactNativeMaps;
use App\Http\Controllers\chat\ChatArchivosController;
use App\Http\Controllers\chat\ChatController;
use App\Http\Controllers\cobranzas\CobranzasController;
use App\Http\Controllers\comercializacion\RenegociacionController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\TableauAuthController;
use App\Http\Controllers\PowerBiRefreshDatasetController;
use App\Http\Controllers\GoogleSheetsController;
use App\Http\Controllers\configuracion\AgenciaController;
use App\Http\Controllers\configuracion\CalificacionColorController;
use App\Http\Controllers\configuracion\Archivos2Controller;
use App\Http\Controllers\anuncios\AnunciosController;
use App\Http\Controllers\anuncios\AnunciosUsuarioController;
use App\Http\Controllers\anuncios\GrupoAnunciosController;
use App\Http\Controllers\configuracion\CodigoQrController;
use App\Http\Controllers\configuracion\HorarioController;
use App\Http\Controllers\crm\ActividadesFormulasController;
use App\Http\Controllers\crm\AlmacenController;
use App\Http\Controllers\crm\auditoria\ClienteAditoriaController;
use App\Http\Controllers\crm\BitacoraController;
use App\Http\Controllers\crm\CActividadClienteController;
use App\Http\Controllers\crm\CActividadController;
use App\Http\Controllers\crm\CasoController;
use App\Http\Controllers\crm\CasoConsultaGarancheckController;
use App\Http\Controllers\crm\CasoClienteContactoController;
use App\Http\Controllers\crm\CFormularioController;
use App\Http\Controllers\crm\ClienteCrmController;
use App\Http\Controllers\crm\ClienteOpenceoController;
use App\Http\Controllers\crm\ComentariosController;
use App\Http\Controllers\crm\credito\ArchivoController;
use App\Http\Controllers\crm\credito\ClienteEnrolamientoController;
use App\Http\Controllers\crm\credito\EtiquetaController;
use App\Http\Controllers\crm\credito\GaleriaController;
use App\Http\Controllers\crm\credito\ParentescoController;
use App\Http\Controllers\crm\credito\RobotCasoController;
use App\Http\Controllers\crm\credito\solicitudCreditoController;
use App\Http\Controllers\crm\credito\TipoGaleriaController;
use App\Http\Controllers\crm\DashboardController;
use App\Http\Controllers\crm\EmailController;
use App\Http\Controllers\crm\EmailDinamicoController;
use App\Http\Controllers\crm\ParametroController;
use App\Http\Controllers\crm\seriesalm\SeriesAlm2Controller;
use App\Http\Controllers\crm\seriesalm\SeriesAlmController;
use App\Http\Controllers\crm\SeriesGeneradasController;
use App\Http\Controllers\crm\Tareas2Controller;
use App\Http\Controllers\crm\TipoCasoFormulasController;
use App\Http\Controllers\crm\TipoTelefonoController;
use App\Http\Controllers\crm\CrmController;
use App\Http\Controllers\crm\CTareaController;
use App\Http\Controllers\crm\CTipoResultadoCierreController;
use App\Http\Controllers\crm\DActividadController;
use App\Http\Controllers\crm\DepartamentoController;
use App\Http\Controllers\crm\EntidadController;
use App\Http\Controllers\crm\EstadosController;
use App\Http\Controllers\crm\EstadosFormulasController;
use App\Http\Controllers\crm\FaseController;
use App\Http\Controllers\crm\FlujosTipoCasoController;
use App\Http\Controllers\crm\InicioController;
use App\Http\Controllers\crm\NotaController;
use App\Http\Controllers\crm\NotificacionesController;
use App\Http\Controllers\crm\PerfilAnalistasController;
use App\Http\Controllers\crm\ReferenciasClienteController;
use App\Http\Controllers\crm\ReqCasoController;
use App\Http\Controllers\crm\RequerimientoController;
use App\Http\Controllers\crm\RespuestasCasoController;
use App\Http\Controllers\crm\TableroController;
use App\Http\Controllers\crm\TareaController;
use App\Http\Controllers\crm\TipoCasoController;
use App\Http\Controllers\crm\TutorialController;
use App\Http\Controllers\crm\TutorialUsuarioController;
use App\Http\Controllers\crm\UltimoIdController;
use App\Http\Controllers\fileManager\FmArchivoController;
use App\Http\Controllers\fileManager\FmAuditController;
use App\Http\Controllers\fileManager\FmBulkController;
use App\Http\Controllers\fileManager\FmCarpetaController;
use App\Http\Controllers\fileManager\FmPermisosController;
use App\Http\Controllers\fileManager\FmSearchController;
use App\Http\Controllers\fileManager\FmTagController;
use App\Http\Controllers\directorio\DirectorioController;
use App\Http\Controllers\formularios2\Formulario2Controller;
use App\Http\Controllers\formularios2\Formulario2UsuariosController;
use App\Http\Controllers\gestiones\GestionController;
use App\Http\Controllers\MigracionNovasoft\MigracionController;
use App\Http\Controllers\openceo\BodegaController;
use App\Http\Controllers\openceo\ClienteController as Cliente2Controller;
use App\Http\Controllers\openceo\EntidadDynamoController;
use App\Http\Controllers\reportes\ReporteLinkController;
use App\Http\Controllers\reportes\ReporteLinkUsuariosController;
use App\Http\Controllers\User\UserController;
use App\Http\Controllers\JWTController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\openceo\ClienteDynamoController;
use App\Http\Controllers\openceo\PedidoMovilController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\User\EquifaxController;
use App\Http\Controllers\User\ProfileUserController;
use App\Http\Controllers\crm\garantias\PartesController;
use App\Http\Controllers\crm\garantias\ConfigItemsController;
use App\Http\Controllers\crm\garantias\RelacionLineasGexController;
use App\Http\Controllers\crm\garantias\ExepcionGexController;
use App\Http\Controllers\crm\garantias\RubrosReservaController;
use App\Http\Controllers\crm\garantias\GEXController;
use App\Http\Controllers\crm\series\PreIngresoController;
use App\Http\Controllers\crm\series\DespachoController;
use App\Http\Controllers\crm\series\InventarioController;
use App\Http\Controllers\crm\series\KardexSeriesController;
use App\Http\Controllers\crm\garantias\ContratosController;
use App\Http\Controllers\crm\garantias\RelacionUsuariosAlamcenGexController;
use App\Http\Controllers\crm\garantias\VentasTotalesGexController;
use App\Http\Controllers\crm\series\InventarioFechaSeriesController;
use App\Http\Controllers\crm\series\InformeInventarioSeriesController;
use App\Http\Controllers\crm\series\ComparativoSeriesController;
use App\Http\Controllers\crm\garantias\VentasProductosGexController;
use App\Http\Controllers\crm\garantias\RelacionAlamcenVendedorGexController;
use App\Http\Controllers\crm\garantias\MetasController;
use App\Http\Controllers\crm\garantias\MetasRecalcController;
use App\Http\Controllers\crm\garantias\ProcMetasController;
use App\Http\Controllers\crm\garantias\ComisionesController;
use App\Http\Controllers\crm\garantias\ProcComiController;
use App\Http\Controllers\crm\seriesalm\ContratoGexController;
use App\Http\Controllers\crm\seriesalm\StockProSerieController;
use App\Http\Controllers\crm\TableroProcesosController;
use App\Http\Controllers\formulario\CampoController;
use App\Http\Controllers\formulario\ComponentsController;
use App\Http\Controllers\formulario\FormAuthDatosCliController;
use App\Http\Controllers\formulario\FormController;
use App\Http\Controllers\formulario\FormSeccionController;
use App\Http\Controllers\openceo\DdocumentoController;
use App\Http\Controllers\openceo\DocumentacionClienteController;
use App\Http\Controllers\openceo\RenegociacionesController;
use App\Http\Controllers\corredores\CorredorClienteController;
use App\Http\Controllers\varios\ConsultaIdentidadExternoController;
use App\Http\Controllers\consultas\ConsultasController;
use App\Http\Controllers\consultas\ProveedorRespuestasController;
use App\Http\Controllers\consultas\YupanaController;
use App\Http\Controllers\ParametrosController;
use App\Http\Controllers\User\UsuarioAlmacenController;
use App\Http\Controllers\configuracion\NotesController;
use App\Http\Controllers\configuracion\ZonaAgenciaController;
use App\Http\Controllers\correo\CorreoController;
use App\Http\Controllers\crediGestion\CrediGestionController;
use App\Http\Controllers\crm\cambioAgencia\CambioAgenciaController;
use App\Http\Controllers\crm\credito\ResumenController;
use App\Http\Controllers\crm\FaseController2;
use App\Http\Controllers\crm\seriesalm\BodegaSeriesGeneradasController;
use App\Http\Controllers\db_oracle\CelProspectoController;
use App\Http\Controllers\db_oracle\MultiNivelController;
use App\Http\Controllers\gestionClientes\ActividadClienteController;
use App\Http\Controllers\gestionClientes\AdjuntoClienteController;
use App\Http\Controllers\gestionClientes\BitacoraController as GestionClientesBitacoraController;
use App\Http\Controllers\gestionClientes\ClienteController;
use App\Http\Controllers\gestionClientes\CargoController;
use App\Http\Controllers\gestionClientes\ContactoController;
use App\Http\Controllers\gestionClientes\EstadoActividadController;
use App\Http\Controllers\gestionClientes\EtiquetaActividadController;
use App\Http\Controllers\gestionClientes\PrioridadActividadController;
use App\Http\Controllers\gestionClientes\TipoActividadController;
use App\Http\Controllers\gestionClientes\TipoAdjuntoController;
use App\Http\Controllers\gestionClientes\CSemaforoController;
use App\Http\Controllers\gestionClientes\DSemaforoController;
use App\Http\Controllers\gestionClientes\ZonaController;
use App\Http\Controllers\openceo\PoliticaController;
use App\Http\Controllers\ventas\cotizador\CotizadorParametrosController;
use App\Http\Controllers\ventas\cotizador\ComportamientoClienteParametrosController;
use App\Http\Controllers\ventas\cotizador\PerfilClienteParametrosController;
use App\Http\Controllers\ventas\cotizador\ActividadClienteParametrosController;
use App\Http\Controllers\ventas\cotizador\PoliticaPagosRecsController;
use App\Http\Controllers\ventas\cotizador\PerformanceCreditoController;
// 11-nov-2026 (líneas): el catálogo de líneas (panel izquierdo de Performance crédito).
use App\Http\Controllers\ventas\cotizador\LineaController;
// 19-nov-2026: precalifica del caso (pestaña Precalifica y su Reintentar).
use App\Http\Controllers\ventas\cotizador\PrecalificaController;
// 11-nov-2026 (Fase 4): Parámetros de calificación (V05) salió de openceo\PoliticaController.
use App\Http\Controllers\ventas\cotizador\CalificacionClienteParametrosController;
use App\Http\Controllers\ventas\cotizador\CmargenController;
use App\Http\Controllers\ventas\cotizador\RegionController;
use App\Http\Controllers\ventas\cotizador\CaporteController;
use App\Http\Controllers\ventas\cotizador\CotizarController;
use App\Http\Controllers\ventas\cotizador\CproformaController;
use App\Http\Controllers\ventas\cotizador\ContadoParametrosController;
// 11-nov-2026 (Fase 7): Tarjetas y comisiones (V08) al estándar.
use App\Http\Controllers\ventas\cotizador\TarjetaBancoController;
// 11-nov-2026 (Fase 8): Descuentos de plazos (V09) al estándar.
use App\Http\Controllers\ventas\cotizador\TarjetaPlazoDescuentoController;
// 11-nov-2026 (reestructura de Contabilidad): Emisores, Sistemas de liquidación y Bancos al estándar, en su grupo
// /api/contabilidad.
use App\Http\Controllers\contabilidad\BancoController;
use App\Http\Controllers\contabilidad\EmisorController;
use App\Http\Controllers\contabilidad\SistemaLiquidacionController;
use App\Http\Controllers\inventarios\CaracterísticasProductoController;
use App\Http\Controllers\inventarios\ProductoController;
use App\Http\Controllers\ecommerce\ProductoImagenesController;
use App\Http\Controllers\ecommerce\ProductoImagenes360Controller;
use App\Http\Controllers\ecommerce\ProductoDescripcionController;
use App\Http\Controllers\ecommerce\ContenidoProductosController;
use App\Http\Controllers\inventarios\TipoProductoController;
use App\Http\Controllers\inventarios\MarcaController;
use App\Http\Controllers\inventarios\ProveedorController;
use App\Http\Controllers\dropshipping\ProductoProveedorController;
use App\Http\Controllers\multinivel\ClientesMultinivelController;
use App\Http\Controllers\multinivel\ArbolMultinivelController;
use App\Http\Controllers\multinivel\VentasMultinivelController;
use App\Http\Controllers\multinivel\ComisionesMultinivelController;
use App\Http\Controllers\multinivel\UsuariosMultinivelController;
use App\Http\Controllers\inventarios\ProveedorProductoController;
use App\Http\Controllers\ecommerce\HeaderController;
use App\Http\Controllers\ecommerce\FooterController;
use App\Http\Controllers\ecommerce\EnlacesController;
use App\Http\Controllers\ecommerce\GrupoProductosController;
use App\Http\Controllers\ecommerce\PaginasController;
use App\Http\Controllers\ecommerce\SeccionesController;
use App\Http\Controllers\ecommerce\DocumentosController;
use App\Http\Controllers\ecommerce\SucursalesController;
use App\Http\Controllers\ServidorController;
use App\Http\Controllers\formulario\EmpresaController;
use App\Http\Controllers\ecommerce\ClientesWebController;
use App\Http\Controllers\ecommerce\PedidoController;
use App\Http\Controllers\ecommerce\DecoracionesController;
use App\Http\Controllers\paginaWeb\DecoracionesTiendaController;
use App\Http\Controllers\ecommerce\VentanasEmergentesController;
use App\Http\Controllers\paginaWeb\VentanasEmergentesTiendaController;
use App\Http\Controllers\ecommerce\VideosInicioController;
use App\Http\Controllers\paginaWeb\VideosInicioTiendaController;
use App\Http\Controllers\ecommerce\ConfiguracionController;
use App\Http\Controllers\paginaWeb\ConfiguracionTiendaController;
use App\Http\Controllers\paginaWeb\ArchivosTiendaController;
use App\Http\Controllers\paginaWeb\CategoriasTiendaController;
use App\Http\Controllers\paginaWeb\ClientesTiendaController;
use App\Http\Controllers\paginaWeb\CarritoTiendaController;
use App\Http\Controllers\paginaWeb\PedidosTiendaController;
use App\Http\Controllers\paginaWeb\DocumentosTiendaController;
use App\Http\Controllers\paginaWeb\FooterTiendaController;
use App\Http\Controllers\paginaWeb\ProductoDetalleController;
use App\Http\Controllers\paginaWeb\HeaderTiendaController;
use App\Http\Controllers\paginaWeb\PaginasTiendaController;
use App\Http\Controllers\paginaWeb\ProductosTiendaController;
use App\Http\Controllers\paginaWeb\SucursalesTiendaController;
use App\Http\Controllers\ItemPruebaFlutterController;
use App\Http\Controllers\paginaWeb\CreditoController;
use App\Http\Controllers\formulario\SolicitudesCreditosWebController;
use Illuminate\Support\Facades\Route;


Route::group(['middleware' => 'api'], function ($router) {
    Route::post('/register', [JWTController::class, 'register']);
    Route::post('/login', [JWTController::class, 'login']);
    Route::post('/profile', [JWTController::class, 'profile']);
});

Route::group(['middleware' => 'api', 'prefix' => 'users'], function ($router) {
    Route::post('/profile-user', [ProfileUserController::class, 'profile_user']);
    Route::put('/profile', [ProfileUserController::class, 'profile_user']);
});

//app react native--------------------------------
Route::group(['middleware' => 'api', "prefix" => "reactapp"], function ($router) {
    Route::get('/getCoordenadasAlm/{almId}', [ReactNativeMaps::class, 'getCoordenadasAlm']);
});

Route::group([], function ($router) {
    Route::post('/token', [EquifaxController::class, 'loginEquifax']);
});

Route::group([], function ($router) {
    Route::post('/getDocuments/{caso_id}', [EquifaxController::class, 'getDocuments']);
});





// --------------- START RUTAS SIN TOKEN -----------
// --------------- START RUTAS SIN TOKEN -----------
// --------------- START RUTAS SIN TOKEN -----------

Route::group(["prefix" => "crm"], function ($router) {
    // DIRECTORIO
    Route::get('/listDirectorioCrm', [DirectorioController::class, 'listDirectorioCrm']);

    // FORMULARIOS EXTERNOS
    Route::get('/listFormulariosExternosPublicos', [TipoCasoFormulasController::class, 'listFormulariosExternosPublicos']);
    Route::get('/listFormulariosExternosPrivados', [TipoCasoFormulasController::class, 'listFormulariosExternosPrivados']);

    // ALMACENES-ZONAS CRM
    Route::get('/listAlmacenCrm', [AlmacenController::class, 'listAlmacenCrm']);

    Route::get('/listAnalistas/{tableroId}', [UserController::class, 'listAnalistas']);
    Route::post('/addCaso', [CasoController::class, 'add']);
    Route::post('/addCaso2', [CasoController::class, 'addCaso2']);
    Route::post('/addClienteOpenceo', [ClienteDynamoController::class, 'add']);
    Route::get('/getEstadoActualCaso/{caso_id}', [CasoController::class, 'getEstadoActualCaso']);

    // API GEX (JAIRO) - Esto se conecta con el PRECIADOR para cuando cotizan un producto con GEX (Check "PRODUCTO GEX:")
    Route::post('/facturaGex', [GEXController::class, 'facturaGex']);
    Route::post('/devuelveGex', [GEXController::class, 'devuelveGex']);

    // FORMULARIO INSTITUCIONAL (/formulario): combo de empresas
    Route::get('/listAllEmpresas', [EmpresaController::class, 'listAllEmpresas'])->middleware('throttle:60,1,formulario');
});

// FORMULARIO INSTITUCIONAL (/formulario), migrado de ecommerce-back con las mismas rutas.
// Mismo límite que tenía allá (60/min por IP); el prefijo evita compartir el contador con el STS.
Route::group(["prefix" => "ecommerce", "middleware" => "throttle:60,1,formulario"], function ($router) {
    // La lupa consulta Ecuador Legal / SRI: 10 por minuto por IP
    Route::post('/buscarCliente', [CreditoController::class, 'buscarCliente'])->middleware('throttle:10,1,formulario-lupa');
    Route::post('/enviarCliente', [CreditoController::class, 'enviarCliente']); // antes crearCaso: ya no crea caso
    Route::get('/autorizarTratamientoDatos/{empresa}/{id}', [SolicitudesCreditosWebController::class, 'autorizarTratamientoDatos']); // link del correo
});


Route::group(["prefix" => "formulario"], function ($router) {
    Route::post('/addCDFormulario', [Formulario2Controller::class, 'addCDFormulario']);
    Route::get('/listFormulario2/{id}', [Formulario2Controller::class, 'listFormulario2']);
    Route::get('/listFormulaByIdForm/{form_id}', [Formulario2Controller::class, 'listFormulaByIdForm']);

    Route::get('/listCliente_byIdentificacion/{identificacion}', [Formulario2Controller::class, 'listCliente_byIdentificacion']); // lista del cliente por cedula

});

Route::group(["prefix" => "openceo"], function ($router) {
    Route::get('/validarIdentificacion', [Cliente2Controller::class, 'validarIdentificacion'])->middleware('throttle:60,1,validar-identificacion');
});

// PÁGINA WEB (tienda): contenido visible, sin login (el header y el footer están en public/headers y public/footers)
Route::get('public/pagina-web/categorias-menu', [CategoriasTiendaController::class, 'menu']);

// PÁGINA WEB (tienda): clientes. Cada ruta con su throttle propio (el general de 10000 por minuto no protege nada).
// Sus tokens son del guard 'cliente': no sirven en el CRM ni los del CRM aquí (AutenticarJwtCrm y cliente.sesion)
Route::prefix('public/pagina-web/clientes')->group(function () {
    Route::post('registro', [ClientesTiendaController::class, 'registro'])->middleware('throttle:5,1,clientes-registro');
    Route::post('ingresar', [ClientesTiendaController::class, 'ingresar'])->middleware('throttle:10,1,clientes-ingresar');
    Route::post('olvide-contrasena', [ClientesTiendaController::class, 'olvideContrasena'])->middleware('throttle:3,1,clientes-olvide');
    Route::post('restablecer-contrasena', [ClientesTiendaController::class, 'restablecerContrasena'])->middleware('throttle:10,1,clientes-restablecer');
    Route::post('restablecer-contrasena/verificar', [ClientesTiendaController::class, 'verificarEnlaceRestablecer'])->middleware('throttle:10,1,clientes-restablecer');
    Route::post('confirmar-correo', [ClientesTiendaController::class, 'confirmarCorreo'])->middleware('throttle:10,1,clientes-confirmar');
    Route::post('confirmar-cambio-correo', [ClientesTiendaController::class, 'confirmarCambioCorreo'])->middleware('throttle:10,1,clientes-cambio-correo');

    // Con sesión de cliente (sin usuario.activo ni verificar.version: son del CRM)
    Route::prefix('cuenta')->middleware(['cliente.sesion', 'throttle:60,1,clientes-cuenta'])->group(function () {
        Route::get('/', [ClientesTiendaController::class, 'perfil']);
        Route::put('/', [ClientesTiendaController::class, 'modificar']);
        Route::put('contrasena', [ClientesTiendaController::class, 'cambiarContrasena']);
        Route::post('reenviar-confirmacion', [ClientesTiendaController::class, 'reenviarConfirmacion']);
        Route::post('cambiar-correo', [ClientesTiendaController::class, 'cambiarCorreo']);
        Route::post('salir', [ClientesTiendaController::class, 'salir']);
    });
});

// PÁGINA WEB (tienda): carrito, con sesión de cliente (Bearer) o de invitado (cabecera X-Carrito). Sin token pasa como
// invitado; con un token de cliente que no sirve responde SESION_VENCIDA. "unir" exige sesión.
Route::prefix('public/pagina-web/carrito')->middleware('throttle:120,1,carrito')->group(function () {
    Route::middleware('cliente.sesion:opcional')->group(function () {
        Route::get('/', [CarritoTiendaController::class, 'ver']);
        Route::delete('/', [CarritoTiendaController::class, 'vaciar']);
        Route::post('lineas', [CarritoTiendaController::class, 'agregar']);
        Route::put('lineas/{linea}', [CarritoTiendaController::class, 'cambiarCantidad'])->whereNumber('linea');
        Route::delete('lineas/{linea}', [CarritoTiendaController::class, 'quitar'])->whereNumber('linea');
        // Venta asistida: código de vendedor, compartir (el mismo carrito con un enlace; cabecera X-Carrito-Compartido),
        // abrir el enlace y nuevo carrito
        Route::put('vendedor', [CarritoTiendaController::class, 'ponerVendedor'])->middleware('throttle:20,1,carrito-vendedor');
        Route::delete('vendedor', [CarritoTiendaController::class, 'quitarVendedor']);
        Route::post('compartir', [CarritoTiendaController::class, 'compartir']);
        Route::post('compartido/{clave}', [CarritoTiendaController::class, 'abrirCompartido'])
            ->where('clave', '[A-Za-z0-9]{48}')->middleware('throttle:30,1,carrito-compartido');
        Route::post('nuevo', [CarritoTiendaController::class, 'nuevo']);
        Route::post('dejar', [CarritoTiendaController::class, 'dejar']);
    });
    Route::post('unir', [CarritoTiendaController::class, 'unir'])->middleware('cliente.sesion');
});

// PÁGINA WEB (tienda): checkout y pedidos. Comprar se puede con sesión (Bearer) o sin cuenta (el carrito de invitado,
// cabecera X-Carrito); el pedido hecho sin cuenta se ve con su enlace privado (invitado/{acceso}). "Mis pedidos" exige
// sesión. El pago es simulado mientras no hay pasarela (solo con TIENDA_PAGO_SIMULADO=true en el .env; nunca en producción).
Route::prefix('public/pagina-web/pedidos')->middleware('throttle:60,1,pedidos')->group(function () {
    Route::middleware('cliente.sesion:opcional')->group(function () {
        Route::get('checkout', [PedidosTiendaController::class, 'checkout']);
        Route::get('ubicaciones', [PedidosTiendaController::class, 'ubicaciones']);
        Route::post('validar-personales', [PedidosTiendaController::class, 'validarPersonales'])->middleware('throttle:30,1,pedidos-validar');
        Route::post('/', [PedidosTiendaController::class, 'crear'])->middleware('throttle:10,1,pedidos-crear');
        Route::post('{id}/pago-simulado', [PedidosTiendaController::class, 'pagoSimulado'])->whereNumber('id')->middleware('throttle:10,1,pedidos-pago');
    });
    Route::middleware('cliente.sesion')->group(function () {
        Route::get('/', [PedidosTiendaController::class, 'listar']);
        Route::get('{id}', [PedidosTiendaController::class, 'ver'])->whereNumber('id');
        Route::get('envios/{penId}/rastreo', [PedidosTiendaController::class, 'rastreo'])->whereNumber('penId')->middleware('throttle:20,1,pedidos-rastreo');
    });
    Route::get('invitado/{acceso}', [PedidosTiendaController::class, 'verInvitado'])->where('acceso', '[A-Za-z0-9]{48}')->middleware('throttle:30,1,pedidos-invitado');
    Route::get('invitado/{acceso}/envios/{penId}/rastreo', [PedidosTiendaController::class, 'rastreoInvitado'])
        ->where('acceso', '[A-Za-z0-9]{48}')->whereNumber('penId')->middleware('throttle:20,1,pedidos-rastreo');
});
Route::get('public/pagina-web/imagenes/{nombre}', [ArchivosTiendaController::class, 'verImagen'])
    ->where('nombre', '[A-Za-z0-9]+\.(jpg|jpeg|png|webp)');
Route::get('public/pagina-web/imagenes/productos/{proId}/{nombre}', [ArchivosTiendaController::class, 'verImagenProducto'])
    ->whereNumber('proId')->where('nombre', '[A-Za-z0-9]+\.webp');
Route::get('public/pagina-web/imagenes/productos/{proId}/descripcion/{nombre}', [ArchivosTiendaController::class, 'verImagenDescripcionProducto'])
    ->whereNumber('proId')->where('nombre', '[A-Za-z0-9]{40}\.(webp|jpg|png)');
// Las imágenes de la descripción de un proveedor (dropshipping): su carpeta propia dentro de la del producto.
Route::get('public/pagina-web/imagenes/productos/{proId}/descripcion/{pprId}/{nombre}', [ArchivosTiendaController::class, 'verImagenDescripcionProveedor'])
    ->whereNumber('proId')->whereNumber('pprId')->where('nombre', '[A-Za-z0-9]{40}\.(webp|jpg|png)');
Route::get('public/pagina-web/imagenes/productos/{proId}/360/{nombre}', [ArchivosTiendaController::class, 'verImagenProducto360'])
    ->whereNumber('proId')->where('nombre', '[A-Za-z0-9]{40}\.webp');
Route::get('public/pagina-web/imagenes/marcas/{nombre}', [ArchivosTiendaController::class, 'verImagenMarca'])
    ->where('nombre', '[A-Za-z0-9]+\.(jpg|jpeg|png|webp)');
Route::get('public/pagina-web/documentos/{nombre}', [ArchivosTiendaController::class, 'verPdf'])
    ->where('nombre', '[A-Za-z0-9]+\.pdf');

// ==================== PRUEBA FLUTTER (temporal) ====================
// Rutas de prueba para la app Flutter, sin token. Tabla: crm.pruebas_flutter
Route::get('prueba-flutter/items', [ItemPruebaFlutterController::class, 'listar']);
Route::post('prueba-flutter/items/sincronizar', [ItemPruebaFlutterController::class, 'sincronizar']);
Route::put('prueba-flutter/items/{uuid}/ubicacion', [ItemPruebaFlutterController::class, 'registrarUbicacion']);
Route::delete('prueba-flutter/items/{uuid}', [ItemPruebaFlutterController::class, 'eliminar']);
Route::post('prueba-flutter/puntos', [ItemPruebaFlutterController::class, 'guardarPuntos']);
Route::get('prueba-flutter/paradas', [ItemPruebaFlutterController::class, 'paradas']);
Route::get('prueba-flutter/puntos', [ItemPruebaFlutterController::class, 'listarPuntos']);
Route::post('prueba-flutter/mensajes', [ItemPruebaFlutterController::class, 'enviarMensaje']);
Route::get('prueba-flutter/ruta', [ItemPruebaFlutterController::class, 'ruta']);
Route::get('prueba-flutter/visitas', [ItemPruebaFlutterController::class, 'visitas']);
// ================== FIN PRUEBA FLUTTER (temporal) ==================

// ----------------- END RUTAS SIN TOKEN -------------
// ----------------- END RUTAS SIN TOKEN -------------
// ----------------- END RUTAS SIN TOKEN -------------







// ---------------------------- START VA LAS RUTAS PROTEGIDAS ----------------------------------------------------
// ---------------------------- START VA LAS RUTAS PROTEGIDAS ----------------------------------------------------
// ---------------------------- START VA LAS RUTAS PROTEGIDAS ----------------------------------------------------

// 30-oct F3: descarga de una respuesta grande del API Client (GET api-client/descargar/{token}). El front la abre con
// <a download>, sin el header Authorization, por eso va fuera del grupo jwt.auth: la credencial es el token (uuid de un
// solo uso que vence en 1 h). El grupo api ya le aplica throttle:api.
Route::get('/crm/api-client/descargar/{token}', [ApiProxyController::class, 'descargar']);

Route::group(['prefix' => 'crm', 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function () {
    // 12-dic: el Inicio por perfil (/ae/inicio): encabezado, franjas y bloques de indicadores en una sola llamada.
    Route::get('/inicio', [InicioController::class, 'inicio']);
    // 13-dic: las personas activas de un perfil a su cargo (?perfil=; solo con el permiso «Ver el Inicio de otros perfiles»).
    Route::get('/inicio/personas', [InicioController::class, 'personas']);

    // ? START POLITICAS
    Route::get('/listPoliticasPaginado', [PoliticaController::class, 'listPoliticasPaginado']);
    Route::get('/getPolitica/{id}', [PoliticaController::class, 'getPolitica']);
    // 13-nov-2026 (financiamiento 148): el % que toman las políticas de cliente a crédito (solo para mostrarlo).
    Route::get('/getFinanciamientoPolitica', [PoliticaController::class, 'getFinanciamientoPolitica']);
    Route::post('/addPolitica', [PoliticaController::class, 'addPolitica']);
    Route::post('/editPolitica/{id}', [PoliticaController::class, 'editPolitica']);
    Route::post('/cambiarEstadoPolitica/{id}', [PoliticaController::class, 'cambiarEstadoPolitica']);
    Route::get('/politicaAuditoria', [PoliticaController::class, 'politicaAuditoria']);
    // ? END POLITICAS

    // ? START COBRANZAS
    Route::get('/diferenciasFechasDynamoNovasoft', [CobranzasController::class, 'diferenciasFechasDynamoNovasoft']);
    // ? END COBRANZAS

    // ? START API TESTER
    // QUITADO 30-oct: el módulo API pasó a /api-client (reactivar = descomentar)
    // // Colecciones
    // Route::get('/colecciones', [ApiController::class, 'listColecciones']);
    // Route::post('/colecciones', [ApiController::class, 'addColeccion']);
    // Route::put('/colecciones/{id}', [ApiController::class, 'editColeccion']);
    // Route::delete('/colecciones/{id}', [ApiController::class, 'deleteColeccion']);
    //
    // // Requests
    // Route::get('/requests/{coleccionId}', [ApiController::class, 'listRequests']);
    // Route::post('/requests', [ApiController::class, 'addRequest']);
    // Route::put('/requests/{id}', [ApiController::class, 'editRequest']);
    // Route::delete('/requests/{id}', [ApiController::class, 'deleteRequest']);
    //
    // // Historial
    // Route::get('/historial', [ApiController::class, 'listHistorial']);
    // Route::delete('/historial/clear', [ApiController::class, 'clearHistorial']);
    // Route::delete('/historial/{id}', [ApiController::class, 'deleteHistorial']);
    //
    // // Variables
    // Route::get('/variables', [ApiController::class, 'listVariables']);
    // Route::post('/variables', [ApiController::class, 'addVariable']);
    // Route::put('/variables/{id}', [ApiController::class, 'editVariable']);
    // Route::delete('/variables/{id}', [ApiController::class, 'deleteVariable']);
    //
    // // Ejecutar
    // Route::post('/ejecutar', [ApiController::class, 'ejecutarRequest']);
    // ? END API TESTER

    // ? START API CLIENT (30-oct)
    Route::prefix('api-client')->group(function () {
        // Colecciones (la de /{id}/requests va antes que /{id})
        Route::get('/colecciones', [ApiClientController::class, 'listColecciones']);
        Route::post('/colecciones', [ApiClientController::class, 'addColeccion']);
        Route::get('/colecciones/{id}/requests', [ApiClientController::class, 'listRequests']);
        // 30-oct F4: usuarios de la colección (compartir) y actividad, antes que /{id}
        Route::get('/colecciones/{id}/usuarios', [ApiColaboracionController::class, 'listUsuarios']);
        Route::post('/colecciones/{id}/usuarios', [ApiColaboracionController::class, 'addUsuarios']);
        Route::delete('/colecciones/{id}/usuarios/{uid}', [ApiColaboracionController::class, 'deleteUsuario']);
        Route::get('/colecciones/{id}/auditoria', [ApiColaboracionController::class, 'getAuditoria']);
        // 30-oct F2: importar (fija, antes que /{id}), reordenar, duplicar y exportar
        Route::post('/colecciones/importar', [ApiColeccionController::class, 'importar']);
        Route::put('/colecciones/{id}/reordenar', [ApiColeccionController::class, 'reordenar']);
        Route::post('/colecciones/{id}/duplicar', [ApiColeccionController::class, 'duplicarColeccion']);
        Route::get('/colecciones/{id}/exportar', [ApiColeccionController::class, 'exportar']);
        Route::get('/colecciones/{id}', [ApiClientController::class, 'getColeccion']);
        Route::put('/colecciones/{id}', [ApiClientController::class, 'editColeccion']);
        Route::delete('/colecciones/{id}', [ApiClientController::class, 'deleteColeccion']);

        // Requests
        Route::get('/requests/{id}', [ApiClientController::class, 'getRequest']);
        Route::post('/requests', [ApiClientController::class, 'addRequest']);
        Route::put('/requests/{id}', [ApiClientController::class, 'editRequest']);
        Route::delete('/requests/{id}', [ApiClientController::class, 'deleteRequest']);
        // 30-oct F2: mover y duplicar requests
        Route::put('/requests/{id}/mover', [ApiColeccionController::class, 'moverRequest']);
        Route::post('/requests/{id}/duplicar', [ApiColeccionController::class, 'duplicarRequest']);
        // 30-oct F3: ejemplos (respuestas guardadas) del request
        Route::get('/requests/{id}/ejemplos', [ApiEjemploController::class, 'listEjemplos']);
        Route::post('/requests/{id}/ejemplos', [ApiEjemploController::class, 'addEjemplo']);
        Route::get('/ejemplos/{id}', [ApiEjemploController::class, 'getEjemplo']);
        Route::put('/ejemplos/{id}', [ApiEjemploController::class, 'editEjemplo']);
        Route::delete('/ejemplos/{id}', [ApiEjemploController::class, 'deleteEjemplo']);

        // 30-oct F2: carpetas (anidadas) de la colección
        Route::post('/carpetas', [ApiColeccionController::class, 'addCarpeta']);
        Route::put('/carpetas/{id}', [ApiColeccionController::class, 'editCarpeta']);
        Route::delete('/carpetas/{id}', [ApiColeccionController::class, 'deleteCarpeta']);

        // Historial (DELETE sin id = limpiar, declarado antes que /historial/{id})
        Route::get('/historial', [ApiClientController::class, 'listHistorial']);
        Route::delete('/historial', [ApiClientController::class, 'clearHistorial']);
        Route::get('/historial/{id}', [ApiClientController::class, 'getHistorial']);
        Route::delete('/historial/{id}', [ApiClientController::class, 'deleteHistorial']);

        // Variables globales
        Route::get('/variables/origen-probar', [ApiClientController::class, 'probarOrigenVariable']); // 31-oct F6: vista previa del origen de una variable (antes que /variables/{id})
        Route::get('/variables', [ApiClientController::class, 'listVariables']);
        Route::post('/variables', [ApiClientController::class, 'addVariable']);
        Route::put('/variables/{id}', [ApiClientController::class, 'editVariable']);
        Route::delete('/variables/{id}', [ApiClientController::class, 'deleteVariable']);

        // 30-oct F4: entornos con secretos por usuario (las fijas /importar y /variables/... antes que las de /{id})
        Route::get('/entornos', [ApiColaboracionController::class, 'listEntornos']);
        Route::post('/entornos', [ApiColaboracionController::class, 'addEntorno']);
        Route::post('/entornos/importar', [ApiColaboracionController::class, 'importarEntorno']);
        Route::delete('/entornos/variables/{vid}', [ApiColaboracionController::class, 'deleteVariable']);
        Route::put('/entornos/variables/{vid}/mi-valor', [ApiColaboracionController::class, 'guardarMiValor']);
        Route::get('/entornos/{id}/resolver', [ApiColaboracionController::class, 'resolverEntorno']);
        Route::get('/entornos/{id}/exportar', [ApiColaboracionController::class, 'exportarEntorno']);
        Route::put('/entornos/{id}/variables', [ApiColaboracionController::class, 'guardarVariables']);
        Route::get('/entornos/{id}', [ApiColaboracionController::class, 'getEntorno']);
        Route::put('/entornos/{id}', [ApiColaboracionController::class, 'editEntorno']);
        Route::delete('/entornos/{id}', [ApiColaboracionController::class, 'deleteEntorno']);

        // Proxy (ejecutar y cancelar)
        Route::post('/ejecutar', [ApiProxyController::class, 'ejecutar']);
        Route::post('/ejecutar/cancelar/{uid}', [ApiProxyController::class, 'cancelar']);
    });
    // ? END API CLIENT



    // ! SERVIDOR SSH
    Route::get('/listServidores',           [ServidorController::class, 'listarServidores']);
    Route::get('/getStatsAllServidores',    [ServidorController::class, 'getStatsAllServidores']);
    Route::post('/reiniciarServidor',       [ServidorController::class, 'reiniciarServidor']);



    // ? START CAMBIO VENDEDORES AGENCIA
    Route::get('/listAlmacenesDynamo', [CambioAgenciaController::class, 'listAlmacenesDynamo']);
    Route::post('/getVendedorByIdentificacion', [CambioAgenciaController::class, 'getVendedorByIdentificacion']);
    Route::post('/editAgenciaVendedor', [CambioAgenciaController::class, 'editAgenciaVendedor']);
    Route::get('/vendedorAgenciaAuditoria', [CambioAgenciaController::class, 'vendedorAgenciaAuditoria']);
    // ? END CAMBIO VENDEDORES AGENCIA



    // ! START GESTION CLIENTES

    // ZONAS
    Route::get('/listAllZonas', [ZonaController::class, 'listAllZonas']);
    Route::get('/listZonasActivas', [ZonaController::class, 'listZonasActivas']);
    Route::get('/getZonaById/{id}', [ZonaController::class, 'getZonaById']);
    Route::post('/addZona', [ZonaController::class, 'addZona']);
    Route::post('/editZona/{id}', [ZonaController::class, 'editZona']);
    Route::delete('/deleteZona/{id}', [ZonaController::class, 'deleteZona']);

    // CLIENTES
    Route::get('/listAllClientes', [ClienteController::class, 'listAllClientes']);
    Route::get('/listClientesActivos', [ClienteController::class, 'listClientesActivos']);
    Route::get('/listClientesByUsuario', [ClienteController::class, 'listClientesByUsuario']);
    Route::get('/getClienteById/{id}', [ClienteController::class, 'getClienteById']);
    Route::post('/addCliente', [ClienteController::class, 'addCliente']);
    Route::post('/editCliente/{id}', [ClienteController::class, 'editCliente']);
    Route::delete('/deleteCliente/{id}', [ClienteController::class, 'deleteCliente']);
    Route::post('/asignarUsuarioCliente/{id}', [ClienteController::class, 'asignarUsuarioCliente']);
    Route::post('/desasignarUsuarioCliente/{id}', [ClienteController::class, 'desasignarUsuarioCliente']);
    Route::post('/importClientesExcel', [ClienteController::class, 'importClientesExcel']);

    // CONTACTOS
    Route::get('/listContactosByCliente/{clienteId}', [ContactoController::class, 'listContactosByCliente']);
    Route::get('/listContactosActivosByCliente/{clienteId}', [ContactoController::class, 'listContactosActivosByCliente']);
    Route::get('/getContactoById/{id}', [ContactoController::class, 'getContactoById']);
    Route::post('/addContacto', [ContactoController::class, 'addContacto']);
    Route::post('/editContacto/{id}', [ContactoController::class, 'editContacto']);
    Route::delete('/deleteContacto/{id}', [ContactoController::class, 'deleteContacto']);

    // CARGOS
    Route::get('/listAllCargos', [CargoController::class, 'listAllCargos']);

    // ACTIVIDADES
    Route::get('/listAllActividades', [ActividadClienteController::class, 'listAllActividades']);
    Route::get('/listActividadesByCliente/{clienteId}', [ActividadClienteController::class, 'listActividadesByCliente']);
    Route::get('/listActividadesPendientesByCliente/{clienteId}', [ActividadClienteController::class, 'listActividadesPendientesByCliente']);
    Route::get('/listActividadesTerminadasByCliente/{clienteId}', [ActividadClienteController::class, 'listActividadesTerminadasByCliente']);
    Route::get('/getActividadById/{id}', [ActividadClienteController::class, 'getActividadById']);
    Route::post('/addActividad', [ActividadClienteController::class, 'addActividad']);
    Route::post('/editActividad/{id}', [ActividadClienteController::class, 'editActividad']);
    Route::post('/cerrarActividad/{id}', [ActividadClienteController::class, 'cerrarActividad']);
    Route::post('/reasignarActividad/{id}', [ActividadClienteController::class, 'reasignarActividad']);
    Route::delete('/deleteActividad/{id}', [ActividadClienteController::class, 'deleteActividad']);

    Route::get('/listActividadesPendientesByUsuario/{fechaInicio}/{fechaFin}', [ActividadClienteController::class, 'listActividadesPendientesByUsuario']);
    Route::get('/listActividadesTerminadasByUsuario/{fechaInicio}/{fechaFin}', [ActividadClienteController::class, 'listActividadesTerminadasByUsuario']);
    Route::get('/listActividadesPendientesByUsuarioPorCampo/{tipo_campo}/{valor}', [ActividadClienteController::class, 'listActividadesPendientesByUsuarioPorCampo']);
    Route::get('/listActividadesTerminadasByUsuarioPorCampo/{tipo_campo}/{valor}', [ActividadClienteController::class, 'listActividadesTerminadasByUsuarioPorCampo']);

    // TIPOS DE ACTIVIDAD
    Route::get('/listAllTiposActividad', [TipoActividadController::class, 'listAllTiposActividad']);
    Route::get('/listTiposActividadActivos', [TipoActividadController::class, 'listTiposActividadActivos']);
    Route::post('/addTipoActividad', [TipoActividadController::class, 'addTipoActividad']);
    Route::post('/editTipoActividad/{id}', [TipoActividadController::class, 'editTipoActividad']);
    Route::delete('/deleteTipoActividad/{id}', [TipoActividadController::class, 'deleteTipoActividad']);

    // PRIORIDADES
    Route::get('/listAllPrioridades', [PrioridadActividadController::class, 'listAllPrioridades']);
    Route::get('/listPrioridadesActivas', [PrioridadActividadController::class, 'listPrioridadesActivas']);
    Route::post('/addPrioridad', [PrioridadActividadController::class, 'addPrioridad']);
    Route::post('/editPrioridad/{id}', [PrioridadActividadController::class, 'editPrioridad']);
    Route::delete('/deletePrioridad/{id}', [PrioridadActividadController::class, 'deletePrioridad']);

    // ESTADOS DE ACTIVIDAD
    Route::get('/listAllEstados', [EstadoActividadController::class, 'listAllEstados']);
    Route::get('/listEstadosActivos', [EstadoActividadController::class, 'listEstadosActivos']);
    Route::post('/addEstado', [EstadoActividadController::class, 'addEstado']);
    Route::post('/editEstado/{id}', [EstadoActividadController::class, 'editEstado']);
    Route::delete('/deleteEstado/{id}', [EstadoActividadController::class, 'deleteEstado']);

    // ADJUNTOS
    Route::get('/listAdjuntosByCliente/{clienteId}', [AdjuntoClienteController::class, 'listAdjuntosByCliente']);
    Route::get('/listAdjuntosByActividad/{actividadId}', [AdjuntoClienteController::class, 'listAdjuntosByActividad']);
    Route::get('/getAdjuntoById/{id}', [AdjuntoClienteController::class, 'getAdjuntoById']);
    Route::post('/addAdjunto', [AdjuntoClienteController::class, 'addAdjunto']);
    Route::post('/editAdjunto/{id}', [AdjuntoClienteController::class, 'editAdjunto']);
    Route::delete('/deleteAdjunto/{id}', [AdjuntoClienteController::class, 'deleteAdjunto']);

    // TIPOS DE ADJUNTO
    Route::get('/listAllTiposAdjunto', [TipoAdjuntoController::class, 'listAllTiposAdjunto']);
    Route::get('/listTiposAdjuntoActivos', [TipoAdjuntoController::class, 'listTiposAdjuntoActivos']);
    Route::post('/addTipoAdjunto', [TipoAdjuntoController::class, 'addTipoAdjunto']);
    Route::post('/editTipoAdjunto/{id}', [TipoAdjuntoController::class, 'editTipoAdjunto']);
    Route::delete('/deleteTipoAdjunto/{id}', [TipoAdjuntoController::class, 'deleteTipoAdjunto']);

    // ETIQUETAS
    Route::get('/listEtiquetasByActividad/{actividadId}', [EtiquetaActividadController::class, 'listEtiquetasByActividad']);
    Route::post('/addEtiquetaActividad', [EtiquetaActividadController::class, 'addEtiquetaActividad']);
    Route::post('/editEtiquetaActividad/{id}', [EtiquetaActividadController::class, 'editEtiquetaActividad']);
    Route::delete('/deleteEtiquetaActividad/{id}', [EtiquetaActividadController::class, 'deleteEtiquetaActividad']);

    // BITÁCORA
    Route::get('/listBitacora', [GestionClientesBitacoraController::class, 'listBitacora']);
    Route::get('/getBitacoraById/{id}', [GestionClientesBitacoraController::class, 'getBitacoraById']);
    Route::get('/getBitacoraByActividadClienteId/{id}', [GestionClientesBitacoraController::class, 'getBitacoraByActividadClienteId']);

    // SEMÁFOROS (cabecera)
    Route::get('/listAllSemaforos', [CSemaforoController::class, 'listAllSemaforos']);
    Route::get('/listSemaforosActivos', [CSemaforoController::class, 'listSemaforosActivos']);
    Route::post('/addSemaforo', [CSemaforoController::class, 'addSemaforo']);
    Route::post('/editSemaforo/{id}', [CSemaforoController::class, 'editSemaforo']);
    Route::delete('/deleteSemaforo/{id}', [CSemaforoController::class, 'deleteSemaforo']);

    // RANGOS DE SEMÁFORO (detalle)
    Route::get('/listDSemaforosByCSemaforo/{csemaforoId}', [DSemaforoController::class, 'listDSemaforosByCSemaforo']);
    Route::post('/addDSemaforo', [DSemaforoController::class, 'addDSemaforo']);
    Route::post('/editDSemaforo/{id}', [DSemaforoController::class, 'editDSemaforo']);
    Route::delete('/deleteDSemaforo/{id}', [DSemaforoController::class, 'deleteDSemaforo']);

    // ! END GESTION CLIENTES






    // !Tableau
    Route::get('/generateTokenTableau', [TableauAuthController::class, 'generateTokenTableau']);
    // !Power BI
    Route::post('/refreshDataset', [PowerBiRefreshDatasetController::class, 'refreshDataset']);
    Route::post('/getRefreshStatus', [PowerBiRefreshDatasetController::class, 'getRefreshStatus']);
    // !Google Sheets
    Route::get('/googleSheets/read', [GoogleSheetsController::class, 'read']);
    Route::post('/googleSheets/read', [GoogleSheetsController::class, 'read']);
    Route::get('/googleSheets/batchRead', [GoogleSheetsController::class, 'batchRead']);
    Route::post('/googleSheets/batchRead', [GoogleSheetsController::class, 'batchRead']);

    // GESTIONES
    Route::get('/listGestionByIdentificacion/{factura}', [GestionController::class, 'listGestionByIdentificacion']);
    Route::get('/listGestionesByIdAgencia', [GestionController::class, 'listGestionesByIdAgencia']);
    Route::post('/addGestion', [GestionController::class, 'addGestion']);
    Route::get('/listAllGestiones', [GestionController::class, 'listAllGestiones']);

    // GALERIA

    Route::post('/addGaleria/{caso_id}', [GaleriaController::class, 'addGaleria']); // Guardar la imagen
    Route::get('/listGaleriaByCasoId/{id}/{tabId}', [GaleriaController::class, 'listGaleriaByCasoId']); // Listar las imagenes
    Route::post('/editGaleria/{id}', [GaleriaController::class, 'editGaleria']); // Edita la imagen
    Route::delete('/deleteGaleria/{id}', [GaleriaController::class, 'deleteGaleria']); // Elimina la imagen
    Route::get('/listGaleriaBySolicitudCreditoId/{id}', [GaleriaController::class, 'listGaleriaBySolicitudCreditoId']); // Listar las imagenes
    Route::get('/listAllAdjuntosByCasoId/{caso_id}', [GaleriaController::class, 'listAllAdjuntosByCasoId']); // Lista Todos los archivos e imagenes del caso

    Route::get('/allTipoGaleria', [TipoGaleriaController::class, 'allTipoGaleria']); // Listar los tipos de imagenes

    // FONDO TABLERO

    Route::get('/listFondoTablero/{tab_id}', [GaleriaController::class, 'listFondoTablero']); // Listar las imagenes
    Route::post('/addFondoTablero/{tab_id}', [GaleriaController::class, 'addFondoTablero']); // Guardar la imagen
    Route::post('/editFondoTablero/{id}', [GaleriaController::class, 'editFondoTablero']); // Edita la imagen
    Route::delete('/deleteFondoTablero/{id}', [GaleriaController::class, 'deleteFondoTablero']); // Elimina la imagen

    // ARCHIVO

    Route::post('/addArchivo/{caso_id}', [ArchivoController::class, 'addArchivo']); // Guardar
    Route::post('/addArchivo2/{caso_id}', [ArchivoController::class, 'addArchivo2']); // Guardar
    Route::post('/addArrayArchivos/{caso_id}', [ArchivoController::class, 'addArrayArchivos']); // Guardar
    Route::get('/listArchivoByCasoId/{id}/{tableroListaId}', [ArchivoController::class, 'listArchivoByCasoId']); // Listar
    Route::post('/editArchivo/{id}', [ArchivoController::class, 'editArchivo']); // Editar
    Route::post('/editArchivo2/{id}', [ArchivoController::class, 'editArchivo2']); // Editar
    Route::delete('/deleteArchivo/{id}', [ArchivoController::class, 'deleteArchivo']); // Eliminar
    //Para documentos de equifax
    Route::post('/addArchivosEquifax/{caso_id}', [ArchivoController::class, 'addArchivosEquifax']); // Guardar
    Route::get('/listArchivosSinFirmaEquifaxByCasoId/{caso_id}', [ArchivoController::class, 'listArchivosSinFirmaEquifaxByCasoId']); // Listar sin firmas
    Route::post('/editArchivosEquifax/{id}', [ArchivoController::class, 'editArchivosEquifax']); // Editar
    Route::get('/listArchivosEquifaxFirmadosByCasoId/{caso_id}', [ArchivoController::class, 'listArchivosEquifaxFirmadosByCasoId']); // Listar de firmados

    // Etiqueta

    Route::post('/addEtiqueta', [EtiquetaController::class, 'addEtiqueta']); // Guardar
    Route::get('/listEtiquetaByCasoId/{id}', [EtiquetaController::class, 'listEtiquetaByCasoId']); // Listar
    // Route::put('/updateEtiqueta/{id}', [EtiquetaController::class, 'updateEtiqueta']); // Editar
    Route::delete('/deleteEtiqueta/{id}', [EtiquetaController::class, 'deleteEtiqueta']); // Eliminar

    // ENTIDAD

    Route::get('/searchById/{id}', [EntidadController::class, 'searchById']); // Listar
    Route::get('/searchByCedula/{cedula}', [EntidadController::class, 'searchByCedula']); // Listar
    Route::post('/updateEntidad', [EntidadController::class, 'updateEntidad']); // Editar

    // BITACORA

    Route::get('/listBitacoraByCasoId/{id}', [BitacoraController::class, 'listBitacoraByCasoId']); // Listar

    // TABLERO

    Route::post('/addTablero', [TableroController::class, 'addTablero']); // guardar
    Route::get('/listTableroByUser/{user_id}', [TableroController::class, 'listTableroByUser']); // listar
    // Route::get('/listTableroMisCasos/{user_id}', [TableroController::class, 'listTableroMisCasos']); // listar tablero mis casos
    Route::post('/editTablero/{id}', [TableroController::class, 'editTablero']); // Editar
    Route::get('/listAllTableros', [TableroController::class, 'listAll']); // listar tablero mis casos
    Route::get('/listAllTablerosActivos', [TableroController::class, 'listAllTablerosActivos']); // listar tableros inactivos
    Route::get('/listAllTablerosInactivos', [TableroController::class, 'listAllTablerosInactivos']); // listar tableros inactivos
    Route::get('/listAllTablerosWithFases', [TableroController::class, 'listAllTablerosWithFases']); // listar tableros con sus fases
    Route::get('/listByTablerosIdWithFases/{tab_id}', [TableroController::class, 'listByTablerosIdWithFases']); // listar tableros con sus fases
    Route::get('/editMiembrosByTableroId/{id}', [TableroController::class, 'editMiembrosByTableroId']); // Editar los miembros del tablero
    Route::get('/usuariosTablero/{tabId}', [TableroController::class, 'usuariosTablero']); // usuariosTablero
    Route::get('/listTableroByDepId/{dep_id}', [TableroController::class, 'listTableroByDepId']); // listar

    Route::get('/permisoTableroUsuario/{tab_id}/{user_id}', [TableroController::class, 'permisoTableroUsuario']); // pemiso del usuario tablero
    Route::get('/listTablerosByUserId/{user_id}', [TableroController::class, 'listTablerosByUserId']); // lista de tableros por user_id

    // !START MIS CASOS
    Route::get('/listarMisCasos', [TableroController::class, 'listarMisCasos']); // 9-dic: paginada (reemplaza a las 6 de abajo)
    // QUITADO 9-dic:
    // Route::get('/listTableroMisCasosPendientes/{fechaInicio}/{fechaFin}/{user_id}', [TableroController::class, 'listTableroMisCasosPendientes']);
    // Route::get('/listTableroMisCasosTerminados/{fechaInicio}/{fechaFin}/{user_id}', [TableroController::class, 'listTableroMisCasosTerminados']);
    // Route::get('/listTableroMisCasosRechazados/{fechaInicio}/{fechaFin}/{user_id}', [TableroController::class, 'listTableroMisCasosRechazados']);

    // Route::get('/listTableroMisCasosPendientesPorCampo/{tipo_campo}/{valor}/{user_id}', [TableroController::class, 'listTableroMisCasosPendientesPorCampo']);
    // Route::get('/listTableroMisCasosTerminadosPorCampo/{tipo_campo}/{valor}/{user_id}', [TableroController::class, 'listTableroMisCasosTerminadosPorCampo']);
    // Route::get('/listTableroMisCasosRechazadosPorCampo/{tipo_campo}/{valor}/{user_id}', [TableroController::class, 'listTableroMisCasosRechazadosPorCampo']);
    // !END MIS CASOS



    // !START TODOS LOS CASOS
    Route::get('/listarTodosLosCasos', [TableroController::class, 'listarTodosLosCasos']); // pantalla de auditores, paginada (reemplaza a las 18 de abajo)
    // // *por fechas
    // Route::get('/listTodosLosCasosPendientesSuperUsuario/{fechaInicio}/{fechaFin}', [TableroController::class, 'listTodosLosCasosPendientesSuperUsuario']);
    // Route::get('/listTodosLosCasosTerminadosSuperUsuario/{fechaInicio}/{fechaFin}', [TableroController::class, 'listTodosLosCasosTerminadosSuperUsuario']);
    // Route::get('/listTodosLosCasosRechazadosSuperUsuario/{fechaInicio}/{fechaFin}', [TableroController::class, 'listTodosLosCasosRechazadosSuperUsuario']);
    // Route::get('/listTodosLosCasosPendientesAdministrador/{fechaInicio}/{fechaFin}/{tab_id}', [TableroController::class, 'listTodosLosCasosPendientesAdministrador']);
    // Route::get('/listTodosLosCasosTerminadosAdministrador/{fechaInicio}/{fechaFin}/{tab_id}', [TableroController::class, 'listTodosLosCasosTerminadosAdministrador']);
    // Route::get('/listTodosLosCasosRechazadosAdministrador/{fechaInicio}/{fechaFin}/{tab_id}', [TableroController::class, 'listTodosLosCasosRechazadosAdministrador']);
    // Route::get('/listTodosLosCasosPendientesUsuarioComun/{fechaInicio}/{fechaFin}/{tab_id}', [TableroController::class, 'listTodosLosCasosPendientesUsuarioComun']);
    // Route::get('/listTodosLosCasosTerminadosUsuarioComun/{fechaInicio}/{fechaFin}/{tab_id}', [TableroController::class, 'listTodosLosCasosTerminadosUsuarioComun']);
    // Route::get('/listTodosLosCasosRechazadosUsuarioComun/{fechaInicio}/{fechaFin}/{tab_id}', [TableroController::class, 'listTodosLosCasosRechazadosUsuarioComun']);

    // // *por campo
    // Route::get('/listTodosLosCasosPendientesSuperUsuarioPorCampo/{tipo_campo}/{valor}', [TableroController::class, 'listTodosLosCasosPendientesSuperUsuarioPorCampo']);
    // Route::get('/listTodosLosCasosTerminadosSuperUsuarioPorCampo/{tipo_campo}/{valor}', [TableroController::class, 'listTodosLosCasosTerminadosSuperUsuarioPorCampo']);
    // Route::get('/listTodosLosCasosRechazadosSuperUsuarioPorCampo/{tipo_campo}/{valor}', [TableroController::class, 'listTodosLosCasosRechazadosSuperUsuarioPorCampo']);
    // Route::get('/listTodosLosCasosPendientesAdministradorPorCampo/{tipo_campo}/{valor}/{tab_id}', [TableroController::class, 'listTodosLosCasosPendientesAdministradorPorCampo']);
    // Route::get('/listTodosLosCasosTerminadosAdministradorPorCampo/{tipo_campo}/{valor}/{tab_id}', [TableroController::class, 'listTodosLosCasosTerminadosAdministradorPorCampo']);
    // Route::get('/listTodosLosCasosRechazadosAdministradorPorCampo/{tipo_campo}/{valor}/{tab_id}', [TableroController::class, 'listTodosLosCasosRechazadosAdministradorPorCampo']);
    // Route::get('/listTodosLosCasosPendientesUsuarioComunPorCampo/{tipo_campo}/{valor}/{tab_id}', [TableroController::class, 'listTodosLosCasosPendientesUsuarioComunPorCampo']);
    // Route::get('/listTodosLosCasosTerminadosUsuarioComunPorCampo/{tipo_campo}/{valor}/{tab_id}', [TableroController::class, 'listTodosLosCasosTerminadosUsuarioComunPorCampo']);
    // Route::get('/listTodosLosCasosRechazadosUsuarioComunPorCampo/{tipo_campo}/{valor}/{tab_id}', [TableroController::class, 'listTodosLosCasosRechazadosUsuarioComunPorCampo']);
    // !END TODOS LOS CASOS



    // !START REASIGNAR CASOS
    Route::get('/listReasignarCasosPendientesSuperUsuario/{fechaInicio}/{fechaFin}', [TableroController::class, 'listReasignarCasosPendientesSuperUsuario']);
    Route::get('/listReasignarCasosPendientesAdministrador/{fechaInicio}/{fechaFin}/{tab_id}', [TableroController::class, 'listReasignarCasosPendientesAdministrador']);
    Route::get('/listReasignarCasosPendientesUsuarioComun/{fechaInicio}/{fechaFin}/{tab_id}/{user_id}', [TableroController::class, 'listReasignarCasosPendientesUsuarioComun']);
    // !END REASIGNAR CASOS

    // !START MOVER CASOS MASIVAMENTE
    Route::get('/listFasesByTableroId/{tab_id}', [TableroController::class, 'listFasesByTableroId']);
    Route::get('/listTiposCasoByTableroId/{tab_id}', [TableroController::class, 'listTiposCasoByTableroId']);
    Route::get('/listEstadosByTableroId/{tab_id}', [TableroController::class, 'listEstadosByTableroId']);
    Route::get('/listCasosByFiltros/{tab_id}/{fase_id}/{tipo_caso_id}/{estado_id}/{fechaInicio}/{fechaFin}', [TableroController::class, 'listCasosByFiltros']);
    Route::get('/listRespuestasCaso/{tab_id}/{tipo_caso_id}/{fas_id}/{estado_id}', [EstadosFormulasController::class, 'listRespuestasCaso']);
    // !END MOVER CASOS MASIVAMENTE

    // DEPARTAMENTO

    Route::get('/allDepartamento', [DepartamentoController::class, 'allDepartamento']); // listar
    Route::get('/listDepAllUser', [DepartamentoController::class, 'listAllUser']); // listar
    Route::get('/listDepartamento', [DepartamentoController::class, 'listDepartamento']); // listar
    Route::post('/addDepartamento', [DepartamentoController::class, 'addDepartamento']); // guardar
    Route::post('/editDepartamento/{id}', [DepartamentoController::class, 'editDepartamento']); // Editar
    Route::delete('/deleteDepartamento/{id}', [DepartamentoController::class, 'deleteDepartamento']); // Eliminar

    // NOTAS

    Route::post('/addNota', [NotaController::class, 'addNota']); // guardar
    Route::get('/listNotaByCasoId/{id}', [NotaController::class, 'listNotaByCasoId']); // listar
    Route::post('/updateNota/{id}', [NotaController::class, 'updateNota']); // Editar
    Route::delete('/deleteNota/{id}', [NotaController::class, 'deleteNota']); // Eliminar

    // CASO

    Route::get('/listCasoById/{id}', [CasoController::class, 'listCasoById']); // listar
    Route::post('/editPrioridadCaso/{id}', [CasoController::class, 'editPrioridadCaso']);
    Route::post('/editarTipoCaso/{id}', [CasoController::class, 'editarTipoCaso']);
    Route::post('/editObservacion/{id}', [CasoController::class, 'editObservacion']); // Editar la observación del caso
    Route::get('/listHistoricoEstadoCaso/{caso_id}', [CasoController::class, 'listHistoricoEstadoCaso']); // listado/ historico de los estados del caso
    Route::get('/listHistorialCaso/{caso_id}', [CasoController::class, 'listHistorialCaso']); // listado/ historico de los estados del caso
    Route::get('/listHistorialCasoAgrupadoTablero/{caso_id}', [CasoController::class, 'listHistorialCasoAgrupadoTablero']); // listado/ historico de los estados del caso
    Route::get('/listCasosPendientesByCliente/{identificacion}', [CasoController::class, 'listCasosPendientesByCliente']); // listado/ historico de los estados del caso
    Route::get('/listCasosTerminadosByCliente/{identificacion}', [CasoController::class, 'listCasosTerminadosByCliente']); // listado/ historico de los estados del caso
    Route::get('/listUsuarioComunCasosPendienteByCliente/{identificacion}', [CasoController::class, 'listUsuarioComunCasosPendienteByCliente']); // listado/ historico de los estados del caso
    Route::get('/listUsuarioComunCasosTerminadosByCliente/{identificacion}', [CasoController::class, 'listUsuarioComunCasosTerminadosByCliente']); // listado/ historico de los estados del caso
    Route::get('/listActividadesCategoria2ByUserId/{user_id}', [CasoController::class, 'listActividadesCategoria2ByUserId']); // listado/ historico de los estados del caso
    Route::post('/editDuracionCaso', [CasoController::class, 'editDuracionCaso']); // Editar la observación del caso
    Route::get('/listAllActividadesByUserId/{user_id}', [CasoController::class, 'listAllActividadesByUserId']); // listado/ historico de los estados del caso
    Route::post('/reasignarCasosMasivo', [CasoController::class, 'reasignarCasosMasivo']); // Editar la observación del caso
    Route::post('/editAccesoPublico/{caso_id}', [CasoController::class, 'editAccesoPublico']); // Editar la observación del caso
    Route::post('/editAccesoPublicoActividadCliente/{caso_id}', [CasoController::class, 'editAccesoPublicoActividadCliente']); // Editar la observación del caso

    // CTAREA

    Route::post('/addCTarea', [CTareaController::class, 'addCTarea']); // guardar
    Route::get('/listCTareas', [CTareaController::class, 'listCTareas']); // guardar
    Route::post('/editCTarea/{id}', [CTareaController::class, 'editCTarea']); // Edita la tarea
    Route::delete('/deleteCTarea/{id}', [CTareaController::class, 'deleteCTarea']); // Edita la tarea

    // CACTIVIDAD

    // Route::post('/addCActividad', [CActividadController::class, 'addCActividad']); // guardar
    Route::post('/addCTipoActividad', [CActividadController::class, 'addCTipoActividad']); // guardar
    Route::get('listCTipoActividadByIdTablero/{tab_id}', [CActividadController::class, 'listCTipoActividadByIdTablero']); // listar
    Route::get('listCTipoActividadByIdTableroEstadoActivo/{tab_id}', [CActividadController::class, 'listCTipoActividadByIdTableroEstadoActivo']); // listar
    Route::get('listCTipoActividadByIdCasoId/{caso_id}', [CActividadController::class, 'listCTipoActividadByIdCasoId']); // listar
    // Route::get('allCTipoActividades', [CActividadController::class, 'allCTipoActividades']); // listar todo
    Route::post('/editCTipoActividad/{id}', [CActividadController::class, 'editCTipoActividad']); // Edita la actividad
    Route::delete('/deleteCTipoActividad/{id}', [CActividadController::class, 'deleteCTipoActividad']); // Eliminar

    // DACTIVIDAD

    Route::post('/addDTipoActividad', [DActividadController::class, 'addDTipoActividad']); // guardar
    // Route::get('listActividadesByIdCasoId/{caso_id}/{user_id}', [DActividadController::class, 'listActividadesByIdCasoId']); // listar activiades por user_id
    Route::get('listActividadesByDepIdCasoId/{caso_id}/{dep_id}', [DActividadController::class, 'listActividadesByDepIdCasoId']); // listar actividades por departamento USUARIO COMUN
    Route::get('listAllActividadesByCasoId/{caso_id}', [DActividadController::class, 'listAllActividadesByCasoId']); // listar ALL actividades SUPER USUARIO
    Route::post('/updateDActividad/{id}', [DActividadController::class, 'updateDActividad']); // Edita la actividad
    Route::post('/editAccesoActividad/{id}', [DActividadController::class, 'editAccesoActividad']); // Edita el acceso publico de la actividad
    Route::get('listActividadesByUserId/{user_id}', [DActividadController::class, 'listActividadesByUserId']); // listar TABLA DE MIS ACTIVIDADES
    // Route::delete('/deleteCTipoActividad/{id}', [DActividadController::class, 'deleteCTipoActividad']); // Eliminar
    Route::post('/addDTipoActividadTabla/{user_id}', [DActividadController::class, 'addDTipoActividadTabla']); // guardar
    Route::post('/updateDActividadTabla/{id}/{user_id}', [DActividadController::class, 'updateDActividadTabla']); // Edita la actividad
    Route::get('listActividadesIniciadasByUserId/{user_id}', [DActividadController::class, 'listActividadesIniciadasByUserId']); // listar para el calendario

    // CTIPORESULTADOCIERRE

    Route::post('/addCTipoResultadoCierre', [CTipoResultadoCierreController::class, 'addCTipoResultadoCierre']); // guardar
    Route::get('listCTipoResultadoCierreByIdTablero/{tab_id}', [CTipoResultadoCierreController::class, 'listCTipoResultadoCierreByIdTablero']); // listar
    Route::get('listCTipoResultadoCierreByIdTableroEstadoActivo/{tab_id}', [CTipoResultadoCierreController::class, 'listCTipoResultadoCierreByIdTableroEstadoActivo']); // listar
    Route::get('listCTipoResultadoCierreByIdCasoId/{caso_id}', [CTipoResultadoCierreController::class, 'listCTipoResultadoCierreByIdCasoId']); // listar
    Route::post('/editCTipoResultadoCierre/{id}', [CTipoResultadoCierreController::class, 'editCTipoResultadoCierre']); // Edita la actividad
    Route::delete('/deleteCTipoResultadoCierre/{id}', [CTipoResultadoCierreController::class, 'deleteCTipoResultadoCierre']); // Eliminar
    Route::get('listResultadoIniciadoByTableroId/{tab_id}', [CTipoResultadoCierreController::class, 'listResultadoIniciadoByTableroId']); // listar

    // TIPO CASO

    Route::post('/addTipoCaso', [TipoCasoController::class, 'addTipoCaso']); // guardar
    Route::get('listTipoCasoByIdTablero/{tab_id}', [TipoCasoController::class, 'listTipoCasoByIdTablero']); // listar
    Route::get('listAllTipoCaso', [TipoCasoController::class, 'listAllTipoCaso']); // listar
    Route::get('listTipoCasoByIdTableroEstadoActivo/{tab_id}', [TipoCasoController::class, 'listTipoCasoByIdTableroEstadoActivo']); // listar
    Route::get('listTipoCasoNuevoCaso/{tab_id}', [TipoCasoController::class, 'listTipoCasoNuevoCaso']); // 31-dic: lo que pide Nuevo Caso al abrir
    Route::post('/listTipoCasoPorCliente', [TipoCasoController::class, 'listTipoCasoPorCliente']); // 31-dic: Nuevo Caso con «Consultar primero la cédula»
    Route::get('listTipoCasoByIdCasoId/{caso_id}', [TipoCasoController::class, 'listTipoCasoByIdCasoId']); // listar
    Route::get('listByIdTipoCasoActivo/{tc_id}', [TipoCasoController::class, 'listByIdTipoCasoActivo']); // listar
    Route::post('/editTipoCaso/{id}', [TipoCasoController::class, 'editTipoCaso']); // Edita la actividad
    Route::delete('/deleteTipoCaso/{id}', [TipoCasoController::class, 'deleteTipoCaso']); // getByTipoCasIdFormu
    Route::get('/getByTipoCasIdFormu/{tcId}', [TipoCasoController::class, 'getByTipoCasIdFormu']); //
    Route::get('/getFormulaByTipoCasoId/{tcId}', [TipoCasoController::class, 'getFormulaByTipoCasoId']); // trae la formula del tipo de caso
    Route::get('/listTipoCasoByCategoria/{num_categoria}', [TipoCasoController::class, 'listTipoCasoByCategoria']); // trae los tipos de caso por categoria_caso

    // TAREAS INDIVIDUALES

    Route::get('listTareasCasoById/{caso_id}/{tab_id}', [TareaController::class, 'listTareasCasoById']); // by caso_id
    Route::post('/addTareas', [TareaController::class, 'addTareas']); // guardar
    Route::post('/editTareas/{id}', [TareaController::class, 'editTareas']); // Editar
    Route::delete('/deleteTareas/{id}', [TareaController::class, 'deleteTareas']); // Eliminar

    // MIEMBROS DEL CASO

    Route::get('listMiembrosCasoById/{caso_id}', [CasoController::class, 'listMiembrosCasoById']); // by caso_id
    Route::post('/editMiembrosCaso/{id}', [CasoController::class, 'editMiembrosCaso']); // Editar

    // USUARIOS

    Route::get('allUsers', [UserController::class, 'allUsers']); // by caso_id
    Route::get('listarUsuarios', [UserController::class, 'listarUsuarios']); // listado paginado (list-usuario)
    Route::get('usuarioAuditoria', [UserController::class, 'usuarioAuditoria']); // auditoría de un usuario (modal del listado)
    Route::get('listUsers', [UserController::class, 'listUsers']); // lista de usuario para el calendario
    Route::post('/addUser', [UserController::class, 'addUser']); // guardar
    Route::post('/editUser/{id}', [UserController::class, 'editUser']); // Editar
    Route::delete('/deleteUser/{id}', [UserController::class, 'deleteUser']); // Eliminar
    Route::get('/listCatalogosUsuarioDynamo', [UserController::class, 'listCatalogosUsuarioDynamo']); // puntos de venta, comprobantes y perfiles casados
    Route::get('/verificarAliasUsuario/{alias}', [UserController::class, 'verificarAliasUsuario']); // usu_alias en CRM y Dynamo
    Route::get('/buscarUsuarioPorCedula/{cedula}', [UserController::class, 'buscarUsuarioPorCedula']); // precarga del alta por cédula
    Route::get('/buscarUsuarioDynamoPorAlias/{alias}', [UserController::class, 'buscarUsuarioDynamoPorAlias']); // lo que el usuario tiene hoy en Dynamo (edición)
    Route::get('/sugerirAbreviacionEmpleado', [UserController::class, 'sugerirAbreviacionEmpleado']); // abreviación sugerida del empleado de Dynamo
    Route::get('/verificarAbreviacionEmpleado/{abreviacion}', [UserController::class, 'verificarAbreviacionEmpleado']); // abreviación ya usada en Dynamo
    Route::get('/proveedoresDropshipping', [UserController::class, 'proveedoresDropshipping']); // combo Proveedor del perfil DROPSHIPPING (paginado)
    Route::get('/proveedorDeUsuario/{userId}', [UserController::class, 'proveedorDeUsuario']); // proveedor ligado a un usuario (edición)
    Route::get('/catalogosMultinivel', [UserController::class, 'catalogosMultinivel']); // listas del bloque de corredor (perfil MULTINIVEL)
    Route::get('/corredorDeUsuario/{userId}', [UserController::class, 'corredorDeUsuario']); // datos de corredor de un usuario (edicion)
    Route::get('/listUsuariosByTableroId/{tablero_id}', [UserController::class, 'listUsuariosByTableroId']); // listar usuarios del tablero
    Route::get('/listUsuarioById/{user_id}', [UserController::class, 'listUsuarioById']); // listar usuario por ID

    Route::get('/listAlmacenes', [UserController::class, 'listAlmacenes']); // listar almacenes
    Route::get('/listAlmacenes2', [UserController::class, 'listAlmacenes2']); // listar almacenes

    Route::post('/editEnLineaUser/{user_id}', [UserController::class, 'editEnLineaUser']); // editar en linea del usuario

    // NOTIFICACIONES

    Route::get('/allByDepartamento/{id}', [NotificacionesController::class, 'allByDepartamento']);
    Route::get('/listByDepartamento/{id}', [NotificacionesController::class, 'listByDepartamento']);
    Route::post('/editLeidoNotificacion/{id}', [NotificacionesController::class, 'editLeidoNotificacion']);
    Route::post('/editLeidoAllNotificaciones/{id}', [NotificacionesController::class, 'editLeidoAllNotificaciones']);
    Route::get('/listNotificacionesCasoByUser_id', [NotificacionesController::class, 'listNotificacionesCasoByUser_id']);

    // REQUERIMIENTOS

    Route::get('listRequerimientosByFaseId/{fase_id}', [RequerimientoController::class, 'listRequerimientosByFaseId']); // by caso_id
    Route::post('/addRequerimientos', [RequerimientoController::class, 'addRequerimientos']); // guardar
    Route::post('/editRequerimientos/{id}', [RequerimientoController::class, 'editRequerimientos']); // Editar
    Route::delete('/deleteRequerimientos/{id}', [RequerimientoController::class, 'deleteRequerimientos']); // Eliminar
    // 28-oct: las fases para "Habilitado en las fases" y la auditoría de los requerimientos de una fase.
    Route::get('/listFasesAgrupadasPorTablero', [RequerimientoController::class, 'listFasesAgrupadasPorTablero']);
    // 06-nov: las opciones al configurar los tipos que llena el sistema.
    Route::get('/listOpcionesRequerimientosAutomaticos', [RequerimientoController::class, 'listOpcionesRequerimientosAutomaticos']);
    Route::get('/listDatosCotizadorTipoCaso/{tipo_caso_id}', [RequerimientoController::class, 'listDatosCotizadorTipoCaso']);
    Route::post('/avisoDatoCotizadorRequerimiento', [RequerimientoController::class, 'avisoDatoCotizadorRequerimiento']);
    Route::get('/requerimientosAuditoria/{fase_id}', [RequerimientoController::class, 'requerimientosAuditoria']);
    // 10-dic: lo que necesita el modal del requerimiento para configurar sus excepciones.
    Route::get('/requerimientosExcepcionesDatos/{tipo_caso_id}', [RequerimientoController::class, 'requerimientosExcepcionesDatos']);


    // CActividadCliente

    Route::post('/addCActividadCliente', [CActividadClienteController::class, 'addCActividadCliente']); // guardar
    Route::get('/listCActividadClienteByIdTablero/{tab_id}', [CActividadClienteController::class, 'listCActividadClienteByIdTablero']); // listar
    Route::post('/editCActividadCliente/{id}', [CActividadClienteController::class, 'editCActividadCliente']); // Editar
    Route::get('/listCACReqCaso', [CActividadClienteController::class, 'listCACReqCaso']); //
    // Estados

    Route::get('/listEstadosByTablero/{tab_id}', [EstadosController::class, 'listEstadosByTablero']); // listar
    Route::get('/listEstadosActivoByTablero/{tab_id}', [EstadosController::class, 'listEstadosActivoByTablero']); // listar
    Route::post('/addEstado', [EstadosController::class, 'addEstado']); // guardar
    Route::post('/editEstado/{id}', [EstadosController::class, 'editEstado']); // Editar
    Route::delete('/deleteEstado/{id}', [EstadosController::class, 'deleteEstado']); // Eliminar
    Route::get('/listTipoEstado', [EstadosController::class, 'listTipoEstado']); // 12-dic: catálogo Inicio y fin (Inicial, Final)
    Route::get('/listResultadoEstado', [EstadosController::class, 'listResultadoEstado']); // 12-dic: catálogo Resultado (Aprobado, Rechazado)

    // RespuestasCaso

    Route::get('/listRespuestasCasoByTablero/{tab_id}', [RespuestasCasoController::class, 'listRespuestasCasoByTablero']); // listar
    Route::get('/listRespuestasCasoActivoByTablero/{tab_id}', [RespuestasCasoController::class, 'listRespuestasCasoActivoByTablero']); // listar
    Route::post('/addRespuestasCaso', [RespuestasCasoController::class, 'addRespuestasCaso']); // guardar
    Route::post('/editRespuestasCaso/{id}', [RespuestasCasoController::class, 'editRespuestasCaso']); // Editar
    Route::delete('/deleteRespuestasCaso/{id}', [RespuestasCasoController::class, 'deleteRespuestasCaso']); // Eliminar

    // EstadosFormulas

    Route::get('/listEstadosFormulasByTablero/{tab_id}', [EstadosFormulasController::class, 'listEstadosFormulasByTablero']); // listar
    Route::get('/listEstadosFormulasByTabIdByTipoCasoId/{tab_id}/{tipo_caso_id}', [EstadosFormulasController::class, 'listEstadosFormulasByTabIdByTipoCasoId']); // listar
    Route::post('/addEstadosFormulas', [EstadosFormulasController::class, 'addEstadosFormulas']); // guardar
    Route::post('/editEstadosFormulas/{id}', [EstadosFormulasController::class, 'editEstadosFormulas']); // Editar
    Route::delete('/deleteEstadosFormulas/{id}', [EstadosFormulasController::class, 'deleteEstadosFormulas']); // Eliminar
    Route::get('/listarTiposCasoTablero/{tab_id}', [EstadosFormulasController::class, 'listarTiposCasoTablero']); // listar

    // FLUJOS POR TIPO DE CASO (menú FLUJOS-TIPO-CASO). 12-dic-2026: venían de EstadosFormulasController, con las mismas URLs.

    Route::get('/listEstadosFormulasFlujoByTipoCasoId/{tipo_caso_id}', [FlujosTipoCasoController::class, 'listEstadosFormulasFlujoByTipoCasoId']); // 27-oct: flujo del tipo de caso
    Route::get('/listFlujoCatalogosByTipoCasoId/{tipo_caso_id}', [FlujosTipoCasoController::class, 'listFlujoCatalogosByTipoCasoId']); // 28-oct: combos del editor del flujo
    Route::post('/guardarFlujoTipoCaso/{tipo_caso_id}', [FlujosTipoCasoController::class, 'guardarFlujoTipoCaso']); // 28-oct: Guardar del editor del flujo
    Route::post('/clonarTipoCaso/{tipo_caso_id}', [FlujosTipoCasoController::class, 'clonarTipoCaso']); // 28-oct: clonar el tipo de caso con su flujo; 07-nov: con nombre
    Route::get('/sugerirNombreClonTipoCaso/{tipo_caso_id}', [FlujosTipoCasoController::class, 'sugerirNombreClonTipoCaso']); // 07-nov: nombre que propone Clonar
    // 07-nov: la URL era /listTiposCasoByTableroId/{tab_id}, que ya existe (TableroController, Mover casos) y quedaba tapada: renombrada.
    Route::get('/listTiposCasoUsanTablero/{tab_id}', [FlujosTipoCasoController::class, 'listTiposCasoUsanTablero']); // 07-nov: tipos de caso que usan un tablero
    Route::post('/crearFaseFlujo/{tipo_caso_id}', [FlujosTipoCasoController::class, 'crearFaseFlujo']); // 07-nov: nueva fase desde el editor del flujo
    Route::post('/ordenarFasesFlujo/{tipo_caso_id}', [FlujosTipoCasoController::class, 'ordenarFasesFlujo']); // 07-nov: ordenar las fases de un tablero desde el editor; 11-dic: también el orden de los casos
    Route::post('/modificarCrearCasoAlConsultarFlujo/{tipo_caso_id}', [FlujosTipoCasoController::class, 'modificarCrearCasoAlConsultarFlujo']); // 11-dic: switch «Crear el caso al consultar el cliente» desde el editor
    // 07-nov (etapas 2 y 3 del editor de flujos): configuración del tablero, tableros del tipo, copiar y revisar.
    Route::get('/listConfiguracionTableroFlujo/{tab_id}', [FlujosTipoCasoController::class, 'listConfiguracionTableroFlujo']);
    Route::post('/modificarFaseFlujo/{tipo_caso_id}', [FlujosTipoCasoController::class, 'modificarFaseFlujo']);
    Route::post('/crearEstadoFlujo/{tipo_caso_id}', [FlujosTipoCasoController::class, 'crearEstadoFlujo']);
    Route::post('/modificarEstadoFlujo/{tipo_caso_id}', [FlujosTipoCasoController::class, 'modificarEstadoFlujo']);
    Route::post('/eliminarEstadoFlujo/{tipo_caso_id}', [FlujosTipoCasoController::class, 'eliminarEstadoFlujo']);
    Route::post('/crearRespuestaFlujo/{tipo_caso_id}', [FlujosTipoCasoController::class, 'crearRespuestaFlujo']);
    Route::post('/modificarRespuestaFlujo/{tipo_caso_id}', [FlujosTipoCasoController::class, 'modificarRespuestaFlujo']);
    Route::post('/eliminarRespuestaFlujo/{tipo_caso_id}', [FlujosTipoCasoController::class, 'eliminarRespuestaFlujo']);
    Route::get('/listTablerosTipoCasoFlujo/{tipo_caso_id}', [FlujosTipoCasoController::class, 'listTablerosTipoCasoFlujo']);
    Route::post('/agregarTableroTipoCasoFlujo/{tipo_caso_id}', [FlujosTipoCasoController::class, 'agregarTableroTipoCasoFlujo']);
    Route::post('/quitarTableroTipoCasoFlujo/{tipo_caso_id}', [FlujosTipoCasoController::class, 'quitarTableroTipoCasoFlujo']);
    Route::post('/prepararCopiaFormulasFlujo/{tipo_caso_id}', [FlujosTipoCasoController::class, 'prepararCopiaFormulasFlujo']);
    Route::post('/revisarFlujoTipoCaso/{tipo_caso_id}', [FlujosTipoCasoController::class, 'revisarFlujoTipoCaso']);


    // ActividadesFormulas

    Route::get('/listActividadesFormulasByTablero/{tab_id}', [ActividadesFormulasController::class, 'listActividadesFormulasByTablero']); // listar
    Route::post('/addActividadesFormulas', [ActividadesFormulasController::class, 'addActividadesFormulas']); // guardar
    Route::post('/editActividadesFormulas/{id}', [ActividadesFormulasController::class, 'editActividadesFormulas']); // Editar
    Route::delete('/deleteActividadesFormulas/{id}', [ActividadesFormulasController::class, 'deleteActividadesFormulas']); // Eliminar
    Route::get('/listActividadFormulaById/{result_id_actual}/{result_id}', [ActividadesFormulasController::class, 'listActividadFormulaById']); // listar

    // Perfil Analistas

    Route::get('/listAllPerfilAnalistas', [PerfilAnalistasController::class, 'listAllPerfilAnalistas']); // guardar
    Route::post('/addPerfilAnalistas', [PerfilAnalistasController::class, 'addPerfilAnalistas']); // guardar
    Route::post('/editPerfilAnalistas/{id}', [PerfilAnalistasController::class, 'editPerfilAnalistas']); // Editar
    Route::delete('/deletePerfilAnalistas/{id}', [PerfilAnalistasController::class, 'deletePerfilAnalistas']); // Eliminar

    // CONTROL TIEMPOS CASO

    Route::post('/editCalcularTiemposCaso/{caso_id}', [CasoController::class, 'editCalcularTiemposCaso']); // Editar
    Route::delete('/deleteCasoById/{caso_id}', [CasoController::class, 'deleteCasoById']); // Eliminar caso por el id

    // TIPO CASO FORMULAS

    Route::get('/listTpoCasoFormulasById/{tab_id}/{tc_id}', [TipoCasoFormulasController::class, 'listTpoCasoFormulasById']); // listar por la llave tab_id y tc_id
    Route::get('/listTpoCasoFormulas', [TipoCasoFormulasController::class, 'listTpoCasoFormulas']); // listar all
    Route::get('/listTpoCasoFormulasActivos', [TipoCasoFormulasController::class, 'listTpoCasoFormulasActivos']); // listar activos
    Route::post('/addTipoCasoFormulas', [TipoCasoFormulasController::class, 'addTipoCasoFormulas']); // guardar
    Route::post('/editTipoCasoFormulas/{id}', [TipoCasoFormulasController::class, 'editTipoCasoFormulas']); // editar
    Route::delete('/deleteTipoCasoFormulas/{id}', [TipoCasoFormulasController::class, 'deleteTipoCasoFormulas']); // eliminar

    // TUTORIALES

    Route::get('/listTutoriales', [TutorialController::class, 'listTutoriales']); // Lista los tutoriales
    Route::post('/addTutorial', [TutorialController::class, 'addTutorial']);
    Route::post('/editTutorial/{id}', [TutorialController::class, 'editTutorial']);
    Route::delete('/deleteTutorial/{id}/{tipo_registro}', [TutorialController::class, 'deleteTutorial']);

    Route::get('/listTutorialesByUserId/{user_id}', [TutorialUsuarioController::class, 'listTutorialesByUserId']);
    Route::post('/addEditTutorialUsuarios', [TutorialUsuarioController::class, 'addEditTutorialUsuarios']);
    Route::post('/listUsuariosByArchivoGaleriaId', [TutorialUsuarioController::class, 'listUsuariosByArchivoGaleriaId']);

    // RENEGOCIACION
    Route::post('/validarFacturaRenegociacion', [DdocumentoController::class, 'validarFacturaRenegociacion']);
    Route::post('/renegociaciones/renegociacionesJuanNarvaezMasivo', [RenegociacionesController::class, 'renegociacionesJuanNarvaezMasivo']);

    // RENEGOCIACION CON SOLICITUD + APROBACION (workflow 2 usuarios)
    Route::get('/renegociaciones/facturasPorCedula/{cedula}', [RenegociacionesController::class, 'facturasPorCedula']);
    Route::get('/renegociaciones/productosPorFactura/{doctran}', [RenegociacionesController::class, 'productosPorFactura']);
    Route::post('/renegociaciones/solicitud/crear', [RenegociacionesController::class, 'crearSolicitud']);
    Route::post('/renegociaciones/solicitud/editar/{id}', [RenegociacionesController::class, 'editarSolicitud']);
    Route::get('/renegociaciones/solicitud/listar', [RenegociacionesController::class, 'listarSolicitudes']);
    Route::get('/renegociaciones/solicitud/listar-paginado', [RenegociacionesController::class, 'listarSolicitudesPaginado']);
    Route::get('/renegociaciones/solicitud/previsualizar/{id}', [RenegociacionesController::class, 'previsualizarSolicitud']);
    Route::post('/renegociaciones/solicitud/ejecutar', [RenegociacionesController::class, 'ejecutarSolicitudes']);
    Route::get('/renegociaciones/solicitud/previsualizar-reversion/{id}', [RenegociacionesController::class, 'previsualizarReversion']);
    Route::post('/renegociaciones/solicitud/revertir/{id}', [RenegociacionesController::class, 'revertirSolicitud']);
    Route::get('/renegociaciones/solicitud/auditoria/{id}', [RenegociacionesController::class, 'auditoriaSolicitud']);

    // PAGARE
    Route::post('/addHistorialPagare', [RenegociacionController::class, 'addHistorialPagare']); // add los doctran de openceo al crm
    Route::get('/listHistorialPagare/{ddo_doctran}', [RenegociacionController::class, 'listHistorialPagare']); // listar doctran del crm
    Route::get('/getPagareByCodigoHistorial/{codigo_historial}', [RenegociacionController::class, 'getPagareByCodigoHistorial']); // obtener pagare del crm

    // SERIES GENERADAS

    Route::post('/addSeriesGeneradas', [SeriesGeneradasController::class, 'addSeriesGeneradas']);

    // FASES
    Route::get('/listFasesByTableroId', [FaseController::class, 'listFasesByTableroId']);
    Route::get('/agenciasCrmUsuario', [FaseController::class, 'agenciasCrmUsuario']);

    // FASES 2
    Route::post('/listTableroCompleto', [FaseController2::class, 'listTableroCompleto']);

    // Route::get('/listDirectorioCrm', [DirectorioController::class, 'listDirectorioCrm']);
    Route::post('/addDirectorio', [DirectorioController::class, 'addDirectorio']); // guardar
    Route::post('/editDirectorio/{id}', [DirectorioController::class, 'editDirectorio']); // Editar
    Route::delete('/deleteDirectorio/{id}', [DirectorioController::class, 'deleteDirectorio']); // Eliminar

    // REPORTES LINK

    Route::get('/listAllReporteLink', [ReporteLinkController::class, 'listAllReporteLink']); // listar
    Route::post('/addReporteLink', [ReporteLinkController::class, 'addReporteLink']); // guardar
    Route::post('/editReporteLink/{id}', [ReporteLinkController::class, 'editReporteLink']); // Editar
    Route::delete('/deleteReporteLink/{id}', [ReporteLinkController::class, 'deleteReporteLink']); // Eliminar

    Route::get('/listUsuariosByReporteId/{id}', [ReporteLinkUsuariosController::class, 'listUsuariosByReporteId']); // listar
    Route::post('/addEditReporteLinkUsuarios', [ReporteLinkUsuariosController::class, 'addEditReporteLinkUsuarios']); // guardar

    Route::get('/listReporteLinkByUserId/{id}', [ReporteLinkController::class, 'listReporteLinkByUserId']); // listar
    Route::get('/listUsuActivosReportes', [ReporteLinkController::class, 'listUsuActivosReportes']); // listar
    Route::get('/listReportesByUsuId/{id}', [ReporteLinkController::class, 'listReportesByUsuId']); // listar
    Route::get('/listAllReportes', [ReporteLinkController::class, 'listAllReportes']); // listar
    Route::post('/editReporteUsuario', [ReporteLinkController::class, 'editReporteUsuario']);

    // ULTIMO ID

    Route::get('/addCasoOscarBravo', [UltimoIdController::class, 'addCasoOscarBravo']);

    // TAREAS 2

    Route::get('/listTareasByTipoCasoId/{tipo_caso_id}/{caso_id}', [Tareas2Controller::class, 'listTareasByTipoCasoId']);
    Route::post('/editTareas2/{tarea_id}', [Tareas2Controller::class, 'editTareas2']);

    // UsuarioAlmacenes

    Route::get('/listAlmacenesByUserId/{id}', [UsuarioAlmacenController::class, 'listAlmacenesByUserId']); // listar
    Route::post('/addEditUsuarioAlmacenes', [UsuarioAlmacenController::class, 'addEditUsuarioAlmacenes']); // guardar



    // ----------------------------------------------------------------------------------------------------------------------
    // ----------------------------------- START RUTAS FELIPAO --------------------------------------------------------------
    // ----------------------------------------------------------------------------------------------------------------------

    //CRM CONTROLLER PRINCIPAL
    Route::get('/crmTablero/{id}', [CrmController::class, 'list']);
    //notificaciones
    Route::post('/addNotificacion', [NotificacionesController::class, 'add']);

    Route::post('/listaComentarios', [ComentariosController::class, 'listaComentarios']);

    Route::post('/actualizarTarea', [TareaController::class, 'actualizarTarea']);
    Route::post('/actualizarTareas', [TareaController::class, 'actualizarTareas']);
    Route::get('/buscarTarea/{id}', [TareaController::class, 'buscarTarea']);

    //------------------------------------------------------------------>FASE
    Route::post('/listFase', [FaseController::class, 'list']);
    // Kanban paginado: carga inicial (10 por columna) y siguiente pagina de una columna
    Route::post('/listFaseKanban', [FaseController::class, 'listFaseKanban']);
    Route::post('/listCasosByFase', [FaseController::class, 'listCasosByFase']);
    // Modo Lista paginado (mismos permisos y filtros que el Kanban) y su Excel
    Route::post('/listCasosLista', [FaseController::class, 'listCasosLista']);
    Route::post('/exportCasosLista', [FaseController::class, 'exportCasosLista']);
    Route::post('/addFase', [FaseController::class, 'add']);
    Route::put('/editFase', [FaseController::class, 'edit']);
    Route::get('/faseActualById/{faseId}', [FaseController::class, 'faseActualById']); //actualizarOrdenFases
    Route::post('/actualizarOrdenFases', [FaseController::class, 'actualizarOrdenFases']); //
    // Route::put('/update-flujos', [FlujoController::class, 'updateFlujos']);
    // Route::delete('/delete-flujo/{id}', [FlujoController::class, 'delete']);

    //------------------------------------------------------------------>CASO
    Route::put('/editCasoFase', [CasoController::class, 'editFase']);
    Route::put('/bloqueoCaso', [CasoController::class, 'bloqueoCaso']);
    Route::get('/casoById/{id}', [CasoController::class, 'casoById']);
    // 27-oct: la consulta GaranCheck casada con el caso (cabecera y pestaña Calificación)
    Route::get('/casoConsultaGarancheck/{caso_id}', [CasoConsultaGarancheckController::class, 'mostrar'])->where('caso_id', '[0-9]+');
    // 26-nov: comportamiento y tipo de cliente del caso (cabecera del modal; la misma regla de la tarjeta del tablero)
    Route::get('/perfilComportamientoCaso/{caso_id}', [CasoController::class, 'perfilComportamientoCaso'])->where('caso_id', '[0-9]+');
    // 17-dic: la barra del cliente arriba de los tabs del caso (4 contadores y los otros casos activos del aviso)
    Route::get('/resumenClienteCaso/{caso_id}', [CasoController::class, 'resumenClienteCaso'])->where('caso_id', '[0-9]+');
    // 26-nov: opciones de los filtros de comportamiento y tipo de cliente (Kanban y lista)
    Route::get('/perfilComportamientoOpciones', [CasoController::class, 'perfilComportamientoOpciones']);
    // 30-oct (fase 3b de Yupana): el botón Calificar / Reintentar del caso: consulta con la agencia del caso, casa la consulta y guarda la calificación.
    Route::post('/casoCalificar/{caso_id}', [CasoConsultaGarancheckController::class, 'calificar'])->where('caso_id', '[0-9]+')->middleware('throttle:20,1,caso-calificar');
    // 11-dic: el ACEPTAR de Nuevo Caso al consultar: correo y celular al cliente y al formulario del caso.
    Route::post('/casoClienteContacto/{caso_id}', [CasoClienteContactoController::class, 'modificar'])->where('caso_id', '[0-9]+')->middleware('throttle:60,1,caso-cliente-contacto');
    // 19-nov-2026: la precalifica del caso (pestaña Precalifica) y su Reintentar (sale solo si falló).
    Route::get('/listPrecalifica/{caso_id}', [PrecalificaController::class, 'listPrecalifica'])->where('caso_id', '[0-9]+');
    Route::post('/reintentarPrecalifica/{caso_id}', [PrecalificaController::class, 'reintentarPrecalifica'])->where('caso_id', '[0-9]+');
    // 23-nov-2026: vista previa de la precalifica por cédula en el modal del cliente de Nuevo Caso (solo lee).
    Route::get('/precalificaVistaPrevia/{tipo_caso_id}/{identificacion}', [PrecalificaController::class, 'vistaPrevia'])
        ->where(['tipo_caso_id' => '[0-9]+', 'identificacion' => '[0-9]{10,13}']);
    Route::put('/editCaUsAs', [CasoController::class, 'reasignarCaso']);
    Route::post('/respuestaCaso', [CasoController::class, 'respuestaCaso']);
    Route::post('/respuestaCasoMasivo', [CasoController::class, 'respuestaCasoMasivo']);
    Route::get('/depUserTablero/{casoId}', [CasoController::class, 'depUserTablero']);
    Route::get('/addCasoOPMICreativa/{cppId}', [CasoController::class, 'addCasoOPMICreativa']);
    Route::put('/actualizarCaso/{casoId}/{tabId}', [CasoController::class, 'actualizarCaso']); //
    Route::put('/asignarmeCaso/{casoId}/{userId}', [CasoController::class, 'asignarmeCaso']); //
    Route::post('/crearFormularioSoporte', [CasoController::class, 'crearFormularioSoporte']);

    Route::get('/getCasoFormulario', [CasoController::class, 'getCasoFormulario']); //

    //---------------------------------------------------------------->PRUEBAS
    Route::get('/actualizarReqCaso/{entId}', [CasoController::class, 'validarClienteSolicitudCredito']); //
    /************************  FORMULARIOS   *********************** */
    Route::get('/listAllForm', [CFormularioController::class, 'listAll']); //
    Route::get('/getFormById/{id}', [CFormularioController::class, 'getFormById']); //
    /************************  REQUERIMIENTOS CASO   *********************** */
    Route::post('/addSolicitudCreditoReqCaso', [ReqCasoController::class, 'addSolicitudCreditoReqCaso']); // Guardar
    Route::get('/listAllReqCaso/{casoId}', [ReqCasoController::class, 'listAll']);
    Route::post('/editReqTipoFile', [ReqCasoController::class, 'editReqTipoFile']);
    Route::post('/editReqCaso', [ReqCasoController::class, 'edit']);
    Route::post('/solicitudCreditoVendedorGenerar', [ReqCasoController::class, 'solicitudCreditoVendedorGenerar']);
    Route::post('/solicitudCreditoVendedorReimprimir', [ReqCasoController::class, 'solicitudCreditoVendedorReimprimir']);
    Route::post('/solicitudCreditoVendedorPdf', [ReqCasoController::class, 'solicitudCreditoVendedorPdf']);
    Route::post('/solicitudCreditoVendedorGuardarPdf', [ReqCasoController::class, 'solicitudCreditoVendedorGuardarPdf']);
    Route::get('/listaReqCasoId/{casoId}', [ReqCasoController::class, 'listaReqCasoId']); //
    Route::get('/listReqCasoId/{casoId}', [ReqCasoController::class, 'listReqCasoId']);

    Route::post('/addTarea', [TareaController::class, 'add']);
    Route::get('/listTareas', [TareaController::class, 'list']);
    Route::get('/byCedula/{cedula}', [EntidadController::class, 'byCedula']); // Listar

    Route::post('/listaComentarios', [ComentariosController::class, 'listaComentarios']);
    Route::post('/guardarComentario', [ComentariosController::class, 'guardarComentario']);

    Route::get('/listUsuariosActivos', [UserController::class, 'listUsuariosActivos']);
    Route::get('/listUsuariosActivos2', [UserController::class, 'listUsuariosActivos2']);

    Route::get('/listCasosUsuarios/{tabId}', [TableroProcesosController::class, 'list']); //list

    /************************  OPENCEO   *********************** */
    Route::get('/clienteByCedula/{cedula}', [ClienteOpenceoController::class, 'byCedula']);
    Route::get('/listClientes/{parametro}', [ClienteOpenceoController::class, 'list']);
    Route::get('/clienteCasoList/{depId}', [ClienteOpenceoController::class, 'clienteCasoList']);
    Route::get('/solicitudByEntId/{entIdentificacion}/{userId}', [solicitudCreditoController::class, 'solicitudByEntId']);

    /************************  PEDIDO MOVIL OPENCEO   ****************** */
    Route::get('/getPedidoById/{cppId}', [PedidoMovilController::class, 'getPedidoById']);
    Route::get('/comprasCliente/{entId}', [DashboardController::class, 'comprasCliente']);


    // ----------------------------------------------------------------------------------------------------------------------
    // ------------------------------------ END RUTAS FELIPAO ---------------------------------------------------------------
    // ----------------------------------------------------------------------------------------------------------------------



    // -----------------------------------------------------------------------------------------
    // -----------------------------------------------------------------------------------------
    // ----------------------- START RUTAS JAIRO  ----------------------------------------------

    //Partes
    Route::get('/listado', [PartesController::class, 'listado']);
    Route::get('/byParte/{parte}', [PartesController::class, 'byParte']);
    Route::post('/grabaParte', [PartesController::class, 'grabaParte']);
    Route::get('/eliminaParte/{parte}', [PartesController::class, 'eliminaParte']);

    //Configuracion Items
    Route::get('/listadoConfig', [ConfigItemsController::class, 'listado']);
    Route::get('/listadoProductos', [ConfigItemsController::class, 'productos']);
    Route::get('/listadoPartes', [ConfigItemsController::class, 'partes']);
    Route::post('/grabaConfig', [ConfigItemsController::class, 'grabaConfig']);
    Route::get('/byConfig/{producto}', [ConfigItemsController::class, 'byConfig']);
    Route::get('/eliminaConfig/{producto}', [ConfigItemsController::class, 'eliminaConfig']);
    Route::post('/validaConfig', [ConfigItemsController::class, 'validaConfig']);

    //Relacion Lineas Gex
    Route::get('/listadoRelacion', [RelacionLineasGexController::class, 'listado']);
    Route::get('/listadoProductosGex', [RelacionLineasGexController::class, 'productos']);
    Route::get('/listadoLineas', [RelacionLineasGexController::class, 'lineas']);
    Route::post('/grabaRela', [RelacionLineasGexController::class, 'grabaRela']);
    Route::get('/byRela/{linea}/{producto}', [RelacionLineasGexController::class, 'byRela']);
    Route::get('/eliminaRela/{linea}/{producto}', [RelacionLineasGexController::class, 'eliminaRela']);

    //Excepción Gex
    Route::get('/listadoExepcion', [ExepcionGexController::class, 'listado']);
    Route::get('/listadoProductosExcep', [ExepcionGexController::class, 'productos']);
    Route::post('/grabaExep', [ExepcionGexController::class, 'grabaExep']);
    Route::get('/byExcep/{excep}', [ExepcionGexController::class, 'byExcep']);
    Route::get('/eliminaExep/{excep}', [ExepcionGexController::class, 'eliminaExep']);
    Route::get('/gexRelacionado/{tipo_producto}', [ExepcionGexController::class, 'gexRelacionado']);
    Route::post('/validaExcep', [ExepcionGexController::class, 'validaExcep']);

    //Rubro de Reserva
    Route::get('/listadoRubros', [RubrosReservaController::class, 'listado']);
    Route::post('/grabaRubro', [RubrosReservaController::class, 'grabaRubro']);
    Route::get('/byRubro/{rubro}', [RubrosReservaController::class, 'byRubro']);
    Route::get('/eliminaRubro/{rubro}', [RubrosReservaController::class, 'eliminaRubro']);

    //Preingreso de Series
    Route::get('/listadoPreIngreso', [PreIngresoController::class, 'listado']);
    Route::get('/listadoProdPI', [PreIngresoController::class, 'productos']);
    Route::get('/listadoBodegas', [PreIngresoController::class, 'bodegas']);
    Route::get('/listadoClientes/{busqueda}', [PreIngresoController::class, 'clientes']);
    Route::post('/grabaPreIngreso', [PreIngresoController::class, 'grabaPreIngreso']);
    Route::get('/byPreIngreso/{numero}', [PreIngresoController::class, 'byPreIngreso']);
    Route::get('/anulaPreIngreso/{numero}', [PreIngresoController::class, 'anulaPreIngreso']);
    Route::get('/eliminaPreIngreso/{numero}', [PreIngresoController::class, 'eliminaPreIngreso']);
    Route::get('/cargaIngresos', [PreIngresoController::class, 'cargaIngresos']);
    Route::get('/cargaDetalleIngreso/{id}/{tipo}', [PreIngresoController::class, 'cargaDetalleIngreso']);
    Route::get('/cargaPreingresos', [PreIngresoController::class, 'cargaPreingresos']);
    Route::get('/cargaRelaciones', [PreIngresoController::class, 'cargaRelaciones']);
    Route::post('/relacionaPreIngreso', [PreIngresoController::class, 'relacionaPreIngreso']);
    Route::get('/quitaRelacionPI/{numero}/{usuario}', [PreIngresoController::class, 'quitaRelacionPI']);
    Route::get('/validaSeriePreIngreso/{producto}/{serie}/{tipo}', [PreIngresoController::class, 'validaSerie']);

    //Despacho de Series
    Route::get('/listadoDocumentosDes/{bodega}', [DespachoController::class, 'listado']);
    Route::get('/bodegaUsuario/{usuario}', [DespachoController::class, 'bodegaUsuario']);
    Route::get('/listadoProdDes/{id}/{tipo}', [DespachoController::class, 'productos']);
    Route::get('/listadoBodegasDes', [DespachoController::class, 'bodegas']);
    Route::get('/listadoClientesDes/{tipo}/{id}', [DespachoController::class, 'clientes']);
    Route::post('/grabaDespacho', [DespachoController::class, 'grabaDespacho']);
    Route::get('/imprimeDespacho/{numero}', [DespachoController::class, 'imprimeDespacho']);
    Route::get('/listadoDespachos', [DespachoController::class, 'listadoDespachos']);
    Route::get('/byDespacho/{numero}', [DespachoController::class, 'byDespacho']);
    Route::get('/anulaDespacho/{numero}/{bodDest}', [DespachoController::class, 'anulaDespacho']);
    Route::get('/eliminaDespacho/{numero}/{bodDest}', [DespachoController::class, 'eliminaDespacho']);
    Route::get('/validaSerie/{producto}/{serie}/{bodega}/{tipo}', [DespachoController::class, 'validaSerie']);

    //Inventario de Series
    Route::get('/listadoProdInv', [InventarioController::class, 'productos']);
    Route::get('/listadoBodegasInv', [InventarioController::class, 'bodegas']);
    Route::post('/grabaInventario', [InventarioController::class, 'grabaInventario']);
    Route::get('/imprimeInventario/{numero}', [InventarioController::class, 'imprimeInventario']);
    Route::get('/listadoInventarios', [InventarioController::class, 'listado']);
    Route::get('/byInventario/{numero}', [InventarioController::class, 'byInventario']);
    Route::get('/byInventarioProc/{numero}', [InventarioController::class, 'byInventarioProc']);
    Route::get('/anulaInventario/{numero}', [InventarioController::class, 'anulaInventario']);
    Route::get('/eliminaInventario/{numero}', [InventarioController::class, 'eliminaInventario']);
    Route::get('/validaSerieInv/{producto}/{serie}/{tipo}', [InventarioController::class, 'validaSerieInv']);

    //Kardex de Series
    Route::get('/listadoProdKar', [KardexSeriesController::class, 'productos']);
    Route::get('/listadoBodegasKar', [KardexSeriesController::class, 'bodegas']);
    Route::get('/kardexSeries/{fecIni}/{fecFin}/{bodega}/{producto}/{tipo}/{serie}', [KardexSeriesController::class, 'kardexSeries']);

    //Contratos GEX
    Route::get('/contratosGex', [ContratosController::class, 'listado']);
    Route::get('/almacenes', [ContratosController::class, 'almacenes']);
    Route::get('/facturas/{almacen}', [ContratosController::class, 'facturas']);
    Route::get('/datosContrato/{factura}', [ContratosController::class, 'datosContrato']);
    Route::get('/byContrato/{almacen}/{numero}', [ContratosController::class, 'byContrato']);
    Route::post('/grabaContrato', [ContratosController::class, 'grabaContrato']);
    Route::get('/eliminaContrato/{almacen}/{numero}', [ContratosController::class, 'eliminaContrato']);

    //Relacion Usuarios Almacen Gex
    Route::get('/listadoRelaUsuAlma', [RelacionUsuariosAlamcenGexController::class, 'listado']);
    Route::get('/listadoUsuariosRela', [RelacionUsuariosAlamcenGexController::class, 'usuarios']);
    Route::get('/listadoAlmacenesRela', [RelacionUsuariosAlamcenGexController::class, 'almacenes']);
    Route::post('/grabaRelaUsuAlma', [RelacionUsuariosAlamcenGexController::class, 'grabaRela']);
    Route::get('/byRelaUsuAlma/{usuario}/{almacen}', [RelacionUsuariosAlamcenGexController::class, 'byRela']);
    Route::get('/eliminaRelaUsuAlma/{usuario}/{almacen}', [RelacionUsuariosAlamcenGexController::class, 'eliminaRela']);

    //Ventas Totales Gex
    Route::get('/listadoAlamaUsu/{usuario}', [VentasTotalesGexController::class, 'almacenes']);
    Route::get('/listadoVendedores', [VentasTotalesGexController::class, 'vendedores']);
    Route::get('/ventasTotalesGex/{almacen}/{usuario}/{vendedor}/{fecIni}/{fecFin}', [VentasTotalesGexController::class, 'VentasTotalesGex']);
    Route::get('/ventasTotalesGexAlmacen/{almacen}/{usuario}/{fecIni}/{fecFin}', [VentasTotalesGexController::class, 'VentasTotalesGexAlmacen']);

    //Inventario a la Fecha de Series
    Route::get('/listadoProdInvFec', [InventarioFechaSeriesController::class, 'productos']);
    Route::get('/listadoBodegasInvFec', [InventarioFechaSeriesController::class, 'bodegas']);
    Route::get('/invFecSeries/{fecCorte}/{bodega}/{producto}', [InventarioFechaSeriesController::class, 'invFecSeries']);

    //Informe de Inventario de Series
    Route::get('/listadoInv/{bodega}', [InformeInventarioSeriesController::class, 'inventarios']);
    Route::get('/listadoBodegasInfInv', [InformeInventarioSeriesController::class, 'bodegas']);
    Route::get('/infInvSeries/{bodega}/{numero}', [InformeInventarioSeriesController::class, 'infInvSeries']);

    //Comparativo de Series
    Route::get('/listadoInvCompa/{bodega}', [ComparativoSeriesController::class, 'inventarios']);
    Route::get('/listadoBodegasCompa', [ComparativoSeriesController::class, 'bodegas']);
    Route::get('/comparativoSeries/{fecCorte}/{bodega}/{numero}', [ComparativoSeriesController::class, 'comparativoSeries']);

    //Ventas Productos
    Route::get('/listadoLineasVentas', [VentasProductosGexController::class, 'lineas']);
    Route::get('/listadoLineasMotosVentas', [VentasProductosGexController::class, 'lineasMotos']);
    Route::get('/listadoProductosVentas/{tipoProd}', [VentasProductosGexController::class, 'productos']);
    Route::get('/listadaoAlmacenesVentas', [VentasProductosGexController::class, 'almacenes']);
    Route::get('/listadoFormasPago', [VentasProductosGexController::class, 'formasPago']);
    Route::get('/listadoVendedoresVentas', [VentasProductosGexController::class, 'vendedores']);
    Route::get('/VentasProductosGex/{tipoProd}/{producto}/{sucursal}/{formaPago}/{vendedor}/{fecIni}/{fecFin}', [VentasProductosGexController::class, 'VentasProductosGex']);
    Route::get('/VentasMotosGex/{tipoProd}/{producto}/{sucursal}/{formaPago}/{vendedor}/{fecIni}/{fecFin}', [VentasProductosGexController::class, 'VentasMotosGex']);

    //Relacion Almacen Vendedor Gex
    Route::get('/listadoRelaAlmaVen', [RelacionAlamcenVendedorGexController::class, 'listado']);
    Route::get('/listadoAlmacenesRelaV', [RelacionAlamcenVendedorGexController::class, 'almacenes']);
    Route::get('/listadoVendedoresRela', [RelacionAlamcenVendedorGexController::class, 'vendedores']);
    Route::post('/grabaRelaAlmVen', [RelacionAlamcenVendedorGexController::class, 'grabaRelaAlmVen']);
    Route::get('/byRelaAlmVen/{almacen}/{vendedor}', [RelacionAlamcenVendedorGexController::class, 'byRelaAlmVen']);
    Route::get('/eliminaRelaAlmVen/{almacen}/{vendedor}', [RelacionAlamcenVendedorGexController::class, 'eliminaRelaAlmVen']);

    //Metas Gex
    Route::get('/listadoMeta', [MetasController::class, 'listado']);
    Route::get('/listadoAlmacenesMeta', [MetasController::class, 'almacenes']);
    Route::get('/listadoVendedoresMeta/{almacen}', [MetasController::class, 'vendedores']);
    Route::post('/grabaMeta', [MetasController::class, 'grabaMeta']);
    Route::get('/byMeta/{meta}/{almacen}', [MetasController::class, 'byMeta']);
    Route::get('/eliminaMeta/{meta}/{almacen}', [MetasController::class, 'eliminaMeta']);

    //Recalculos Metas Gex
    Route::get('/listadoMetaRecal', [MetasRecalcController::class, 'listado']);
    Route::get('/listadoAlmacenesMetaRecal', [MetasRecalcController::class, 'almacenes']);
    Route::get('/cargaInfoRecal/{almacen}/{mes}/{anio}', [MetasRecalcController::class, 'tomaInformacion']);
    Route::post('/grabaMetaRecal', [MetasRecalcController::class, 'grabaMetaRecal']);
    Route::get('/byMetaRecal/{metaRecal}/{almacen}', [MetasRecalcController::class, 'byMetaRecal']);
    Route::get('/eliminaMetaRecal/{metaRecal}/{almacen}', [MetasRecalcController::class, 'eliminaMetaRecal']);

    //Proceso de Metas
    Route::get('/listadoProcMeta', [ProcMetasController::class, 'listado']);
    Route::get('/listadoAlmacenesProcMeta', [ProcMetasController::class, 'almacenes']);
    Route::get('/procesaMetas/{almacen}/{mes}/{anio}', [ProcMetasController::class, 'procesaMetas']);
    Route::post('/grabaProcMeta', [ProcMetasController::class, 'grabaProcMeta']);
    Route::get('/byProcMeta/{cumpli}/{almacen}', [ProcMetasController::class, 'byProcMeta']);
    Route::get('/eliminaProcMeta/{cumpli}/{almacen}', [ProcMetasController::class, 'eliminaProcMeta']);

    //Comisiones
    Route::get('/listadoComisiones', [ComisionesController::class, 'listado']);
    Route::get('/byComision/{comi}', [ComisionesController::class, 'byComision']);
    Route::post('/grabaComi', [ComisionesController::class, 'grabaComi']);
    Route::get('/eliminaComision/{comi}', [ComisionesController::class, 'eliminaComision']);

    //Proceso de Comisiones
    Route::get('/listadoProcComi', [ProcComiController::class, 'listado']);
    Route::get('/listadoAlmacenesProcComi', [ProcComiController::class, 'almacenes']);
    Route::get('/listadoCumplimientos/{almacen}', [ProcComiController::class, 'cumplimientos']);
    Route::get('/procesaComisiones/{cumplimiento}/{almacen}', [ProcComiController::class, 'procesaComisiones']);
    Route::post('/grabaProcComi', [ProcComiController::class, 'grabaProcComi']);
    Route::get('/byProcComi/{comi}/{cumpli}/{almacen}', [ProcComiController::class, 'byProcComi']);
    Route::get('/eliminaProcComi/{comi}/{cumpli}/{almacen}', [ProcComiController::class, 'eliminaProcComi']);

    // ----------------------- END RUTAS JAIRO  -----------------------------------------------
    // ----------------------------------------------------------------------------------------
    // ----------------------------------------------------------------------------------------

});

Route::group(["prefix" => "formulario", 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function () {

    // FORMULARIOS2

    Route::get('/listAll', [Formulario2Controller::class, 'listAll']);
    Route::get('/listFormByTipoCaso/{tipoCaso_id}', [Formulario2Controller::class, 'listFormByTipoCaso']);

    Route::post('/addEditFormulario', [Formulario2Controller::class, 'addEditFormulario']);
    Route::delete('/deleteFormulario/{id}', [Formulario2Controller::class, 'deleteFormulario']);
    Route::get('/listAllSinRelacion', [Formulario2Controller::class, 'listAllSinRelacion']);

    Route::get('/listCFormulario/{cForm_id}', [Formulario2Controller::class, 'listCFormulario']);
    Route::post('/editValorRespuesta/{id}', [Formulario2Controller::class, 'editValorRespuesta']); // Editar

    // 9-dic: editor de formularios: respuestas por campo (aviso) y anchos de la vista previa en lote
    Route::get('/listConteoRespuestasCampos/{form_id}', [Formulario2Controller::class, 'listConteoRespuestasCampos'])->whereNumber('form_id');
    Route::post('/editAnchosCampos', [Formulario2Controller::class, 'editAnchosCampos']);

    // Route::get('/listCliente_byIdentificacion/{identificacion}', [Formulario2Controller::class, 'listCliente_byIdentificacion']); // lista del cliente por cedula
    Route::get('/listFacturasPendientes/{fechaInicio}/{fechaFin}', [Formulario2Controller::class, 'listFacturasPendientes']); // lista de facturas
    Route::get('/listFacturasProcesadas/{fechaInicio}/{fechaFin}', [Formulario2Controller::class, 'listFacturasProcesadas']); // lista de facturas
    Route::post('/af_obtener_facturas_cliente', [Formulario2Controller::class, 'af_obtener_facturas_cliente']);
    Route::get('/listProductosActivosDynamo', [Formulario2Controller::class, 'listProductosActivosDynamo']);
    Route::get('/getCasoVacacionesByCasoId/{caso_id}', [Formulario2Controller::class, 'getCasoVacacionesByCasoId']);

    Route::get('/listFormulariosUsuarios', [Formulario2UsuariosController::class, 'listFormulariosUsuarios']); // Formularios Usuarios
    Route::post('/addEditFormulariosUsuarios', [Formulario2UsuariosController::class, 'addEditFormulariosUsuarios']); // Formularios Usuarios
    Route::get('/listFormulariosByUsuId/{usu_id}', [Formulario2UsuariosController::class, 'listFormulariosByUsuId']); // Formularios Usuarios
    Route::get('/listRespuestasByFormId/{form_id}', [Formulario2UsuariosController::class, 'listRespuestasByFormId']); // Formularios Usuarios

    Route::get('/af_cliente_dfactura/{identificacion}', [Formulario2UsuariosController::class, 'af_cliente_dfactura']); // Formularios Usuarios

    Route::get('/listAllClientesDynamo', [Formulario2Controller::class, 'listAllClientesDynamo']); // lista de clientes para actividades caso
    Route::get('/listClienteDynamoByIdentificacion/{identificacion}', [Formulario2Controller::class, 'listClienteDynamoByIdentificacion']); // lista de clientes para actividades caso
});

/************************  CHAT   ****************** */
Route::group(["prefix" => "chat", 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function ($router) {
    Route::get('/listConversaciones/{userId}', [ChatController::class, 'listConversaciones']);
    Route::get('/listarMensajes/{converId}/{tipoConver}/{numeroPagina}', [ChatController::class, 'listarMensajes']);
    Route::post('/enviarMensaje/{converId}/{tipoConver}', [ChatController::class, 'enviarMensaje']); //
    Route::delete('/eliminarMensaje/{mensajeId}/{converId}/{tipoConver}', [ChatController::class, 'eliminarMensaje']); //
    Route::put('/actualizarMensaje/{converId}/{tipoConver}/{accion}', [ChatController::class, 'actualizarMensaje']); //
    Route::get('/usuariosParaChat', [ChatController::class, 'usuariosParaChat']); //
    Route::post('/iniciarChatNormal', [ChatController::class, 'iniciarChatNormal']);
    Route::post('/iniciarChatGrupal', [ChatController::class, 'iniciarChatGrupal']); //
    Route::get('/getImagenesSmg', [ChatController::class, 'getImagenesSmg']); //
    Route::get('/getMensaje/{id}', [ChatController::class, 'getMensaje']); //
    Route::get('/listarMensajesNoLeidos', [ChatController::class, 'listarMensajesNoLeidos']);
    Route::get('/usersGrupoChat/{converId}', [ChatController::class, 'usersGrupoChat']); //
    Route::post('/actualizarGrupo', [ChatController::class, 'actualizarGrupo']); //
    // ARCHIVOS E IMAGENES PARA EL CHAT
    Route::post('/addGaleriaArchivosChat', [ChatController::class, 'addGaleriaArchivosChat']);
    Route::get('/listarArchivosConver/{converId}/{tipoChat}', [ChatArchivosController::class, 'listarArchivosConver']);
    Route::get('/listarGaleriaConver/{converId}/{tipoChat}', [ChatArchivosController::class, 'listarGaleriaConver']);
});
// FORMULARIO AUTORIZACION TRATAMIENTO DE DATOS

Route::group(["prefix" => "autorizaciones", 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function ($router) {
    Route::post('/add', [FormAuthDatosCliController::class, 'add']);
    Route::get('/getAlmacenId/{id}', [FormAuthDatosCliController::class, 'getAlmacenId']);
    Route::get('/listAlmacenes', [FormAuthDatosCliController::class, 'listAlmacenes']);
    Route::get('/store', [FormAuthDatosCliController::class, 'store']);
    Route::get('/validarAutoTratDatos/{id}', [FormAuthDatosCliController::class, 'validarAutoTratDatos']);
});

Route::group(["prefix" => "crm/audi", 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function ($router) {
    Route::get('/cliTabAmortizacion/{cuentaanterior}', [ClienteAditoriaController::class, 'cliTabAmortizacion']);
});

Route::group(["prefix" => "crm/robot", 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function ($router) {
    Route::get('/reasignarCaso/{estadoFormId}/{casoId}/{tableroActualId}/{banMostrarVistaCreditoAprobado?}', [RobotCasoController::class, 'reasignarCaso']);
    // 10-dic: responder con lo que pide la fórmula (observación y/o una opción).
    Route::post('/responderCaso', [RobotCasoController::class, 'responderCaso']);
});

// CONSULTA DE IDENTIDAD POR CEDULA (fuentes externas: SRI oficial + Ecuador Legal)
Route::group(["prefix" => "consultas/identidad", 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function ($router) {
    Route::get('/consultarRucSri/{identificacion}', [ConsultaIdentidadExternoController::class, 'consultarRucSri']);
    Route::get('/consultarCedulaEcuadorLegal/{identificacion}', [ConsultaIdentidadExternoController::class, 'consultarCedulaEcuadorLegal']);
});

// CONSULTA DE CLIENTES A PROVEEDORES EXTERNOS (GaranCheck): usuario del CRM
Route::group(["prefix" => "consultas", 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function ($router) {
    // 27-oct: cada consulta a GaranCheck cobra: máximo 20 por minuto por usuario (Nuevo Caso).
    Route::post('/cliente', [ConsultasController::class, 'consultarCliente'])->middleware('throttle:20,1,consultas-cliente');
    // 28-oct: si la lupa saldrá de la caché (solo lee, no cobra): decide el texto del spinner de Nuevo Caso.
    Route::get('/cliente/cache/{identificacion}', [ConsultasController::class, 'cacheCliente'])->middleware('throttle:60,1,consultas-cliente-cache');
    // 30-oct: el contacto + dirección del modal del campo IDENTIFICACION CLIENTE PROVEEDOR (Nuevo Caso).
    Route::post('/cliente/contacto', [ConsultasController::class, 'guardarContactoCliente'])->middleware('throttle:60,1,consultas-cliente-contacto');
    // 30-dic: el precalifica de YUPANA solo con la cédula (campo IDENTIFICACION CLIENTE YUPANA); no crea ni modifica al cliente.
    Route::post('/yupana/precalifica', [YupanaController::class, 'precalifica'])->middleware('throttle:20,1,consultas-yupana');
    // 29-oct: pantalla de respuestas de proveedores (demo): solo lee crm.proveedor_respuestas.
    Route::post('/respuestas-proveedor/resumen', [ProveedorRespuestasController::class, 'resumen']);
    Route::post('/respuestas-proveedor/listar', [ProveedorRespuestasController::class, 'listar']);
    Route::get('/respuestas-proveedor/{id}', [ProveedorRespuestasController::class, 'ver']);
});

// FORMULARIOS FELIPE
Route::group(["prefix" => "form", 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function ($router) {
    Route::get('/list', [FormController::class, 'list']);
    Route::get('/storeA/{formId}', [FormController::class, 'storeA']);
    Route::get('/storeB/{formId}/{userId}', [FormController::class, 'storeB']);
    Route::get('/storeC/{casoId}', [FormController::class, 'storeC']);
    Route::get('/cargarFormulario/{formId}', [FormController::class, 'cargarFormulario']);
    Route::get('/listByDepar/{depId}/{userId}', [FormController::class, 'listByDepar']); //
    Route::get('/formUser/{depId}/{userId}', [FormController::class, 'formUser']); //formUser
    Route::get('/byId/{formId}', [FormController::class, 'byId']); //formUser
    Route::get('/listAll', [FormController::class, 'listAll']); //
    Route::get('/listAnonimos', [FormController::class, 'listAnonimos']);
    Route::get('/impresion/{formId}/{userId}', [FormController::class, 'impresion']); //impresion
    Route::put('/edit/{id}', [FormController::class, 'edit']); //
    Route::post('/addFormulario', [FormController::class, 'addFormulario']); //
    Route::get('listFormByIdTablero/{tab_id}', [FormController::class, 'listFormByIdTablero']); //
    Route::get('/storeCasoForm/{casoId}', [FormController::class, 'storeCasoForm']);

    Route::post('/guardarFormularioValores', [FormController::class, 'guardarFormularioValores']);
    Route::get('/cargarFormularioAyuda/{casoId}', [FormController::class, 'cargarFormularioAyuda']);
    Route::get('/getByTipoCasIdFormu/{formId}/{casoId}', [FormController::class, 'getByTipoCasIdFormu']);
});

Route::group(['prefix' => 'form/campo', 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function ($router) {
    Route::get('/store', [CampoController::class, 'store']);
    Route::get('/full/{id}', [CampoController::class, 'full']);
    Route::get('/list', [CampoController::class, 'list']);
    Route::get('/listAll', [CampoController::class, 'listAll']);
    Route::get('/byId/{id}', [CampoController::class, 'byId']);
    Route::get('/deleted', [CampoController::class, 'deleted']);
    Route::get('/restoreById/{id}', [CampoController::class, 'restoreById']);
    Route::put('/edit/{id}', [CampoController::class, 'edit']);
    Route::delete('/deleteById/{id}', [CampoController::class, 'deleteById']);
    Route::post('/add', [CampoController::class, 'add']); //addCampoValor
    //Route::post('/addCampoValor', [CampoController::class, 'addCampoValor']); //addCampoValor
    //----------------------------------------------------------------CAMPOS COMPONENTES FORMULARIO DINAMICO
    Route::get('/loadInitialData', [ComponentsController::class, 'loadInitialData']);
    Route::post('/listarEntidades', [ComponentsController::class, 'listarEntidades']);
});

Route::group(['prefix' => 'form/seccion', 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function ($router) {
    Route::get('/store', [FormSeccionController::class, 'store']);
    Route::post('/add', [FormSeccionController::class, 'add']);
    Route::put('/edit/{id}', [FormSeccionController::class, 'edit']);
});

//----------------------- PARAMETROS DIRECCION ----------------------------------------------
Route::group(['prefix' => 'parametros', 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function ($router) {
    Route::get('/direccion', [ParametrosController::class, 'direccion']); //
    Route::get('/direccionParroquias/{cantonId}', [ParametrosController::class, 'direccionParroquias']); //direccionParroquias
});

Route::group(["prefix" => "credito", 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function ($router) {

    // RESUMEN DE CASOS DEL CLIENTE
    Route::post('/listResumenCasosClienteByIdentificacion', [ResumenController::class, 'listResumenCasosClienteByIdentificacion']); // Editar

    // SOLICITUD CREDITO
    Route::post('/editSolicitudCredito/{id}', [solicitudCreditoController::class, 'editSolicitudCredito']); // Editar
    Route::get('/listSolicitudCreditoByEntidadId/{id}', [solicitudCreditoController::class, 'listSolicitudCreditoByEntidadId']); // Listar por entidad ID
    Route::get('/listSolicitudCreditoByRucCedula/{cedula}', [solicitudCreditoController::class, 'listSolicitudCreditoByRucCedula']); // Listar por cedula
    Route::get('/solicitudByIdentificacion/{cedula}/{id_user_creador}', [solicitudCreditoController::class, 'solicitudByIdentificacion2']); // Listar por cedula
    Route::get('/listSolicitudCreditoByClienteId/{cliente_id}', [solicitudCreditoController::class, 'listSolicitudCreditoByClienteId']); // Listar por cedula

    // EQUIFAX / CLIENTE ENROLAMIENTO

    Route::post('/addClienteEnrolamiento', [ClienteEnrolamientoController::class, 'addClienteEnrolamiento']); // Guardar la imagen de equifax
    Route::get('/clienteEnroladoById/{id}', [ClienteEnrolamientoController::class, 'clienteEnroladoById']); // listar datos cliente enrolado por caso_id
    Route::post('/validarReqCasoCliente', [ClienteEnrolamientoController::class, 'validarReqCasoCliente']); // Guardar la imagen de equifax addClienteEnrolByCliente
    Route::post('/addArchivosFirmadosEnrolamiento', [ClienteEnrolamientoController::class, 'addArchivosFirmadosEnrolamiento']); // guardar los archivos firmados
    Route::get('/listEnrolamientosById/{cli_id}/{caso_id}', [ClienteEnrolamientoController::class, 'listEnrolamientosById']); // lista todos los enrolamientos del cliente

    // CLIENTE CRM

    Route::get('/listClienteCrmById/{id}', [ClienteCrmController::class, 'listClienteCrmById']); // lista
    Route::post('/addClienteCrm', [ClienteCrmController::class, 'addClienteCrm']); // Guardar
    Route::post('/editClienteCrm/{ent_id}', [ClienteCrmController::class, 'editClienteCrm']); // Editar

    // Referencias CRM

    Route::post('/addReferenciasCliente', [ReferenciasClienteController::class, 'addReferenciasCliente']); // Guardar
    Route::post('/editReferenciasCliente/{id}', [ReferenciasClienteController::class, 'editReferenciasCliente']); // Editar
    Route::post('/editReferenciaObservacion/{id}', [ReferenciasClienteController::class, 'editReferenciaObservacion']); // Editar
    Route::post('/editReferenciaValida/{id}', [ReferenciasClienteController::class, 'editReferenciaValida']); // Editar
    Route::delete('/deleteReferenciasCliente/{id}', [ReferenciasClienteController::class, 'deleteReferenciasCliente']); // Eliminar
    Route::get('/listReferenciasByClienteId/{cli_id}', [ReferenciasClienteController::class, 'listReferenciasByClienteId']); // lista
    Route::get('/listReferenciasByIdentificacion/{identificacion}', [ReferenciasClienteController::class, 'listReferenciasByIdentificacion']); // lista

    // parentesco CRM

    Route::get('/listParentesco', [ParentescoController::class, 'listParentesco']); // listar

    // Tipo Telefono CRM

    Route::get('/listTipoTelefono', [TipoTelefonoController::class, 'listTipoTelefono']); // listar

    // Email - correo electronico

    Route::post('/send_emailCambioFase/{caso_id}/{fase_id}', [EmailController::class, 'send_emailCambioFase']); // Envia un correo cuando cambia de fase
    Route::post('/send_emailLinkEnrolamiento', [EmailController::class, 'send_emailLinkEnrolamiento']); // Envia un correo con el link del enrolamiento
    Route::post('/test_email', [EmailController::class, 'test_email']); // Envia un correo cuando cambia de fase

    Route::get('/listEmailByFaseId/{fase_id}', [EmailController::class, 'listEmailByFaseId']); // lista el correo de la fase
    Route::post('/addEmail', [EmailController::class, 'addEmail']);
    Route::post('/editEmail/{id}', [EmailController::class, 'editEmail']);

    // Email Dinámico - Palabras clave y envío con reemplazo de {req:...} y {caso_*}
    Route::get('/getPlaceholdersByFase/{fase_id}', [EmailDinamicoController::class, 'getPlaceholdersByFase']);
    Route::post('/sendEmailDinamico/{caso_id}/{fase_id}', [EmailDinamicoController::class, 'sendEmailDinamico']);

    // FILTRAR CASOS RECHAZADOS Y TERMINADOS PARA QUE VEAN TODAS LAS ANALISTAS, ASI NO HAYA PARTICIPADO EN EL CASO

    Route::get('/listCasosRechazadosTerminados/{fechaInicio}/{fechaFin}/{tableroId}', [CasoController::class, 'listCasosRechazadosTerminados']);
});

//contratos gex felipe
Route::group(["prefix" => "gex-contrato", 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function ($router) {
    Route::get('/loadInitialData/{almId}', [ContratoGexController::class, 'loadInitialData']);
    Route::post('/generarContratoCRM', [ContratoGexController::class, 'generarContratoCRM']);
    Route::post('/validarSerieContrato', [ContratoGexController::class, 'validarSerieContrato']); //
    Route::get('/listarContratosBodega/{bod_id}', [ContratoGexController::class, 'listarContratosBodega']);
    Route::get('/listarTodosContratosBodega', [ContratoGexController::class, 'listarTodosContratosBodega']);
    Route::delete('/eliminarContratoId/{id}', [ContratoGexController::class, 'eliminarContratoId']);
    Route::get('/getContratoGexCrmId/{id}', [ContratoGexController::class, 'getContratoGexCrmId']);
});

Route::group(["prefix" => "gex", 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function ($router) {

    // SERIES ALM
    Route::get('/listBodegaSeriesGeneradas', [BodegaSeriesGeneradasController::class, 'listBodegaSeriesGeneradas']); // listar todas las bodegas
    Route::get('/listSeriesGeneradasByBodId', [BodegaSeriesGeneradasController::class, 'listSeriesGeneradasByBodId']); // listar todas las bodegas

    Route::delete('/borrarInventarioCompleto/{numero_inventario}', [SeriesAlmController::class, 'borrarInventarioCompleto']); // Borrar un inventario completo que no tenga despachos ni contratos
    Route::get('/listBodegas', [SeriesAlmController::class, 'listBodegas']); // listar todas las bodegas
    Route::get('/inventariosByBod_id/{bod_id}', [SeriesAlmController::class, 'inventariosByBod_id']); // listar todas las bodegas
    Route::delete('/borrarItemInventario/{numero_inventario}/{bod_id}/{pro_id}/{serie}/{tipo}', [SeriesAlmController::class, 'borrarItemInventario']); // Borrar un inventario completo que no tenga despachos ni contratos

    Route::get('/listNotasCreditoDespachos', [SeriesAlm2Controller::class, 'listNotasCreditoDespachos']); // listar los despachos que tengan notas de credito
    Route::post('/saldoProSeries', [SeriesAlmController::class, 'saldoProSeries']); // listar todas las bodegas

    Route::get('/dataSerieEliminar/{serie}', [SeriesAlmController::class, 'dataSerieEliminar']); // listar todas las bodegas

    Route::delete('/eliminarSerieContrato/{alm_id}/{numero}', [SeriesAlmController::class, 'eliminarSerieContrato']);
    Route::delete('/eliminarSerieDespacho/{numeroDes}/{serie}/{bodId}', [SeriesAlmController::class, 'eliminarSerieDespacho']);
    Route::delete('/eliminarSerieInventario/{numeroInv}/{serie}/{pro_id}/{tipo}/{ssBodId}', [SeriesAlmController::class, 'eliminarSerieInventario']);
    Route::delete('/eliminarSeriePreIngreso/{numeroInv}/{serie}/{pro_id}/{tipo}/{ssBodId}', [SeriesAlmController::class, 'eliminarSeriePreIngreso']);


    //toma de iinventario
    Route::get('/loadInitialData/{bodId}', [StockProSerieController::class, 'loadInitialData']); // listar los despachos que tengan notas de credito

    Route::get('/listSeries/{pro_id}/{bod_id}', [StockProSerieController::class, 'listSeries']);
    Route::post('/addSeriesInv', [StockProSerieController::class, 'addSeriesInv']);

    Route::get('/getReporteBodegas', [StockProSerieController::class, 'getReporteBodegas']);
    Route::get('/getSerieDesCliente/{serie}/{bodId}', [StockProSerieController::class, 'getSerieDesCliente']);
    Route::get('/getSerie/{serie}', [StockProSerieController::class, 'getSerie']);
    Route::get('/despacharSerie/{serie}/{bodId}', [StockProSerieController::class, 'despacharSerie']);
    Route::get('/reportePorBodegaId/{bodId}', [StockProSerieController::class, 'reportePorBodegaId']);
    // Route::get('/buscarProCodigo/{serie}', [StockProSerieController::class, 'buscarProCodigo']);
    Route::post('/buscarProCodigo', [StockProSerieController::class, 'buscarProCodigo']);
});

Route::group(["prefix" => "configuracion", 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function ($router) {

    // CODIGOS QR

    Route::get('/listAllCodigosQr', [CodigoQrController::class, 'listAllCodigosQr']);

    // ARCHIVOS 2

    Route::get('/listAllArchivos2', [Archivos2Controller::class, 'listAllArchivos2']);
    Route::post('/addArchivos2', [Archivos2Controller::class, 'addArchivos2']);
    Route::delete('/deleteArchivos2/{id}', [Archivos2Controller::class, 'deleteArchivos2']);

    // NOTAS

    Route::post('/addNotes', [NotesController::class, 'addNotes']); // guardar
    Route::get('/listNotes', [NotesController::class, 'listNotes']); // listar
    Route::post('/editNotes/{id}', [NotesController::class, 'editNotes']); // Editar
    Route::delete('/deleteNotes/{id}', [NotesController::class, 'deleteNotes']); // Eliminar

    // CORREOS

    Route::post('/addCorreo', [CorreoController::class, 'addCorreo']); // guardar
    Route::get('/listCorreos', [CorreoController::class, 'listCorreos']); // listar
    Route::post('/editCorreo/{id}', [CorreoController::class, 'editCorreo']); // Editar
    Route::delete('/deleteCorreo/{id}', [CorreoController::class, 'deleteCorreo']); // Eliminar

    // AGENCIA

    Route::get('/listAgenciasActivas', [AgenciaController::class, 'listAgenciasActivas']); // listar
    Route::get('/listAllAgencias', [AgenciaController::class, 'listAllAgencias']); // listar
    Route::post('/addAgencia', [AgenciaController::class, 'addAgencia']); // guardar
    Route::post('/editAgencia/{id}', [AgenciaController::class, 'editAgencia']); // Editar
    Route::delete('/deleteAgencia/{id}', [AgenciaController::class, 'deleteAgencia']); // Eliminar
    Route::get('/listAgenciasActivas2', [AgenciaController::class, 'listAgenciasActivas2']); // listar
    Route::get('/listAgenciasPaginacion', [AgenciaController::class, 'listAgenciasPaginacion']); // 30-oct: grid paginado de Configuración → Agencias
    Route::get('/listProveedoresConsulta', [AgenciaController::class, 'listProveedoresConsulta']); // 30-oct: calificadores del combo (GaranCheck, Yupana)
    Route::get('/listTiposCasoAgencia', [AgenciaController::class, 'listTiposCasoAgencia']); // 31-dic: tipos de caso del combo de la agencia

    // COLORES DE CALIFICACION (30-oct, fase 3b de Yupana: Configuración → Colores de calificación, crm.fn_calificacion_color_*)
    Route::get('/listCalificacionColores', [CalificacionColorController::class, 'listCalificacionColores']); // las activas, para el kanban y el caso
    Route::get('/listCalificacionColoresPaginacion', [CalificacionColorController::class, 'listCalificacionColoresPaginacion']); // grid paginado
    Route::get('/listCalificacionTexturas', [CalificacionColorController::class, 'listCalificacionTexturas']); // texturas del combo (Oro, Plata, Bronce, Platino, Diamante)
    Route::post('/addCalificacionColor', [CalificacionColorController::class, 'addCalificacionColor']); // guardar
    Route::post('/editCalificacionColor/{id}', [CalificacionColorController::class, 'editCalificacionColor']); // Editar
    Route::delete('/deleteCalificacionColor/{id}', [CalificacionColorController::class, 'deleteCalificacionColor']); // Eliminar


    // ZONAS AGENCIAS
    Route::get('/listZonasAgenciaActivas', [ZonaAgenciaController::class, 'listZonasAgenciaActivas']);


    // HORARIOS
    Route::get('/listAllHorarios', [HorarioController::class, 'listAllHorarios']);
    Route::get('/listDhorarioById/{id}', [HorarioController::class, 'listDhorarioById']);
    Route::post('/addCDHorario', [HorarioController::class, 'addCDHorario']);
    Route::post('/editCDHorario/{id}', [HorarioController::class, 'editCDHorario']);
    Route::delete('/deleteCDHorario/{id}', [HorarioController::class, 'deleteCDHorario']);

    Route::get('/listHorariosActivos', [HorarioController::class, 'listHorariosActivos']);
    Route::get('/getHorarioUsuario/{user_id}', [HorarioController::class, 'getHorarioUsuario']);
    Route::post('/editUserHorario', [HorarioController::class, 'editUserHorario']);
});

Route::group(["prefix" => "openceo", 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function ($router) {

    // openceo

    Route::get('/buscarEntidadEmpleado/{identificacion}', [EntidadDynamoController::class, 'buscarEntidadEmpleado']);
    Route::get('/listAlmacenesPuntoVenta', [EntidadDynamoController::class, 'listAlmacenesPuntoVenta']);
    Route::get('/listAllMenusDynamo', [EntidadDynamoController::class, 'listAllMenusDynamo']);
    Route::get('/listEmpleadoByIdentificacion/{identificacion}', [EntidadDynamoController::class, 'listEmpleadoByIdentificacion']);
    Route::get('/listBodegas', [BodegaController::class, 'listBodegas']);

    // CLIENTE (réplica mntClienteAux vía crm.fn_clientes_registrar / crm.fn_clientes_modificar)
    Route::post('/crearCliente', [Cliente2Controller::class, 'crear']);
    Route::post('/modificarCliente', [Cliente2Controller::class, 'modificar']);
    Route::get('/catalogosCliente', [Cliente2Controller::class, 'catalogos']);
    Route::get('/catalogoPaginado', [Cliente2Controller::class, 'catalogoPaginado']);
    Route::get('/ubicacionArbol', [Cliente2Controller::class, 'ubicacionArbol']);
    Route::get('/parroquiasByCanton/{ctnId}', [Cliente2Controller::class, 'parroquiasByCanton']);
    Route::get('/cantonesByProvincia/{prvId}', [Cliente2Controller::class, 'cantonesByProvincia']);
    Route::get('/empresaInfo/{comId}', [Cliente2Controller::class, 'empresaInfo']);
    // EMPRESA (compania): crear/editar desde el modal de cliente
    Route::post('/companiaCrear', [Cliente2Controller::class, 'companiaCrear']);
    Route::post('/companiaModificar', [Cliente2Controller::class, 'companiaModificar']);
    Route::get('/companiaBuscar/{comId}', [Cliente2Controller::class, 'companiaBuscar']);
    Route::get('/companiaEsEditable', [Cliente2Controller::class, 'companiaEsEditable']);
    Route::get('/listarClientesDynamo', [Cliente2Controller::class, 'listar']);
    Route::get('/solicitudCreditoCliente/{cliId}', [Cliente2Controller::class, 'solicitudCredito']);
    Route::get('/buscarClienteIdentificacion', [Cliente2Controller::class, 'buscarPorIdentificacion']);
    // 08-dic: solo dice si la cédula o el RUC es válido (campo IDENTIFICACION de los formularios)
    // MOVIDA 09-dic a RUTAS SIN TOKEN: el formulario externo no tiene sesión (daba 401 y recargaba la página).
    // Route::get('/validarIdentificacion', [Cliente2Controller::class, 'validarIdentificacion']);
    Route::get('/clienteAuditoria', [Cliente2Controller::class, 'clienteAuditoria']);
    Route::get('/clienteSolicitudCreditoHistorial', [Cliente2Controller::class, 'solicitudCreditoHistorial']);
    Route::get('/direccionesHistoricoCliente', [Cliente2Controller::class, 'direccionesHistorico']);
    Route::get('/telefonosHistoricoCliente', [Cliente2Controller::class, 'telefonosHistorico']);
    Route::get('/referenciasHistoricoCliente', [Cliente2Controller::class, 'referenciasHistorico']);

    // RUTAJE DEL CLIENTE (cliruta_gestion): visitador, secretaria, zona y día de visita
    Route::get('/obtenerRutajeCliente/{cliId}', [Cliente2Controller::class, 'obtenerRutajeCliente']);
    Route::post('/registrarRutajeCliente', [Cliente2Controller::class, 'registrarRutajeCliente']);

    // CANAL DEL CLIENTE (cliente.can_id)
    Route::get('/obtenerCanalCliente/{cliId}', [Cliente2Controller::class, 'obtenerCanalCliente']);
    Route::get('/canalesCliente/{cliId}', [Cliente2Controller::class, 'canalesCliente']);
    Route::post('/registrarCanalCliente', [Cliente2Controller::class, 'registrarCanalCliente']);

    // 29-dic: ACTIVO Y LISTA NEGRA DEL CLIENTE (columnas del listado, cada una con su permiso)
    Route::post('/desactivarCliente', [Cliente2Controller::class, 'desactivarCliente']);
    Route::post('/registrarListaNegraCliente', [Cliente2Controller::class, 'registrarListaNegraCliente']);

    // DOCUMENTACIÓN CLIENTE (listar casos por agencia para reimprimir documentos)
    Route::get('/listar_casos_clientes_by_agencia', [DocumentacionClienteController::class, 'listar_casos_clientes_by_agencia']);
    Route::get('/reimprimir_solicitud_cupo', [DocumentacionClienteController::class, 'reimprimir_solicitud_cupo']);
    Route::get('/datos_titular_autorizacion', [DocumentacionClienteController::class, 'datos_titular_autorizacion']);
});

Route::group(["prefix" => "parametro", 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function ($router) {
    Route::get('/listFormulaByParametro', [ParametroController::class, 'listFormulaByParametro']);
    Route::get('/parametroFDias', [ParametroController::class, 'parametroFDias']);
    Route::get('/parametroFDiasMisCasos', [ParametroController::class, 'parametroFDiasMisCasos']);
    Route::get('/parametroFDiasTodosLosCasos', [ParametroController::class, 'parametroFDiasTodosLosCasos']);
});

// PERFILES, MENU, ACCESOS

Route::group(['prefix' => 'profile', 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function () {
    Route::get('all', [ProfileController::class, 'all']);
    Route::get('list', [ProfileController::class, 'list']);
    Route::get('list/{id}', [ProfileController::class, 'findById']);
    Route::post('create', [ProfileController::class, 'create']);
    Route::post('edit/{id}', [ProfileController::class, 'edit']);
    Route::delete('deleteProfile/{id}', [ProfileController::class, 'deleteProfile']);
    Route::post('clonProfile', [ProfileController::class, 'clonProfile']);
    Route::get('buscarAccesosByProfileId/{id}', [ProfileController::class, 'buscarAccesosByProfileId']);
    Route::get('listarPerfiles', [ProfileController::class, 'listarPerfiles']); // listado paginado (profile-list)
    Route::get('tiposCasoPerfil/{id}', [ProfileController::class, 'tiposCasoPerfil']); // tipos de caso de Todos los casos
    Route::get('perfilesACargo/{id}', [ProfileController::class, 'perfilesACargo']); // 13-dic: Perfiles › Inicio, perfiles a cargo
    Route::get('jerarquia', [ProfileController::class, 'jerarquia']); // 13-dic: Configuración › Jerarquía de perfiles
    Route::get('jerarquia/{id}', [ProfileController::class, 'jerarquiaDetalle']);
    Route::get('jerarquia/{id}/personas', [ProfileController::class, 'jerarquiaPersonas']); // 13-dic: «Tiene a cargo», personas de un perfil
    Route::post('jerarquia/{id}', [ProfileController::class, 'jerarquiaGuardar']);
    Route::get('perfilAuditoria', [ProfileController::class, 'perfilAuditoria']); // modal de auditoría del perfil
});

Route::group(['prefix' => 'access', 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function () {
    Route::get('program/{profile}/{program}', [ProfileController::class, 'findByProgram']);
    Route::get('menu/{userid}', [ProfileController::class, 'findByUser']);
    Route::get('sesion', [JWTController::class, 'sesion']); // 07-nov: usuario de la sesión (el front ya no lo guarda en el localStorage)
});

Route::group(['prefix' => 'company', 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function () {
    Route::get('lista/{id}', [CompanyController::class, 'findById']);
    Route::put('editar/{id}', [CompanyController::class, 'edit']);
});

Route::group(['prefix' => 'menu', 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function () {
    Route::get('list', [MenuController::class, 'list']);
    Route::get('lateral', [MenuController::class, 'menuLateral']);
    Route::get('list/{id}', [MenuController::class, 'findById']);

    Route::post('addMenu', [MenuController::class, 'addMenu']);
    Route::post('editMenu/{id}', [MenuController::class, 'editMenu']);
    Route::delete('deleteMenu/{id}', [MenuController::class, 'deleteMenu']);
    Route::post('moverMenu', [MenuController::class, 'moverMenu']);
});

Route::group(["prefix" => "activos", 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function () {

    // ACTIVOS

    Route::get('/listAllActivos', [ActivosController::class, 'listAllActivos']);
    Route::get('/listActivos', [ActivosController::class, 'listActivos']);
    Route::post('/addActivo', [ActivosController::class, 'addActivo']);
    Route::post('/editActivo/{id}', [ActivosController::class, 'editActivo']);
    Route::delete('/deleteActivo/{id}', [ActivosController::class, 'deleteActivo']);
    Route::get('/historyActivo/{id}', [ActivosController::class, 'historyActivo']);

    Route::get('/listTipoActivos', [ActivosController::class, 'listTipoActivos']);
    Route::get('/listEstadoActivos', [ActivosController::class, 'listEstadoActivos']);
    Route::get('/listMarca', [ActivosController::class, 'listMarca']);
    Route::get('/listLocalidades', [ActivosController::class, 'listLocalidades']);

    // ACTAS

    Route::get('/listAllActas', [ActasController::class, 'listAllActas']);
    Route::get('/getActivosByNumeroActa/{numero}', [ActasController::class, 'getActivosByNumeroActa']);
    Route::post('/addActa', [ActasController::class, 'addActa']);
    Route::post('/editActa/{numero}', [ActasController::class, 'editActa']);
    Route::post('/editRecepcionFisica/{numero}', [ActasController::class, 'editRecepcionFisica']);
    Route::post('/editRecibidoPor/{numero}', [ActasController::class, 'editRecibidoPor']);
});

// ------------------------------ END RUTAS PROTEGIDAS ------------------------------------------------------
// ------------------------------ END RUTAS PROTEGIDAS ------------------------------------------------------
// ------------------------------ END RUTAS PROTEGIDAS ------------------------------------------------------




















Route::group(["prefix" => "almacenesespana"], function ($router) {

    // ============================================================
    // PIN PAD MEDIANET — endpoints REST
    // ============================================================

    // ----- Utilidades / Diagnostico -----
    // GET /probe : verifica que el Pin Pad responde TCP (no envia trama real)
    Route::get('/pinpad/probe', [PinpadController::class, 'probe']);
    // GET /hash  : genera un hash 3DES de prueba (test del cifrado)
    Route::get('/pinpad/hash', [PinpadController::class, 'hash']);
    // POST /raw  : envia una trama YA armada (debug o desde el JAR oficial)
    Route::post('/pinpad/raw', [PinpadController::class, 'raw']);

    // ----- PP — Proceso de Pago (transacciones de venta) -----
    // 5 modalidades: corriente, diferido, anulacion, reverso, maxidolar
    Route::post('/pinpad/cobrar', [PinpadController::class, 'cobrar']);
    Route::post('/pinpad/diferido', [PinpadController::class, 'diferido']);
    Route::post('/pinpad/anular', [PinpadController::class, 'anular']);
    Route::post('/pinpad/reverso', [PinpadController::class, 'reverso']);
    // GET liviano: chequea si hay un reverso cacheado, sin tocar al Pin Pad
    Route::get('/pinpad/reverso-disponible', [PinpadController::class, 'reversoDisponible']);
    Route::post('/pinpad/maxidolar', [PinpadController::class, 'maxidolar']);

    // ----- CT — Cierre / Consulta de Tarjeta -----
    Route::post('/pinpad/cierre-turno', [PinpadController::class, 'cierreTurno']);

    // ----- LT — Lectura de Tarjeta (offline o pre-pago) -----
    Route::post('/pinpad/lectura', [PinpadController::class, 'lectura']);

    // ----- CP — Configuracion del Pin Pad (admin only) -----
    Route::post('/pinpad/cambio-parametros', [PinpadController::class, 'cambioParametros']);

    // ----- PC — Proceso de Control / Cierre de Lote -----
    Route::post('/pinpad/cierre-lote', [PinpadController::class, 'cierreLote']);

    // ----- RA — Avance en Efectivo / Cash Advance -----
    Route::post('/pinpad/reimpresion', [PinpadController::class, 'reimpresion']);

    // ============================================================
    // PIN PAD - JAR BRIDGE (Trama Builder JavaFX)
    //
    // Endpoints aparte que abren la UI oficial JavaFX en la pantalla del
    // cajero y traen la trama de vuelta via polling con archivos.
    //
    // Controlador: app/Http/Controllers/pinpadjar/PinpadJarController.php
    // ============================================================
    // GET diag    : verifica paths/archivos sin lanzar Java
    Route::get('/pinpad/jar/diag', [PinpadJarController::class, 'diag']);
    // POST abrir  : lanza el JAR en background, devuelve session_id
    Route::post('/pinpad/jar/abrir', [PinpadJarController::class, 'abrir']);
    // GET leer    : polling cada 1.5s. Devuelve pending/ready/cancelled
    Route::get('/pinpad/jar/leer/{sessionId}', [PinpadJarController::class, 'leer']);
    // DELETE limpiar : borra archivos de sesion tras consumirla
    Route::delete('/pinpad/jar/limpiar/{sessionId}', [PinpadJarController::class, 'limpiar']);


    // ---------- START SISTEMA NOVASOFT ----------
    Route::get('/n8tt-aa1v-7g0a-m2ig-b7fq-c3ar-r1nc', [MigracionController::class, 'aav_migracion_cartera']);
    Route::get('/2e62-aa1v-e3sr-m2ig-33fi-c3li-xhv3', [MigracionController::class, 'aav_migracion_cliente']);
    Route::get('/7eiq-aa1v-72iu-m2ig-2nyv-r3ef-3l4y', [MigracionController::class, 'aav_migracion_referencias_cliente']);
    Route::get('/8ert-aa1v-5tre-m2ig-3er2-c3se-98re', [MigracionController::class, 'aav_migracion_CobrosxSecretaria_PeriodoyMes_Actual']);
    Route::get('/9wet-aa1v-y9ri-m2ig-3er2-r3ut-t9yp', [MigracionController::class, 'aav_migracion_rutaje']);
    Route::get('/5r3t-aa1v-y4ws-m2ig-ser5-c3rt-oe7p', [MigracionController::class, 'aav_migracion_cartera_historica']);
    Route::get('/af_migracion_cartera_historica_api/{anio}/{mes}/{dia}', [MigracionController::class, 'af_migracion_cartera_historica_api']);
    Route::get('/af_migracion_cartera_historica_xcuotas_api/{anio}/{mes}/{dia}', [MigracionController::class, 'af_migracion_cartera_historica_xcuotas_api']);
    Route::get('/af_migracion_cartera_historica_xcuotas_xcobros_api/{anio}/{mes}/{dia}', [MigracionController::class, 'af_migracion_cartera_historica_xcuotas_xcobros_api']);
    Route::get('/imagenes_base64', [MigracionController::class, 'imagenes_base64']);
    Route::get('/aav_migracion_cliente_byIdentificacion/{identificacion}', [MigracionController::class, 'aav_migracion_cliente_byIdentificacion']);
    Route::get('/aav_acuerdos_de_pago', [MigracionController::class, 'aav_acuerdos_de_pago']);
    Route::get('/aav_migracion_productos_facturados/{factura}', [MigracionController::class, 'aav_migracion_productos_facturados']);
    Route::get('/historica_byComprobante/{factura}/{historicaInteger}', [MigracionController::class, 'historica_byComprobante']);
    Route::get('/av_producto_tipoproducto_stock', [MigracionController::class, 'av_producto_tipoproducto_stock']);
    Route::get('/aav_migracion_productos_facturados_detalle/{factura}', [MigracionController::class, 'aav_migracion_productos_facturados_detalle']);
    Route::get('/aav_migracion_cuotas_gratis', [MigracionController::class, 'aav_migracion_cuotas_gratis']);
    Route::get('/aav_migracion_rec_anulados', [MigracionController::class, 'aav_migracion_rec_anulados']);
    Route::get('/aav_migracion_referencias_cliente_by_identificacion/{identificacion}', [MigracionController::class, 'aav_migracion_referencias_cliente_by_identificacion']);
    // ---------- END SISTEMA NOVASOFT ----------



    // ---------- START SISTEMA CREDIGESTION ----------
    Route::get('/alm_facturas/{anio}/{mes}/{dia}', [CrediGestionController::class, 'alm_facturas']);
    // ---------- END SISTEMA CREDIGESTION ----------



    // ---------- START ORACLE DB Y POSTGRES ----------
    Route::get('/multinivel/{anio}/{mes}/{dia}', [MultiNivelController::class, 'multinivel']);
    Route::get('/multinivel2/{anio}/{mes}/{dia}', [MultiNivelController::class, 'multinivel2']);
    Route::get('/multinivel_nce/{anio}/{mes}/{dia}', [MultiNivelController::class, 'multinivel_nce']);

    Route::get('/listVsCelProspecto', [CelProspectoController::class, 'listVsCelProspecto']);
    // ---------- END ORACLE DB Y POSTGRES ----------
});


// ============================================================
// FILE MANAGER — gestor documental con jerarquía de carpetas,
// permisos granulares, papelera, versionado y tags.
// Controllers: app/Http/Controllers/fileManager/Fm*Controller.php
// URLs: /api/crm/file-manager/...
// ============================================================
Route::group(['prefix' => 'crm/file-manager', 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function () {

    // ----- Configuración pública del módulo (límites, extensiones bloqueadas) -----
    Route::get('/config', [FmArchivoController::class, 'config']);

    // ----- Navegación de carpetas -----
    Route::get('/roots', [FmCarpetaController::class, 'roots']);
    Route::get('/folder/tree', [FmCarpetaController::class, 'tree']);
    Route::get('/folder/{id}/contents', [FmCarpetaController::class, 'contents']);
    Route::get('/folder/{id}/breadcrumb', [FmCarpetaController::class, 'breadcrumb']);
    Route::get('/folder/{id}/all-ids', [FmCarpetaController::class, 'allIds']);

    // ----- CRUD de carpetas -----
    Route::post('/folder', [FmCarpetaController::class, 'create']);
    Route::put('/folder/{id}/rename', [FmCarpetaController::class, 'rename']);
    Route::put('/folder/{id}/move', [FmCarpetaController::class, 'move']);
    Route::post('/folder/{id}/restore', [FmCarpetaController::class, 'restore']);
    Route::get('/folder/{id}', [FmCarpetaController::class, 'show']);
    Route::delete('/folder/{id}', [FmCarpetaController::class, 'delete']);

    // ----- Archivos -----
    Route::post('/file/upload', [FmArchivoController::class, 'upload']);
    Route::post('/file/upload-folder', [FmArchivoController::class, 'uploadFolder']);
    Route::post('/file/enlace', [FmArchivoController::class, 'crearEnlace']);
    Route::get('/file/{id}/download', [FmArchivoController::class, 'download']);
    Route::get('/file/{id}/preview', [FmArchivoController::class, 'preview']);
    Route::put('/file/{id}/rename', [FmArchivoController::class, 'rename']);
    Route::put('/file/{id}/move', [FmArchivoController::class, 'move']);
    Route::put('/file/{id}/enlace', [FmArchivoController::class, 'actualizarEnlace']);
    Route::post('/file/{id}/restore', [FmArchivoController::class, 'restore']);
    Route::get('/file/{id}', [FmArchivoController::class, 'show']);
    Route::delete('/file/{id}', [FmArchivoController::class, 'delete']);

    // ----- Operaciones en lote (bulk) -----
    Route::post('/bulk-delete', [FmBulkController::class, 'bulkDelete']);
    Route::post('/bulk-move', [FmBulkController::class, 'bulkMove']);
    Route::post('/bulk-download', [FmBulkController::class, 'bulkDownload']);

    // ----- Tags -----
    Route::get('/tags', [FmTagController::class, 'index']);
    Route::post('/tags', [FmTagController::class, 'store']);
    Route::put('/tags/{id}', [FmTagController::class, 'update']);
    Route::delete('/tags/{id}', [FmTagController::class, 'delete']);
    Route::post('/file/{archivoId}/tags', [FmTagController::class, 'asignarTags']);
    Route::delete('/file/{archivoId}/tags/{tagId}', [FmTagController::class, 'quitarTag']);

    // ----- Permisos de carpeta -----
    Route::get('/folder/{id}/permisos', [FmPermisosController::class, 'indexCarpeta']);
    Route::post('/folder/{id}/permisos', [FmPermisosController::class, 'storeCarpeta']);
    Route::put('/folder/{id}/permisos/{userId}', [FmPermisosController::class, 'updateCarpeta']);
    Route::delete('/folder/{id}/permisos/{userId}', [FmPermisosController::class, 'destroyCarpeta']);

    // ----- Permisos de archivo -----
    Route::get('/file/{id}/permisos', [FmPermisosController::class, 'indexArchivo']);
    Route::post('/file/{id}/permisos', [FmPermisosController::class, 'storeArchivo']);
    Route::put('/file/{id}/permisos/{userId}', [FmPermisosController::class, 'updateArchivo']);
    Route::delete('/file/{id}/permisos/{userId}', [FmPermisosController::class, 'destroyArchivo']);

    // ----- Autocomplete de usuarios -----
    Route::get('/usuarios-asignables', [FmPermisosController::class, 'usuariosAsignables']);

    // ----- Permisos por departamento -----
    Route::get('/usuarios-por-departamento', [FmPermisosController::class, 'usuariosPorDepartamento']);
    Route::post('/permisos/lote', [FmPermisosController::class, 'storeLote']);

    // ----- Papelera -----
    Route::get('/papelera', [FmCarpetaController::class, 'papelera']);
    Route::delete('/papelera/vaciar', [FmCarpetaController::class, 'vaciarPapelera']);
    Route::delete('/file/{id}/permanente', [FmArchivoController::class, 'deletePermanente']);
    Route::delete('/folder/{id}/permanente', [FmCarpetaController::class, 'deletePermanente']);

    // ----- Búsqueda global -----
    Route::get('/search', [FmSearchController::class, 'search']);

    // ----- Auditoría (admin) -----
    Route::get('/auditoria/recientes', [FmAuditController::class, 'recientes']);

    // ----- Upload preview / check colisiones -----
    Route::post('/file/check-colisiones', [FmArchivoController::class, 'checkColisiones']);

    // ----- Versionado -----
    Route::get('/file/{id}/versiones', [FmArchivoController::class, 'versiones']);
    Route::get('/file/{id}/versiones/{versionId}/download', [FmArchivoController::class, 'descargarVersion']);
    Route::post('/file/{id}/versiones/{versionId}/restaurar', [FmArchivoController::class, 'restaurarVersion']);
});

// CORREDORES INTERNOS (Corredor ALM): formulario de clientes multinivel dentro
// del CRM. Sin link cifrado: el corredor es el usuario JWT y tipo_corredor = 1
// va quemado en el controller.
Route::group(["prefix" => "corredores", 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function ($router) {
    Route::post('/verificarClienteCorredor', [CorredorClienteController::class, 'verificarClienteCorredor']);
    Route::post('/guardarClienteCorredor', [CorredorClienteController::class, 'guardarClienteCorredor']);
});

Route::group(["prefix" => "anuncios", 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function ($router) {
    Route::get('/listAllAnuncios', [AnunciosController::class, 'listAllAnuncios']);
    Route::post('/addAnuncio', [AnunciosController::class, 'addAnuncio']);
    Route::post('/editAnuncio/{id}', [AnunciosController::class, 'editAnuncio']);
    Route::delete('/deleteAnuncio/{id}', [AnunciosController::class, 'deleteAnuncio']);
    Route::get('/anuncioAuditoria/{id}', [AnunciosController::class, 'anuncioAuditoria']);
    Route::get('/config', [AnunciosUsuarioController::class, 'config']);
    Route::get('/listAnunciosUsuario', [AnunciosUsuarioController::class, 'listAnunciosUsuario']);
    Route::post('/marcarVistosVarios', [AnunciosUsuarioController::class, 'marcarVistosVarios']);
    // 19-nov: Grupo Anuncios (grupos de agencias para los destinos)
    Route::get('/listGrupoAnuncios', [GrupoAnunciosController::class, 'listGrupoAnuncios']);
    Route::get('/listAgenciasGrupoAnuncios', [GrupoAnunciosController::class, 'listAgenciasGrupoAnuncios']);
    Route::get('/listGrupoAnunciosActivos', [GrupoAnunciosController::class, 'listGrupoAnunciosActivos']);
    Route::post('/addGrupoAnuncios', [GrupoAnunciosController::class, 'addGrupoAnuncios']);
    Route::put('/editGrupoAnuncios/{id}', [GrupoAnunciosController::class, 'editGrupoAnuncios']);
    Route::get('/grupoAnunciosAuditoria/{id}', [GrupoAnunciosController::class, 'grupoAnunciosAuditoria']);
});

// VENTAS > COTIZADOR: Parámetros cotizador (V02), Margen y aportes (V01), Cotizar (V06), Proformas (V04), Contado (V07), Tarjetas y
// comisiones (V08), Descuentos de plazos (V09), Parámetros tipo calificación cliente (V10) y Parámetros de calificación (V05).
Route::group(["prefix" => "ventas", 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function () {
    // 10-nov-2026 (Fase 1): Parámetros cotizador (V02) al estándar: CotizadorParametrosController, un endpoint por método.
    Route::get('/listCotizadorParametros', [CotizadorParametrosController::class, 'listCotizadorParametros']);
    Route::get('/listCombosCotizadorParametros', [CotizadorParametrosController::class, 'listCombosCotizadorParametros']);
    Route::post('/addCotizadorParametro', [CotizadorParametrosController::class, 'addCotizadorParametro']);
    Route::post('/editCotizadorParametro/{id}', [CotizadorParametrosController::class, 'editCotizadorParametro']);
    Route::get('/cotizadorParametroAuditoria', [CotizadorParametrosController::class, 'cotizadorParametroAuditoria']);
    // 11-nov-2026 (Fase 2): Margen (V01, pestaña 1) al estándar: CmargenController, un endpoint por método.
    Route::get('/listCmargen', [CmargenController::class, 'listCmargen']);
    Route::get('/listCombosCmargen', [CmargenController::class, 'listCombosCmargen']);
    Route::get('/getCmargen/{id}', [CmargenController::class, 'getCmargen']);
    Route::post('/addCmargen', [CmargenController::class, 'addCmargen']);
    Route::post('/editCmargen/{id}', [CmargenController::class, 'editCmargen']);
    Route::get('/listProductosCmargen', [CmargenController::class, 'listProductosCmargen']);
    // 1-dic-2026 (pedido del usuario): solo los productos de otros márgenes de las regiones elegidas (el catálogo va una vez).
    Route::get('/listProductosBloqueadosCmargen', [CmargenController::class, 'listProductosBloqueadosCmargen']);
    // 7-dic-2026 (pedido del usuario): el ojito del producto, en qué otros márgenes está.
    Route::get('/listCmargenesProducto', [CmargenController::class, 'listCmargenesProducto']);
    Route::get('/cmargenAuditoria', [CmargenController::class, 'cmargenAuditoria']);
    // 11-nov-2026 (Fase 2): el ojito de Región de Margen y Aporte (RegionController).
    Route::get('/listPuntosVentaRegion/{reg_id}', [RegionController::class, 'listPuntosVentaRegion']);
    // 30-nov-2026 (pedido del usuario): Cotizador > Regiones (menú REGIONES): las regiones con sus puntos de venta, crear y cambiar
    // regiones, el Guardar de los puntos de venta que cambian de región y la auditoría de una región (RegionController).
    Route::get('/listRegion', [RegionController::class, 'listRegion']);
    Route::post('/addRegion', [RegionController::class, 'addRegion']);
    Route::post('/editRegion/{reg_id}', [RegionController::class, 'editRegion']);
    Route::post('/guardarPuntosVentaRegion', [RegionController::class, 'guardarPuntosVentaRegion']);
    Route::get('/regionAuditoria', [RegionController::class, 'regionAuditoria']);
    // 11-nov-2026 (Fase 3): Aportes (V01, pestaña 2) al estándar: CaporteController, un endpoint por método.
    Route::get('/listCaporte', [CaporteController::class, 'listCaporte']);
    Route::get('/listCombosCaporte', [CaporteController::class, 'listCombosCaporte']);
    Route::get('/getCaporte/{id}', [CaporteController::class, 'getCaporte']);
    Route::post('/addCaporte', [CaporteController::class, 'addCaporte']);
    Route::post('/editCaporte/{id}', [CaporteController::class, 'editCaporte']);
    Route::get('/listProductosCaporte', [CaporteController::class, 'listProductosCaporte']);
    // 1-dic-2026 (pedido del usuario): solo los productos de otros aportes de las regiones elegidas (el catálogo va una vez).
    Route::get('/listProductosBloqueadosCaporte', [CaporteController::class, 'listProductosBloqueadosCaporte']);
    // 7-dic-2026 (pedido del usuario): el ojito del producto, en qué otros aportes está.
    Route::get('/listCaportesProducto', [CaporteController::class, 'listCaportesProducto']);
    Route::get('/caporteAuditoria', [CaporteController::class, 'caporteAuditoria']);
    // Cotizar: contado o credito con N productos (calcular = vista previa; guardar = la proforma del caso).
    // 11-nov-2026 (Fase 10): CotizarController es ahora ventas\cotizador\CotizarController (ver el use), con los mismos 5
    // endpoints (familia de Proformar).
    Route::get('/combosCotizar', [CotizarController::class, 'combosCotizar']);
    Route::get('/listarProductosCotizar', [CotizarController::class, 'listarProductosCotizar']);
    Route::get('/calificacionesPoliticaCotizar/{pol_id}', [CotizarController::class, 'calificacionesPoliticaCotizar']);
    Route::post('/calcularCotizacion', [CotizarController::class, 'calcularCotizacion']);
    Route::post('/guardarCotizacion', [CotizarController::class, 'guardarCotizacion']);
    // Proformas: el historial paginado y una proforma completa (solo lectura).
    // 11-nov-2026 (Fase 9): Proformas (V04) al estándar: CproformaController (el historial, una proforma completa y las
    // versiones de la proforma de un caso, con la vigente marcada).
    Route::get('/listProformas', [CproformaController::class, 'listProformas']);
    Route::get('/getCotizacion/{id}', [CproformaController::class, 'getCotizacion']);
    Route::get('/listProformasCaso/{casoId}', [CproformaController::class, 'listProformasCaso']);
    // 23-nov: las novedades de la última proforma del caso (botón «NOVEDADES PROFORMA»; el caso ya no trae el texto).
    Route::get('/novedadesProformaCaso/{casoId}', [CproformaController::class, 'novedadesProformaCaso'])->where('casoId', '[0-9]+');
    // Contado: las formas de pago de contado con sus reglas (25-oct: las tarjetas pasaron a Tarjetas y comisiones).
    // 11-nov-2026 (Fase 6): Contado (V07) al estándar: ContadoParametrosController (las formas de pago con sus reglas, que
    // se guardan juntas con un solo Guardar).
    Route::get('/listContadoParametros', [ContadoParametrosController::class, 'listContadoParametros']);
    Route::post('/guardarContadoParametros', [ContadoParametrosController::class, 'guardarContadoParametros']);
    // Tarjetas y comisiones y Descuentos de plazos (25-oct): bancos y cuentas de public.banco (26-oct), tarjetas,
    // plazos y descuentos.
    // 11-nov-2026 (Fase 7): Tarjetas y comisiones (V08) al estándar: TarjetaBancoController (la lista de bancos, que comparte
    // Descuentos de plazos; los combos de tipos y emisores; el banco con sus tarjetas y plazos, que se guardan juntos; y su
    // auditoría por ban_id).
    Route::get('/listTarjetaBanco', [TarjetaBancoController::class, 'listTarjetaBanco']);
    Route::get('/listTiposTarjetaBanco', [TarjetaBancoController::class, 'listTiposTarjetaBanco']);
    Route::get('/listEmisoresTarjetaBanco', [TarjetaBancoController::class, 'listEmisoresTarjetaBanco']);
    Route::get('/getTarjetaBanco/{ban_id}', [TarjetaBancoController::class, 'getTarjetaBanco']);
    Route::post('/guardarTarjetaBanco/{ban_id}', [TarjetaBancoController::class, 'guardarTarjetaBanco']);
    Route::get('/tarjetaBancoAuditoria', [TarjetaBancoController::class, 'tarjetaBancoAuditoria']);
    // 11-nov-2026 (Fase 8): Descuentos de plazos (V09) al estándar: TarjetaPlazoDescuentoController (las tarjetas del banco con
    // los descuentos de sus plazos, el guardado de los plazos cambiados de todo el banco y su auditoría por ban_id). La lista de
    // bancos es listTarjetaBanco (arriba).
    Route::get('/listTarjetaPlazoDescuento/{ban_id}', [TarjetaPlazoDescuentoController::class, 'listTarjetaPlazoDescuento']);
    Route::post('/guardarTarjetaPlazoDescuento/{ban_id}', [TarjetaPlazoDescuentoController::class, 'guardarTarjetaPlazoDescuento']);
    Route::get('/tarjetaPlazoDescuentoAuditoria', [TarjetaPlazoDescuentoController::class, 'tarjetaPlazoDescuentoAuditoria']);

    Route::get('/listComportamientoClienteParametros', [ComportamientoClienteParametrosController::class, 'listComportamientoClienteParametros']);
    Route::get('/listEstadosCreditoComportamientoClienteParametros', [ComportamientoClienteParametrosController::class, 'listEstadosCreditoComportamientoClienteParametros']);
    Route::post('/guardarComportamientoClienteParametros', [ComportamientoClienteParametrosController::class, 'guardarComportamientoClienteParametros']);
    // QUITADO 11-nov-2026 (activo): lo guardado ya no se borra (se desactiva con el check Activo de la grilla).
    // Route::delete('/deleteComportamientoClienteParametro/{id}', [ComportamientoClienteParametrosController::class, 'deleteComportamientoClienteParametro']);
    Route::get('/comportamientoClienteParametroAuditoria', [ComportamientoClienteParametrosController::class, 'comportamientoClienteParametroAuditoria']);
    // 11-nov-2026 (activo): la auditoría de TODA la pestaña Comportamiento (el botón Auditoría de la cabecera).
    Route::get('/comportamientoClienteParametrosAuditoria', [ComportamientoClienteParametrosController::class, 'comportamientoClienteParametrosAuditoria']);

    Route::get('/listPerfilClienteParametros', [PerfilClienteParametrosController::class, 'listPerfilClienteParametros']);
    Route::get('/listCombosPerfilClienteParametros', [PerfilClienteParametrosController::class, 'listCombosPerfilClienteParametros']);
    Route::post('/guardarPerfilClienteParametros', [PerfilClienteParametrosController::class, 'guardarPerfilClienteParametros']);
    // QUITADO 11-nov-2026 (pestaña 2): lo guardado ya no se borra (se desactiva con el check Activo de la grilla).
    // Route::delete('/deletePerfilClienteParametro/{id}', [PerfilClienteParametrosController::class, 'deletePerfilClienteParametro']);
    Route::get('/perfilClienteParametroAuditoria', [PerfilClienteParametrosController::class, 'perfilClienteParametroAuditoria']);
    // 11-nov-2026 (pestaña 2): la auditoría de TODA la pestaña Tipo de cliente (el botón Auditoría de la cabecera).
    Route::get('/perfilClienteParametrosAuditoria', [PerfilClienteParametrosController::class, 'perfilClienteParametrosAuditoria']);

    Route::get('/listActividadClienteParametros', [ActividadClienteParametrosController::class, 'listActividadClienteParametros']);
    // QUITADO 16-nov-2026 (sin línea): la pestaña Formal / Informal ya no tiene combos (el único era la Línea).
    // Route::get('/listCombosActividadClienteParametros', [ActividadClienteParametrosController::class, 'listCombosActividadClienteParametros']);
    Route::post('/guardarActividadClienteParametros', [ActividadClienteParametrosController::class, 'guardarActividadClienteParametros']);
    // QUITADO 11-nov-2026 (activo): lo guardado ya no se borra (se desactiva con el check Activo de la grilla).
    // Route::delete('/deleteActividadClienteParametro/{id}', [ActividadClienteParametrosController::class, 'deleteActividadClienteParametro']);
    Route::get('/actividadClienteParametroAuditoria', [ActividadClienteParametrosController::class, 'actividadClienteParametroAuditoria']);
    // 11-nov-2026 (activo): la auditoría de TODA la pestaña Formal / Informal (el botón Auditoría de la cabecera).
    Route::get('/actividadClienteParametrosAuditoria', [ActividadClienteParametrosController::class, 'actividadClienteParametrosAuditoria']);

    // 16-dic-2026: pestaña 5 «Política pagos» (solo pol_pagos_recs de las políticas activas de clientes).
    Route::get('/listPoliticaPagosRecs', [PoliticaPagosRecsController::class, 'listPoliticaPagosRecs']);
    Route::post('/guardarPoliticaPagosRecs', [PoliticaPagosRecsController::class, 'guardarPoliticaPagosRecs']);
    Route::get('/politicaPagosRecsAuditoria', [PoliticaPagosRecsController::class, 'politicaPagosRecsAuditoria']);

    Route::get('/listPerformanceCredito', [PerformanceCreditoController::class, 'listPerformanceCredito']);
    Route::get('/listCombosPerformanceCredito', [PerformanceCreditoController::class, 'listCombosPerformanceCredito']);
    Route::post('/guardarPerformanceCredito', [PerformanceCreditoController::class, 'guardarPerformanceCredito']);
    // QUITADO 11-nov-2026 (activo): lo guardado ya no se borra (se desactiva con el check Activo de la grilla).
    // Route::delete('/deletePerformanceCredito/{id}', [PerformanceCreditoController::class, 'deletePerformanceCredito']);
    Route::get('/performanceCreditoAuditoria', [PerformanceCreditoController::class, 'performanceCreditoAuditoria']);
    // 11-nov-2026 (líneas): Clonar los tipos de cliente de una línea a otras (vista previa y clonado).
    Route::post('/clonarPerformanceCreditoVistaPrevia', [PerformanceCreditoController::class, 'clonarPerformanceCreditoVistaPrevia']);
    Route::post('/clonarPerformanceCredito', [PerformanceCreditoController::class, 'clonarPerformanceCredito']);
    // 11-nov-2026 (líneas): el catálogo de líneas (ventas.linea) del panel izquierdo; lo comparten Formal / Informal y el
    // requerimiento 'formal informal'.
    Route::get('/listLinea', [LineaController::class, 'listLinea']);
    Route::get('/listCombosLinea', [LineaController::class, 'listCombosLinea']);
    Route::post('/addLinea', [LineaController::class, 'addLinea']);
    Route::post('/editLinea/{id}', [LineaController::class, 'editLinea']);
    Route::get('/lineaAuditoria', [LineaController::class, 'lineaAuditoria']);

    // 11-nov-2026 (Fase 4): Parámetros de calificación (V05) al estándar: CalificacionClienteParametrosController (antes en
    // api/crm, PoliticaController). La ficha (getPolitica) y la auditoría (politicaAuditoria) siguen en api/crm (Dynamo).
    Route::get('/listPoliticasCalificacionClienteParametros', [CalificacionClienteParametrosController::class, 'listPoliticasCalificacionClienteParametros']);
    Route::get('/listCatalogosCalificacionClienteParametros', [CalificacionClienteParametrosController::class, 'listCatalogosCalificacionClienteParametros']);
    Route::post('/guardarCalificacionClienteParametros/{pol_id}', [CalificacionClienteParametrosController::class, 'guardarCalificacionClienteParametros']);
    Route::post('/vistaPreviaClonarCalificacionClienteParametros/{pol_id}', [CalificacionClienteParametrosController::class, 'vistaPreviaClonarCalificacionClienteParametros']);
    Route::post('/clonarCalificacionClienteParametros/{pol_id}', [CalificacionClienteParametrosController::class, 'clonarCalificacionClienteParametros']);
});

// CONTABILIDAD (11-nov-2026, reestructura de Contabilidad): Emisores, Sistemas de liquidación y Bancos (menús EMISORES,
// SISTEMAS-LIQUIDACION y BANCOS), un controller por tabla. Antes, en el grupo ventas (BancosEmisoresController): listarX y
// guardarX pasaron a listX + listCombosX (la lista y su combo) y addX + editX/{id} (llaman a la misma ventas.fn_<tabla>_guardar).
Route::group(["prefix" => "contabilidad", 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function () {
    Route::get('/listEmisor', [EmisorController::class, 'listEmisor']);
    Route::get('/listCombosEmisor', [EmisorController::class, 'listCombosEmisor']);
    Route::post('/addEmisor', [EmisorController::class, 'addEmisor']);
    Route::post('/editEmisor/{emi_id}', [EmisorController::class, 'editEmisor']);
    Route::get('/listSistemaLiquidacion', [SistemaLiquidacionController::class, 'listSistemaLiquidacion']);
    Route::post('/addSistemaLiquidacion', [SistemaLiquidacionController::class, 'addSistemaLiquidacion']);
    Route::post('/editSistemaLiquidacion/{sli_id}', [SistemaLiquidacionController::class, 'editSistemaLiquidacion']);
    Route::get('/listBanco', [BancoController::class, 'listBanco']);
    Route::get('/listCombosBanco', [BancoController::class, 'listCombosBanco']);
    Route::post('/addBanco', [BancoController::class, 'addBanco']);
    Route::post('/editBanco/{ban_id}', [BancoController::class, 'editBanco']);
    // 27-nov (pedido del usuario): la auditoría de cada fila (el candado de la columna Acciones), con el permiso audit del menú.
    Route::get('/emisorAuditoria', [EmisorController::class, 'emisorAuditoria']);
    Route::get('/sistemaLiquidacionAuditoria', [SistemaLiquidacionController::class, 'sistemaLiquidacionAuditoria']);
    Route::get('/bancoAuditoria', [BancoController::class, 'bancoAuditoria']);
});

// INVENTARIOS > PRODUCTOS: CRUD de public.producto (funciones crm.fn_producto_*).
Route::group(["prefix" => "inventarios", 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function () {
    Route::get('/arbolTiposProducto', [ProductoController::class, 'arbolTiposProducto']);
    Route::get('/listProductos', [ProductoController::class, 'listProductos']);
    Route::get('/catalogosProducto', [ProductoController::class, 'catalogosProducto']);
    Route::get('/getProducto/{id}', [ProductoController::class, 'getProducto']);
    Route::get('/stockBodegasProducto/{id}', [ProductoController::class, 'stockBodegasProducto']);
    Route::post('/crearProducto', [ProductoController::class, 'crearProducto']);
    Route::post('/editarProducto/{id}', [ProductoController::class, 'editarProducto']);
    Route::post('/marcarProductoWeb/{id}', [ProductoController::class, 'marcarProductoWeb'])->whereNumber('id');
    Route::post('/clonarProducto/{id}', [ProductoController::class, 'clonarProducto'])->whereNumber('id');
    Route::get('/productoAuditoria', [ProductoController::class, 'productoAuditoria']);
    Route::post('/eliminarProducto/{id}', [ProductoController::class, 'eliminarProducto'])->whereNumber('id');
    Route::post('/restaurarProducto/{id}', [ProductoController::class, 'restaurarProducto'])->whereNumber('id');
    Route::get('/papeleraProductos', [ProductoController::class, 'papeleraProductos']);
    // Características: la plantilla de cada categoría de tercer nivel y sus valores en cada producto.
    Route::get('/arbolTiposCaracteristicas', [CaracterísticasProductoController::class, 'arbolTiposProducto']);
    Route::get('/listCaracteristicas', [CaracterísticasProductoController::class, 'listCaracteristicas']);
    Route::get('/papeleraCaracteristicas', [CaracterísticasProductoController::class, 'papeleraCaracteristicas']);
    Route::get('/getCaracteristica/{id}', [CaracterísticasProductoController::class, 'getCaracteristica'])->whereNumber('id');
    Route::post('/crearCaracteristica', [CaracterísticasProductoController::class, 'crearCaracteristica']);
    Route::post('/editarCaracteristica/{id}', [CaracterísticasProductoController::class, 'editarCaracteristica'])->whereNumber('id');
    Route::post('/clonarCaracteristica/{id}', [CaracterísticasProductoController::class, 'clonarCaracteristica'])->whereNumber('id');
    Route::post('/ordenarCaracteristicas', [CaracterísticasProductoController::class, 'ordenarCaracteristicas']);
    Route::post('/eliminarCaracteristica/{id}', [CaracterísticasProductoController::class, 'eliminarCaracteristica'])->whereNumber('id');
    Route::post('/restaurarCaracteristica/{id}', [CaracterísticasProductoController::class, 'restaurarCaracteristica'])->whereNumber('id');
    Route::post('/vaciarCaracteristicas', [CaracterísticasProductoController::class, 'vaciarCaracteristicas']);
    Route::get('/caracteristicaAuditoria', [CaracterísticasProductoController::class, 'caracteristicaAuditoria']);
    // Tipos de producto: reemplaza a la pantalla de Dynamo.
    Route::post('/crearTipoProducto', [TipoProductoController::class, 'crearTipoProducto']);
    Route::post('/clonarTipoProducto/{tprId}', [TipoProductoController::class, 'clonarTipoProducto'])->whereNumber('tprId');
    Route::post('/editarTipoProducto/{tprId}', [TipoProductoController::class, 'editarTipoProducto'])->whereNumber('tprId');
    Route::get('/buscarTipoProducto/{tprId}', [TipoProductoController::class, 'buscarTipoProducto'])->whereNumber('tprId');
    Route::post('/eliminarTipoProducto/{tprId}', [TipoProductoController::class, 'eliminarTipoProducto'])->whereNumber('tprId');
    Route::post('/restaurarTipoProducto/{tprId}', [TipoProductoController::class, 'restaurarTipoProducto'])->whereNumber('tprId');
    Route::get('/papeleraTipoProducto', [TipoProductoController::class, 'papeleraTipoProducto']);
    Route::get('/listarCuentasContables', [TipoProductoController::class, 'listarCuentasContables']);
    Route::get('/arbolTipoProducto', [TipoProductoController::class, 'arbolTipoProducto']);
    Route::get('/auditoriaTipoProducto', [TipoProductoController::class, 'auditoriaTipoProducto']);
    // Marcas: reemplaza a la pantalla de Dynamo.
    Route::get('/arbolMarca', [MarcaController::class, 'arbolMarca']);
    Route::get('/listarMarca', [MarcaController::class, 'listarMarca']);
    Route::get('/buscarMarca/{marId}', [MarcaController::class, 'buscarMarca'])->whereNumber('marId');
    Route::post('/crearMarca', [MarcaController::class, 'crearMarca']);
    Route::post('/editarMarca/{marId}', [MarcaController::class, 'editarMarca'])->whereNumber('marId');
    Route::post('/clonarMarca/{marId}', [MarcaController::class, 'clonarMarca'])->whereNumber('marId');
    Route::post('/eliminarMarca/{marId}', [MarcaController::class, 'eliminarMarca'])->whereNumber('marId');
    Route::post('/restaurarMarca/{marId}', [MarcaController::class, 'restaurarMarca'])->whereNumber('marId');
    Route::get('/papeleraMarca', [MarcaController::class, 'papeleraMarca']);
    Route::get('/auditoriaMarca', [MarcaController::class, 'auditoriaMarca']);
    Route::post('/subirImagenMarca', [MarcaController::class, 'subirImagenMarca']);
    // Proveedores (dropshipping): tipos de producto en los que puede ofrecer cada proveedor
    Route::get('/arbolTiposProveedores', [ProveedorController::class, 'arbolTiposProveedores']);
    Route::get('/listProveedoresPorTipo', [ProveedorController::class, 'listProveedoresPorTipo']);
    Route::get('/listProveedoresDisponiblesTipo', [ProveedorController::class, 'listProveedoresDisponiblesTipo']);
    Route::post('/agregarProveedoresTipo/{tprId}', [ProveedorController::class, 'agregarProveedoresTipo'])->whereNumber('tprId');
    Route::delete('/quitarProveedorTipo/{tprId}/{cliId}', [ProveedorController::class, 'quitarProveedorTipo'])->whereNumber(['tprId', 'cliId']);
    Route::get('/buscarProveedor/{cliId}', [ProveedorController::class, 'buscarProveedor'])->whereNumber('cliId');
    Route::get('/arbolTiposProveedor/{cliId}', [ProveedorController::class, 'arbolTiposProveedor'])->whereNumber('cliId');
    Route::post('/editarTiposProveedor/{cliId}', [ProveedorController::class, 'editarTiposProveedor'])->whereNumber('cliId');
    Route::get('/auditoriaProveedor', [ProveedorController::class, 'auditoriaProveedor']);
    // Proveedores productos (dropshipping): revisar y aprobar lo que envían los proveedores.
    Route::get('/proveedoresProductos', [ProveedorProductoController::class, 'proveedores']);
    Route::get('/productosProveedor', [ProveedorProductoController::class, 'productos']);
    Route::get('/revisionProductoProveedor/{id}', [ProveedorProductoController::class, 'revision'])->whereNumber('id');
    Route::post('/aprobarCambioProveedor/{id}', [ProveedorProductoController::class, 'aprobarCambio'])->whereNumber('id');
    Route::post('/rechazarCambioProveedor/{id}', [ProveedorProductoController::class, 'rechazarCambio'])->whereNumber('id');
    Route::post('/aprobarProductoProveedor/{id}', [ProveedorProductoController::class, 'aprobarProducto'])->whereNumber('id');
});

// MULTINIVEL: listado de clientes de los corredores, solo lectura.
Route::group(["prefix" => "multinivel", 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function () {
    Route::get('/clientes', [ClientesMultinivelController::class, 'clientes']);
    Route::get('/arbol', [ArbolMultinivelController::class, 'arbol']); // árbol de corredores (ARBOL-CORREDORES)
    Route::get('/arbol/corredores', [ArbolMultinivelController::class, 'corredores']); // combo «Árbol de», paginado y con buscador
    Route::get('/ventas', [VentasMultinivelController::class, 'ventas']); // ventas y notas de crédito por rango de fechas (VENTAS-CORREDORES)
    Route::get('/ventas/corredores', [VentasMultinivelController::class, 'corredores']); // corredores del filtro de Ventas, paginado y con buscador
    Route::get('/comisiones/configuracion', [ComisionesMultinivelController::class, 'configuracion']); // reglas y % de comisión (COMISIONES-CONFIGURACION)
    Route::post('/comisiones/configuracion', [ComisionesMultinivelController::class, 'modificarConfiguracion']); // guardar reglas y % de comisión
    Route::get('/comisiones', [ComisionesMultinivelController::class, 'listar']); // comisiones de un corredor en un mes, en vivo (COMISIONES-CORREDORES)
    Route::get('/comisiones/corredores', [ComisionesMultinivelController::class, 'corredores']); // corredores del filtro de Comisiones, paginado y con buscador
    Route::post('/comisiones/eliminarPorcentaje/{nivel}', [ComisionesMultinivelController::class, 'eliminarPorcentaje'])->whereNumber('nivel'); // último nivel a la papelera
    Route::post('/comisiones/restaurarPorcentaje/{nivel}', [ComisionesMultinivelController::class, 'restaurarPorcentaje'])->whereNumber('nivel'); // restaurar el siguiente nivel
    Route::get('/comisiones/papeleraPorcentajes', [ComisionesMultinivelController::class, 'papeleraPorcentajes']); // niveles en la papelera
    Route::get('/comisiones/auditoriaPorcentaje', [ComisionesMultinivelController::class, 'auditoriaPorcentaje']); // historial de un nivel
    Route::post('/arbol/mover', [ArbolMultinivelController::class, 'mover']); // mover un corredor (con su familia) a otro padre o a N1
    Route::get('/arbol/auditoria', [ArbolMultinivelController::class, 'auditoria']); // auditoría de un corredor (modal)
    Route::get('/arbol/ver/{userId}', [ArbolMultinivelController::class, 'verCorredor']); // modal Ver (ojo)
    Route::post('/arbol/aprobar', [ArbolMultinivelController::class, 'aprobar']); // check de la columna Aprobado
    Route::get('/arbol/documento/{cdoId}', [ArbolMultinivelController::class, 'documento']); // abrir un documento del corredor
    Route::get('/arbol/catalogos', [UsuariosMultinivelController::class, 'catalogos']); // bancos y tipos de cuenta (registrar corredor)
    Route::post('/arbol/corredor', [UsuariosMultinivelController::class, 'registrarCorredor']); // registrar un corredor debajo de otro (botón +)
    Route::get('/arbol/corredor/{userId}', [UsuariosMultinivelController::class, 'corredorParaEditar']); // datos para Editar corredor
    Route::post('/arbol/corredor/{userId}', [UsuariosMultinivelController::class, 'editarCorredor']); // editar un corredor (botón Editar)
    Route::get('/arbol/buscarPorCedula/{cedula}', [UsuariosMultinivelController::class, 'buscarPorCedula']); // precarga por cédula (registrar corredor)
});

// DROPSHIPPING: pantallas de los proveedores. El proveedor sale del usuario de la sesión (la base lo decide).
Route::group(["prefix" => "dropshipping", 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function () {
    Route::get('/contexto', [ProductoProveedorController::class, 'contexto']);
    Route::get('/proveedores', [ProductoProveedorController::class, 'proveedores']);
    Route::get('/arbolTipos', [ProductoProveedorController::class, 'arbolTipos']);
    Route::get('/productos', [ProductoProveedorController::class, 'productos']);
    Route::get('/referencias', [ProductoProveedorController::class, 'referencias']);
    Route::get('/producto/{id}', [ProductoProveedorController::class, 'producto'])->whereNumber('id');
    Route::post('/crearProducto', [ProductoProveedorController::class, 'crearProducto']);
    Route::post('/editarProducto/{id}', [ProductoProveedorController::class, 'editarProducto'])->whereNumber('id');
    Route::post('/eliminarProducto/{id}', [ProductoProveedorController::class, 'eliminarProducto'])->whereNumber('id');
    Route::post('/cargaMasiva', [ProductoProveedorController::class, 'cargaMasiva']);
    Route::get('/plantillaCargaMasiva', [ProductoProveedorController::class, 'plantillaCargaMasiva']);
    Route::post('/cargaCostos', [ProductoProveedorController::class, 'cargaCostos']);
    Route::get('/plantillaCargaCostos', [ProductoProveedorController::class, 'plantillaCargaCostos']);
    Route::get('/auditoria', [ProductoProveedorController::class, 'auditoria']);
    // Inventarios > Productos, pestaña Proveedores (solo usuarios internos; la base lo revisa).
    Route::get('/proveedoresProducto/{id}', [ProductoProveedorController::class, 'proveedoresProducto'])->whereNumber('id');
    // Las imágenes del proveedor para su producto (quedan pendientes hasta que las aprueben).
    Route::get('/imagenes', [ProductoProveedorController::class, 'imagenes']);
    Route::post('/subirImagen', [ProductoProveedorController::class, 'subirImagen']);
    Route::post('/quitarImagen/{id}', [ProductoProveedorController::class, 'quitarImagen'])->whereNumber('id');
    Route::post('/ordenarImagenes', [ProductoProveedorController::class, 'ordenarImagenes']);
    Route::post('/reemplazarImagen/{id}', [ProductoProveedorController::class, 'reemplazarImagen'])->whereNumber('id');
    // La ficha del proveedor para su producto (pendiente hasta que la aprueben).
    Route::get('/ficha', [ProductoProveedorController::class, 'ficha']);
    Route::post('/guardarFicha', [ProductoProveedorController::class, 'guardarFicha']);
    // La vista 360° del proveedor para su producto (las fotos se suben de una en una y después se guarda la serie).
    Route::get('/vista360', [ProductoProveedorController::class, 'vista360']);
    Route::post('/subirImagen360', [ProductoProveedorController::class, 'subirImagen360']);
    Route::post('/guardarImagenes360', [ProductoProveedorController::class, 'guardarImagenes360']);
    Route::post('/eliminarImagenes360/{id}', [ProductoProveedorController::class, 'eliminarImagenes360'])->whereNumber('id');
    Route::post('/descartarImagenes360', [ProductoProveedorController::class, 'descartarImagenes360']);
    // La descripción del proveedor para su producto.
    Route::get('/descripcion', [ProductoProveedorController::class, 'descripcion']);
    Route::post('/guardarDescripcion', [ProductoProveedorController::class, 'guardarDescripcion']);
    Route::post('/subirImagenDescripcion/{id}', [ProductoProveedorController::class, 'subirImagenDescripcion'])->whereNumber('id');
    // El proveedor descarta su propio cambio en revisión (vuelve a lo aprobado).
    Route::post('/descartarCambio/{id}', [ProductoProveedorController::class, 'descartarCambio'])->whereNumber('id');
});

// ECOMMERCE: administración de la tienda desde el CRM con el estándar de Clientes. Reemplaza al grupo pagina-web.
Route::group(["prefix" => "ecommerce", 'middleware' => ['jwt.auth', 'usuario.activo', 'verificar.version']], function () {
    Route::get('/listHeaders', [HeaderController::class, 'listar']);
    Route::get('/getHeader/{id}', [HeaderController::class, 'buscar'])->whereNumber('id');
    Route::post('/crearHeader', [HeaderController::class, 'crear']);
    Route::post('/editarHeader/{id}', [HeaderController::class, 'editar'])->whereNumber('id');
    Route::post('/editarHeaderParte/{id}/{parte}', [HeaderController::class, 'editarParte'])
        ->whereNumber('id')->where('parte', 'texto_promo|boton_promo|logo|buscador|cuenta|carrito|categorias|enlaces|credito');
    Route::post('/ordenarHeaderPartes/{id}', [HeaderController::class, 'ordenarPartes'])->whereNumber('id');
    Route::post('/subirHeaderImagen', [HeaderController::class, 'subirImagen']);
    Route::post('/eliminarHeader/{id}', [HeaderController::class, 'eliminar'])->whereNumber('id');
    Route::post('/restaurarHeader/{id}', [HeaderController::class, 'restaurar'])->whereNumber('id');
    Route::get('/papeleraHeaders', [HeaderController::class, 'papelera']);
    Route::get('/headerAuditoria', [HeaderController::class, 'auditoria']);
    // Footers: datos generales, columnas, elementos (enlace, imagen, párrafo, íconos), papelera y auditoría.
    Route::get('/listFooters', [FooterController::class, 'listar']);
    Route::get('/getFooter/{id}', [FooterController::class, 'buscar'])->whereNumber('id');
    Route::post('/crearFooter', [FooterController::class, 'crear']);
    Route::post('/editarFooter/{id}', [FooterController::class, 'editar'])->whereNumber('id');
    Route::post('/guardarFooterColumna/{id}', [FooterController::class, 'guardarColumna'])->whereNumber('id');
    Route::post('/eliminarFooterColumna/{id}/{fco}', [FooterController::class, 'eliminarColumna'])->whereNumber(['id', 'fco']);
    Route::post('/ordenarFooterColumnas/{id}', [FooterController::class, 'ordenarColumnas'])->whereNumber('id');
    Route::post('/guardarFooterElemento/{id}', [FooterController::class, 'guardarElemento'])->whereNumber('id');
    Route::post('/eliminarFooterElemento/{id}/{fel}', [FooterController::class, 'eliminarElemento'])->whereNumber(['id', 'fel']);
    Route::post('/ordenarFooterElementos/{id}', [FooterController::class, 'ordenarElementos'])->whereNumber('id');
    Route::post('/subirFooterImagen', [FooterController::class, 'subirImagen']);
    Route::post('/eliminarFooter/{id}', [FooterController::class, 'eliminar'])->whereNumber('id');
    Route::post('/restaurarFooter/{id}', [FooterController::class, 'restaurar'])->whereNumber('id');
    Route::get('/papeleraFooters', [FooterController::class, 'papelera']);
    Route::get('/footerAuditoria', [FooterController::class, 'auditoria']);
    // Grupos de productos: productos disponibles (activos y con stock), paginados, por tipo o por marca.
    Route::get('/listGruposProductos', [GrupoProductosController::class, 'listar']);
    Route::get('/grupoProductos/{id}', [GrupoProductosController::class, 'ver'])->whereNumber('id');
    Route::get('/grupoProductosDisponibles',[GrupoProductosController::class, 'productosDisponibles']);
    Route::get('/grupoProductosPorTipo',[GrupoProductosController::class, 'productosPorTipo']);
    Route::get('/grupoProductosPorMarca', [GrupoProductosController::class, 'productosPorMarca']);
    Route::post('/crearGrupoProductos', [GrupoProductosController::class, 'crear']);
    Route::post('/editarGrupoProductos/{id}', [GrupoProductosController::class, 'editar'])->whereNumber('id');
    Route::post('/quitarProductoGrupoProductos/{id}', [GrupoProductosController::class, 'quitarProducto'])->whereNumber('id'); // quitar uno (con búsqueda activa)
    Route::post('/clonarGrupoProductos/{id}', [GrupoProductosController::class, 'clonar'])->whereNumber('id');
    Route::post('/eliminarGrupoProductos/{id}', [GrupoProductosController::class, 'eliminar'])->whereNumber('id');
    Route::post('/restaurarGrupoProductos/{id}', [GrupoProductosController::class, 'restaurar'])->whereNumber('id');
    Route::get('/papeleraGrupoProductos', [GrupoProductosController::class, 'papelera']);
    Route::get('/grupoProductosAuditoria', [GrupoProductosController::class, 'auditoria']);
    Route::get('/grupoProductosUsos/{id}', [GrupoProductosController::class, 'usos'])->whereNumber('id');
    // Páginas de la tienda (el cuerpo) y sus secciones (plantillas con valores).
    Route::get('/listPaginas', [PaginasController::class, 'listar']);
    Route::get('/pagina/{id}', [PaginasController::class, 'ver'])->whereNumber('id');
    Route::post('/crearPagina', [PaginasController::class, 'crear']);
    Route::post('/editarPagina/{id}', [PaginasController::class, 'editar'])->whereNumber('id');
    Route::post('/clonarPagina/{id}', [PaginasController::class, 'clonar'])->whereNumber('id');
    Route::post('/eliminarPagina/{id}', [PaginasController::class, 'eliminar'])->whereNumber('id');
    Route::post('/restaurarPagina/{id}', [PaginasController::class, 'restaurar'])->whereNumber('id');
    Route::post('/inicioPagina/{id}', [PaginasController::class, 'marcarInicio'])->whereNumber('id');
    Route::post('/subirPaginaFondo', [PaginasController::class, 'subirFondo']);
    // Selector de enlace (headers, footers, secciones): qué se puede elegir y cómo se llama cada destino.
    Route::get('/enlacesCatalogo', [EnlacesController::class, 'catalogo']);
    Route::post('/enlacesDescribir', [EnlacesController::class, 'describir']);
    Route::get('/enlacesOpciones', [EnlacesController::class, 'opciones']);
    Route::get('/papeleraPaginas', [PaginasController::class, 'papelera']);
    Route::get('/paginaAuditoria', [PaginasController::class, 'auditoria']);
    Route::get('/plantillasSeccion', [SeccionesController::class, 'plantillas']);
    Route::get('/plantillaSeccion/{id}', [SeccionesController::class, 'plantilla'])->whereNumber('id');
    Route::get('/seccion/{id}', [SeccionesController::class, 'ver'])->whereNumber('id');
    Route::post('/crearSeccion', [SeccionesController::class, 'crear']);
    Route::post('/editarSeccion/{id}', [SeccionesController::class, 'editar'])->whereNumber('id');
    Route::post('/visibleSeccion/{id}', [SeccionesController::class, 'visible'])->whereNumber('id');
    Route::post('/ordenarSecciones/{pagId}', [SeccionesController::class, 'ordenar'])->whereNumber('pagId');
    Route::post('/eliminarSeccion/{id}', [SeccionesController::class, 'eliminar'])->whereNumber('id');
    Route::post('/restaurarSeccion/{id}', [SeccionesController::class, 'restaurar'])->whereNumber('id');
    Route::get('/papeleraSecciones', [SeccionesController::class, 'papelera']);
    Route::get('/seccionAuditoria', [SeccionesController::class, 'auditoria']);
    Route::post('/subirSeccionImagen', [SeccionesController::class, 'subirImagen']);
    Route::get('/seccionProductos', [SeccionesController::class, 'productos']);
    Route::get('/seccionProductosMarcas', [SeccionesController::class, 'marcasProductos']);
    // Documentos de la tienda (términos, políticas, garantías...) y sus carpetas.
    Route::get('/listDocumentos', [DocumentosController::class, 'listar']);
    Route::get('/documento/{id}', [DocumentosController::class, 'ver'])->whereNumber('id');
    Route::post('/crearDocumento', [DocumentosController::class, 'crear']);
    Route::post('/editarDocumento/{id}', [DocumentosController::class, 'editar'])->whereNumber('id');
    Route::post('/clonarDocumento/{id}', [DocumentosController::class, 'clonar'])->whereNumber('id');
    Route::post('/ordenarDocumentos', [DocumentosController::class, 'ordenar']);
    Route::post('/eliminarDocumento/{id}', [DocumentosController::class, 'eliminar'])->whereNumber('id');
    Route::post('/restaurarDocumento/{id}', [DocumentosController::class, 'restaurar'])->whereNumber('id');
    Route::get('/papeleraDocumentos', [DocumentosController::class, 'papelera']);
    Route::get('/documentoAuditoria', [DocumentosController::class, 'auditoria']);
    Route::get('/carpetasDocumentos', [DocumentosController::class, 'carpetas']);
    Route::get('/carpetaDocumentosAuditoria', [DocumentosController::class, 'carpetaAuditoria']);
    Route::post('/crearCarpetaDocumentos', [DocumentosController::class, 'crearCarpeta']);
    Route::post('/editarCarpetaDocumentos/{id}', [DocumentosController::class, 'editarCarpeta'])->whereNumber('id');
    Route::post('/clonarCarpetaDocumentos/{id}', [DocumentosController::class, 'clonarCarpeta'])->whereNumber('id');
    Route::post('/eliminarCarpetaDocumentos/{id}', [DocumentosController::class, 'eliminarCarpeta'])->whereNumber('id');
    Route::post('/restaurarCarpetaDocumentos/{id}', [DocumentosController::class, 'restaurarCarpeta'])->whereNumber('id');
    Route::post('/ordenarCarpetasDocumentos', [DocumentosController::class, 'ordenarCarpetas']);
    Route::post('/subirDocumentoImagen', [DocumentosController::class, 'subirImagen']);
    Route::post('/subirDocumentoPdf', [DocumentosController::class, 'subirPdf']);
    Route::post('/descartarDocumentoPdf', [DocumentosController::class, 'descartarPdf']);
    // Nuestras tiendas: sucursales y sus ciudades.
    Route::get('/listSucursales', [SucursalesController::class, 'listar']);
    Route::post('/crearSucursal', [SucursalesController::class, 'crear']);
    Route::post('/editarSucursal/{id}', [SucursalesController::class, 'editar'])->whereNumber('id');
    Route::post('/clonarSucursal/{id}', [SucursalesController::class, 'clonar'])->whereNumber('id');
    Route::post('/ordenarSucursales', [SucursalesController::class, 'ordenar']);
    Route::post('/eliminarSucursal/{id}', [SucursalesController::class, 'eliminar'])->whereNumber('id');
    Route::post('/restaurarSucursal/{id}', [SucursalesController::class, 'restaurar'])->whereNumber('id');
    Route::get('/papeleraSucursales', [SucursalesController::class, 'papelera']);
    Route::get('/sucursalAuditoria', [SucursalesController::class, 'auditoria']);
    Route::get('/ciudadesSucursales', [SucursalesController::class, 'ciudades']);
    Route::post('/crearCiudadSucursales', [SucursalesController::class, 'crearCiudad']);
    Route::post('/editarCiudadSucursales/{id}', [SucursalesController::class, 'editarCiudad'])->whereNumber('id');
    Route::post('/clonarCiudadSucursales/{id}', [SucursalesController::class, 'clonarCiudad'])->whereNumber('id');
    Route::post('/eliminarCiudadSucursales/{id}', [SucursalesController::class, 'eliminarCiudad'])->whereNumber('id');
    Route::post('/restaurarCiudadSucursales/{id}', [SucursalesController::class, 'restaurarCiudad'])->whereNumber('id');
    Route::post('/ordenarCiudadesSucursales', [SucursalesController::class, 'ordenarCiudades']);
    Route::get('/ciudadSucursalesAuditoria', [SucursalesController::class, 'ciudadAuditoria']);

    // Clientes web: las cuentas de la tienda (el CRM nunca ve ni cambia sus contraseñas)
    Route::get('/listClientesWeb', [ClientesWebController::class, 'listar']);
    Route::get('/getClienteWeb/{id}', [ClientesWebController::class, 'buscar'])->whereNumber('id');
    Route::post('/activoClienteWeb/{id}', [ClientesWebController::class, 'cambiarActivo'])->whereNumber('id');
    Route::post('/desbloquearClienteWeb/{id}', [ClientesWebController::class, 'desbloquear'])->whereNumber('id');
    Route::get('/clienteWebAuditoria', [ClientesWebController::class, 'auditoria']);

    // Pedidos de la tienda: ver, rechazar el pedido completo y, por envío (uno por remitente): aceptar, despachar
    // (transportista + guía) y cambiar el remitente. Entregado lo marca solo el rastreo de la transportista
    Route::get('/listPedidos', [PedidoController::class, 'listar']);
    Route::get('/catalogosPedidos', [PedidoController::class, 'catalogos']);
    Route::get('/getPedido/{id}', [PedidoController::class, 'buscar'])->whereNumber('id');
    // "Actualizar seguimiento": los envíos en camino y la consulta de cada uno a la transportista
    Route::get('/enviosEnCaminoPedidos', [PedidoController::class, 'enviosEnCamino']);
    Route::post('/consultarSeguimientoEnvio/{id}', [PedidoController::class, 'consultarSeguimientoEnvio'])->whereNumber('id');
    Route::get('/enviosEnCaminoPedidos', [PedidoController::class, 'enviosEnCamino']);
    Route::post('/consultarSeguimientoEnvio/{id}', [PedidoController::class, 'consultarSeguimientoEnvio'])->whereNumber('id');
    Route::post('/aceptarEnvioPedido/{id}', [PedidoController::class, 'aceptarEnvio'])->whereNumber('id');
    Route::post('/despacharEnvioPedido/{id}', [PedidoController::class, 'despacharEnvio'])->whereNumber('id');
    Route::get('/pedidoAuditoria', [PedidoController::class, 'auditoria']);

    // Decoraciones de temporada del inicio de la tienda (nieve, confeti, corazones)
    Route::get('/listDecoraciones', [DecoracionesController::class, 'listar']);
    Route::get('/catalogosDecoraciones', [DecoracionesController::class, 'catalogos']);
    Route::post('/crearDecoracion', [DecoracionesController::class, 'crear']);
    Route::post('/editarDecoracion/{id}', [DecoracionesController::class, 'editar'])->whereNumber('id');
    Route::post('/eliminarDecoracion/{id}', [DecoracionesController::class, 'eliminar'])->whereNumber('id');
    Route::post('/restaurarDecoracion/{id}', [DecoracionesController::class, 'restaurar'])->whereNumber('id');
    Route::get('/papeleraDecoraciones', [DecoracionesController::class, 'papelera']);
    Route::get('/decoracionAuditoria', [DecoracionesController::class, 'auditoria']);

    // Ventanas emergentes del inicio de la tienda (imagen con fechas; una predeterminada opcional)
    Route::get('/listVentanasEmergentes', [VentanasEmergentesController::class, 'listar']);
    Route::post('/subirImagenVentanaEmergente', [VentanasEmergentesController::class, 'subirImagen']);
    Route::post('/crearVentanaEmergente', [VentanasEmergentesController::class, 'crear']);
    Route::post('/editarVentanaEmergente/{id}', [VentanasEmergentesController::class, 'editar'])->whereNumber('id');
    Route::post('/eliminarVentanaEmergente/{id}', [VentanasEmergentesController::class, 'eliminar'])->whereNumber('id');
    Route::post('/restaurarVentanaEmergente/{id}', [VentanasEmergentesController::class, 'restaurar'])->whereNumber('id');
    Route::get('/papeleraVentanasEmergentes', [VentanasEmergentesController::class, 'papelera']);
    Route::get('/ventanaEmergenteAuditoria', [VentanasEmergentesController::class, 'auditoria']);

    // Video de inicio de la tienda (MP4 con fechas; uno predeterminado opcional)
    Route::get('/listVideosInicio', [VideosInicioController::class, 'listar']);
    Route::post('/subirVideoInicio', [VideosInicioController::class, 'subirVideo']);
    Route::post('/crearVideoInicio', [VideosInicioController::class, 'crear']);
    Route::post('/editarVideoInicio/{id}', [VideosInicioController::class, 'editar'])->whereNumber('id');
    Route::post('/eliminarVideoInicio/{id}', [VideosInicioController::class, 'eliminar'])->whereNumber('id');
    Route::post('/restaurarVideoInicio/{id}', [VideosInicioController::class, 'restaurar'])->whereNumber('id');
    Route::get('/papeleraVideosInicio', [VideosInicioController::class, 'papelera']);
    Route::get('/videoInicioAuditoria', [VideosInicioController::class, 'auditoria']);

    // Contenido de productos: imágenes, ficha y descripción completa de los productos con stock vendible (antes en
    // Inventarios > Productos)
    Route::get('/contenidoProductosAuditoria', [ContenidoProductosController::class, 'auditoria'])->middleware('proveedor.producto:pro_id');
    Route::get('/fichaProducto/{id}', [ContenidoProductosController::class, 'fichaProducto'])->whereNumber('id')->middleware('proveedor.producto:id');
    Route::post('/fichaProducto/{id}', [ContenidoProductosController::class, 'guardarFichaProducto'])->whereNumber('id')->middleware('proveedor.producto:id');
    // Imágenes del producto: una sola lista de hasta 10 (la tarjeta de la tienda muestra la 1.ª y la 2.ª; el detalle, todas).
    Route::get('/productoImagenes', [ProductoImagenesController::class, 'listar'])->middleware('proveedor.producto:pro_id');
    Route::post('/subirProductoImagen', [ProductoImagenesController::class, 'subir'])->middleware('proveedor.producto:pro_id');
    Route::post('/editarProductoImagen/{id}', [ProductoImagenesController::class, 'editar'])->whereNumber('id')->middleware('proveedor.producto:pim');
    Route::post('/ordenarProductoImagenes', [ProductoImagenesController::class, 'ordenar'])->middleware('proveedor.producto:pro_id');
    Route::post('/eliminarProductoImagen/{id}', [ProductoImagenesController::class, 'eliminar'])->whereNumber('id')->middleware('proveedor.producto:pim');
    Route::get('/productoImagenesAuditoria', [ProductoImagenesController::class, 'auditoria'])->middleware('proveedor.producto:pro_id');
    // Vista 360° del producto: los cuadros se suben de uno en uno y después se guarda la serie completa en su orden.
    Route::get('/productoImagenes360', [ProductoImagenes360Controller::class, 'ver'])->middleware('proveedor.producto:pro_id');
    Route::post('/subirProductoImagen360', [ProductoImagenes360Controller::class, 'subir'])->middleware('proveedor.producto:pro_id');
    Route::post('/guardarProductoImagenes360', [ProductoImagenes360Controller::class, 'guardar'])->middleware('proveedor.producto:pro_id');
    Route::post('/visibleProductoImagenes360', [ProductoImagenes360Controller::class, 'visible'])->middleware('proveedor.producto:pro_id');
    Route::post('/eliminarProductoImagenes360/{id}', [ProductoImagenes360Controller::class, 'eliminar'])->whereNumber('id')->middleware('proveedor.producto:id');
    Route::post('/descartarProductoImagenes360', [ProductoImagenes360Controller::class, 'descartar'])->middleware('proveedor.producto:pro_id');
    Route::get('/productoImagenes360Auditoria', [ProductoImagenes360Controller::class, 'auditoria'])->middleware('proveedor.producto:pro_id');
    // Descripción completa del producto (documento para el detalle de la tienda).
    Route::get('/productoDescripcion/{id}', [ProductoDescripcionController::class, 'ver'])->whereNumber('id')->middleware('proveedor.producto:id');
    Route::post('/crearProductoDescripcion/{id}', [ProductoDescripcionController::class, 'crear'])->whereNumber('id')->middleware('proveedor.producto:id');
    Route::post('/editarProductoDescripcion/{id}', [ProductoDescripcionController::class, 'editar'])->whereNumber('id')->middleware('proveedor.producto:id');
    Route::post('/eliminarProductoDescripcion/{id}', [ProductoDescripcionController::class, 'eliminar'])->whereNumber('id')->middleware('proveedor.producto:id');
    Route::post('/subirProductoDescripcionImagen/{id}', [ProductoDescripcionController::class, 'subirImagen'])->whereNumber('id')->middleware('proveedor.producto:id');
    Route::post('/copiarProductoDescripcion/{id}', [ProductoDescripcionController::class, 'copiar'])->whereNumber('id')->middleware('proveedor.producto:id');

    // Configuración de la tienda (una sola fila): número de WhatsApp y enlace del aviso de cookies
    Route::get('/configuracionTienda', [ConfiguracionController::class, 'ver']);
    Route::post('/editarConfiguracionTienda', [ConfiguracionController::class, 'editar']);
    Route::post('/validarWhatsappConfiguracionTienda', [ConfiguracionController::class, 'validarWhatsapp']);
    Route::get('/configuracionTiendaAuditoria', [ConfiguracionController::class, 'auditoria']);

    // Detalle del producto: diseños de la columna derecha (uno predeterminado y los demás por vigencia), sus 6 bloques
    // (orden, visible y estilo), sus cintas, papelera y auditoría.
    Route::get('/listDetallesProductos', [ProductoDetalleController::class, 'listar']);
    Route::get('/getDetalleProducto/{id}', [ProductoDetalleController::class, 'buscar'])->whereNumber('id');
    Route::post('/crearDetalleProducto', [ProductoDetalleController::class, 'crear']);
    Route::post('/editarDetalleProducto/{id}', [ProductoDetalleController::class, 'editar'])->whereNumber('id');
    Route::post('/guardarDetalleProductoBloque/{id}/{dpb}', [ProductoDetalleController::class, 'guardarBloque'])->whereNumber(['id', 'dpb']);
    Route::post('/ordenarDetalleProductoBloques/{id}', [ProductoDetalleController::class, 'ordenarBloques'])->whereNumber('id');
    Route::post('/guardarDetalleProductoCinta/{id}', [ProductoDetalleController::class, 'guardarCinta'])->whereNumber('id');
    Route::post('/eliminarDetalleProductoCinta/{id}/{dpc}', [ProductoDetalleController::class, 'eliminarCinta'])->whereNumber(['id', 'dpc']);
    Route::post('/ordenarDetalleProductoCintas/{id}', [ProductoDetalleController::class, 'ordenarCintas'])->whereNumber('id');
    Route::post('/subirDetalleProductoImagenCinta', [ProductoDetalleController::class, 'subirImagenCinta']);
    Route::post('/eliminarDetalleProducto/{id}', [ProductoDetalleController::class, 'eliminar'])->whereNumber('id');
    Route::post('/restaurarDetalleProducto/{id}', [ProductoDetalleController::class, 'restaurar'])->whereNumber('id');
    Route::get('/papeleraDetallesProductos', [ProductoDetalleController::class, 'papelera']);
    Route::get('/detalleProductoAuditoria', [ProductoDetalleController::class, 'auditoria']);
});
// Productos de la tienda: listado de /shop (con el panel de filtros), sugerencias del buscador y detalle. Públicos.
Route::get('public/productos', [ProductosTiendaController::class, 'listar']);
Route::get('public/productos/sugerencias', [ProductosTiendaController::class, 'sugerencias']);
Route::get('public/productos/{proId}', [ProductosTiendaController::class, 'detalle'])->whereNumber('proId');
// Nuestras tiendas: ciudades y sucursales activas. Público, lo pide la tienda (/tiendas).
Route::get('public/sucursales/tienda', [SucursalesTiendaController::class, 'tienda']);
// Decoración de temporada que toca hoy en el inicio de la tienda (o null). Público.
Route::get('public/decoraciones/hoy', [DecoracionesTiendaController::class, 'hoy']);
// Ventana emergente que toca hoy en el inicio de la tienda (o null) y sus imágenes. Público.
Route::get('public/ventanas-emergentes/hoy', [VentanasEmergentesTiendaController::class, 'hoy']);
Route::get('public/ventanas-emergentes/imagenes/{nombre}', [VentanasEmergentesTiendaController::class, 'verImagen'])->where('nombre', '[A-Za-z0-9]{40}\.(webp|jpg|png)');
// Video de inicio que toca hoy en la tienda (o null) y sus archivos. Público.
Route::get('public/videos-inicio/hoy', [VideosInicioTiendaController::class, 'hoy']);
Route::get('public/videos-inicio/videos/{nombre}', [VideosInicioTiendaController::class, 'verVideo'])->where('nombre', '[A-Za-z0-9]{40}\.mp4');
// Configuración de la tienda (número de WhatsApp). Público.
Route::get('public/configuracion/tienda', [ConfiguracionTiendaController::class, 'tienda']);
// Diseño del detalle del producto que toca hoy (bloques y cintas). Público, lo pide la tienda (/product/:slug).
Route::get('public/detalle-producto/tienda', [ProductoDetalleController::class, 'tienda']);
// Header de la tienda e imágenes de los headers (el logo): públicas, las pide la tienda.
Route::get('public/headers/tienda', [HeaderTiendaController::class, 'tienda']);
Route::get('public/headers/imagenes/{nombre}', [HeaderTiendaController::class, 'verImagen'])->where('nombre', '[A-Za-z0-9]{40}\.webp');
// Footer de la tienda e imágenes de los footers (logo, logos de bancos): públicas, las pide la tienda.
Route::get('public/footers/tienda', [FooterTiendaController::class, 'tienda']);
// Páginas del CRM para la tienda: la de inicio y cada una por su dirección (públicas).
Route::get('public/paginas/inicio', [PaginasTiendaController::class, 'inicio']);
Route::get('public/paginas/{ruta}', [PaginasTiendaController::class, 'ver'])->where('ruta', '[a-z0-9]+(-[a-z0-9]+)*');
Route::get('public/footers/imagenes/{nombre}', [FooterTiendaController::class, 'verImagen'])->where('nombre', '[A-Za-z0-9]{40}\.(webp|jpg|png)');
// Imágenes de las secciones de las páginas: públicas, las pide la tienda (y el CRM para mostrarlas).
Route::get('public/secciones/imagenes/{nombre}', [PaginasTiendaController::class, 'verImagen'])->where('nombre', '[A-Za-z0-9]{40}\.webp');
// Documentos: los activos (por su dirección o todos) y sus imágenes y PDF. Públicos, los pide la tienda.
Route::get('public/documentos', [DocumentosTiendaController::class, 'publicos']);
Route::get('public/documentos/carpetas/{ruta}', [DocumentosTiendaController::class, 'carpetaPublica'])->where('ruta', '[a-z0-9]+(-[a-z0-9]+)*');
Route::get('public/documentos/imagenes/{nombre}', [DocumentosTiendaController::class, 'verImagen'])->where('nombre', '[A-Za-z0-9]{40}\.(webp|jpg|png)');
Route::get('public/documentos/pdf/{nombre}', [DocumentosTiendaController::class, 'verPdf'])->where('nombre', '[A-Za-z0-9]{40}\.pdf');
Route::get('public/documentos/{ruta}', [DocumentosTiendaController::class, 'publico'])->where('ruta', '[a-z0-9]+(-[a-z0-9]+)*');

