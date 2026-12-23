@extends('layouts.app')

@section('title', 'Registrar incidencia TIC')

@section('content')
<div class="mb-4">
    <h1 class="h2 mb-1">Registrar incidencia TIC</h1>
    <p class="text-secondary mb-0">El número de ticket, la fecha, la hora y quién reporta los pone el sistema automáticamente.</p>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <p class="fw-semibold mb-2">Revisa los siguientes errores:</p>
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('tic.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="canal" class="form-label">Canal</label>
                    <select name="canal" id="canal" class="form-select @error('canal') is-invalid @enderror" required>
                        <option value="">Seleccione un canal</option>
                        @foreach ($canales as $canal)
                            <option value="{{ $canal }}" @selected(old('canal') === $canal)>{{ $canal }}</option>
                        @endforeach
                    </select>
                    @error('canal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-6">
                    <label for="ambiente_id" class="form-label">Ambiente</label>
                    <select name="ambiente_id" id="ambiente_id" class="form-select @error('ambiente_id') is-invalid @enderror" required>
                        <option value="">Seleccione un ambiente</option>
                        @foreach ($ambientes as $ambiente)
                            <option value="{{ $ambiente->id }}" @selected(old('ambiente_id') == $ambiente->id)>{{ $ambiente->nombre }}</option>
                        @endforeach
                    </select>
                    @error('ambiente_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-6">
                    <label for="tipo_id" class="form-label">Tipo</label>
                    <select name="tipo_id" id="tipo_id" class="form-select @error('tipo_id') is-invalid @enderror" required>
                        <option value="">Seleccione un tipo</option>
                        @foreach ($tipos as $tipo)
                            <option value="{{ $tipo->id }}" @selected(old('tipo_id') == $tipo->id)>{{ $tipo->nombre }}</option>
                        @endforeach
                    </select>
                    @error('tipo_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-6">
                    <label for="equipo" class="form-label">Equipo afectado <span class="text-secondary">(opcional)</span></label>
                    <select name="equipo" id="equipo" class="form-select @error('equipo') is-invalid @enderror">
                        <option value="">Seleccione un equipo</option>
                        @foreach ($equipos as $equipo)
                            <option value="{{ $equipo }}" @selected(old('equipo') === $equipo)>{{ $equipo }}</option>
                        @endforeach
                    </select>
                    @error('equipo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-6">
                    <label for="codigo_patrimonial" class="form-label">Código patrimonial / N.° de serie <span class="text-secondary">(opcional)</span></label>
                    <input type="text" name="codigo_patrimonial" id="codigo_patrimonial" value="{{ old('codigo_patrimonial') }}"
                           class="form-control @error('codigo_patrimonial') is-invalid @enderror" maxlength="60">
                    @error('codigo_patrimonial') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-6">
                    <label for="gravedad" class="form-label">Gravedad</label>
                    <select name="gravedad" id="gravedad" class="form-select @error('gravedad') is-invalid @enderror" required>
                        <option value="">Seleccione la gravedad</option>
                        @foreach ($gravedades as $gravedad)
                            <option value="{{ $gravedad }}" @selected(old('gravedad') === $gravedad)>{{ $gravedad }}</option>
                        @endforeach
                    </select>
                    @error('gravedad') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-6">
                    <label for="estado" class="form-label">Estado</label>
                    <input type="text" id="estado" class="form-control" value="Pendiente" readonly>
                </div>

                <div class="col-12">
                    <label for="titulo" class="form-label">Título corto</label>
                    <input type="text" name="titulo" id="titulo" value="{{ old('titulo') }}"
                           class="form-control @error('titulo') is-invalid @enderror" maxlength="150" required>
                    @error('titulo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-12">
                    <label for="descripcion" class="form-label">Descripción detallada</label>
                    <textarea name="descripcion" id="descripcion" rows="4"
                              class="form-control @error('descripcion') is-invalid @enderror">{{ old('descripcion') }}</textarea>
                    @error('descripcion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-12">
                    <label for="fotografias" class="form-label">Fotografías <span class="text-secondary">(opcional)</span></label>
                    <input type="file" name="fotografias[]" id="fotografias"
                           class="form-control @error('fotografias') is-invalid @enderror"
                           accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple>
                    <div class="form-text">Adjunta hasta 5 fotografías JPG, PNG o WebP, de máximo 5 MB cada una.</div>
                    @error('fotografias') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-4">
                <button type="submit" class="btn btn-primary">Guardar incidencia TIC</button>
                <a href="{{ route('tic.index') }}" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
@endsection
