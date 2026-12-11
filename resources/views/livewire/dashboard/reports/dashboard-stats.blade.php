<div wire:loading.class="opacity-75">

    {{-- Filtros e status em tempo real --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
        <h5 class="mb-2 mb-sm-0 font-weight-bold">
            <i class="fas fa-chart-pie text-info"></i> Estatísticas do site
        </h5>

        <div class="d-flex flex-wrap align-items-center">
            <span class="badge badge-success mr-3 py-2 px-3" title="Usuários ativos nos últimos 30 minutos">
                <i class="fas fa-circle" style="font-size: .6rem"></i>
                {{ $realtime }} online agora
            </span>

            <div class="btn-group btn-group-sm" role="group" aria-label="Período">
                @foreach ([7 => '7 dias', 30 => '30 dias', 90 => '90 dias'] as $days => $label)
                    <button type="button"
                            wire:click="setPeriod({{ $days }})"
                            class="btn {{ $period === $days ? 'btn-info' : 'btn-outline-info' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    @if ($error)
        <div class="alert alert-warning py-2 px-3 small mb-3">
            <i class="fas fa-exclamation-triangle mr-1"></i> {{ $error }}
        </div>
    @endif

    {{-- Indicadores principais (com comparação ao período anterior) --}}
    <div class="row">
        @foreach ($kpis as $kpi)
            <div class="col-12 col-sm-6 col-md-4 col-xl-2 mb-3">
                <div class="info-box shadow-sm mb-0" style="min-height: 92px">
                    <span class="info-box-icon bg-{{ $kpi['color'] }} elevation-1">
                        <i class="{{ $kpi['icon'] }}"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text text-uppercase" style="font-size: .72rem">{{ $kpi['label'] }}</span>
                        <span class="info-box-number">{{ $kpi['formatted'] }}</span>

                        @if (! is_null($kpi['delta']))
                            <span class="small mb-0 text-{{ $kpi['good'] ? 'success' : 'danger' }}">
                                <i class="fas fa-arrow-{{ $kpi['delta'] >= 0 ? 'up' : 'down' }}"></i>
                                {{ number_format(abs($kpi['delta']), 1, ',', '.') }}%
                                <span class="text-muted">vs. anterior</span>
                            </span>
                        @else
                            <span class="small text-muted">sem base anterior</span>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row">
        {{-- Evolução diária --}}
        <div class="col-lg-8 mb-3">
            <div class="card shadow-sm h-100 mb-0">
                <div class="card-header border-0">
                    <h3 class="card-title font-weight-bold">Sessões e usuários</h3>
                    <div class="card-tools">
                        <span class="text-muted small">Últimos {{ $period }} dias</span>
                    </div>
                </div>
                <div class="card-body">
                    <canvas id="timelineChart" style="min-height: 260px; height: 260px; max-height: 260px;"></canvas>
                </div>
            </div>
        </div>

        {{-- Dispositivos --}}
        <div class="col-lg-4 mb-3">
            <div class="card shadow-sm h-100 mb-0">
                <div class="card-header border-0">
                    <h3 class="card-title font-weight-bold">Dispositivos</h3>
                    <div class="card-tools">
                        <span class="text-muted small">Sessões</span>
                    </div>
                </div>
                <div class="card-body d-flex align-items-center justify-content-center">
                    <canvas id="devicesChart" style="min-height: 260px; height: 260px; max-height: 260px;"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        {{-- Origem do tráfego --}}
        <div class="col-lg-4 mb-3">
            <div class="card shadow-sm h-100 mb-0">
                <div class="card-header border-0">
                    <h3 class="card-title font-weight-bold">Origem do tráfego</h3>
                </div>
                <div class="card-body">
                    @forelse ($sources as $source)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="font-weight-bold text-truncate mr-2">{{ $source['label'] }}</span>
                                <span class="text-muted text-nowrap">
                                    {{ number_format($source['value'], 0, ',', '.') }}
                                    <small>({{ number_format($source['percent'], 1, ',', '.') }}%)</small>
                                </span>
                            </div>
                            <div class="progress progress-xs mb-0">
                                <div class="progress-bar bg-info"
                                     style="width: {{ max($source['percent'], 2) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted text-center mb-0">Sem dados no período.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Navegadores --}}
        <div class="col-lg-4 mb-3">
            <div class="card shadow-sm h-100 mb-0">
                <div class="card-header border-0">
                    <h3 class="card-title font-weight-bold">Navegadores</h3>
                    <div class="card-tools">
                        <span class="text-muted small">Visualizações</span>
                    </div>
                </div>
                <div class="card-body">
                    <canvas id="browsersChart" style="min-height: 240px; height: 240px; max-height: 240px;"></canvas>
                </div>
            </div>
        </div>

        {{-- Países --}}
        <div class="col-lg-4 mb-3">
            <div class="card shadow-sm h-100 mb-0">
                <div class="card-header border-0">
                    <h3 class="card-title font-weight-bold">Países</h3>
                    <div class="card-tools">
                        <span class="text-muted small">Usuários</span>
                    </div>
                </div>
                <div class="card-body">
                    @forelse ($countries as $country)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="font-weight-bold text-truncate mr-2">
                                    {{ $country['flag'] }} {{ $country['label'] }}
                                </span>
                                <span class="text-muted text-nowrap">
                                    {{ number_format($country['value'], 0, ',', '.') }}
                                    <small>({{ number_format($country['percent'], 1, ',', '.') }}%)</small>
                                </span>
                            </div>
                            <div class="progress progress-xs mb-0">
                                <div class="progress-bar bg-success"
                                     style="width: {{ max($country['percent'], 2) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted text-center mb-0">Sem dados no período.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Páginas mais acessadas --}}
    <div class="row">
        <div class="col-12 mb-3">
            <div class="card shadow-sm mb-0">
                <div class="card-header border-0">
                    <h3 class="card-title font-weight-bold">Páginas mais acessadas</h3>
                    <div class="card-tools">
                        <span class="text-muted small">Últimos {{ $period }} dias</span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover m-0">
                            <thead>
                                <tr>
                                    <th class="pl-3">Página</th>
                                    <th class="text-right">Visualizações</th>
                                    <th style="width: 30%">Participação</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($topPages as $page)
                                    <tr>
                                        <td class="align-middle pl-3">
                                            <div class="font-weight-bold text-truncate" style="max-width: 420px"
                                                 title="{{ $page['title'] }}">
                                                {{ $page['title'] }}
                                            </div>
                                            @if ($page['path'])
                                                <a href="{{ $page['url'] }}" target="_blank" rel="noopener"
                                                   class="text-muted small text-truncate d-block"
                                                   style="max-width: 420px">
                                                    {{ $page['path'] }}
                                                </a>
                                            @endif
                                        </td>
                                        <td class="text-right align-middle font-weight-bold">
                                            {{ number_format($page['views'], 0, ',', '.') }}
                                        </td>
                                        <td class="align-middle pr-3">
                                            <div class="progress progress-xs mb-1">
                                                <div class="progress-bar bg-warning"
                                                     style="width: {{ max($page['percent'], 2) }}%"></div>
                                            </div>
                                            <small class="text-muted">
                                                {{ number_format($page['percent'], 1, ',', '.') }}%
                                            </small>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">
                                            Nenhuma visualização registrada no período.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Evolução mensal --}}
    <div class="row">
        <div class="col-12 mb-3">
            <div class="card shadow-sm mb-0">
                <div class="card-header border-0">
                    <h3 class="card-title font-weight-bold">Evolução dos últimos 6 meses</h3>
                    <div class="card-tools">
                        <span class="text-muted small">Sessões por mês</span>
                    </div>
                </div>
                <div class="card-body">
                    <canvas id="monthlyChart" style="min-height: 220px; height: 220px; max-height: 220px;"></canvas>
                </div>
            </div>
        </div>
    </div>

    @script
    <script>
        (() => {
            const charts = window.__moraDashboardCharts = window.__moraDashboardCharts || {};
            const fmt = (value) => new Intl.NumberFormat('pt-BR').format(value);
            const palette = ['#17a2b8', '#28a745', '#ffc107', '#dc3545', '#6f42c1', '#fd7e14', '#20c997', '#6c757d'];

            const draw = (id, config) => {
                const canvas = document.getElementById(id);

                if (!canvas || typeof Chart === 'undefined') {
                    return;
                }

                if (charts[id]) {
                    charts[id].destroy();
                }

                charts[id] = new Chart(canvas, config);
            };

            const legend = {
                position: 'bottom',
                labels: { usePointStyle: true, boxWidth: 8 },
            };

            const tooltipNumber = {
                callbacks: {
                    label: (context) => ` ${context.dataset.label || context.label}: ${fmt(context.raw)}`,
                },
            };

            // Sessões x usuários (por dia)
            draw('timelineChart', {
                type: 'line',
                data: {
                    labels: @json($timeline['labels']),
                    datasets: [
                        {
                            label: 'Sessões',
                            data: @json($timeline['sessions']),
                            borderColor: '#17a2b8',
                            backgroundColor: 'rgba(23, 162, 184, .15)',
                            borderWidth: 2,
                            tension: .35,
                            fill: true,
                            pointRadius: 2,
                            pointHoverRadius: 4,
                        },
                        {
                            label: 'Usuários',
                            data: @json($timeline['users']),
                            borderColor: '#28a745',
                            backgroundColor: 'rgba(40, 167, 69, .12)',
                            borderWidth: 2,
                            tension: .35,
                            fill: true,
                            pointRadius: 2,
                            pointHoverRadius: 4,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend, tooltip: tooltipNumber },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0, callback: (value) => fmt(value) },
                            grid: { color: 'rgba(0, 0, 0, .05)' },
                        },
                        x: { grid: { display: false } },
                    },
                },
            });

            // Dispositivos
            const deviceValues = @json($devices['values']).map(Number);
            const deviceTotal = deviceValues.reduce((total, value) => total + value, 0);

            draw('devicesChart', {
                type: 'doughnut',
                data: {
                    labels: @json($devices['labels']),
                    datasets: [{
                        data: deviceValues,
                        backgroundColor: palette,
                        borderWidth: 0,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: {
                        legend,
                        tooltip: {
                            callbacks: {
                                label: (context) => {
                                    const percent = deviceTotal ? ((context.raw / deviceTotal) * 100).toFixed(1) : 0;

                                    return ` ${context.label}: ${fmt(context.raw)} (${percent}%)`;
                                },
                            },
                        },
                    },
                },
            });

            // Navegadores
            const browserValues = @json($browsers['values']).map(Number);

            draw('browsersChart', {
                type: 'bar',
                data: {
                    labels: @json($browsers['labels']),
                    datasets: [{
                        label: 'Visualizações',
                        data: browserValues,
                        backgroundColor: 'rgba(23, 162, 184, .75)',
                        borderRadius: 4,
                    }],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: tooltipNumber,
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: { precision: 0, callback: (value) => fmt(value) },
                            grid: { color: 'rgba(0, 0, 0, .05)' },
                        },
                        y: { grid: { display: false } },
                    },
                },
            });

            // Sessões por mês
            draw('monthlyChart', {
                type: 'bar',
                data: {
                    labels: @json($monthly['labels']),
                    datasets: [{
                        label: 'Sessões',
                        data: @json($monthly['sessions']),
                        backgroundColor: 'rgba(40, 167, 69, .75)',
                        borderRadius: 4,
                        maxBarThickness: 48,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: tooltipNumber,
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0, callback: (value) => fmt(value) },
                            grid: { color: 'rgba(0, 0, 0, .05)' },
                        },
                        x: { grid: { display: false } },
                    },
                },
            });
        })();
    </script>
    @endscript
</div>
