<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte TIC {{ $ticket->codigo }}</title>
    <style>
        @page {
            margin: 24px 30px;
        }

        body {
            color: #17243b;
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
        }

        h1, h2, h3, p {
            margin: 0;
        }

        .institution, .metadata, .cards, .detail-grid, .history, .signatures {
            width: 100%;
        }

        .institution {
            border-bottom: 1px solid #dce3ed;
            margin-bottom: 8px;
            padding-bottom: 9px;
        }

        .institution td {
            vertical-align: middle;
        }

        .crest-cell {
            width: 58px;
        }

        .crest {
            height: 52px;
            width: 52px;
        }

        .institution-copy {
            padding-left: 8px;
        }

        .ministry, .committee {
            color: #50627d;
            font-size: 7px;
        }

        .ministry {
            font-weight: bold;
            text-transform: uppercase;
        }

        .school {
            color: #172e58;
            font-size: 15px;
            font-weight: bold;
            margin: 3px 0;
            text-transform: uppercase;
        }

        .metadata {
            margin: 5px 0;
        }

        .metadata td {
            vertical-align: middle;
        }

        .record-number {
            background: #edf2f8;
            border-radius: 3px;
            color: #334a6a;
            font-size: 8px;
            font-weight: bold;
            padding: 5px 8px;
        }

        .state-label {
            color: #50627d;
            font-size: 8px;
            font-weight: bold;
            text-align: right;
            text-transform: uppercase;
        }

        .badge {
            background: #edf2f8;
            border-radius: 9px;
            color: #40536e;
            display: inline-block;
            font-size: 7px;
            font-weight: bold;
            padding: 4px 8px;
        }

        .state-pendiente {
            background: #fff1e8;
            color: #b94b18;
        }

        .state-proceso {
            background: #fff6db;
            color: #966300;
        }

        .state-cerrada {
            background: #e7f6ed;
            color: #257447;
        }

        .title {
            background: #f4f7fb;
            border: 1px solid #e3eaf3;
            border-radius: 4px;
            color: #183b72;
            font-size: 11px;
            letter-spacing: .3px;
            margin: 6px 0 10px;
            padding: 7px;
            text-align: center;
        }

        .cards {
            border-collapse: separate;
            border-spacing: 7px 0;
            margin: 0 -7px 7px;
            table-layout: fixed;
        }

        .card {
            border: 1px solid #dce4ef;
            border-radius: 5px;
            vertical-align: top;
        }

        .card-title {
            background: #f1f4f8;
            border-bottom: 1px solid #e1e7ef;
            color: #294e80;
            font-size: 8px;
            font-weight: bold;
            padding: 7px 8px;
            text-transform: uppercase;
        }

        .card-content {
            padding: 8px;
        }

        .detail-grid {
            border-collapse: collapse;
        }

        .detail-grid td {
            padding: 4px 3px;
            vertical-align: top;
            width: 50%;
        }

        .field-label {
            color: #65748b;
            display: block;
            font-size: 7px;
            font-weight: bold;
            margin-bottom: 3px;
            text-transform: uppercase;
        }

        .field-value {
            color: #1c2d49;
            font-size: 9px;
            font-weight: bold;
        }

        .muted {
            color: #65748b;
            font-size: 8px;
        }

        .description {
            line-height: 1.5;
            min-height: 26px;
            overflow-wrap: break-word;
            white-space: pre-wrap;
        }

        .section {
            margin-bottom: 7px;
            page-break-inside: avoid;
        }

        .history {
            border-collapse: collapse;
            margin-top: 4px;
        }

        .history th, .history td {
            border: 1px solid #dce4ef;
            padding: 5px;
            text-align: left;
            vertical-align: top;
        }

        .history th {
            background: #f1f4f8;
            color: #294e80;
            font-size: 7px;
            text-transform: uppercase;
        }

        .history td {
            font-size: 8px;
        }

        .photo-item {
            border: 1px solid #e1e7ef;
            border-radius: 4px;
            margin-bottom: 7px;
            padding: 6px;
            page-break-inside: avoid;
            text-align: center;
        }

        .photo {
            max-height: 235px;
            max-width: 100%;
        }

        .photo-caption {
            color: #65748b;
            font-size: 7px;
            margin-top: 4px;
            overflow-wrap: break-word;
        }

        .signatures {
            border-collapse: separate;
            border-spacing: 16px 0;
            margin: 20px -16px 10px;
            page-break-inside: avoid;
            table-layout: fixed;
        }

        .signature {
            text-align: center;
            vertical-align: bottom;
            width: 50%;
        }

        .signature-space {
            height: 60px;
            text-align: center;
        }

        .signature-image {
            display: block;
            height: 60px;
            margin: 0 auto;
            max-width: 100%;
            width: auto;
        }

        .signature-line {
            border-top: 1px solid #52627a;
            margin: 0 12px 5px;
        }

        .signature-name {
            color: #1c2d49;
            font-size: 8px;
            font-weight: bold;
        }

        .signature-role {
            color: #65748b;
            font-size: 7px;
            margin-top: 2px;
        }

        .footer {
            border-top: 1px solid #dce3ed;
            color: #65748b;
            font-size: 7px;
            margin-top: 8px;
            padding-top: 5px;
            text-align: center;
        }
    </style>
</head>
<body>
    @php
        $crestPath = public_path('images/escudo-ie-tungasuca.jpg');
        $crestData = is_file($crestPath) ? base64_encode(file_get_contents($crestPath)) : null;
        $estadoClass = match ($ticket->estado) {
            'Pendiente' => 'state-pendiente',
            'En proceso' => 'state-proceso',
            'Cerrada' => 'state-cerrada',
            default => '',
        };
        $tieneAtencion = $ticket->atendido_por || $ticket->cerrada_at || $ticket->solucion;
        $disk = \Illuminate\Support\Facades\Storage::disk('evidencias');
    @endphp

    <table class="institution">
        <tr>
            <td class="crest-cell">
                @if ($crestData)
                    <img class="crest" src="data:image/jpeg;base64,{{ $crestData }}" alt="Escudo de la I.E. Tungasuca">
                @endif
            </td>
            <td class="institution-copy">
                <p class="ministry">República del Perú · Ministerio de Educación</p>
                <p class="ministry">UGEL 04 · Comas / Carabayllo</p>
                <p class="school">I.E. Tungasuca</p>
                <p class="committee">Área de Soporte TIC · Registro de incidencias tecnológicas</p>
            </td>
        </tr>
    </table>

    <table class="metadata">
        <tr>
            <td><span class="record-number">TICKET N.° {{ $ticket->codigo }}</span></td>
            <td class="state-label">
                Estado: <span class="badge {{ $estadoClass }}">{{ $ticket->estado }}</span>
            </td>
        </tr>
    </table>

    <h1 class="title">FICHA DE REPORTE DE INCIDENCIA TIC</h1>

    <table class="cards">
        <tr>
            <td class="card">
                <div class="card-title">Datos de la incidencia</div>
                <div class="card-content">
                    <table class="detail-grid">
                        <tr>
                            <td>
                                <span class="field-label">Título</span>
                                <span class="field-value">{{ $ticket->titulo ?: '—' }}</span>
                            </td>
                            <td>
                                <span class="field-label">Ambiente</span>
                                <span class="field-value">{{ $ticket->ambiente?->nombre ?? '—' }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <span class="field-label">Equipo</span>
                                <span class="field-value">{{ $ticket->equipo ?: '—' }}</span>
                            </td>
                            <td>
                                <span class="field-label">Código patrimonial</span>
                                <span class="field-value">{{ $ticket->codigo_patrimonial ?: '—' }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <span class="field-label">Tipo</span>
                                <span class="field-value">{{ $ticket->tipo?->nombre ?? '—' }}</span>
                            </td>
                            <td>
                                <span class="field-label">Gravedad</span>
                                <span class="field-value">{{ $ticket->gravedad ?: '—' }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <span class="field-label">Fecha y hora de registro</span>
                                <span class="field-value">{{ $ticket->created_at?->format('d/m/Y H:i') ?? '—' }}</span>
                            </td>
                            <td>
                                <span class="field-label">Canal</span>
                                <span class="field-value">{{ $ticket->canal ?: '—' }}</span>
                            </td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <table class="cards">
        <tr>
            <td class="card">
                <div class="card-title">Quién reportó</div>
                <div class="card-content">
                    <table class="detail-grid">
                        <tr>
                            <td>
                                <span class="field-label">Nombre</span>
                                <span class="field-value">{{ $ticket->reportante?->name ?? '—' }}</span>
                            </td>
                            <td>
                                <span class="field-label">Rol</span>
                                <span class="field-value">{{ $ticket->reportante?->rol?->nombre_rol ?? '—' }}</span>
                            </td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <section class="card section">
        <div class="card-title">Descripción del problema</div>
        <div class="card-content description">{{ $ticket->descripcion ?: 'Sin descripción adicional.' }}</div>
    </section>

    @if ($tieneAtencion)
        <section class="card section">
            <div class="card-title">Atención y solución</div>
            <div class="card-content">
                <table class="detail-grid">
                    <tr>
                        <td>
                            <span class="field-label">Atendido por</span>
                            <span class="field-value">{{ $ticket->atendidoPor?->name ?? '—' }}</span>
                        </td>
                        <td>
                            <span class="field-label">Fecha y hora de cierre</span>
                            <span class="field-value">{{ $ticket->cerrada_at?->format('d/m/Y H:i') ?? '—' }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <span class="field-label">Tiempo total de atención</span>
                            <span class="field-value">{{ $duracionAtencion }}</span>
                        </td>
                        <td>
                            <span class="field-label">Solución aplicada</span>
                            <span class="field-value">{{ $ticket->solucion ?: '—' }}</span>
                        </td>
                    </tr>
                </table>
            </div>
        </section>
    @endif

    <section class="card section">
        <div class="card-title">Historial de atención</div>
        <div class="card-content">
            <table class="history">
                <thead>
                    <tr>
                        <th>Fecha y hora</th>
                        <th>Estado</th>
                        <th>Registrado por</th>
                        <th>Detalle</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ticket->historial as $evento)
                        <tr>
                            <td>{{ $evento->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>{{ $evento->estado ?: '—' }}</td>
                            <td>{{ $evento->usuario?->name ?? '—' }}</td>
                            <td>{{ $evento->detalle ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">No hay historial de atención.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card section">
        <div class="card-title">Evidencia fotográfica</div>
        <div class="card-content">
            @forelse ($ticket->fotografias as $fotografia)
                @php
                    $existeArchivo = $disk->exists($fotografia->ruta_archivo);
                    $contenido = $existeArchivo ? $disk->get($fotografia->ruta_archivo) : null;
                    $tipoMime = $contenido !== null
                        ? (new \finfo(FILEINFO_MIME_TYPE))->buffer($contenido)
                        : null;
                    $tipoPermitido = in_array($tipoMime, ['image/jpeg', 'image/png', 'image/webp'], true);
                @endphp
                <div class="photo-item">
                    @if ($tipoPermitido)
                        <img
                            class="photo"
                            src="data:{{ $tipoMime }};base64,{{ base64_encode($contenido) }}"
                            alt="Evidencia fotográfica del ticket {{ $ticket->codigo }}"
                        >
                        <p class="photo-caption">{{ $fotografia->nombre_original }}</p>
                    @elseif (!$existeArchivo)
                        <p class="muted">Archivo de evidencia no disponible: {{ $fotografia->nombre_original }}</p>
                    @else
                        <p class="muted">No se puede incluir este formato de evidencia: {{ $fotografia->nombre_original }}</p>
                    @endif
                </div>
            @empty
                <p class="muted">Sin fotografías adjuntas</p>
            @endforelse
        </div>
    </section>

    <table class="signatures">
        <tr>
            <td class="signature">
                <div class="signature-space">
                    @if ($firmaReportante)
                        <img class="signature-image" src="{{ $firmaReportante }}" alt="Firma del reportante">
                    @endif
                </div>
                <div class="signature-line"></div>
                <p class="signature-name">{{ $ticket->reportante?->name ?? '—' }}</p>
                <p class="signature-role">{{ $ticket->reportante?->rol?->nombre_rol ?? '—' }}</p>
            </td>
            <td class="signature">
                <div class="signature-space">
                    @if ($firmaAdministrador)
                        <img class="signature-image" src="{{ $firmaAdministrador }}" alt="Firma del responsable de Soporte TIC">
                    @endif
                </div>
                <div class="signature-line"></div>
                <p class="signature-name">{{ $ticket->atendidoPor?->name ?? 'Responsable de Soporte TIC' }}</p>
                <p class="signature-role">{{ $ticket->atendidoPor?->rol?->nombre_rol ?? 'Área de Soporte TIC' }}</p>
            </td>
        </tr>
    </table>

    <p class="footer">
        Documento generado por el Sistema de Incidencias · I.E. Tungasuca
        — {{ $fechaGeneracion->format('d/m/Y H:i') }}
    </p>
</body>
</html>
