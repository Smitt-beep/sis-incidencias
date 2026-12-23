@extends('layouts.app')

@section('title', 'Mi firma')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h2 mb-1">Mi firma</h1>
        <p class="text-secondary mb-0">Guarda una firma para incluirla en tus reportes.</p>
    </div>
</div>

@if (session('info'))
    <div class="alert alert-info" role="status">{{ session('info') }}</div>
@endif

<div class="row g-4">
    <div class="col-12">
        <section class="card border-0 shadow-sm" aria-labelledby="current-signature-heading">
            <div class="card-body p-4">
                <h2 id="current-signature-heading" class="h5 mb-3">Firma actual</h2>
                @if ($firmaDataUri)
                    <img src="{{ $firmaDataUri }}" alt="Mi firma guardada" class="img-fluid border rounded p-2"
                         style="max-height: 180px; max-width: 100%;">
                @elseif ($firmaNoDisponible)
                    <p class="text-warning mb-0">El archivo de firma guardado no está disponible. Puedes reemplazarlo.</p>
                @else
                    <p class="text-secondary mb-0">Todavía no tienes una firma guardada.</p>
                @endif
            </div>
        </section>
    </div>

    <div class="col-12">
        <form id="firma-form" action="{{ route('firma.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <section class="card border-0 shadow-sm mb-4" aria-labelledby="upload-signature-heading">
                <div class="card-body p-4">
                    <h2 id="upload-signature-heading" class="h5 mb-2">Opción 1: subir una imagen</h2>
                    <p class="text-secondary">Selecciona un archivo PNG o JPG de hasta 1 MB.</p>
                    <label for="imagen" class="form-label">Archivo de firma</label>
                    <input type="file" name="imagen" id="imagen"
                           accept="image/png,image/jpeg,.png,.jpg,.jpeg"
                           class="form-control @error('imagen') is-invalid @enderror">
                    @error('imagen')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <button id="guardar-imagen" type="submit" class="btn btn-primary mt-3">
                        Guardar imagen
                    </button>
                </div>
            </section>

            <section class="card border-0 shadow-sm" aria-labelledby="draw-signature-heading">
                <div class="card-body p-4">
                    <h2 id="draw-signature-heading" class="h5 mb-2">Opción 2: dibujar mi firma</h2>
                    <p class="text-secondary">Dibuja dentro del recuadro con el mouse o con la pantalla táctil.</p>
                    <canvas id="firma-canvas" width="900" height="240"
                            class="border rounded w-100 bg-white"
                            style="height: 200px; touch-action: none;"
                            aria-label="Recuadro para dibujar la firma"></canvas>
                    <input type="hidden" name="firma_canvas" id="firma-canvas-data"
                           class="@error('firma_canvas') is-invalid @enderror">
                    @error('firma_canvas')
                        <div class="text-danger small mt-2">{{ $message }}</div>
                    @enderror
                    <p id="firma-canvas-feedback" class="text-danger small mt-2 mb-0" aria-live="polite"></p>
                    <div class="d-flex gap-2 mt-3">
                        <button id="limpiar-firma" type="button" class="btn btn-outline-secondary">Limpiar</button>
                        <button id="guardar-dibujo" type="button" class="btn btn-primary">Guardar firma dibujada</button>
                    </div>
                </div>
            </section>
        </form>
    </div>

    @if ($firma)
        <div class="col-12">
            <form action="{{ route('firma.destroy') }}" method="POST"
                  onsubmit="return confirm('¿Deseas eliminar tu firma guardada?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger">Eliminar mi firma</button>
            </form>
        </div>
    @endif
</div>

<script>
    (() => {
        const canvas = document.getElementById('firma-canvas');
        const context = canvas.getContext('2d');
        const form = document.getElementById('firma-form');
        const imageInput = document.getElementById('imagen');
        const canvasData = document.getElementById('firma-canvas-data');
        const feedback = document.getElementById('firma-canvas-feedback');
        const ratio = window.devicePixelRatio || 1;
        const canvasWidth = canvas.getBoundingClientRect().width;
        const canvasHeight = canvas.getBoundingClientRect().height;

        canvas.width = Math.round(canvasWidth * ratio);
        canvas.height = Math.round(canvasHeight * ratio);
        context.setTransform(ratio, 0, 0, ratio, 0, 0);
        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, canvasWidth, canvasHeight);
        context.strokeStyle = '#17243b';
        context.lineWidth = 2.5;
        context.lineCap = 'round';
        context.lineJoin = 'round';

        let isDrawing = false;
        let hasDrawing = false;

        const coordinates = (event) => {
            const bounds = canvas.getBoundingClientRect();
            return {
                x: event.clientX - bounds.left,
                y: event.clientY - bounds.top,
            };
        };

        canvas.addEventListener('pointerdown', (event) => {
            event.preventDefault();
            isDrawing = true;
            hasDrawing = true;
            canvas.setPointerCapture(event.pointerId);
            const point = coordinates(event);
            context.beginPath();
            context.moveTo(point.x, point.y);
            context.lineTo(point.x, point.y);
            context.stroke();
        });

        canvas.addEventListener('pointermove', (event) => {
            if (!isDrawing) {
                return;
            }

            event.preventDefault();
            const point = coordinates(event);
            context.lineTo(point.x, point.y);
            context.stroke();
        });

        const stopDrawing = () => {
            isDrawing = false;
        };
        canvas.addEventListener('pointerup', stopDrawing);
        canvas.addEventListener('pointercancel', stopDrawing);

        document.getElementById('limpiar-firma').addEventListener('click', () => {
            context.fillStyle = '#ffffff';
            context.fillRect(0, 0, canvasWidth, canvasHeight);
            context.strokeStyle = '#17243b';
            hasDrawing = false;
            feedback.textContent = '';
        });

        document.getElementById('guardar-imagen').addEventListener('click', () => {
            canvasData.value = '';
        });

        document.getElementById('guardar-dibujo').addEventListener('click', () => {
            if (!hasDrawing) {
                feedback.textContent = 'Dibuja tu firma antes de guardarla.';
                return;
            }

            imageInput.value = '';
            canvasData.value = canvas.toDataURL('image/png');
            form.submit();
        });
    })();
</script>
@endsection
