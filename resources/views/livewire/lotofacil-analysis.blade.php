<div class="mx-auto max-w-7xl space-y-6">
    {{-- Cabeçalho Principal --}}
    <section class="flex flex-col justify-between gap-5 md:flex-row md:items-end">
        <div>
            <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-indigo-100 bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">
                <span class="h-1.5 w-1.5 rounded-full bg-indigo-500"></span>
                Cálculos Matemáticos & Estatística Avançada
            </div>

            <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                Análises da Lotofácil
            </h1>

            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500 sm:text-base">
                Estudo probabilístico detalhado sobre repetições consecutivas, somas, moldura, centro, paridade e sequências.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <button
                type="button"
                wire:click="recalculate"
                wire:loading.attr="disabled"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700 disabled:opacity-50"
            >
                <svg
                    wire:loading
                    wire:target="recalculate"
                    class="h-4 w-4 animate-spin text-indigo-600"
                    fill="none"
                    viewBox="0 0 24 24"
                >
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <svg
                    wire:loading.remove
                    wire:target="recalculate"
                    class="h-4 w-4 text-indigo-600"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                Recalcular Métricas
            </button>
        </div>
    </section>

    <!-- Abas de Navegação entre Módulos de Análise -->
    <div class="border-b border-slate-200">
        <nav class="-mb-px flex space-x-6">
            <a
                href="{{ route('lotofacil.analysis') }}"
                class="border-b-2 border-indigo-600 pb-3 text-sm font-bold text-indigo-600"
            >
                Visão Estatística Geral
            </a>

            <a
                href="{{ route('lotofacil.contest_comparison') }}"
                class="border-b-2 border-transparent pb-3 text-sm font-medium text-slate-500 hover:border-slate-300 hover:text-slate-700"
            >
                Comparativo de Concursos
            </a>
        </nav>
    </div>

    @if ($totalContests === 0)
        <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-xl text-slate-400">
                ◷
            </div>
            <h3 class="mt-4 text-base font-bold text-slate-800">
                Nenhum sorteio cadastrado
            </h3>
            <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">
                Cadastre os resultados históricos ou importe a planilha Lotofácil para visualizar as análises estatísticas completas.
            </p>
            <a
                href="{{ route('results.create') }}"
                class="mt-4 inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700"
            >
                Cadastrar Sorteio
            </a>
        </div>
    @else
        {{-- Card Resumo do Último Sorteio --}}
        @if ($lastContest)
            <section class="rounded-2xl border border-indigo-100 bg-gradient-to-r from-indigo-50/70 via-white to-slate-50 p-5 shadow-sm sm:p-6 space-y-5" x-data="{ showScoreBreakdown: true }">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <div class="inline-flex items-center gap-2 rounded-full bg-indigo-100/80 px-2.5 py-0.5 text-xs font-bold text-indigo-800">
                            Último Concurso Registrado
                        </div>
                        <h2 class="mt-1 text-xl font-black text-slate-900">
                            Concurso #{{ $lastContest['contest_number'] }}
                            @if ($lastContest['draw_date'])
                                <span class="text-sm font-normal text-slate-500">({{ $lastContest['draw_date'] }})</span>
                            @endif
                        </h2>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        @if ($lastContestScoreDetails)
                            <div class="inline-flex items-center gap-2 rounded-xl bg-white px-3.5 py-2 font-bold shadow-sm border border-slate-200">
                                <span class="text-slate-500">Score do Sorteio:</span>
                                <span @class([
                                    'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-black',
                                    'bg-emerald-50 text-emerald-700 border border-emerald-200' => $lastContestScoreDetails['color'] === 'emerald',
                                    'bg-amber-50 text-amber-700 border border-amber-200' => $lastContestScoreDetails['color'] === 'amber',
                                    'bg-orange-50 text-orange-700 border border-orange-200' => $lastContestScoreDetails['color'] === 'orange',
                                    'bg-rose-50 text-rose-700 border border-rose-200' => $lastContestScoreDetails['color'] === 'rose',
                                    'bg-slate-50 text-slate-700 border border-slate-200' => $lastContestScoreDetails['color'] === 'slate',
                                ])>
                                    <span @class([
                                        'h-2 w-2 rounded-full',
                                        'bg-emerald-500' => $lastContestScoreDetails['color'] === 'emerald',
                                        'bg-amber-500' => $lastContestScoreDetails['color'] === 'amber',
                                        'bg-orange-500' => $lastContestScoreDetails['color'] === 'orange',
                                        'bg-rose-500' => $lastContestScoreDetails['color'] === 'rose',
                                        'bg-slate-400' => $lastContestScoreDetails['color'] === 'slate',
                                    ])></span>
                                    {{ $lastContestScoreDetails['total_score'] }} pts ({{ $lastContestScoreDetails['classification'] }})
                                </span>
                            </div>
                        @endif

                        <span class="rounded-xl bg-white px-3 py-2 font-bold shadow-sm border border-slate-200 text-slate-600">
                            Base: <strong>{{ number_format($totalContests, 0, ',', '.') }}</strong> concursos analisados
                        </span>
                    </div>
                </div>

                {{-- Dezenas sorteadas --}}
                <div class="flex flex-wrap gap-2">
                    @foreach ($lastContest['drawn_numbers'] as $number)
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-sm font-bold text-white shadow-sm shadow-indigo-600/30">
                            {{ str_pad($number, 2, '0', STR_PAD_LEFT) }}
                        </span>
                    @endforeach
                </div>

                {{-- Detalhamento das Métricas do Score do Último Sorteio --}}
                @if ($lastContestScoreDetails)
                    <div class="rounded-xl border border-indigo-100 bg-white p-4 shadow-xs">
                        <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center border-b border-slate-100 pb-3">
                            <div class="flex items-center gap-2">
                                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 font-bold text-xs">
                                    ★
                                </span>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-800">
                                        Como este sorteio pontuou ({{ $lastContestScoreDetails['total_score'] }} / 1.000 pts)
                                    </h3>
                                    <p class="text-[11px] text-slate-400">
                                        Métricas estatísticas e distribuição de pontos acumulados pelas dezenas sorteadas.
                                    </p>
                                </div>
                            </div>

                            <button
                                type="button"
                                @click="showScoreBreakdown = !showScoreBreakdown"
                                class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 hover:text-indigo-700"
                            >
                                <span x-text="showScoreBreakdown ? 'Recolher métricas' : 'Ver métricas de pontuação'"></span>
                                <svg class="h-4 w-4 transform transition-transform duration-200" :class="{ 'rotate-180': showScoreBreakdown }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                        </div>

                        {{-- Barra de Progresso do Score --}}
                        <div class="mt-3">
                            <div class="flex justify-between text-xs font-medium text-slate-500 mb-1">
                                <span>Aderência Estatística</span>
                                <span class="font-bold text-slate-700">{{ $lastContestScoreDetails['total_score'] }} / 1.000 pts ({{ round($lastContestScoreDetails['total_score'] / 10) }}%)</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                <div
                                    class="h-full rounded-full transition-all duration-500 @if($lastContestScoreDetails['color'] === 'emerald') bg-emerald-500 @elseif($lastContestScoreDetails['color'] === 'amber') bg-amber-500 @elseif($lastContestScoreDetails['color'] === 'orange') bg-orange-500 @else bg-rose-500 @endif"
                                    style="width: {{ min(100, max(0, $lastContestScoreDetails['total_score'] / 10)) }}%"
                                ></div>
                            </div>
                            @if (! empty($lastContestScoreDetails['disclaimer']))
                                <p class="mt-2 text-[11px] text-slate-500">{{ $lastContestScoreDetails['disclaimer'] }}</p>
                            @endif
                        </div>

                        {{-- Grade de Critérios --}}
                        <div x-show="showScoreBreakdown" x-transition class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            {{-- 1. Soma --}}
                            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-slate-600">1. Soma das Dezenas</span>
                                    <span class="rounded-md bg-white px-1.5 py-0.5 text-[11px] font-bold text-indigo-700 border border-slate-200">
                                        +{{ $lastContestScoreDetails['details']['sum']['points'] ?? 0 }} / 100 pts
                                    </span>
                                </div>
                                <p class="mt-1 text-sm font-bold text-slate-800">
                                    Soma: {{ $lastContestScoreDetails['details']['sum']['value'] ?? 0 }}
                                </p>
                                <span class="text-[11px] text-slate-500">
                                    {{ (($lastContestScoreDetails['details']['sum']['value'] ?? 0) >= 175 && ($lastContestScoreDetails['details']['sum']['value'] ?? 0) <= 215) ? '✓ Faixa ideal (175 a 215)' : 'Fora da faixa mais comum' }}
                                </span>
                            </div>

                            {{-- 2. Pares e Ímpares --}}
                            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-slate-600">2. Pares & Ímpares</span>
                                    <span class="rounded-md bg-white px-1.5 py-0.5 text-[11px] font-bold text-indigo-700 border border-slate-200">
                                        +{{ $lastContestScoreDetails['details']['even_odd']['points'] ?? 0 }} / 100 pts
                                    </span>
                                </div>
                                <p class="mt-1 text-sm font-bold text-slate-800">
                                    {{ $lastContestScoreDetails['details']['even_odd']['value'] ?? '—' }}
                                </p>
                                <span class="text-[11px] text-slate-500">
                                    {{ (($lastContestScoreDetails['details']['even_odd']['points'] ?? 0) == 100) ? '✓ Padrão ideal (7p/8i ou 8p/7i)' : 'Equilíbrio secundário' }}
                                </span>
                            </div>

                            {{-- 3. Moldura e Centro --}}
                            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-slate-600">3. Moldura & Centro</span>
                                    <span class="rounded-md bg-white px-1.5 py-0.5 text-[11px] font-bold text-indigo-700 border border-slate-200">
                                        +{{ $lastContestScoreDetails['details']['frame_center']['points'] ?? 0 }} / 100 pts
                                    </span>
                                </div>
                                <p class="mt-1 text-sm font-bold text-slate-800">
                                    {{ $lastContestScoreDetails['details']['frame_center']['value'] ?? '—' }}
                                </p>
                                <span class="text-[11px] text-slate-500">
                                    {{ (($lastContestScoreDetails['details']['frame_center']['points'] ?? 0) == 100) ? '✓ Padrão ideal (10m/5c ou 9m/6c)' : 'Distribuição secundária' }}
                                </span>
                            </div>

                            {{-- 4. Repetições do Anterior --}}
                            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-slate-600">4. Repetições do Anterior</span>
                                    <span class="rounded-md bg-white px-1.5 py-0.5 text-[11px] font-bold text-indigo-700 border border-slate-200">
                                        +{{ $lastContestScoreDetails['details']['last_draw_repetition']['points'] ?? 0 }} / 100 pts
                                    </span>
                                </div>
                                <p class="mt-1 text-sm font-bold text-slate-800">
                                    {{ $lastContestScoreDetails['details']['last_draw_repetition']['value'] ?? 0 }} dezenas repetidas
                                </p>
                                <span class="text-[11px] text-slate-500">
                                    {{ in_array($lastContestScoreDetails['details']['last_draw_repetition']['value'] ?? 0, [8, 9, 10]) ? '✓ Dentro da média (8 a 10)' : 'Fora da média principal' }}
                                </span>
                            </div>

                            {{-- 5. Ineditismo --}}
                            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-slate-600">5. Ineditismo</span>
                                    <span class="rounded-md bg-white px-1.5 py-0.5 text-[11px] font-bold text-indigo-700 border border-slate-200">
                                        +{{ $lastContestScoreDetails['details']['never_drawn']['points'] ?? 0 }} / 50 pts
                                    </span>
                                </div>
                                <p class="mt-1 text-sm font-bold text-slate-800">
                                    {{ ($lastContestScoreDetails['details']['never_drawn']['value'] ?? false) ? 'Combinação Inédita' : 'Combinação Já Sorteada' }}
                                </p>
                                <span class="text-[11px] text-slate-500">
                                    {{ ($lastContestScoreDetails['details']['never_drawn']['value'] ?? false) ? '✓ 100% exclusiva na história' : 'Já ocorreu anteriormente' }}
                                </span>
                            </div>

                            {{-- 6. Top 10 Dezenas Mais Frequentes --}}
                            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-slate-600">6. Top 10 Dezenas</span>
                                    <span class="rounded-md bg-white px-1.5 py-0.5 text-[11px] font-bold text-indigo-700 border border-slate-200">
                                        +{{ $lastContestScoreDetails['details']['top_10_numbers']['points'] ?? 0 }} / 50 pts
                                    </span>
                                </div>
                                <p class="mt-1 text-sm font-bold text-slate-800">
                                    {{ $lastContestScoreDetails['details']['top_10_numbers']['value'] ?? 0 }} dezenas presentes
                                </p>
                                <span class="text-[11px] text-slate-500">
                                    Das 10 dezenas mais sorteadas da história
                                </span>
                            </div>

                            {{-- 7. Top 10 Pares & Trios --}}
                            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-slate-600">7. Pares & Trios Top 10</span>
                                    <span class="rounded-md bg-white px-1.5 py-0.5 text-[11px] font-bold text-indigo-700 border border-slate-200">
                                        +{{ ($lastContestScoreDetails['details']['top_pairs']['points'] ?? 0) + ($lastContestScoreDetails['details']['top_trios']['points'] ?? 0) }} / 70 pts
                                    </span>
                                </div>
                                <p class="mt-1 text-sm font-bold text-slate-800">
                                    {{ $lastContestScoreDetails['details']['top_pairs']['value'] ?? 0 }} pares / {{ $lastContestScoreDetails['details']['top_trios']['value'] ?? 0 }} trios
                                </p>
                                <span class="text-[11px] text-slate-500">
                                    Combinações históricas mais frequentes
                                </span>
                            </div>

                            {{-- 8. Sequências Consecutivas --}}
                            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-slate-600">8. Sequências Consecutivas</span>
                                    <span class="rounded-md bg-white px-1.5 py-0.5 text-[11px] font-bold text-indigo-700 border border-slate-200">
                                        +{{ ($lastContestScoreDetails['details']['top_consecutive_pairs']['points'] ?? 0) + ($lastContestScoreDetails['details']['top_consecutive_trios']['points'] ?? 0) + ($lastContestScoreDetails['details']['top_consecutive_quads']['points'] ?? 0) }} / 30 pts
                                    </span>
                                </div>
                                <p class="mt-1 text-sm font-bold text-slate-800">
                                    {{ $lastContestScoreDetails['details']['top_consecutive_pairs']['value'] ?? 0 }} duplas / {{ $lastContestScoreDetails['details']['top_consecutive_trios']['value'] ?? 0 }} trincas
                                </p>
                                <span class="text-[11px] text-slate-500">
                                    Alinhamento com sequências naturais
                                </span>
                            </div>

                            {{-- 9. Ciclo e Atraso --}}
                            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-slate-600">9. Ciclo & Atraso</span>
                                    <span class="rounded-md bg-white px-1.5 py-0.5 text-[11px] font-bold text-indigo-700 border border-slate-200">
                                        +{{ ($lastContestScoreDetails['details']['cycle']['points'] ?? 0) + ($lastContestScoreDetails['details']['delay']['points'] ?? 0) }} / 300 pts
                                    </span>
                                </div>
                                <p class="mt-1 text-sm font-bold text-slate-800">
                                    {{ $lastContestScoreDetails['details']['cycle']['value'] ?? 0 }} do ciclo / {{ $lastContestScoreDetails['details']['delay']['value'] ?? 0 }} atrasadas
                                </p>
                                <span class="text-[11px] text-slate-500">
                                    Critério heurístico: dezenas do ciclo ou atrasadas não têm mais chance de sair
                                </span>
                            </div>
                        </div>
                    </div>
                @endif
            </section>
        @endif

        {{-- Acompanhamento das dezenas mais e menos indicadas --}}
        @if ($indicationSummary)
            @php
                $fmtRate = fn (?float $rate): string => $rate === null ? '—' : number_format($rate * 100, 1, ',', '.').'%';
                $fmtMargin = fn (?float $margin): string => $margin === null ? '' : '±'.number_format($margin * 100, 1, ',', '.');
            @endphp
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 space-y-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Acompanhamento: dezenas mais e menos indicadas</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Antes de cada sorteio o sistema registra as {{ \App\Services\BaseNumbersSuggestionService::MOST_INDICATED }} dezenas de maior e as {{ \App\Services\BaseNumbersSuggestionService::LEAST_INDICATED }} de menor pontuação heurística (frequência nos últimos {{ \App\Services\BaseNumbersSuggestionService::FREQUENCY_WINDOW }} concursos, atraso e ciclo) e confere depois do resultado. A contagem abaixo considera somente este critério.
                        Qualquer dezena sai, em média, em 60% dos concursos.
                    </p>
                </div>

                @if ($indicationSummary['next'])
                    <div class="flex flex-col gap-3 rounded-xl bg-slate-50 p-4 sm:flex-row sm:gap-8">
                        <div>
                            <span class="text-xs font-semibold text-slate-500">Mais indicadas para o concurso {{ $indicationSummary['next']['target_contest_number'] }}</span>
                            <div class="mt-1 flex flex-wrap gap-1.5">
                                @foreach ($indicationSummary['next']['most_indicated'] as $num)
                                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700">{{ str_pad($num, 2, '0', STR_PAD_LEFT) }}</span>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-slate-500">Menos indicadas</span>
                            <div class="mt-1 flex flex-wrap gap-1.5">
                                @foreach ($indicationSummary['next']['least_indicated'] as $num)
                                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-slate-200 text-xs font-bold text-slate-600">{{ str_pad($num, 2, '0', STR_PAD_LEFT) }}</span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

                <div class="grid gap-3 sm:grid-cols-4">
                    <div class="rounded-xl border border-slate-100 p-3">
                        <span class="text-xs font-semibold text-slate-500">Concursos conferidos</span>
                        <p class="text-lg font-bold text-slate-900">{{ $indicationSummary['evaluated_contests'] }}</p>
                        @if ($indicationSummary['first_contest'])
                            <span class="text-[11px] text-slate-400">{{ $indicationSummary['first_contest'] }} a {{ $indicationSummary['last_contest'] }}</span>
                        @endif
                    </div>
                    <div class="rounded-xl border border-slate-100 p-3">
                        <span class="text-xs font-semibold text-slate-500">Mais indicadas saíram</span>
                        <p class="text-lg font-bold text-emerald-700">{{ $fmtRate($indicationSummary['most']['rate']) }} <span class="text-xs font-normal text-slate-400">{{ $fmtMargin($indicationSummary['most']['margin']) }}</span></p>
                    </div>
                    <div class="rounded-xl border border-slate-100 p-3">
                        <span class="text-xs font-semibold text-slate-500">Menos indicadas saíram</span>
                        <p class="text-lg font-bold text-slate-700">{{ $fmtRate($indicationSummary['least']['rate']) }} <span class="text-xs font-normal text-slate-400">{{ $fmtMargin($indicationSummary['least']['margin']) }}</span></p>
                    </div>
                    <div class="rounded-xl border border-slate-100 p-3">
                        <span class="text-xs font-semibold text-slate-500">Demais dezenas saíram</span>
                        <p class="text-lg font-bold text-slate-700">{{ $fmtRate($indicationSummary['others']['rate']) }} <span class="text-xs font-normal text-slate-400">{{ $fmtMargin($indicationSummary['others']['margin']) }}</span></p>
                    </div>
                </div>

                <p class="rounded-xl bg-amber-50 px-3 py-2 text-xs leading-5 text-amber-800">{{ $indicationSummary['verdict'] }}</p>
            </section>
        @endif

        {{-- 1. Repetição de Dezenas do Sorteio Anterior --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 space-y-5">
            <div class="flex flex-col justify-between gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-md shadow-indigo-600/20 font-bold">
                        ↻
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">
                            1. Repetição de Dezenas do Último Sorteio
                        </h2>
                        <p class="text-xs text-slate-500">
                            Frequência e médias de repetição de números entre sorteios consecutivos (concurso atual vs anterior).
                        </p>
                    </div>
                </div>

                <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-3 py-1 text-xs font-bold text-indigo-700 border border-indigo-100">
                    Média Histórica: {{ $consecutiveRepetitionAnalysis['historical_average'] ?? 0 }} dezenas
                </span>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                    <span class="text-xs font-semibold text-slate-500">Repetições no Último Sorteio</span>
                    <p class="mt-1 text-2xl font-black text-indigo-600">
                        {{ $consecutiveRepetitionAnalysis['last_draw_repetitions_count'] ?? 0 }} dezenas
                    </p>
                    <div class="mt-2 flex flex-wrap gap-1">
                        @forelse ($consecutiveRepetitionAnalysis['last_draw_repeated_numbers'] ?? [] as $repNum)
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-md bg-indigo-100 text-[11px] font-bold text-indigo-800">
                                {{ str_pad($repNum, 2, '0', STR_PAD_LEFT) }}
                            </span>
                        @empty
                            <span class="text-xs text-slate-400">Nenhuma</span>
                        @endforelse
                    </div>
                </div>

                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                    <span class="text-xs font-semibold text-slate-500">Faixa Mais Comum</span>
                    <p class="mt-1 text-2xl font-black text-emerald-600">
                        {{ $consecutiveRepetitionAnalysis['most_common_range'] ?? '8 a 10' }}
                    </p>
                    <p class="mt-1 text-xs text-slate-600">
                        Ocorre em <strong>{{ $consecutiveRepetitionAnalysis['most_common_range_percentage'] ?? 0 }}%</strong> de todos os concursos da história.
                    </p>
                </div>

                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                    <span class="text-xs font-semibold text-slate-500">Média Geral de Repetições</span>
                    <p class="mt-1 text-2xl font-black text-slate-900">
                        {{ $consecutiveRepetitionAnalysis['historical_average'] ?? 0 }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Em torno de 9 dezenas do sorteio anterior se repetem no próximo.
                    </p>
                </div>
            </div>

            {{-- Tabela de Distribuição de Repetições --}}
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">
                    Distribuição Histórica de Repetições Consecutivas
                </h3>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4 md:grid-cols-7">
                    @foreach ($consecutiveRepetitionAnalysis['distribution'] ?? [] as $item)
                        <div class="rounded-xl border border-slate-200 bg-white p-2.5 text-center {{ in_array($item['repeated_count'], [8, 9, 10]) ? 'ring-2 ring-indigo-500/30 bg-indigo-50/30' : '' }}">
                            <span class="text-xs font-bold text-slate-700">{{ $item['repeated_count'] }} dezenas</span>
                            <p class="mt-0.5 text-base font-extrabold text-slate-900">{{ $item['percentage'] }}%</p>
                            <span class="text-[10px] text-slate-400">{{ $item['frequency'] }} sorteios</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- 2. Soma das Dezenas Sorteadas --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 space-y-5">
            <div class="flex flex-col justify-between gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-violet-600 text-white shadow-md shadow-violet-600/20 font-bold">
                        ∑
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">
                            2. Soma das Dezenas Sorteadas
                        </h2>
                        <p class="text-xs text-slate-500">
                            Soma total dos 15 números sorteados em cada concurso.
                        </p>
                    </div>
                </div>

                <span class="inline-flex items-center gap-1.5 rounded-full bg-violet-50 px-3 py-1 text-xs font-bold text-violet-700 border border-violet-100">
                    Faixa Ideal: {{ $sumAnalysis['most_common_range'] ?? '175 a 215' }}
                </span>
            </div>

            <div class="grid gap-4 sm:grid-cols-4">
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                    <span class="text-xs font-semibold text-slate-500">Soma no Último Sorteio</span>
                    <p class="mt-1 text-2xl font-black text-violet-600">
                        {{ $sumAnalysis['last_draw_sum'] ?? 0 }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ ($sumAnalysis['last_draw_sum'] >= 175 && $sumAnalysis['last_draw_sum'] <= 215) ? '✓ Dentro da faixa padrão' : '⚠ Fora da faixa mais comum' }}
                    </p>
                </div>

                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                    <span class="text-xs font-semibold text-slate-500">Faixa Mais Frequente</span>
                    <p class="mt-1 text-2xl font-black text-emerald-600">
                        {{ $sumAnalysis['most_common_range'] ?? '175 a 215' }}
                    </p>
                    <p class="mt-1 text-xs text-slate-600">
                        Representa <strong>{{ $sumAnalysis['most_common_range_percentage'] ?? 0 }}%</strong> dos sorteios
                    </p>
                </div>

                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                    <span class="text-xs font-semibold text-slate-500">Média Histórica</span>
                    <p class="mt-1 text-2xl font-black text-slate-900">
                        {{ $sumAnalysis['average_sum'] ?? 0 }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Centro equilibrado da curva
                    </p>
                </div>

                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                    <span class="text-xs font-semibold text-slate-500">Mínima e Máxima</span>
                    <p class="mt-1 text-xl font-bold text-slate-800">
                        {{ $sumAnalysis['min_sum'] ?? 0 }} <span class="text-slate-400 text-sm">a</span> {{ $sumAnalysis['max_sum'] ?? 0 }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Extremos históricos registrados
                    </p>
                </div>
            </div>

            {{-- Barras de Distribuição das Faixas de Soma --}}
            <div class="space-y-3">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">
                    Frequência por Faixas de Soma
                </h3>
                <div class="space-y-2">
                    @foreach ($sumAnalysis['ranges_distribution'] ?? [] as $range)
                        <div>
                            <div class="flex justify-between text-xs font-semibold mb-1">
                                <span class="text-slate-700">{{ $range['label'] }}</span>
                                <span class="text-slate-900 font-bold">{{ $range['percentage'] }}% ({{ $range['count'] }} concursos)</span>
                            </div>
                            <div class="h-2.5 overflow-hidden rounded-full bg-slate-100">
                                <div
                                    class="h-full rounded-full {{ in_array($range['label'], ['180 a 199', '200 a 219']) ? 'bg-violet-600' : 'bg-slate-400' }}"
                                    style="width: {{ $range['percentage'] }}%"
                                ></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- 3 e 4: Pares/Ímpares & Moldura/Centro em Grade --}}
        <div class="grid gap-6 lg:grid-cols-2">
            {{-- 3. Proporção de Pares e Ímpares --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 space-y-5">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-600 text-white shadow-md shadow-sky-600/20 font-bold">
                            ½
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">
                                3. Dezenas Pares e Ímpares
                            </h2>
                            <p class="text-xs text-slate-500">
                                Proporção de equilíbrio par/ímpar
                            </p>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-sky-100 bg-sky-50/60 p-4">
                    <span class="text-xs font-bold text-sky-900 uppercase">Último Sorteio Registrado</span>
                    <div class="mt-2 flex items-center justify-between">
                        <div>
                            <p class="text-xl font-extrabold text-sky-950">
                                {{ $evenOddAnalysis['last_draw_pattern'] ?? '—' }}
                            </p>
                            <p class="text-xs text-slate-600 mt-0.5">
                                {{ $evenOddAnalysis['last_draw_evens'] }} pares / {{ $evenOddAnalysis['last_draw_odds'] }} ímpares
                            </p>
                        </div>
                        <div class="flex gap-1.5">
                            <span class="rounded-lg bg-sky-200/80 px-2.5 py-1 text-xs font-bold text-sky-900">
                                {{ $evenOddAnalysis['last_draw_evens'] }}P
                            </span>
                            <span class="rounded-lg bg-sky-200/80 px-2.5 py-1 text-xs font-bold text-sky-900">
                                {{ $evenOddAnalysis['last_draw_odds'] }}I
                            </span>
                        </div>
                    </div>
                </div>

                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">
                        Padrões Mais Frequentes da História
                    </h3>
                    <div class="space-y-2.5">
                        @foreach (array_slice($evenOddAnalysis['patterns'] ?? [], 0, 5) as $idx => $p)
                            <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50 p-2.5 text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-5 w-5 items-center justify-center rounded-full bg-slate-200 font-bold text-[10px] text-slate-700">
                                        {{ $idx + 1 }}
                                    </span>
                                    <span class="font-bold text-slate-800">{{ $p['pattern'] }}</span>
                                </div>
                                <div class="text-right">
                                    <span class="font-bold text-sky-700">{{ $p['percentage'] }}%</span>
                                    <span class="text-[11px] text-slate-400 ml-1">({{ $p['frequency'] }}x)</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- 4. Moldura e Centro --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 space-y-5">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-md shadow-emerald-600/20 font-bold">
                            ⧉
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">
                                4. Moldura e Centro
                            </h2>
                            <p class="text-xs text-slate-500">
                                16 dezenas na moldura vs 9 no centro
                            </p>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-emerald-100 bg-emerald-50/60 p-4">
                    <span class="text-xs font-bold text-emerald-900 uppercase">Último Sorteio Registrado</span>
                    <div class="mt-2 flex items-center justify-between">
                        <div>
                            <p class="text-xl font-extrabold text-emerald-950">
                                {{ $frameCenterAnalysis['last_draw_pattern'] ?? '—' }}
                            </p>
                            <p class="text-xs text-slate-600 mt-0.5">
                                {{ $frameCenterAnalysis['last_draw_frame'] }} na moldura / {{ $frameCenterAnalysis['last_draw_center'] }} no centro
                            </p>
                        </div>
                        <div class="flex gap-1.5">
                            <span class="rounded-lg bg-emerald-200/80 px-2.5 py-1 text-xs font-bold text-emerald-900">
                                {{ $frameCenterAnalysis['last_draw_frame'] }}M
                            </span>
                            <span class="rounded-lg bg-emerald-200/80 px-2.5 py-1 text-xs font-bold text-emerald-900">
                                {{ $frameCenterAnalysis['last_draw_center'] }}C
                            </span>
                        </div>
                    </div>
                </div>

                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">
                        Padrões Mais Frequentes da História
                    </h3>
                    <div class="space-y-2.5">
                        @foreach (array_slice($frameCenterAnalysis['patterns'] ?? [], 0, 5) as $idx => $p)
                            <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50 p-2.5 text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-5 w-5 items-center justify-center rounded-full bg-slate-200 font-bold text-[10px] text-slate-700">
                                        {{ $idx + 1 }}
                                    </span>
                                    <span class="font-bold text-slate-800">{{ $p['pattern'] }}</span>
                                </div>
                                <div class="text-right">
                                    <span class="font-bold text-emerald-700">{{ $p['percentage'] }}%</span>
                                    <span class="text-[11px] text-slate-400 ml-1">({{ $p['frequency'] }}x)</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        </div>

        {{-- 5. Sequências de Dezenas Consecutivas --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 space-y-5">
            <div class="flex flex-col justify-between gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-500 text-white shadow-md shadow-amber-500/20 font-bold">
                        ⋯
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">
                            5. Sequências de Dezenas Consecutivas
                        </h2>
                        <p class="text-xs text-slate-500">
                            Presença e frequência de blocos sequenciais (2, 3 e 4+ dezenas seguidas) nos sorteios.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Cards de Ocorrência por Tamanho de Sequência --}}
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                    <span class="text-xs font-semibold text-slate-500">Sorteios com Sequência de 2+</span>
                    <p class="mt-1 text-2xl font-black text-amber-600">
                        {{ $consecutiveSequencesAnalysis['summary']['seq2_percentage'] ?? 0 }}%
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ $consecutiveSequencesAnalysis['summary']['seq2_count'] ?? 0 }} sorteios (praticamente 100%)
                    </p>
                </div>

                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                    <span class="text-xs font-semibold text-slate-500">Sorteios com Sequência de 3+</span>
                    <p class="mt-1 text-2xl font-black text-amber-600">
                        {{ $consecutiveSequencesAnalysis['summary']['seq3_percentage'] ?? 0 }}%
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ $consecutiveSequencesAnalysis['summary']['seq3_count'] ?? 0 }} sorteios continham trincas consecutivas
                    </p>
                </div>

                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                    <span class="text-xs font-semibold text-slate-500">Sorteios com Sequência de 4+</span>
                    <p class="mt-1 text-2xl font-black text-amber-600">
                        {{ $consecutiveSequencesAnalysis['summary']['seq4_percentage'] ?? 0 }}%
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ $consecutiveSequencesAnalysis['summary']['seq4_count'] ?? 0 }} sorteios continham 4 ou mais seguidas
                    </p>
                </div>
            </div>

            {{-- Listas das Sequências Mais Frequentes --}}
            <div class="grid gap-4 sm:grid-cols-3">
                {{-- Pares Consecutivos --}}
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">
                        Pares Consecutivos (Top)
                    </h3>
                    <div class="space-y-2">
                        @foreach ($consecutiveSequencesAnalysis['top_pairs_consecutive'] ?? [] as $seq => $freq)
                            <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-1.5 text-xs">
                                <span class="font-bold text-slate-800">{{ $seq }}</span>
                                <span class="font-semibold text-amber-600">{{ $freq }}x</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Trios Consecutivos --}}
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">
                        Trios Consecutivos (Top)
                    </h3>
                    <div class="space-y-2">
                        @foreach ($consecutiveSequencesAnalysis['top_trios_consecutive'] ?? [] as $seq => $freq)
                            <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-1.5 text-xs">
                                <span class="font-bold text-slate-800">{{ $seq }}</span>
                                <span class="font-semibold text-amber-600">{{ $freq }}x</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Quadras Consecutivas --}}
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">
                        Quadras Consecutivas (Top)
                    </h3>
                    <div class="space-y-2">
                        @foreach ($consecutiveSequencesAnalysis['top_quads_consecutive'] ?? [] as $seq => $freq)
                            <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-1.5 text-xs">
                                <span class="font-bold text-slate-800">{{ $seq }}</span>
                                <span class="font-semibold text-amber-600">{{ $freq }}x</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        {{-- 6. Ciclo de Dezenas --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 space-y-5">
            <div class="flex flex-col justify-between gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-pink-600 text-white shadow-md shadow-pink-600/20 font-bold">
                        ⟲
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">
                            6. Ciclo de Dezenas
                        </h2>
                        <p class="text-xs text-slate-500">
                            Análise de quantas dezenas faltam para que todos os 25 números sejam sorteados.
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="grid gap-4 sm:grid-cols-4">
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                    <span class="text-xs font-semibold text-slate-500">Progresso do Ciclo</span>
                    <p class="mt-1 text-2xl font-black text-pink-600">
                        {{ $decadesCycleAnalysis['drawn_count'] ?? 0 }} / 25
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Faltam {{ $decadesCycleAnalysis['missing_count'] ?? 25 }} dezenas para fechar.
                    </p>
                </div>
                
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                    <span class="text-xs font-semibold text-slate-500">Concursos no Ciclo Atual</span>
                    <p class="mt-1 text-2xl font-black text-slate-900">
                        {{ $decadesCycleAnalysis['contests_in_current_cycle'] ?? 0 }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Iniciado no concurso #{{ $decadesCycleAnalysis['started_at_contest'] ?? '—' }}
                    </p>
                </div>

                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                    <span class="text-xs font-semibold text-slate-500">Média para Fechar</span>
                    <p class="mt-1 text-2xl font-black text-slate-900">
                        {{ number_format($decadesCycleAnalysis['average_cycle_length'] ?? 0, 1, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        concursos em média por ciclo.
                    </p>
                </div>
                
                <div class="rounded-xl border border-slate-100 bg-pink-50/50 p-4">
                    <span class="text-xs font-semibold text-pink-900">Dezenas Restantes</span>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @forelse ($decadesCycleAnalysis['missing_numbers'] ?? [] as $num)
                            <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-pink-600 text-xs font-bold text-white shadow-sm shadow-pink-600/20">
                                {{ str_pad($num, 2, '0', STR_PAD_LEFT) }}
                            </span>
                        @empty
                            <span class="text-xs text-slate-500 font-semibold">O ciclo fechou no último concurso!</span>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="mt-6 rounded-xl border border-slate-100 overflow-hidden">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-100">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold w-32">Concurso</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Dezenas Sorteadas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($decadesCycleAnalysis['cycle_progression'] ?? [] as $progression)
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-4 py-3 font-semibold text-slate-900">#{{ $progression['contest_number'] }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($progression['drawn_numbers'] as $num)
                                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-md bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700">
                                                {{ str_pad($num, 2, '0', STR_PAD_LEFT) }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="px-4 py-4 text-center text-xs text-slate-500">Nenhum concurso computado para o ciclo atual.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 7. Atraso Atual das Dezenas --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 space-y-5">
            <div class="flex flex-col justify-between gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-orange-500 text-white shadow-md shadow-orange-500/20 font-bold">
                        ⏳
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">
                            7. Atraso Atual das Dezenas
                        </h2>
                        <p class="text-xs text-slate-500">
                            Há quantos concursos cada dezena não é sorteada (Top 10 mais atrasadas).
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
                @foreach (array_slice($currentDelayAnalysis ?? [], 0, 10) as $idx => $delayData)
                    <div class="flex flex-col items-center justify-center rounded-xl border border-slate-100 bg-slate-50 p-3 {{ $idx < 3 ? 'ring-2 ring-orange-500/30 bg-orange-50/30' : '' }}">
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-800 text-sm font-bold text-white shadow-md">
                            {{ str_pad($delayData['number'], 2, '0', STR_PAD_LEFT) }}
                        </span>
                        <span class="mt-2 text-xs font-bold {{ $idx < 3 ? 'text-orange-600' : 'text-slate-600' }}">
                            {{ $delayData['delay'] }} {{ $delayData['delay'] == 1 ? 'concurso' : 'concursos' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Estatísticas de Frequência, Pares/Trios e Repetições Históricas --}}
        <section>
            <livewire:lotofacil-statistics />
        </section>
    @endif
</div>
