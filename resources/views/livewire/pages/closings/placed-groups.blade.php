<?php

use App\Models\Bet;
use App\Models\Closing;
use App\Models\HistoricalResult;
use App\Services\Betting\ClosingTransparencyReportService;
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
     *     parameters: array<int, array{label: string, value: string}>
     * }
     */
    public function summarize(Closing $closing, ?HistoricalResult $result, array $betsNumbers): array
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

        $groups = $closings->getCollection()->map(function (Closing $closing) use ($results, $betsByClosing, $transparency): array {
            $contestNumber = $closing->contest_number ?? $closing->target_contest_number;

            return [
                'closing' => $closing,
                'method_label' => $transparency->methodLabel((string) $closing->method),
                'summary' => $this->summarize(
                    $closing,
                    $contestNumber ? $results->get($contestNumber) : null,
                    ($betsByClosing->get($closing->id) ?? collect())->pluck('numbers')->all(),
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
                            <span
                                title="{{ ['hit' => 'No grupo e sorteada', 'base' => 'No grupo, não sorteada', 'missed' => 'Sorteada fora do grupo', 'out' => 'Fora do grupo'][$state] }}"
                                data-state="{{ $state }}"
                                @class([
                                    'flex h-10 items-center justify-center rounded-lg text-sm font-bold',
                                    'bg-emerald-500 text-white' => $state === 'hit',
                                    'border border-indigo-200 bg-indigo-50 text-indigo-700' => $state === 'base',
                                    'border-2 border-dashed border-blue-950 bg-blue-700 text-white' => $state === 'missed',
                                    'border border-slate-200 bg-slate-50 text-slate-300' => $state === 'out',
                                ])
                            >{{ str_pad((string) $number, 2, '0', STR_PAD_LEFT) }}</span>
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
