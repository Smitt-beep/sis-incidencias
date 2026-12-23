@extends('layouts.app')

@section('title', 'Detalle de incidencia TIC')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h2 mb-1">Incidencia TIC {{ $ticket->codigo }}</h1>
        <p class="text-secondary mb-0">{{ $ticket->titulo }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('tic.pdf', $ticket) }}" class="btn btn-outline-primary">Descargar reporte PDF</a>
        <a href="{{ route('tic.index') }}" class="btn btn-outline-secondary">Volver</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <section class="card border-0 shadow-sm h-100" aria-labelledby="ticket-data-heading">
            <div class="card-body p-4">
                <h2 id="ticket-data-heading" class="h5 mb-3">Datos del ticket</h2>
                <dl class="row mb-0">
                    <dt class="col-sm-5">Código</dt>
                    <dd class="col-sm-7">{{ $ticket->codigo }}</dd>

                    <dt class="col-sm-5">Estado</dt>
                    <dd class="col-sm-7">
                        @php
                            $estadoClass = match ($ticket->estado) {
                                'Pendiente' => 'status-badge--pending',
                                'En proceso' => 'status-badge--warning',
                                'Cerrada' => 'status-badge--success',
                                default => 'status-badge--info',
                            };
                        @endphp
                        <span class="status-badge {{ $estadoClass }}">{{ $ticket->estado }}</span>
                    </dd>

                    <dt class="col-sm-5">Gravedad</dt>
                    <dd class="col-sm-7">{{ $ticket->gravedad }}</dd>

                    <dt class="col-sm-5">Tipo</dt>
                    <dd class="col-sm-7">{{ $ticket->tipo?->nombre ?? '—' }}</dd>

                    <dt class="col-sm-5">Ambiente</dt>
                    <dd class="col-sm-7">{{ $ticket->ambiente?->nombre ?? '—' }}</dd>

                    <dt class="col-sm-5">Equipo</dt>
                    <dd class="col-sm-7">{{ $ticket->equipo ?? '—' }}</dd>

                    <dt class="col-sm-5">Código patrimonial / N.° de serie</dt>
                    <dd class="col-sm-7">{{ $ticket->codigo_patrimonial ?? '—' }}</dd>

                    <dt class="col-sm-5">Canal</dt>
                    <dd class="col-sm-7">{{ $ticket->canal }}</dd>

                    <dt class="col-sm-5">Fecha de registro</dt>
                    <dd class="col-sm-7">{{ $ticket->created_at?->format('d/m/Y') ?? '—' }}</dd>

                    <dt class="col-sm-5">Hora de registro</dt>
                    <dd class="col-sm-7">{{ $ticket->created_at?->format('H:i') ?? '—' }}</dd>
                </dl>
            </div>
        </section>
    </div>

    <div class="col-12 col-lg-5">
        <section class="card border-0 shadow-sm h-100" aria-labelledby="reporter-heading">
            <div class="card-body p-4">
                <h2 id="reporter-heading" class="h5 mb-3">Quién reportó</h2>
                <dl class="row mb-0">
                    <dt class="col-sm-4">Nombre</dt>
                    <dd class="col-sm-8">{{ $ticket->reportante?->name ?? '—' }}</dd>

                    <dt class="col-sm-4">Rol</dt>
                    <dd class="col-sm-8">{{ $ticket->reportante?->rol?->nombre_rol ?? '—' }}</dd>
                </dl>
            </div>
        </section>
    </div>

    <div class="col-12">
        <section class="card border-0 shadow-sm" aria-labelledby="description-heading">
            <div class="card-body p-4">
                <h2 id="description-heading" class="h5 mb-3">Descripción</h2>
                <p class="mb-0 text-break">{{ $ticket->descripcion ?: 'Sin descripción adicional.' }}</p>
            </div>
        </section>
    </div>

    <div class="col-12">
        <section class="card border-0 shadow-sm" aria-labelledby="photos-heading">
            <div class="card-body p-4">
                <h2 id="photos-heading" class="h5 mb-3">Fotografías</h2>
                @if ($ticket->fotografias->isEmpty())
                    <p class="text-secondary mb-0">Sin fotografías</p>
                @else
                    <div class="row g-3">
                        @foreach ($ticket->fotografias as $fotografia)
                            <div class="col-6 col-md-4 col-lg-3">
                                <a href="{{ route('tic.fotografias.show', [$ticket, $fotografia]) }}"
                                   target="_blank" rel="noopener noreferrer" class="d-block"
                                   aria-label="Ampliar fotografía del ticket {{ $ticket->codigo }}">
                                    <img src="{{ route('tic.fotografias.show', [$ticket, $fotografia]) }}"
                                         alt="Fotografía del ticket {{ $ticket->codigo }}"
                                         class="img-fluid rounded border w-100"
                                         style="height: 180px; object-fit: cover;" loading="lazy">
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    </div>

    @if ($ticket->atendido_por || $ticket->solucion || $ticket->cerrada_at)
        @php
            $tiempoHastaCierre = $ticket->cerrada_at ?? now();
            $duracionAtencion = $ticket->created_at
                ? $ticket->created_at->diff($tiempoHastaCierre)->format('%a días %h h %i min')
                : '—';
        @endphp
        <div class="col-12">
            <section class="card border-0 shadow-sm" aria-labelledby="solution-heading">
                <div class="card-body p-4">
                    <h2 id="solution-heading" class="h5 mb-3">Atención y solución</h2>
                    <dl class="row mb-0">
                        <dt class="col-sm-3">Atendido por</dt>
                        <dd class="col-sm-9">{{ $ticket->atendidoPor?->name ?? '—' }}</dd>

                        <dt class="col-sm-3">Fecha de cierre</dt>
                        <dd class="col-sm-9">{{ $ticket->cerrada_at?->format('d/m/Y H:i') ?? '—' }}</dd>

                        <dt class="col-sm-3">Tiempo total</dt>
                        <dd class="col-sm-9">
                            {{ $duracionAtencion }}{{ $ticket->cerrada_at ? '' : ' (en curso)' }}
                        </dd>

                        <dt class="col-sm-3">Solución</dt>
                        <dd class="col-sm-9 text-break">{{ $ticket->solucion ?? '—' }}</dd>
                    </dl>
                </div>
            </section>
        </div>
    @endif

    <div class="col-12">
        <section class="card border-0 shadow-sm" aria-labelledby="history-heading">
            <div class="card-body p-4">
                <h2 id="history-heading" class="h5 mb-3">Historial de atención</h2>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">Fecha y hora</th>
                                <th scope="col">Estado</th>
                                <th scope="col">Registrado por</th>
                                <th scope="col">Detalle</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($ticket->historial as $evento)
                                <tr>
                                    <td>{{ $evento->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td>{{ $evento->estado }}</td>
                                    <td>{{ $evento->usuario?->name ?? '—' }}</td>
                                    <td>{{ $evento->detalle ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-secondary py-4">No hay historial de atención.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>

    @if (session('usuario_rol') === 'Administrador' && $ticket->estado !== 'Cerrada')
        <div class="col-12">
            <section class="card border-0 shadow-sm" aria-labelledby="follow-up-heading">
                <div class="card-body p-4">
                    <h2 id="follow-up-heading" class="h5 mb-3">Seguimiento</h2>
                    @if ($ticket->estado === 'Pendiente')
                        <form action="{{ route('tic.estado', $ticket) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-primary">Pasar a En proceso</button>
                        </form>
                    @elseif ($ticket->estado === 'En proceso')
                        <form action="{{ route('tic.estado', $ticket) }}" method="POST" class="row g-3">
                            @csrf
                            @method('PATCH')
                            <div class="col-12">
                                <label for="solucion" class="form-label">Solución aplicada</label>
                                <textarea name="solucion" id="solucion" rows="4" maxlength="2000"
                                          class="form-control @error('solucion') is-invalid @enderror"
                                          required>{{ old('solucion') }}</textarea>
                                @error('solucion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">Cerrar ticket</button>
                            </div>
                        </form>
                    @endif
                </div>
            </section>
        </div>
    @endif
</div>
@endsection
