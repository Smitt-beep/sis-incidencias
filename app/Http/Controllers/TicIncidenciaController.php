<?php

namespace App\Http\Controllers;

use App\Models\TicAmbiente;
use App\Models\TicIncidencia;
use App\Models\TicTipo;
use App\Services\UsuarioFirmaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TicIncidenciaController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'tipo_id' => ['nullable', 'integer', 'exists:tic_tipos,id'],
            'gravedad' => ['nullable', Rule::in(TicIncidencia::GRAVEDADES)],
            'estado' => ['nullable', Rule::in(TicIncidencia::ESTADOS)],
        ]);

        $query = TicIncidencia::with(['ambiente', 'tipo', 'reportante'])
            ->orderByDesc('created_at');

        if ($request->session()->get('usuario_rol') === 'Profesor') {
            $query->where('reportado_por', $request->session()->get('usuario_id'));
        }

        if (!empty($filters['buscar'])) {
            $buscar = $filters['buscar'];
            $query->where(function (Builder $tickets) use ($buscar) {
                $tickets->where('codigo', 'like', '%'.$buscar.'%')
                    ->orWhere('titulo', 'like', '%'.$buscar.'%')
                    ->orWhere('descripcion', 'like', '%'.$buscar.'%');
            });
        }

        $query->when($filters['tipo_id'] ?? null, fn (Builder $tickets, $tipoId) =>
            $tickets->where('tipo_id', $tipoId)
        );
        $query->when($filters['gravedad'] ?? null, fn (Builder $tickets, $gravedad) =>
            $tickets->where('gravedad', $gravedad)
        );
        $query->when($filters['estado'] ?? null, fn (Builder $tickets, $estado) =>
            $tickets->where('estado', $estado)
        );

        $tickets = $query->paginate(15)->withQueryString();

        return view('tic.index', [
            'tickets' => $tickets,
            'filters' => $filters,
            'tipos' => TicTipo::query()->where('activo', true)->orderBy('nombre')->get(),
        ]);
    }

    public function create()
    {
        return view('tic.create', [
            'ambientes' => TicAmbiente::query()->where('activo', true)->orderBy('nombre')->get(),
            'tipos' => TicTipo::query()->where('activo', true)->orderBy('nombre')->get(),
            'gravedades' => TicIncidencia::GRAVEDADES,
            'canales' => TicIncidencia::CANALES,
            'equipos' => TicIncidencia::EQUIPOS,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'canal' => ['required', Rule::in(TicIncidencia::CANALES)],
            'ambiente_id' => [
                'required',
                'integer',
                Rule::exists('tic_ambientes', 'id')->where('activo', true),
            ],
            'tipo_id' => [
                'required',
                'integer',
                Rule::exists('tic_tipos', 'id')->where('activo', true),
            ],
            'equipo' => ['nullable', Rule::in(TicIncidencia::EQUIPOS)],
            'codigo_patrimonial' => ['nullable', 'string', 'max:60'],
            'gravedad' => ['required', Rule::in(TicIncidencia::GRAVEDADES)],
            'titulo' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string'],
            'fotografias' => ['nullable', 'array', 'max:5'],
            'fotografias.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'fotografias.array' => 'Seleccione fotografías válidas.',
            'fotografias.max' => 'Puede adjuntar como máximo 5 fotografías.',
            'fotografias.*.image' => 'Cada archivo debe ser una imagen válida.',
            'fotografias.*.mimes' => 'Las fotografías deben estar en formato JPG, PNG o WebP.',
            'fotografias.*.max' => 'Cada fotografía no debe superar los 5 MB.',
        ]);

        $fotografias = array_values(array_filter($data['fotografias'] ?? []));
        unset($data['fotografias']);
        $data['reportado_por'] = $request->session()->get('usuario_id');
        $data['estado'] = 'Pendiente';

        $ticket = $this->withPhotographCompensation(function (array &$storedPaths) use ($data, $fotografias) {
            return DB::transaction(function () use ($data, $fotografias, &$storedPaths) {
                $ticket = TicIncidencia::create($data);
                $ticket->historial()->create([
                    'estado' => 'Pendiente',
                    'usuario_id' => $data['reportado_por'],
                    'detalle' => 'Ticket registrado.',
                ]);
                $this->storePhotographs($ticket, $fotografias, $storedPaths);

                return $ticket;
            });
        });

        return redirect()->route('tic.show', $ticket)
            ->with('success', 'Incidencia TIC registrada correctamente.');
    }

    /**
     * @param array<int, UploadedFile> $fotografias
     * @param array<int, string> $storedPaths
     */
    private function storePhotographs(TicIncidencia $ticket, array $fotografias, array &$storedPaths): void
    {
        $disk = Storage::disk('evidencias');

        foreach ($fotografias as $fotografia) {
            $tipoMime = $fotografia->getMimeType();
            $extension = match ($tipoMime) {
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => throw new RuntimeException('El tipo de fotografía no es compatible.'),
            };
            $tamano = $fotografia->getSize();

            if (!is_int($tamano)) {
                throw new RuntimeException('No se pudo determinar el tamaño de una fotografía.');
            }

            $nombreArchivo = Str::uuid().'.'.$extension;
            $ruta = 'tic-incidencias/'.$nombreArchivo;
            $storedPaths[] = $ruta;
            $rutaGuardada = $fotografia->storeAs('tic-incidencias', $nombreArchivo, 'evidencias');

            if ($rutaGuardada !== $ruta || !$disk->exists($ruta)) {
                throw new RuntimeException('No se pudo guardar una fotografía en el disco de evidencias.');
            }

            $ticket->fotografias()->create([
                'ruta_archivo' => $ruta,
                'nombre_original' => $this->normalizeOriginalPhotographName(
                    $fotografia->getClientOriginalName()
                ),
                'tipo_mime' => $tipoMime,
                'tamano' => $tamano,
            ]);
        }
    }

    private function normalizeOriginalPhotographName(string $nombreOriginal): string
    {
        $nombreOriginal = basename(str_replace('\\', '/', $nombreOriginal));

        if ($nombreOriginal === '') {
            $nombreOriginal = 'fotografia';
        }

        $extension = pathinfo($nombreOriginal, PATHINFO_EXTENSION);
        $sufijoExtension = $extension !== ''
            && in_array(strtolower($extension), ['jpg', 'jpeg', 'png', 'webp'], true)
                ? '.'.$extension
                : '';
        $nombreBase = $sufijoExtension === ''
            ? $nombreOriginal
            : substr($nombreOriginal, 0, -strlen($sufijoExtension));
        $longitudMaximaBase = 255 - Str::length($sufijoExtension);

        return Str::substr($nombreBase, 0, $longitudMaximaBase).$sufijoExtension;
    }

    private function withPhotographCompensation(Closure $operation): mixed
    {
        $storedPaths = [];

        try {
            return $operation($storedPaths);
        } catch (Throwable $exception) {
            $disk = Storage::disk('evidencias');

            foreach ($storedPaths as $path) {
                try {
                    if ($disk->exists($path) && !$disk->delete($path)) {
                        Log::error('No se pudo compensar el almacenamiento de una fotografía TIC.', [
                            'path' => $path,
                        ]);
                    }
                } catch (Throwable $cleanupException) {
                    Log::error('Error al compensar el almacenamiento de una fotografía TIC.', [
                        'path' => $path,
                        'exception' => $cleanupException,
                    ]);
                }
            }

            throw $exception;
        }
    }

    public function show(Request $request, TicIncidencia $ticket)
    {
        if (
            $request->session()->get('usuario_rol') === 'Profesor'
            && (int) $ticket->reportado_por !== (int) $request->session()->get('usuario_id')
        ) {
            abort(403, 'Solo puedes consultar las incidencias TIC que registraste.');
        }

        $ticket->load([
            'ambiente',
            'tipo',
            'reportante.rol',
            'atendidoPor',
            'fotografias',
            'historial.usuario',
        ]);

        return view('tic.show', compact('ticket'));
    }

    public function pdf(Request $request, TicIncidencia $ticket)
    {
        if (
            $request->session()->get('usuario_rol') === 'Profesor'
            && (int) $ticket->reportado_por !== (int) $request->session()->get('usuario_id')
        ) {
            abort(403, 'Solo puedes descargar el reporte de las incidencias TIC que registraste.');
        }

        $ticket->load([
            'ambiente',
            'tipo',
            'reportante.rol',
            'reportante.firma',
            'atendidoPor.rol',
            'atendidoPor.firma',
            'fotografias',
            'historial.usuario',
        ]);

        $finAtencion = $ticket->cerrada_at ?? now();
        $duracionAtencion = $ticket->created_at
            ? $ticket->created_at->diff($finAtencion)->format('%a días %h h %i min')
            : '—';
        if (! $ticket->cerrada_at && ($ticket->atendido_por || $ticket->solucion)) {
            $duracionAtencion .= ' (en curso)';
        }

        return Pdf::loadView('tic.pdf', [
            'ticket' => $ticket,
            'duracionAtencion' => $duracionAtencion,
            'fechaGeneracion' => now(),
            'firmaReportante' => app(UsuarioFirmaService::class)->dataUri($ticket->reportante?->firma),
            'firmaAdministrador' => app(UsuarioFirmaService::class)->dataUri($ticket->atendidoPor?->firma),
        ])
            ->setPaper('a4', 'portrait')
            ->download('ticket-'.$ticket->codigo.'.pdf');
    }

    public function showPhotograph(
        Request $request,
        TicIncidencia $ticket,
        int $fotografia
    ): Response {
        if (
            $request->session()->get('usuario_rol') === 'Profesor'
            && (int) $ticket->reportado_por !== (int) $request->session()->get('usuario_id')
        ) {
            abort(403, 'Solo puedes consultar las incidencias TIC que registraste.');
        }

        $evidencia = $ticket->fotografias()->whereKey($fotografia)->firstOrFail();
        $disk = Storage::disk('evidencias');
        abort_unless($disk->exists($evidencia->ruta_archivo), 404);

        $contenido = $disk->get($evidencia->ruta_archivo);
        $tipoMime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contenido);
        $tiposPermitidos = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        abort_unless(is_string($tipoMime) && isset($tiposPermitidos[$tipoMime]), 404);

        return response($contenido, 200, [
            'Content-Type' => $tipoMime,
            'Content-Disposition' => 'inline; filename="evidencia.'.$tiposPermitidos[$tipoMime].'"',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function updateEstado(Request $request, TicIncidencia $ticket)
    {
        $estadoNuevo = DB::transaction(function () use ($request, $ticket) {
            $ticketBloqueado = TicIncidencia::query()
                ->whereKey($ticket->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $usuarioId = (int) $request->session()->get('usuario_id');

            if ($ticketBloqueado->estado === 'Pendiente') {
                $estadoNuevo = 'En proceso';
                $detalle = 'Ticket pasó a En proceso.';
                $atributos = [
                    'estado' => $estadoNuevo,
                    'atendido_por' => $usuarioId,
                ];
            } elseif ($ticketBloqueado->estado === 'En proceso') {
                $datos = $request->validate([
                    'solucion' => ['required', 'string', 'max:2000'],
                ]);
                $estadoNuevo = 'Cerrada';
                $detalle = 'Ticket cerrado. Solución aplicada registrada.';
                $atributos = [
                    'estado' => $estadoNuevo,
                    'solucion' => $datos['solucion'],
                    'atendido_por' => $usuarioId,
                    'cerrada_at' => now(),
                ];
            } else {
                throw ValidationException::withMessages([
                    'estado' => 'El ticket está cerrado o tiene un estado no válido; no se puede avanzar.',
                ]);
            }

            if (!$ticketBloqueado->update($atributos)) {
                throw new RuntimeException('No se pudo actualizar el estado de la incidencia TIC.');
            }

            $ticketBloqueado->historial()->create([
                'estado' => $estadoNuevo,
                'usuario_id' => $usuarioId,
                'detalle' => $detalle,
            ]);

            return $estadoNuevo;
        });

        $mensaje = $estadoNuevo === 'En proceso'
            ? 'La incidencia TIC pasó a En proceso.'
            : 'La incidencia TIC se cerró correctamente.';

        return redirect()->route('tic.show', $ticket)->with('success', $mensaje);
    }
}
