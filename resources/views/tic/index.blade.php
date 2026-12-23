@extends('layouts.app')

@section('title', 'Incidencias TIC')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h2 mb-1">Incidencias TIC</h1>
        <p class="text-secondary mb-0">Registro y seguimiento de incidencias de equipos, redes y plataformas.</p>
    </div>
    @if (in_array(session('usuario_rol'), ['Administrador', 'Profesor'], true))
        <a href="{{ route('tic.create') }}" class="btn btn-primary">+ Registrar incidencia TIC</a>
    @endif
</div>

<form action="{{ route('tic.index') }}" method="GET" class="row g-2 align-items-end mb-3">
    <div class="col-sm-6 col-lg">
        <label for="buscar" class="form-label">Buscar</label>
        <input type="search" name="buscar" id="buscar" value="{{ $filters['buscar'] ?? '' }}"
               class="form-control" placeholder="N.° de ticket o título">
    </div>
    <div class="col-sm-6 col-lg">
        <label for="tipo_id" class="form-label">Tipo</label>
        <select name="tipo_id" id="tipo_id" class="form-select">
            <option value="">Todos</option>
            @foreach ($tipos as $tipo)
                <option value="{{ $tipo->id }}" @selected(($filters['tipo_id'] ?? '') == $tipo->id)>{{ $tipo->nombre }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-sm-6 col-lg">
        <label for="gravedad" class="form-label">Gravedad</label>
        <select name="gravedad" id="gravedad" class="form-select">
            <option value="">Todas</option>
            @foreach (\App\Models\TicIncidencia::GRAVEDADES as $gravedad)
                <option value="{{ $gravedad }}" @selected(($filters['gravedad'] ?? '') === $gravedad)>{{ $gravedad }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-sm-6 col-lg">
        <label for="estado" class="form-label">Estado</label>
        <select name="estado" id="estado" class="form-select">
            <option value="">Todos</option>
            @foreach (\App\Models\TicIncidencia::ESTADOS as $estado)
                <option value="{{ $estado }}" @selected(($filters['estado'] ?? '') === $estado)>{{ $estado }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-primary">Buscar</button>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">N.° ticket</th>
                    <th scope="col">Fecha</th>
                    <th scope="col">Hora</th>
                    <th scope="col">Ambiente</th>
                    <th scope="col">Incidencia</th>
                    <th scope="col">Tipo</th>
                    <th scope="col">Gravedad</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Ver</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tickets as $ticket)
                    @php
                        $gravedadColor = match ($ticket->gravedad) {
                            'Leve' => '#198754',
                            'Intermedia' => '#d99a00',
                            'Grave' => '#dc3545',
                            default => '#6c757d',
                        };
                        $estadoClass = match ($ticket->estado) {
                            'Pendiente' => 'status-badge--pending',
                            'En proceso' => 'status-badge--warning',
                            'Cerrada' => 'status-badge--success',
                            default => 'status-badge--info',
                        };
                    @endphp
                    <tr>
                        <td>{{ $ticket->codigo ?? '—' }}</td>
                        <td>{{ $ticket->created_at?->format('d/m/Y') ?? '—' }}</td>
                        <td>{{ $ticket->created_at?->format('H:i') ?? '—' }}</td>
                        <td>{{ $ticket->ambiente?->nombre ?? '—' }}</td>
                        <td>{{ $ticket->titulo }}</td>
                        <td>{{ $ticket->tipo?->nombre ?? '—' }}</td>
                        <td>
                            <span class="d-inline-flex align-items-center gap-2">
                                <span class="rounded-circle" style="width: .6rem; height: .6rem; background-color: {{ $gravedadColor }};" aria-hidden="true"></span>
                                {{ $ticket->gravedad }}
                            </span>
                        </td>
                        <td><span class="status-badge {{ $estadoClass }}">{{ $ticket->estado }}</span></td>
                        <td><a href="{{ route('tic.show', $ticket) }}" class="btn btn-sm btn-outline-secondary">Ver</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-secondary py-4">No hay incidencias TIC registradas</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($tickets->hasPages())
        <div class="p-3 border-top">
            {{ $tickets->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection
