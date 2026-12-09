<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    /**
     * The application's global HTTP middleware stack.
     *
     * These middleware are run during every request to your application.
     *
     * @var array
     */
    protected $middleware = [
        // \App\Http\Middleware\TrustHosts::class,
        \App\Http\Middleware\TrustProxies::class,
        \Fruitcake\Cors\HandleCors::class,
        \App\Http\Middleware\PreventRequestsDuringMaintenance::class,
        \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,
        \App\Http\Middleware\TrimStrings::class,
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
    ];

    /**
     * The application's route middleware groups.
     *
     * @var array
     */
    protected $middlewareGroups = [
        'web' => [
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            // \Illuminate\Session\Middleware\AuthenticateSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],

        'api' => [
            'throttle:api',
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\AuditoriaContexto::class, // JGSJ contexto app.* para auditoría forense
            \App\Http\Middleware\CabeceraSesionUsuario::class, // 07-nov: cabecera X-Sesion-Usuario con el usuario actual en cada respuesta con token
        ],
    ];

    /**
     * The application's route middleware.
     *
     * These middleware may be assigned to groups or used individually.
     *
     * @var array
     */
    protected $routeMiddleware = [
        'auth' => \App\Http\Middleware\Authenticate::class,
        'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
        'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,
        'can' => \Illuminate\Auth\Middleware\Authorize::class,
        'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
        'password.confirm' => \Illuminate\Auth\Middleware\RequirePassword::class,
        'signed' => \Illuminate\Routing\Middleware\ValidateSignature::class,
        'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
        'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
        'usuario.activo' => \App\Http\Middleware\VerificarUsuarioActivo::class, // JGSJ MIDDLEWARE USUARIO ACTIVO usuario.activo
        'verificar.version' => \App\Http\Middleware\VerificarVersionCrm::class, // JGSJ MIDDLEWARE VERIFICAR VERSION CRM
        'jwt.auth' => \App\Http\Middleware\AutenticarJwtCrm::class, // el de tymon + rechaza los tokens de clientes de la tienda
        'proveedor.producto' => \App\Http\Middleware\VerificarProductoProveedor::class, // dropshipping: el proveedor solo toca sus productos
        'cliente.sesion' => \App\Http\Middleware\VerificarSesionCliente::class, // cuenta de un cliente de la tienda
    ];

    /**
     * El service provider de tymon vuelve a registrar el alias 'jwt.auth' (su Authenticate) al arrancar, después de
     * que el Kernel cargó los suyos: se vuelven a cargar los de aquí para que gane AutenticarJwtCrm.
     */
    public function bootstrap()
    {
        parent::bootstrap();

        $this->syncMiddlewareToRouter();
    }
}
