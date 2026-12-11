<?php

namespace App\Livewire\Dashboard\Reports;

use Analytics;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Livewire\Component;
use Spatie\Analytics\Period;
use Throwable;

class DashboardStats extends Component
{
    public int $period = 30;

    public array $kpis = [];

    public array $timeline = ['labels' => [], 'sessions' => [], 'users' => []];

    public array $monthly = ['labels' => [], 'sessions' => []];

    public array $devices = ['labels' => [], 'values' => []];

    public array $browsers = ['labels' => [], 'values' => []];

    public array $sources = [];

    public array $countries = [];

    public array $topPages = [];

    public int $realtime = 0;

    public int $totalPageViews = 0;

    public ?string $error = null;

    private const PERIODS = [7, 30, 90];

    public function mount(): void
    {
        $this->load();
    }

    public function setPeriod(int $days): void
    {
        if (! in_array($days, self::PERIODS, true)) {
            return;
        }

        $this->period = $days;
        $this->load();
    }

    public function load(): void
    {
        $this->error = null;

        $days = $this->period;

        $current = Period::days($days);
        $previous = Period::create(
            Carbon::today()->subDays($days * 2 + 1),
            Carbon::today()->subDays($days + 1)
        );

        $currentTotals = $this->totals($current);
        $previousTotals = $this->totals($previous);

        $this->totalPageViews = $currentTotals['page_views'];
        $this->kpis = $this->buildKpis($currentTotals, $previousTotals);

        $this->loadTimeline($current, $days);
        $this->loadMonthly();
        $this->loadDevices($current);
        $this->loadBrowsers($current);
        $this->loadSources($current);
        $this->loadCountries($current);
        $this->loadTopPages($current);
        $this->loadRealtime();
    }

    /**
     * Totais do período (uma linha, sem dimensões).
     */
    private function totals(Period $period): array
    {
        $row = $this->attempt(fn () => Analytics::get(
            $period,
            ['sessions', 'totalUsers', 'newUsers', 'screenPageViews', 'bounceRate', 'averageSessionDuration'],
        ), collect())->first() ?? [];

        return [
            'sessions' => (int) ($row['sessions'] ?? 0),
            'users' => (int) ($row['totalUsers'] ?? 0),
            'new_users' => (int) ($row['newUsers'] ?? 0),
            'page_views' => (int) ($row['screenPageViews'] ?? 0),
            'bounce_rate' => round((float) ($row['bounceRate'] ?? 0), 1),
            'duration' => (int) round((float) ($row['averageSessionDuration'] ?? 0)),
        ];
    }

    private function buildKpis(array $current, array $previous): array
    {
        return [
            $this->kpi('Sessões', $current['sessions'], $previous['sessions'], 'fas fa-chart-line', 'info'),
            $this->kpi('Usuários', $current['users'], $previous['users'], 'fas fa-users', 'success'),
            $this->kpi('Novos usuários', $current['new_users'], $previous['new_users'], 'fas fa-user-plus', 'primary'),
            $this->kpi('Visualizações', $current['page_views'], $previous['page_views'], 'fas fa-eye', 'warning'),
            $this->kpi('Taxa de rejeição', $current['bounce_rate'], $previous['bounce_rate'], 'fas fa-sign-out-alt', 'danger', 'percent', true),
            $this->kpi('Tempo médio', $current['duration'], $previous['duration'], 'fas fa-clock', 'secondary', 'duration'),
        ];
    }

    private function kpi(
        string $label,
        float $value,
        float $previous,
        string $icon,
        string $color,
        string $format = 'number',
        bool $invert = false
    ): array {
        $delta = $this->delta($value, $previous);

        return [
            'label' => $label,
            'value' => $value,
            'formatted' => $this->formatValue($value, $format),
            'delta' => $delta,
            'good' => $delta === null ? null : ($invert ? $delta < 0 : $delta >= 0),
            'icon' => $icon,
            'color' => $color,
        ];
    }

    private function delta(float $current, float $previous): ?float
    {
        if ($previous <= 0) {
            return null;
        }

        return (($current - $previous) / $previous) * 100;
    }

    private function formatValue(float $value, string $format): string
    {
        if ($format === 'percent') {
            return number_format($value, 1, ',', '.') . '%';
        }

        if ($format === 'duration') {
            $seconds = (int) round($value);
            $minutes = intdiv($seconds, 60);
            $rest = $seconds % 60;

            return $minutes > 0 ? "{$minutes}m {$rest}s" : "{$rest}s";
        }

        return number_format($value, 0, ',', '.');
    }

    private function loadTimeline(Period $period, int $days): void
    {
        $rows = $this->attempt(fn () => Analytics::get(
            $period,
            ['sessions', 'totalUsers'],
            ['date'],
            maxResults: $days + 1,
        ), collect())->keyBy(fn ($row) => $row['date']->format('Y-m-d'));

        $labels = [];
        $sessions = [];
        $users = [];

        foreach (CarbonPeriod::create($period->startDate, $period->endDate) as $date) {
            $key = $date->format('Y-m-d');

            $labels[] = $date->format('d/m');
            $sessions[] = (int) ($rows[$key]['sessions'] ?? 0);
            $users[] = (int) ($rows[$key]['totalUsers'] ?? 0);
        }

        $this->timeline = compact('labels', 'sessions', 'users');
    }

    private function loadMonthly(): void
    {
        $rows = $this->attempt(fn () => Analytics::get(
            Period::months(6),
            ['sessions'],
            ['yearMonth'],
            maxResults: 12,
        ), collect())->sortBy('yearMonth');

        $months = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];

        $labels = [];
        $sessions = [];

        foreach ($rows as $row) {
            if (empty($row['yearMonth'])) {
                continue;
            }

            $date = Carbon::createFromFormat('Ym', $row['yearMonth']);

            $labels[] = $months[$date->month - 1] . '/' . $date->format('y');
            $sessions[] = (int) $row['sessions'];
        }

        $this->monthly = compact('labels', 'sessions');
    }

    private function loadDevices(Period $period): void
    {
        $rows = $this->attempt(fn () => Analytics::get(
            $period,
            ['sessions'],
            ['deviceCategory'],
        ), collect())
            ->sortByDesc(fn ($row) => (int) $row['sessions'])
            ->values();

        $names = [
            'desktop' => 'Computador',
            'mobile' => 'Celular',
            'tablet' => 'Tablet',
        ];

        $this->devices = [
            'labels' => $rows->map(fn ($row) => $names[$row['deviceCategory']] ?? ucfirst($row['deviceCategory']))->values()->all(),
            'values' => $rows->map(fn ($row) => (int) $row['sessions'])->values()->all(),
        ];
    }

    private function loadBrowsers(Period $period): void
    {
        $rows = $this->attempt(fn () => Analytics::get(
            $period,
            ['screenPageViews'],
            ['browser'],
            maxResults: 10,
        ), collect())
            ->sortByDesc(fn ($row) => (int) $row['screenPageViews'])
            ->take(6)
            ->values();

        $this->browsers = [
            'labels' => $rows->pluck('browser')->values()->all(),
            'values' => $rows->map(fn ($row) => (int) $row['screenPageViews'])->values()->all(),
        ];
    }

    private function loadSources(Period $period): void
    {
        $rows = $this->attempt(fn () => Analytics::get(
            $period,
            ['sessions'],
            ['sessionDefaultChannelGroup'],
            maxResults: 10,
        ), collect())
            ->sortByDesc(fn ($row) => (int) $row['sessions'])
            ->take(8)
            ->values();

        $names = [
            'Organic Search' => 'Busca orgânica',
            'Direct' => 'Acesso direto',
            'Referral' => 'Encaminhamento',
            'Organic Social' => 'Redes sociais',
            'Paid Search' => 'Busca paga',
            'Organic Video' => 'Vídeo orgânico',
            'Email' => 'E-mail',
            'Display' => 'Display',
            'Paid Social' => 'Social pago',
            'Affiliates' => 'Afiliados',
            'Unassigned' => 'Não atribuído',
        ];

        $total = $rows->sum(fn ($row) => (int) $row['sessions']);

        $this->sources = $rows->map(fn ($row) => [
            'label' => $names[$row['sessionDefaultChannelGroup']] ?? ($row['sessionDefaultChannelGroup'] ?: 'Não atribuído'),
            'value' => (int) $row['sessions'],
            'percent' => $total > 0 ? round(((int) $row['sessions'] / $total) * 100, 1) : 0,
        ])->all();
    }

    private function loadCountries(Period $period): void
    {
        $rows = $this->attempt(fn () => Analytics::get(
            $period,
            ['activeUsers'],
            ['country', 'countryId'],
            maxResults: 10,
        ), collect())
            ->sortByDesc(fn ($row) => (int) $row['activeUsers'])
            ->take(8)
            ->values();

        $names = [
            'BR' => 'Brasil',
            'PT' => 'Portugal',
            'US' => 'Estados Unidos',
            'AR' => 'Argentina',
            'PY' => 'Paraguai',
            'UY' => 'Uruguai',
            'BO' => 'Bolívia',
            'CL' => 'Chile',
            'CO' => 'Colômbia',
            'PE' => 'Peru',
            'VE' => 'Venezuela',
            'EC' => 'Equador',
            'MX' => 'México',
            'CA' => 'Canadá',
            'GB' => 'Reino Unido',
            'IE' => 'Irlanda',
            'DE' => 'Alemanha',
            'FR' => 'França',
            'ES' => 'Espanha',
            'IT' => 'Itália',
            'NL' => 'Holanda',
            'CH' => 'Suíça',
            'SE' => 'Suécia',
            'NO' => 'Noruega',
            'PL' => 'Polônia',
            'RO' => 'Romênia',
            'RU' => 'Rússia',
            'UA' => 'Ucrânia',
            'CN' => 'China',
            'IN' => 'Índia',
            'JP' => 'Japão',
            'KR' => 'Coreia do Sul',
            'AU' => 'Austrália',
            'AO' => 'Angola',
            'MZ' => 'Moçambique',
            'CV' => 'Cabo Verde',
            'ZA' => 'África do Sul',
            'NG' => 'Nigéria',
            'EG' => 'Egito',
            'IL' => 'Israel',
            'TR' => 'Turquia',
            'AE' => 'Emirados Árabes',
            'SA' => 'Arábia Saudita',
            'ID' => 'Indonésia',
            'VN' => 'Vietnã',
            'TH' => 'Tailândia',
            'PH' => 'Filipinas',
            'PK' => 'Paquistão',
            'BD' => 'Bangladesh',
            'SG' => 'Singapura',
        ];

        $total = $rows->sum(fn ($row) => (int) $row['activeUsers']);

        $this->countries = $rows->map(function ($row) use ($names, $total) {
            $code = strtoupper((string) ($row['countryId'] ?? ''));

            return [
                'flag' => $this->flag($code),
                'label' => $names[$code] ?? ($row['country'] ?? 'Desconhecido'),
                'value' => (int) $row['activeUsers'],
                'percent' => $total > 0 ? round(((int) $row['activeUsers'] / $total) * 100, 1) : 0,
            ];
        })->all();
    }

    private function loadTopPages(Period $period): void
    {
        $rows = $this->attempt(fn () => Analytics::get(
            $period,
            ['screenPageViews'],
            ['pageTitle', 'fullPageUrl'],
            maxResults: 30,
        ), collect())
            ->sortByDesc(fn ($row) => (int) $row['screenPageViews'])
            ->take(10)
            ->values();

        $this->topPages = $rows->map(function ($row) {
            $url = (string) ($row['fullPageUrl'] ?? '');
            $path = parse_url($url, PHP_URL_PATH) ?: $url;
            $title = trim((string) ($row['pageTitle'] ?? ''));

            if ($title === '' || strtolower($title) === '(not set)') {
                $title = $path !== '' ? $path : 'Sem título';
            }

            $views = (int) $row['screenPageViews'];

            return [
                'title' => $title,
                'path' => $path,
                'url' => $url,
                'views' => $views,
                'percent' => $this->totalPageViews > 0
                    ? round(($views / $this->totalPageViews) * 100, 1)
                    : 0,
            ];
        })->all();
    }

    private function loadRealtime(): void
    {
        // Intervalo de 30 minutos (0 = minuto atual no relatório em tempo real).
        $end = Carbon::now()->startOfHour();

        $row = $this->attempt(fn () => Analytics::getRealtime(
            Period::create($end->copy()->subMinutes(29), $end),
            ['activeUsers'],
        ), collect())->first();

        $this->realtime = (int) ($row['activeUsers'] ?? 0);
    }

    private function flag(string $code): string
    {
        if (strlen($code) !== 2) {
            return '🌎';
        }

        return mb_chr(ord($code[0]) - 65 + 0x1F1E6) . mb_chr(ord($code[1]) - 65 + 0x1F1E6);
    }

    private function attempt(callable $callback, mixed $default = null): mixed
    {
        try {
            return $callback();
        } catch (Throwable $e) {
            $this->error = 'Não foi possível carregar parte das estatísticas do Google Analytics.';

            \Illuminate\Support\Facades\Log::warning('Dashboard analytics: ' . $e->getMessage());

            return $default;
        }
    }

    public function render()
    {
        return view('livewire.dashboard.reports.dashboard-stats');
    }
}
