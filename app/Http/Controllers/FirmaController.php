<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\UsuarioFirmaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class FirmaController extends Controller
{
    private const TAMANO_MAXIMO_FIRMA = 1048576;

    public function edit(Request $request)
    {
        $usuario = User::with('firma')->findOrFail((int) $request->session()->get('usuario_id'));
        $firma = $usuario->firma;
        $firmaDataUri = app(UsuarioFirmaService::class)->dataUri($firma);

        return view('firma.edit', [
            'firma' => $firma,
            'firmaDataUri' => $firmaDataUri,
            'firmaNoDisponible' => $firma !== null && $firmaDataUri === null,
        ]);
    }

    public function store(Request $request)
    {
        $usuario = User::findOrFail((int) $request->session()->get('usuario_id'));
        $validator = Validator::make($request->all(), [
            'imagen' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg', 'max:1024'],
            'firma_canvas' => ['nullable', 'string', 'max:1400000'],
        ], [
            'imagen.image' => 'La firma debe ser una imagen PNG o JPG válida.',
            'imagen.mimes' => 'La firma debe estar en formato PNG o JPG.',
            'imagen.max' => 'La firma no debe superar 1 MB.',
            'firma_canvas.max' => 'La firma dibujada supera el tamaño permitido.',
        ]);

        $validator->after(function ($validator) use ($request): void {
            $tieneImagen = $request->file('imagen') !== null;
            $canvas = $request->input('firma_canvas');
            $tieneCanvas = is_string($canvas) && trim($canvas) !== '';

            if ($tieneImagen === $tieneCanvas) {
                $validator->errors()->add(
                    $tieneImagen ? 'imagen' : 'firma_canvas',
                    $tieneImagen
                        ? 'Elige una sola opción: sube una imagen o guarda la firma dibujada.'
                        : 'Sube una imagen o dibuja tu firma antes de guardarla.'
                );
            }
        });

        $datos = $validator->validate();

        if ($request->file('imagen')) {
            $contenido = file_get_contents($request->file('imagen')->getRealPath());

            if (! is_string($contenido)) {
                throw new RuntimeException('No se pudo leer el archivo de firma.');
            }

            $tipoMime = $this->validarImagen($contenido, ['image/png', 'image/jpeg'], 'imagen');
        } else {
            $dataUri = $datos['firma_canvas'];
            if (preg_match('/\Adata:image\/png;base64,([A-Za-z0-9+\/]+={0,2})\z/', $dataUri, $coincidencias) !== 1) {
                throw ValidationException::withMessages([
                    'firma_canvas' => 'La firma dibujada no tiene un formato PNG válido.',
                ]);
            }

            $contenido = base64_decode($coincidencias[1], true);
            if (! is_string($contenido)) {
                throw ValidationException::withMessages([
                    'firma_canvas' => 'No se pudo decodificar la firma dibujada.',
                ]);
            }

            $tipoMime = $this->validarImagen($contenido, ['image/png'], 'firma_canvas');
        }

        app(UsuarioFirmaService::class)->guardar(
            $usuario,
            $contenido,
            $tipoMime,
            $request->file('imagen') ? 'imagen' : 'firma_canvas'
        );

        return redirect()->route('firma.edit')->with('success', 'Tu firma se guardó correctamente.');
    }

    public function destroy(Request $request)
    {
        $usuario = User::findOrFail((int) $request->session()->get('usuario_id'));
        $firma = $usuario->firma()->first();

        if (! $firma) {
            return redirect()->route('firma.edit')->with('info', 'No tienes una firma guardada.');
        }

        $disk = Storage::disk('evidencias');
        $archivoAnterior = $disk->exists($firma->ruta_archivo)
            ? $disk->get($firma->ruta_archivo)
            : null;

        if ($archivoAnterior !== null && ! $disk->delete($firma->ruta_archivo)) {
            throw new RuntimeException('No se pudo eliminar el archivo de firma.');
        }

        try {
            if (! $firma->delete()) {
                throw new RuntimeException('No se pudo eliminar el registro de firma.');
            }
        } catch (Throwable $exception) {
            if (
                is_string($archivoAnterior)
                && ! $disk->put($firma->ruta_archivo, $archivoAnterior)
            ) {
                Log::error('No se pudo restaurar el archivo de firma tras un error al borrar.', [
                    'path' => $firma->ruta_archivo,
                ]);
            }

            throw $exception;
        }

        return redirect()->route('firma.edit')->with('success', 'Tu firma se eliminó correctamente.');
    }

    private function validarImagen(string $contenido, array $tiposPermitidos, string $campo): string
    {
        if ($contenido === '' || strlen($contenido) > self::TAMANO_MAXIMO_FIRMA) {
            throw ValidationException::withMessages([
                $campo => 'La firma debe ser una imagen válida de hasta 1 MB.',
            ]);
        }

        $tipoMime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contenido);
        $informacionImagen = @getimagesizefromstring($contenido);

        if (
            ! is_string($tipoMime)
            || ! in_array($tipoMime, $tiposPermitidos, true)
            || ! is_array($informacionImagen)
            || ($informacionImagen['mime'] ?? null) !== $tipoMime
        ) {
            throw ValidationException::withMessages([
                $campo => 'El contenido no es una imagen PNG o JPG válida.',
            ]);
        }

        return $tipoMime;
    }

}
