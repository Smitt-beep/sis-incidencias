<?php

namespace App\Services;

use App\Models\User;
use App\Models\UsuarioFirma;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class UsuarioFirmaService
{
    private const TAMANO_MAXIMO_FIRMA = 1048576;

    public function guardar(User $usuario, string $contenido, string $tipoMime, string $campo): UsuarioFirma
    {
        if (
            ! in_array($tipoMime, ['image/png', 'image/jpeg'], true)
            || (new \finfo(FILEINFO_MIME_TYPE))->buffer($contenido) !== $tipoMime
        ) {
            throw ValidationException::withMessages([
                $campo => 'El contenido no es una imagen PNG o JPG válida.',
            ]);
        }

        $contenido = $this->recortarPng($contenido, $campo, true);
        if (strlen($contenido) > self::TAMANO_MAXIMO_FIRMA) {
            throw ValidationException::withMessages([
                $campo => 'La firma recortada supera el tamaño permitido de 1 MB.',
            ]);
        }

        $rutaNueva = 'firmas/'.Str::uuid().'.png';
        $disk = Storage::disk('evidencias');
        if (! $disk->put($rutaNueva, $contenido) || ! $disk->exists($rutaNueva)) {
            throw new RuntimeException('No se pudo guardar el archivo de firma.');
        }

        $firmaAnterior = $usuario->firma()->first();
        try {
            $firmaGuardada = $usuario->firma()->updateOrCreate([], [
                'ruta_archivo' => $rutaNueva,
                'tipo_mime' => 'image/png',
            ]);
            if ($firmaGuardada->ruta_archivo !== $rutaNueva) {
                throw new RuntimeException('No se pudo actualizar el registro de firma.');
            }
        } catch (Throwable $exception) {
            if ($disk->exists($rutaNueva) && ! $disk->delete($rutaNueva)) {
                Log::error('No se pudo limpiar el archivo de firma tras un error al guardar.', [
                    'path' => $rutaNueva,
                ]);
            }

            throw $exception;
        }

        if ($firmaAnterior && $firmaAnterior->ruta_archivo !== $rutaNueva) {
            $this->eliminarArchivo($firmaAnterior->ruta_archivo);
        }

        return $firmaGuardada;
    }

    public function dataUri(?UsuarioFirma $firma): ?string
    {
        if (! $firma) {
            return null;
        }

        if (! in_array($firma->tipo_mime, ['image/png', 'image/jpeg'], true)) {
            throw new RuntimeException('El tipo de archivo de firma guardado no es válido.');
        }

        $disk = Storage::disk('evidencias');
        if (! $disk->exists($firma->ruta_archivo)) {
            return null;
        }

        $contenido = $disk->get($firma->ruta_archivo);
        if ((new \finfo(FILEINFO_MIME_TYPE))->buffer($contenido) !== $firma->tipo_mime) {
            throw new RuntimeException('El archivo de firma no coincide con su tipo MIME registrado.');
        }

        return 'data:image/png;base64,'.base64_encode($this->recortarPng($contenido, 'firma', false));
    }

    private function recortarPng(string $contenido, string $campo, bool $rechazarSinTrazo): string
    {
        if (! extension_loaded('gd') || ! function_exists('imagecreatefromstring')) {
            throw new RuntimeException('La extensión GD es necesaria para procesar las firmas.');
        }

        $imagen = @imagecreatefromstring($contenido);
        if ($imagen === false) {
            if ($rechazarSinTrazo) {
                throw ValidationException::withMessages([
                    $campo => 'No se pudo procesar la imagen de la firma.',
                ]);
            }

            throw new RuntimeException('No se pudo procesar la imagen de firma guardada.');
        }

        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);
        $minX = $ancho;
        $minY = $alto;
        $maxX = -1;
        $maxY = -1;
        $esTrueColor = imageistruecolor($imagen);

        try {
            for ($y = 0; $y < $alto; $y++) {
                for ($x = 0; $x < $ancho; $x++) {
                    $indiceColor = imagecolorat($imagen, $x, $y);
                    $color = $esTrueColor
                        ? [
                            'red' => ($indiceColor >> 16) & 0xFF,
                            'green' => ($indiceColor >> 8) & 0xFF,
                            'blue' => $indiceColor & 0xFF,
                            'alpha' => ($indiceColor >> 24) & 0x7F,
                        ]
                        : imagecolorsforindex($imagen, $indiceColor);

                    if (
                        ($color['alpha'] ?? 0) >= 120
                        || (
                            $color['red'] >= 245
                            && $color['green'] >= 245
                            && $color['blue'] >= 245
                        )
                    ) {
                        continue;
                    }

                    $minX = min($minX, $x);
                    $minY = min($minY, $y);
                    $maxX = max($maxX, $x);
                    $maxY = max($maxY, $y);
                }
            }

            if ($maxX < $minX || $maxY < $minY) {
                if ($rechazarSinTrazo) {
                    throw ValidationException::withMessages([
                        $campo => 'No se encontró un trazo visible en la firma.',
                    ]);
                }

                return $this->codificarPng($imagen);
            }

            $origenX = max(0, $minX - 10);
            $origenY = max(0, $minY - 10);
            $finX = min($ancho - 1, $maxX + 10);
            $finY = min($alto - 1, $maxY + 10);
            $anchoRecorte = $finX - $origenX + 1;
            $altoRecorte = $finY - $origenY + 1;
            $recorte = imagecreatetruecolor($anchoRecorte, $altoRecorte);

            if ($recorte === false) {
                throw new RuntimeException('No se pudo preparar el recorte de la firma.');
            }

            try {
                imagealphablending($recorte, false);
                imagesavealpha($recorte, true);
                $transparente = imagecolorallocatealpha($recorte, 0, 0, 0, 127);
                imagefill($recorte, 0, 0, $transparente);

                if (! imagecopy(
                    $recorte,
                    $imagen,
                    0,
                    0,
                    $origenX,
                    $origenY,
                    $anchoRecorte,
                    $altoRecorte
                )) {
                    throw new RuntimeException('No se pudo copiar el trazo de la firma.');
                }

                return $this->codificarPng($recorte);
            } finally {
                imagedestroy($recorte);
            }
        } finally {
            imagedestroy($imagen);
        }
    }

    private function codificarPng($imagen): string
    {
        ob_start();
        $codificado = imagepng($imagen, null, 6);
        $contenido = ob_get_clean();

        if (! $codificado || ! is_string($contenido)) {
            throw new RuntimeException('No se pudo codificar la firma recortada como PNG.');
        }

        return $contenido;
    }

    private function eliminarArchivo(string $ruta): void
    {
        $disk = Storage::disk('evidencias');

        if ($disk->exists($ruta) && ! $disk->delete($ruta)) {
            throw new RuntimeException('No se pudo eliminar el archivo de firma anterior.');
        }
    }
}
