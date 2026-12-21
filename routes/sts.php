<?php

use App\Http\Controllers\consultas\ConsultasController;
use App\Http\Controllers\crm\EmailController;
use App\Http\Controllers\sts\ArchivoCorredorController;
use App\Http\Controllers\sts\DynamoClienteController;
use Illuminate\Support\Facades\Route;

// Rutas PROTEGIDAS (requieren token JWT del usuario/proveedor)
Route::group(["prefix" => "sts", 'middleware' => ['jwt.auth', 'usuario.activo']], function ($router) {
    // CLIENTE DYNAMO: el proveedor pide el link firmado con sus credenciales
    Route::post('/generarLinkFormulario', [DynamoClienteController::class, 'generarLinkFormulario']);
    // CLIENTE DYNAMO: envia un correo con la cuenta secundaria multinivel (smtp2)
    Route::post('/send_emailMultinivel', [EmailController::class, 'send_emailMultinivel']);

    // ARCHIVOS
    Route::post('/addArchivos', [ArchivoCorredorController::class, 'addArchivos']);
    Route::post('/listArchivos', [ArchivoCorredorController::class, 'listArchivos']);
    Route::post('/deleteArchivo', [ArchivoCorredorController::class, 'deleteArchivo']);

    // CONSULTA DE CLIENTES A PROVEEDORES EXTERNOS (GaranCheck) hecha por un corredor:
    // guarda la consulta y vincula al cliente con el corredor (tipo_corredor = 2).
    Route::post('/consultas/cliente', [ConsultasController::class, 'consultarClienteCorredor']);

    // CLIENTE DYNAMO: listado de clientes con su corredor (filtro opcional por corredor)
    Route::post('/listClientesCorredor', [DynamoClienteController::class, 'listClientesCorredor'])->middleware('throttle:5,1,sts-clientes-corredor');
    // Listado de clientes de un corredor especifico
    Route::post('/listCorredorClientePaginado', [DynamoClienteController::class, 'listCorredorClientePaginado'])->middleware('throttle:60,1,sts-corredor-paginado');
});

// Rutas PÚBLICAS del formulario Dynamo (sin login).
// Protegidas por token cifrado (Crypt, validado en el controlador) + rate limit.
// throttle:60,1 = máx 60 peticiones por minuto por IP.
Route::group(["prefix" => "sts", 'middleware' => ['throttle:60,1']], function ($router) {
    Route::post('/validarEnlace', [DynamoClienteController::class, 'validarEnlace']);
    Route::post('/addDynamoCliente', [DynamoClienteController::class, 'addDynamoCliente']);
    Route::post('/verificarClienteDynamo', [DynamoClienteController::class, 'verificarClienteDynamo']);
    Route::post('/updateDynamoCliente', [DynamoClienteController::class, 'updateDynamoCliente']);
    // 01-nov: Reintentar del aviso "Cliente sin calificación" (vuelve a consultar al calificador del cliente que la lupa creó).
    Route::post('/reintentarCalificacionDynamo', [DynamoClienteController::class, 'reintentarCalificacionDynamo']);
    // Consulta de identidad en fuentes oficiales (SRI / Ecuador Legal). Misma lógica que el
    // CRUD del CRM, pero autenticada con el token cifrado del enlace en vez de JWT.
    Route::post('/consultarIdentidadDynamo', [DynamoClienteController::class, 'consultarIdentidadDynamo']);
});
