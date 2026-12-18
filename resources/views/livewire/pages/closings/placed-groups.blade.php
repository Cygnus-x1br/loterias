<?php

use App\Models\Bet;
use App\Models\Closing;
use App\Models\HistoricalResult;
use App\Services\Betting\ClosingTransparencyReportService;
use App\Services\LotofacilStatisticsService;
use App\Services\NumberIndicationService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app', ['title' => 'Grupos-base apostados'])] class extends Component
{
    use WithPagination;

    public string $search = '';

    public string $method = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedMethod(): void
    {
        $this->resetPage();
    }

    /**
     * Retorna o nome amigável do status.
     */
    public function statusLabel(?string $status): string
    {
        return match ($status) {
            'placed' => 'Apostado',
            'checked' => 'Conferido',
            default => ucfirst((string) $status),
        };
    }

    /**
     * Descreve o critério de pontuação usado nas indicações.
     */
    public function criterionLabel(string $criterion): string
    {
        return match ($criterion) {
            'last_25_delay' => 'frequência nos últimos 25 concursos, atraso e ciclo',
            'all_history' => 'frequência em todo o histórico, atraso e ciclo',
            default => $criterion,
        };
    }

    /**
     * Monta o resumo de um grupo-base apostado frente ao resultado do concurso.
     *
     * @param  array<int, array<int, int>>  $betsNumbers
     * @return array{
     *     contest_number: int|null,
     *     result: array{contest_number: int, draw_date: string|null, drawn_numbers: array<int, int>}|null,
     *     base_numbers: array<int, int>,
     *     base_hits: int|null,
     *     drawn_not_in_base: array<int, int>,
     *     grid: array<int, string>,
     *     bets_count: int,
     *     best_hits: int|null,
     *     tiers: array<int, int>,
     *     parameters: array<int, array{label: string, value: string}>,
     *     indication: array{based_on_contest_number: int, criterion: string, recorded: bool, most_indicated: array<int, int>, least_indicated: array<int, int>, most_drawn: int|null, least_drawn: int|null, most_in_base: int, least_in_base: int}|null,
     *     temperatures: array<int, string>,
     *     temperature_groups: array<string, array<int, int>>
     * }
     *
     * @param  array{based_on_contest_number: int, criterion: string, recorded: bool, most_indicated: array<int, int>, least_indicated: array<int, int>}|null  $indication
     * @param  array<int, string>  $temperatures  'hot', 'neutral' ou 'cold' por dezena, até o concurso anterior.
     */
    public function summarize(Closing $closing, ?HistoricalResult $result, array $betsNumbers, ?array $indication = null, array $temperatures = []): array
    {
        $baseNumbers = array_map('intval', $closing->base_numbers ?? []);
        sort($baseNumbers);

        $drawnNumbers = $result ? array_map('intval', $result->drawn_numbers ?? []) : [];
        sort($drawnNumbers);

        $grid = [];
        foreach (range(1, 25) as $number) {
            $inBase = in_array($number, $baseNumbers, true);
            $drawn = in_array($number, $drawnNumbers, true);

            $grid[$number] = match (true) {
                $inBase && $drawn => 'hit',
                $inBase => 'base',
                $drawn => 'missed',
                default => 'out',
            };
        }

        $tiers = [15 => 0, 14 => 0, 13 => 0, 12 => 0, 11 => 0];
        $bestHits = null;

        if ($result) {
            foreach ($betsNumbers as $numbers) {
                $hits = count(array_intersect(array_map('intval', $numbers), $drawnNumbers));
                $bestHits = max($bestHits ?? 0, $hits);

                if (isset($tiers[$hits])) {
                    $tiers[$hits]++;
                }
            }
        }

        $parameters = app(ClosingTransparencyReportService::class)->describeParameters($closing->parameters ?? []);

        return [
            'contest_number' => $closing->contest_number ?? $closing->target_contest_number,
            'result' => $result ? [
                'contest_number' => $result->contest_number,
                'draw_date' => $result->draw_date?->format('d/m/Y'),
                'drawn_numbers' => $drawnNumbers,
            ] : null,
            'base_numbers' => $baseNumbers,
            'base_hits' => $result ? count(array_intersect($baseNumbers, $drawnNumbers)) : null,
            'drawn_not_in_base' => array_values(array_diff($drawnNumbers, $baseNumbers)),
            'grid' => $grid,
            'bets_count' => count($betsNumbers),
            'best_hits' => $bestHits,
            'tiers' => $tiers,
            'parameters' => $parameters,
            'indication' => $indication ? [
                'based_on_contest_number' => $indication['based_on_contest_number'],
                'criterion' => $indication['criterion'],
                'recorded' => $indication['recorded'],
                'most_indicated' => $indication['most_indicated'],
                'least_indicated' => $indication['least_indicated'],
                'most_drawn' => $result ? count(array_intersect($indication['most_indicated'], $drawnNumbers)) : null,
                'least_drawn' => $result ? count(array_intersect($indication['least_indicated'], $drawnNumbers)) : null,
                'most_in_base' => count(array_intersect($indication['most_indicated'], $baseNumbers)),
                'least_in_base' => count(array_intersect($indication['least_indicated'], $baseNumbers)),
            ] : null,
            'temperatures' => $temperatures,
            'temperature_groups' => [
                'hot' => array_keys($temperatures, 'hot', true),
                'neutral' => array_keys($temperatures, 'neutral', true),
                'cold' => array_keys($temperatures, 'cold', true),
            ],
        ];
    }

    public function with(): array
    {
        $closings = Closing::query()
            ->where('user_id', Auth::id())
            ->whereIn('status', ['placed', 'checked'])
            ->when(
                trim($this->search) !== '',
                function ($query): void {
                    $search = trim($this->search);

                    $query->where(function ($query) use ($search): void {
                        $query->where('name', 'like', "%{$search}%");

                        if (ctype_digit($search)) {
                            $query->orWhere('contest_number', (int) $search)
                                ->orWhere('target_contest_number', (int) $search);
                        }
                    });
                }
            )
            ->when($this->method !== '', fn ($query) => $query->where('method', $this->method))
            ->orderByRaw('COALESCE(contest_number, target_contest_number) DESC')
            ->latest()
            ->paginate(6);

        $contestNumbers = $closings->getCollection()
            ->map(fn (Closing $closing) => $closing->contest_number ?? $closing->target_contest_number)
            ->filter()
            ->unique()
            ->values();

        $results = HistoricalResult::query()
            ->whereIn('contest_number', $contestNumbers)
            ->get()
            ->keyBy('contest_number');

        $betsByClosing = Bet::query()
            ->whereIn('closing_id', $closings->getCollection()->pluck('id'))
            ->get(['closing_id', 'numbers'])
            ->groupBy('closing_id');

        $transparency = app(ClosingTransparencyReportService::class);
        $indicationService = app(NumberIndicationService::class);
        $statisticsService = app(LotofacilStatisticsService::class);

        $indications = [];
        $temperatures = [];
        foreach ($contestNumbers as $contestNumber) {
            $indications[$contestNumber] = $indicationService->indicationFor($contestNumber);
            $temperatures[$contestNumber] = $indications[$contestNumber] === null
                ? []
                : array_map(
                    fn (array $info): string => $info['temperature'],
                    $statisticsService->getNumberTemperatureClassification(20, $contestNumber)
                );
        }

        $groups = $closings->getCollection()->map(function (Closing $closing) use ($results, $betsByClosing, $transparency, $indications, $temperatures): array {
            $contestNumber = $closing->contest_number ?? $closing->target_contest_number;

            return [
                'closing' => $closing,
                'method_label' => $transparency->methodLabel((string) $closing->method),
                'summary' => $this->summarize(
                    $closing,
                    $contestNumber ? $results->get($contestNumber) : null,
                    ($betsByClosing->get($closing->id) ?? collect())->pluck('numbers')->all(),
                    $contestNumber ? ($indications[$contestNumber] ?? null) : null,
                    $contestNumber ? ($temperatures[$contestNumber] ?? []) : [],
                ),
            ];
        });

        return [
            'closings' => $closings,
            'groups' => $groups,
        ];
    }
};
?>

<div class="mx-auto max-w-7xl space-y-6">
    <section class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
        <div>
            <div class="mb-3 flex items-center gap-2 text-sm text-slate-400">
                <a href="{{ route('dashboard') }}" class="transition hover:text-indigo-600">Dashboard</a>
                <span>/</span>
                <a href="{{ route('closings.index') }}" class="transition hover:text-indigo-600">Fechamentos</a>
                <span>/</span>
                <span class="font-medium text-slate-700">Grupos-base apostados</span>
            </div>

            <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">
                Grupos-base apostados
            </h1>

            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500 sm:text-base">
                Dezenas escolhidas em cada fechamento apostado, comparadas com o resultado do concurso, e os dados usados na geração.
            </p>
        </div>
    </section>

    <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row">
        <input
            type="text"
            wire:model.live.debounce.400ms="search"
            placeholder="Buscar por nome ou número do concurso"
            class="w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
        >

        <select
            wire:model.live="method"
            class="rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:w-64"
        >
            <option value="">Todos os métodos</option>
            <option value="integral">Combinação integral</option>
            <option value="reduced">Fechamento reduzido</option>
            <option value="wheel">Sistema de roda</option>
            <option value="random">Geração aleatória</option>
            <option value="balanced">Geração equilibrada</option>
        </select>
    </div>

    <div class="flex flex-wrap items-center gap-4 text-xs text-slate-600">
        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-emerald-500"></span> No grupo e sorteada</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-indigo-200 bg-indigo-50"></span> No grupo, não sorteada</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded border-2 border-dashed border-blue-950 bg-blue-700"></span> Sorteada fora do grupo</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-slate-200 bg-slate-50"></span> Fora do grupo, não sorteada</span>
        <span class="inline-flex items-center gap-1.5"><span class="font-bold">▲</span> mais indicada · <span class="font-bold">▼</span> menos indicada</span>
        <span class="inline-flex items-center gap-1.5"><span class="font-bold">Q / N / F</span> temperatura: quente, neutra, fria</span>
    </div>

    @forelse ($groups as $group)
        @php
            $closing = $group['closing'];
            $summary = $group['summary'];
        @endphp

        <article wire:key="placed-group-{{ $closing->id }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <header class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                <div>
                    <a href="{{ route('closings.show', $closing) }}" class="text-lg font-bold text-slate-900 hover:text-indigo-600">
                        {{ $closing->name }}
                    </a>
                    <p class="mt-1 text-sm text-slate-500">
                        @if ($summary['contest_number'])
                            Concurso #{{ $summary['contest_number'] }}
                        @else
                            Concurso não informado
                        @endif
                        @if ($summary['result']['draw_date'] ?? null)
                            · sorteio em {{ $summary['result']['draw_date'] }}
                        @endif
                        · {{ $this->statusLabel($closing->status) }}
                    </p>
                </div>

                <div class="flex gap-3">
                    <div class="rounded-xl border border-slate-200 px-4 py-2 text-center">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Acertos no grupo</p>
                        <p class="text-2xl font-black text-slate-900">
                            {{ $summary['base_hits'] ?? '—' }}<span class="text-sm font-semibold text-slate-400">/15</span>
                        </p>
                    </div>
                    <div class="rounded-xl border border-slate-200 px-4 py-2 text-center">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Melhor aposta</p>
                        <p class="text-2xl font-black text-slate-900">
                            {{ $summary['best_hits'] ?? '—' }}<span class="text-sm font-semibold text-slate-400"> pts</span>
                        </p>
                    </div>
                </div>
            </header>

            @unless ($summary['result'])
                <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
                    Resultado deste concurso ainda não cadastrado: acertos indisponíveis.
                </p>
            @endunless

            <div class="mt-5 grid gap-6 lg:grid-cols-2">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">
                        Grupo-base ({{ count($summary['base_numbers']) }} dezenas)
                    </h3>
                    <div class="mt-2 grid max-w-xs grid-cols-5 gap-1.5">
                        @foreach ($summary['grid'] as $number => $state)
                            @php
                                $temperature = $summary['temperatures'][$number] ?? null;
                                $indicationMark = match (true) {
                                    in_array($number, $summary['indication']['most_indicated'] ?? [], true) => 'most',
                                    in_array($number, $summary['indication']['least_indicated'] ?? [], true) => 'least',
                                    default => null,
                                };
                            @endphp
                            <span
                                title="{{ ['hit' => 'No grupo e sorteada', 'base' => 'No grupo, não sorteada', 'missed' => 'Sorteada fora do grupo', 'out' => 'Fora do grupo'][$state] }}{{ $indicationMark ? ' · '.($indicationMark === 'most' ? 'mais indicada' : 'menos indicada') : '' }}{{ $temperature ? ' · '.['hot' => 'quente', 'neutral' => 'neutra', 'cold' => 'fria'][$temperature] : '' }}"
                                data-state="{{ $state }}"
                                data-temperature="{{ $temperature }}"
                                data-indication="{{ $indicationMark }}"
                                @class([
                                    'relative flex h-12 flex-col items-center justify-center rounded-lg text-sm font-bold leading-tight',
                                    'bg-emerald-500 text-white' => $state === 'hit',
                                    'border border-indigo-200 bg-indigo-50 text-indigo-700' => $state === 'base',
                                    'border-2 border-dashed border-blue-950 bg-blue-700 text-white' => $state === 'missed',
                                    'border border-slate-200 bg-slate-50 text-slate-300' => $state === 'out',
                                ])
                            >
                                @if ($indicationMark)
                                    <span class="absolute right-1 top-0.5 text-[9px]">{{ $indicationMark === 'most' ? '▲' : '▼' }}</span>
                                @endif
                                {{ str_pad((string) $number, 2, '0', STR_PAD_LEFT) }}
                                @if ($temperature)
                                    <span class="text-[10px] font-semibold opacity-80">{{ ['hot' => 'Q', 'neutral' => 'N', 'cold' => 'F'][$temperature] }}</span>
                                @endif
                            </span>
                        @endforeach
                    </div>

                    @if ($summary['result'])
                        <p class="mt-3 text-sm text-slate-600">
                            Sorteadas fora do grupo:
                            @if ($summary['drawn_not_in_base'])
                                <span class="font-semibold text-blue-700">{{ collect($summary['drawn_not_in_base'])->map(fn ($n) => str_pad((string) $n, 2, '0', STR_PAD_LEFT))->implode(', ') }}</span>
                            @else
                                <span class="font-semibold text-emerald-600">nenhuma</span>
                            @endif
                        </p>

                        <div class="mt-3 flex flex-wrap gap-2 text-xs">
                            <span class="text-slate-500">{{ $summary['bets_count'] }} aposta(s):</span>
                            @foreach ($summary['tiers'] as $hits => $count)
                                <span @class([
                                    'rounded-full px-2 py-0.5 font-semibold',
                                    'bg-emerald-100 text-emerald-800' => $count > 0,
                                    'bg-slate-100 text-slate-500' => $count === 0,
                                ])>{{ $hits }} pts: {{ $count }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>

                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Tipo de geração</dt>
                        <dd class="mt-1 font-semibold text-slate-800">{{ $group['method_label'] }}</dd>
                    </div>

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Dezenas/aposta</dt>
                            <dd class="mt-1 text-slate-800">{{ $closing->bet_size }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Planejadas</dt>
                            <dd class="mt-1 text-slate-800">{{ $closing->planned_bets ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Garantia</dt>
                            <dd class="mt-1 text-slate-800">{{ $closing->guarantee ? $closing->guarantee.' pts' : '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Orçamento</dt>
                            <dd class="mt-1 text-slate-800">{{ $closing->budget !== null ? 'R$ '.number_format((float) $closing->budget, 2, ',', '.') : '—' }}</dd>
                        </div>
                    </div>

                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Parâmetros da geração</dt>
                        @forelse ($summary['parameters'] as $parameter)
                            <dd class="mt-1 text-slate-700"><span class="font-medium">{{ $parameter['label'] }}:</span> {{ $parameter['value'] }}</dd>
                        @empty
                            <dd class="mt-1 text-slate-500">Nenhum filtro ou parâmetro adicional.</dd>
                        @endforelse
                    </div>

                    @if ($summary['indication'])
                        @php $indication = $summary['indication']; @endphp
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Indicações para o concurso #{{ $summary['contest_number'] }}</dt>
                            <dd class="mt-1 text-xs text-slate-500">
                                @if ($indication['recorded'])
                                    Registrada antes do sorteio, com base no concurso #{{ $indication['based_on_contest_number'] }} ({{ $this->criterionLabel($indication['criterion']) }}).
                                @else
                                    Recalculada com os concursos até o #{{ $indication['based_on_contest_number'] }} ({{ $this->criterionLabel($indication['criterion']) }}); não havia indicação registrada antes do sorteio.
                                @endif
                            </dd>
                            @foreach (['most' => 'Mais indicadas', 'least' => 'Menos indicadas'] as $key => $label)
                                <dd class="mt-2">
                                    <span class="font-medium text-slate-700">{{ $label }}:</span>
                                    <span class="text-xs text-slate-500">
                                        {{ $indication[$key.'_in_base'] }} no grupo
                                        @if ($indication[$key.'_drawn'] !== null)
                                            · {{ $indication[$key.'_drawn'] }} de {{ count($indication[$key.'_indicated']) }} sorteadas
                                        @endif
                                    </span>
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        @foreach ($indication[$key.'_indicated'] as $n)
                                            <span @class([
                                        'rounded-md px-1.5 py-0.5 text-xs font-semibold',
                                        'bg-slate-800 text-white' => in_array($n, $summary['result']['drawn_numbers'] ?? [], true),
                                        'border border-slate-300 text-slate-600' => ! in_array($n, $summary['result']['drawn_numbers'] ?? [], true),
                                    ])>{{ str_pad((string) $n, 2, '0', STR_PAD_LEFT) }}</span>
                                        @endforeach
                                    </div>
                                </dd>
                            @endforeach
                        </div>

                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Temperatura das dezenas</dt>
                            <dd class="mt-1 text-xs text-slate-500">Frequência nos 20 concursos até o #{{ $indication['based_on_contest_number'] }}. Descreve o passado; não muda a chance de sair.</dd>
                            @foreach (['hot' => 'Quentes', 'neutral' => 'Neutras', 'cold' => 'Frias'] as $key => $label)
                                <dd class="mt-2">
                                    <span class="font-medium text-slate-700">{{ $label }}:</span>
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        @foreach ($summary['temperature_groups'][$key] as $n)
                                            <span @class([
                                        'rounded-md px-1.5 py-0.5 text-xs font-semibold',
                                        'bg-slate-800 text-white' => in_array($n, $summary['result']['drawn_numbers'] ?? [], true),
                                        'border border-slate-300 text-slate-600' => ! in_array($n, $summary['result']['drawn_numbers'] ?? [], true),
                                    ])>{{ str_pad((string) $n, 2, '0', STR_PAD_LEFT) }}</span>
                                        @endforeach
                                    </div>
                                </dd>
                            @endforeach
                        </div>

                        @if ($summary['result'])
                            <p class="text-xs text-slate-500"><span class="rounded-md bg-slate-800 px-1.5 py-0.5 font-semibold text-white">00</span> sorteada no concurso · <span class="rounded-md border border-slate-300 px-1.5 py-0.5 font-semibold text-slate-600">00</span> não sorteada</p>
                        @endif
                    @endif
                </dl>
            </div>
        </article>
    @empty
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
            Nenhum fechamento apostado encontrado. Marque um fechamento como "Apostado" para vê-lo aqui.
        </div>
    @endforelse

    <div>
        {{ $closings->links() }}
    </div>
</div>
