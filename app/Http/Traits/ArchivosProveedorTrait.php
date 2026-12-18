<?php

namespace App\Http\Traits;

use App\Http\Controllers\paginaWeb\PaginasTiendaController;
use App\Http\Controllers\paginaWeb\ProductosTiendaController;
use App\Servicios\PaginaWeb\ArchivosPaginaWeb;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

// Dropshipping: los archivos del contenido de un proveedor (imágenes, fotos 360° y las imágenes de su descripción).
// Lo usan Dropshipping > Productos (el proveedor) e Inventarios > Proveedores productos (la revisión).
//   - Imágenes: en la carpeta del producto (productos/{pro_id}/), como las nuestras.
//   - Fotos 360°: en la carpeta 360 del producto (productos/{pro_id}/360/). La base solo devuelve para borrar las que
//     ninguna serie del producto usa.
//   - Descripción: en su carpeta propia (productos/{pro_id}/descripcion/{ppr_id}/): la limpieza de la nuestra no la toca.
// Siempre en el disco que diga crm.parametro 'NAS' (ArchivosPaginaWeb).
trait ArchivosProveedorTrait
{
    // Las imágenes subidas a la descripción que no quedaron se borran si tienen más de este tiempo.
    private const HORAS_IMAGEN_SUELTA_PROVEEDOR = 24;

    private function carpetaProductos(): string
    {
        return ArchivosPaginaWeb::CARPETA . '/productos';
    }

    private function urlImagen(int $proId, string $nombre): string
    {
        return url('api/public/pagina-web/imagenes/productos/' . $proId . '/' . $nombre);
    }

    private function borrarImagen(int $proId, string $nombre): void
    {
        ArchivosPaginaWeb::borrarRuta($this->carpetaProductos() . '/' . $proId . '/' . basename($nombre));
    }

    // La base devuelve { pro_id, imagen } de la imagen que quitó (imagen = null si otra versión todavía la usa).
    private function borrarArchivoDevuelto(?string $datos): void
    {
        $img = json_decode($datos ?? '');
        if ($img && !empty($img->pro_id) && !empty($img->imagen)) {
            $this->borrarImagen((int) $img->pro_id, $img->imagen);
        }
    }

    private function carpeta360(int $proId): string
    {
        return $this->carpetaProductos() . '/' . $proId . '/360';
    }

    private function url360(int $proId, string $nombre): string
    {
        return url('api/public/pagina-web/imagenes/productos/' . $proId . '/360/' . $nombre);
    }

    private function borrarArchivos360(int $proId, array $nombres): void
    {
        foreach ($nombres as $nombre) {
            if (is_string($nombre) && preg_match('/^[A-Za-z0-9]{40}\.webp$/', $nombre)) {
                ArchivosPaginaWeb::borrarRuta($this->carpeta360($proId) . '/' . $nombre);
            }
        }
    }

    private function carpetaDescripcion(int $proId, int $pprId): string
    {
        return $this->carpetaProductos() . '/' . $proId . '/descripcion/' . $pprId;
    }

    // Así se guardan las imágenes en el HTML de su descripción.
    private function rutaDescripcion(int $proId, int $pprId): string
    {
        return '/api/public/pagina-web/imagenes/productos/' . $proId . '/descripcion/' . $pprId . '/';
    }

    // Al entregar el HTML, las imágenes con la dirección de este servidor.
    private function conImagenesCompletas(?string $html): string
    {
        return str_replace('src="/api/public/pagina-web/imagenes/productos/', 'src="' . url('api/public/pagina-web/imagenes/productos') . '/', (string) $html);
    }

    // Borra las imágenes de la carpeta de su descripción que ya no usa. Con $contenidos (sus versiones que quedan; '' =
    // ninguna): las que no están en ellos y, o estaban en $quitado (la descripción que se acaba de ir: se borran ya), o
    // tienen más de un día (las nuevas pueden ser de quien todavía escribe). Con null (la oferta se eliminó): todas.
    private function borrarImagenesDescripcion(int $proId, int $pprId, ?string $contenidos, ?string $quitado = null): void
    {
        $limite = time() - self::HORAS_IMAGEN_SUELTA_PROVEEDOR * 3600;
        foreach (ArchivosPaginaWeb::discosDeLectura() as $disco) {
            try {
                $almacen = Storage::disk($disco);
                foreach ($almacen->files($this->carpetaDescripcion($proId, $pprId)) as $archivo) {
                    $marca = '/' . basename($archivo);
                    if ($contenidos === null
                        || (!str_contains($contenidos, $marca)
                            && (($quitado !== null && str_contains($quitado, $marca)) || $almacen->lastModified($archivo) < $limite))) {
                        $almacen->delete($archivo);
                    }
                }
            } catch (\Throwable $th) {
                Log::warning('No se pudieron limpiar las imágenes de la descripción del proveedor', ['pro_id' => $proId, 'ppr_id' => $pprId, 'disco' => $disco, 'error' => $th->getMessage()]);
            }
        }
    }

    // Lo que devuelve la base al aprobar, rechazar o descartar un cambio:
    // { pro_id, ppr_id, tipo, imagenes: [...], imagenes_360: [...], contenidos } → se borran los archivos que ya nadie usa.
    private function borrarArchivosDelCambio(?string $datos): void
    {
        $r = json_decode($datos ?? '', true);
        if (!$r || empty($r['pro_id'])) {
            return;
        }
        $proId = (int) $r['pro_id'];
        foreach ($r['imagenes'] ?? [] as $nombre) {
            if (is_string($nombre) && preg_match('/^[A-Za-z0-9]{40}\.webp$/', $nombre)) {
                $this->borrarImagen($proId, $nombre);
            }
        }
        $this->borrarArchivos360($proId, $r['imagenes_360'] ?? []);
        if (($r['tipo'] ?? '') === 'DESCRIPCION') {
            $contenidos = (string) ($r['contenidos'] ?? '');
            // '' (no queda ninguna versión) no es null: lo recién subido para un borrador nuevo se respeta.
            $this->borrarImagenesDescripcion($proId, (int) $r['ppr_id'], $contenidos, isset($r['quitado']) ? (string) $r['quitado'] : null);
        }
    }

    // El detalle y las tarjetas (productos) y las secciones "Producto en 360°" (páginas) muestran este contenido.
    private function limpiarCachesTienda(): void
    {
        ProductosTiendaController::limpiarCache();
        PaginasTiendaController::limpiarCache();
    }
}
