<?php

use App\Models\Closing;
use App\Services\LotofacilStatisticsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Volt\Component;

new #[Layout('layouts.app', ['title' => 'Novo fechamento'])] class extends Component
{
    public string $name = '';

    public string $method = 'reduced'; // Valor inicial pode ser 'reduced' para testar

    public array $base_numbers = [];

    public ?array $statisticalReport = null;

    public ?int $target_contest_number = null;

    public ?int $suggestionSeed = null;

    public int $bet_size = 15;

    public int $planned_bets = 10;

    public bool $is_pool = false;

    public array $pool_participants = [];

    public function mount(): void
    {
        $this->target_contest_number = app(\App\Services\BaseNumbersSuggestionService::class)->nextContestNumber();

        $numbersQuery = request()->query('numbers');
        if ($numbersQuery && is_string($numbersQuery)) {
            $parsedNumbers = array_filter(array_map('intval', explode(',', $numbersQuery)), fn ($n) => $n >= 1 && $n <= 25);
            if (! empty($parsedNumbers)) {
                $this->setBaseNumbersFromResult($parsedNumbers);
            }
        }
    }

    #[On('numbersSelected')]
    public function setBaseNumbersFromResult(array $numbers, bool $isStatistical = false): void
    {
        $validNumbers = array_values(array_unique(array_filter(array_map('intval', $numbers), fn ($n) => $n >= 1 && $n <= 25)));
        sort($validNumbers);
        $this->base_numbers = $validNumbers;
        $this->resetValidation('base_numbers');
        
        if (! $isStatistical) {
            $this->statisticalReport = null;
        }
    }

    public function loadLastResultNumbers(): void
    {
        $service = app(LotofacilStatisticsService::class);
        $lastContestData = $service->getLastContestWithSum();
        if ($lastContestData && isset($lastContestData['result']['drawn_numbers'])) {
            $this->setBaseNumbersFromResult($lastContestData['result']['drawn_numbers']);
        }
    }

    public function generateStatisticalBaseNumbers(int $totalBase = 18, int $repetitions = 9, bool $vary = false): void
    {
        $service = app(\App\Services\BaseNumbersSuggestionService::class);

        // Sem variação, a sugestão é sempre a mesma; "Outra opção" avança a semente
        $this->suggestionSeed = $vary ? ($this->suggestionSeed ?? 0) + 1 : null;

        try {
            $suggestion = $service->suggest(
                $totalBase,
                $repetitions,
                $this->suggestionSeed,
                $service->previousBasesFor((int) Auth::id(), $this->target_contest_number, null)
            );
        } catch (\InvalidArgumentException $exception) {
            $this->addError('base_numbers', $exception->getMessage());

            return;
        }

        $this->setBaseNumbersFromResult($suggestion['numbers'], true);
        $this->statisticalReport = $suggestion['report'];
    }

    public string $guarantee = ''; // Este campo 'guarantee' é genérico, não o do reduced_parameters

    public string $budget = '';

    public string $notes = '';

    public bool $processing = false;

    // Parâmetros para geração equilibrada
    public ?int $min_even = null;
    public ?int $max_even = null;
    public ?int $min_sum = null;
    public ?int $max_sum = null;
    public ?int $min_primes = null;
    public ?int $max_primes = null;
    public ?int $min_fibonacci = null;
    public ?int $max_fibonacci = null;
    public ?int $min_repeated_last_draw = null;
    public ?int $max_repeated_last_draw = null;
    public ?int $min_score = null;
    public ?int $max_score = null;
    public ?int $min_hot = null;
    public ?int $max_hot = null;
    public ?int $min_neutral = null;
    public ?int $max_neutral = null;
    public ?int $min_cold = null;
    public ?int $max_cold = null;

    public bool $spread_bets = true;

    /** @var array<int|string, string|int|float> Peso por dezena (0 evita, 1 neutro, até 5) */
    public array $number_weights = [];

    // Novos parâmetros para sistema de roda
    public array $fixed_numbers = [];
    public array $variable_numbers = [];
    public ?int $wheel_size = null;

    // NOVOS PARÂMETROS PARA FECHAMENTO REDUZIDO
    public ?int $guarantee_hits = null;    // Acertos na base para garantia
    public ?int $guarantee_points = null;  // Pontos garantidos

    public function rules(): array
    {
        $rules = [
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'method' => [
                'required',
                'string',
                'in:integral,reduced,wheel,random,balanced',
            ],

            'target_contest_number' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'base_numbers' => [
                'required',
                'array',
                'between:15,25',
            ],

            'base_numbers.*' => [
                'required',
                'integer',
                'distinct',
                'between:1,25',
            ],

            'bet_size' => [
                'required',
                'integer',
                'between:15,25',
            ],

            'planned_bets' => [
                'required',
                'integer',
                'min:1',
            ],

            'guarantee' => [
                'nullable',
                'integer',
                'between:15,15',
            ],

            'budget' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'is_pool' => ['boolean'],

            'pool_participants' => ['array'],

            'pool_participants.*' => ['integer', 'exists:users,id'],
        ];

        // Regras condicionais para o método 'balanced'
        if ($this->method === 'balanced') {
            $rules['min_even'] = ['nullable', 'integer', 'min:0', 'max:15'];
            $rules['max_even'] = ['nullable', 'integer', 'min:0', 'max:15', 'gte:min_even'];
            $rules['min_sum'] = ['nullable', 'integer', 'min:15', 'max:300'];
            $rules['max_sum'] = ['nullable', 'integer', 'min:15', 'max:300', 'gte:min_sum'];
            $rules['min_primes'] = ['nullable', 'integer', 'min:0', 'max:9'];
            $rules['max_primes'] = ['nullable', 'integer', 'min:0', 'max:9', 'gte:min_primes'];
            $rules['min_fibonacci'] = ['nullable', 'integer', 'min:0', 'max:7'];
            $rules['max_fibonacci'] = ['nullable', 'integer', 'min:0', 'max:7', 'gte:min_fibonacci'];
            $rules['min_repeated_last_draw'] = ['nullable', 'integer', 'min:0', 'max:15'];
            $rules['max_repeated_last_draw'] = ['nullable', 'integer', 'min:0', 'max:15', 'gte:min_repeated_last_draw'];
            $rules['min_score'] = ['nullable', 'integer', 'min:0', 'max:1000'];
            $rules['max_score'] = ['nullable', 'integer', 'min:0', 'max:1000', 'gte:min_score'];
            $rules['min_hot'] = ['nullable', 'integer', 'min:0', 'max:15'];
            $rules['max_hot'] = ['nullable', 'integer', 'min:0', 'max:15', 'gte:min_hot'];
            $rules['min_neutral'] = ['nullable', 'integer', 'min:0', 'max:15'];
            $rules['max_neutral'] = ['nullable', 'integer', 'min:0', 'max:15', 'gte:min_neutral'];
            $rules['min_cold'] = ['nullable', 'integer', 'min:0', 'max:15'];
            $rules['max_cold'] = ['nullable', 'integer', 'min:0', 'max:15', 'gte:min_cold'];
            $rules['number_weights.*'] = ['nullable', 'numeric', 'min:0', 'max:5'];
        }

        // Regras condicionais para o método 'wheel'
        if ($this->method === 'wheel') {
            $rules['fixed_numbers'] = [
                'required',
                'array',
                'min:1',
                'max:' . ($this->bet_size - 1), // Pelo menos uma variável
            ];
            $rules['fixed_numbers.*'] = [
                'required',
                'integer',
                'distinct',
                'between:1,25',
                Rule::in($this->base_numbers), // Dezenas fixas devem estar no grupo-base
            ];
            $rules['variable_numbers'] = [
                'required',
                'array',
                'min:1',
                'max:' . (count($this->base_numbers) - count($this->fixed_numbers)), // Não pode exceder o restante do grupo-base
            ];
            $rules['variable_numbers.*'] = [
                'required',
                'integer',
                'distinct',
                'between:1,25',
                Rule::in($this->base_numbers), // Dezenas variáveis devem estar no grupo-base
                Rule::notIn($this->fixed_numbers), // Não pode estar nas fixas
            ];
            $rules['wheel_size'] = [
                'required',
                'integer',
                'min:1',
                'max:' . count($this->variable_numbers),
                'size:' . ($this->bet_size - count($this->fixed_numbers)), // fixed + wheel_size = bet_size
            ];
        }

        // NOVAS REGRAS CONDICIONAIS PARA O MÉTODO 'REDUCED'
        if ($this->method === 'reduced') {
            $rules['guarantee_hits'] = [
                'required',
                'integer',
                'min:' . $this->bet_size, // Deve ser pelo menos o tamanho da aposta
                'max:' . count($this->base_numbers), // Não pode exceder o grupo-base
            ];
            $rules['guarantee_points'] = [
                'required',
                'integer',
                'between:11,' . ($this->bet_size - 1), // Pontos garantidos entre 11 e (tamanho da aposta - 1)
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Informe um nome para o fechamento.',
            'name.max' => 'O nome não pode ultrapassar 255 caracteres.',

            'method.required' => 'Selecione o método do fechamento.',
            'method.in' => 'O método informado não é válido.',

            'base_numbers.required' => 'Selecione as dezenas do grupo-base.',
            'base_numbers.between' => 'O grupo-base deve conter entre 15 e 25 dezenas.',
            'base_numbers.*.distinct' => 'Não é permitido repetir dezenas no grupo-base.',
            'base_numbers.*.between' => 'As dezenas devem estar entre 1 e 25.',

            'bet_size.required' => 'Informe o tamanho de cada aposta.',
            'bet_size.between' => 'O tamanho da aposta deve estar entre 15 e 25.',

            'planned_bets.required' => 'Informe a quantidade planejada de apostas.',
            'planned_bets.min' => 'A quantidade planejada deve ser maior que zero.',

            'guarantee.between' => 'A garantia informada não é válida.',

            'budget.numeric' => 'O orçamento deve ser um valor numérico.',
            'budget.min' => 'O orçamento não pode ser negativo.',

            'notes.max' => 'As observações não podem ultrapassar 2.000 caracteres.',

            // Mensagens para os parâmetros de equilíbrio
            'min_even.min' => 'O mínimo de pares não pode ser negativo.',
            'min_even.max' => 'O mínimo de pares não pode exceder 15.',
            'max_even.min' => 'O máximo de pares não pode ser negativo.',
            'max_even.max' => 'O máximo de pares não pode exceder 15.',
            'max_even.gte' => 'O máximo de pares deve ser maior ou igual ao mínimo.',

            'min_sum.min' => 'A soma mínima não pode ser menor que 15.',
            'min_sum.max' => 'A soma mínima não pode exceder 300.',
            'max_sum.min' => 'A soma máxima não pode ser menor que 15.',
            'max_sum.max' => 'A soma máxima não pode exceder 300.',
            'max_sum.gte' => 'A soma máxima deve ser maior ou igual à soma mínima.',

            'min_primes.min' => 'O mínimo de primos não pode ser negativo.',
            'min_primes.max' => 'O mínimo de primos não pode exceder 9.',
            'max_primes.min' => 'O máximo de primos não pode ser negativo.',
            'max_primes.max' => 'O máximo de primos não pode exceder 9.',
            'max_primes.gte' => 'O máximo de primos deve ser maior ou igual ao mínimo.',

            'min_fibonacci.min' => 'O mínimo de Fibonacci não pode ser negativo.',
            'min_fibonacci.max' => 'O mínimo de Fibonacci não pode exceder 7.',
            'max_fibonacci.min' => 'O máximo de Fibonacci não pode ser negativo.',
            'max_fibonacci.max' => 'O máximo de Fibonacci não pode exceder 7.',
            'max_fibonacci.gte' => 'O máximo de Fibonacci deve ser maior ou igual ao mínimo.',

            // Mensagens para os parâmetros do sistema de roda
            'fixed_numbers.required' => 'Selecione as dezenas fixas.',
            'fixed_numbers.array' => 'As dezenas fixas devem ser uma lista.',
            'fixed_numbers.min' => 'Selecione pelo menos uma dezena fixa.',
            'fixed_numbers.max' => 'O número de dezenas fixas não pode ser maior que o tamanho da aposta menos 1.',
            'fixed_numbers.*.required' => 'A dezena fixa não pode ser vazia.',
            'fixed_numbers.*.distinct' => 'Não é permitido repetir dezenas fixas.',
            'fixed_numbers.*.between' => 'As dezenas fixas devem estar entre 1 e 25.',
            'fixed_numbers.*.in' => 'A dezena fixa :input não está no grupo-base.',

            'variable_numbers.required' => 'Selecione as dezenas variáveis.',
            'variable_numbers.array' => 'As dezenas variáveis devem ser uma lista.',
            'variable_numbers.min' => 'Selecione pelo menos uma dezena variável.',
            'variable_numbers.max' => 'O número de dezenas variáveis excede o restante do grupo-base.',
            'variable_numbers.*.required' => 'A dezena variável não pode ser vazia.',
            'variable_numbers.*.distinct' => 'Não é permitido repetir dezenas variáveis.',
            'variable_numbers.*.between' => 'As dezenas variáveis devem estar entre 1 e 25.',
            'variable_numbers.*.in' => 'A dezena variável :input não está no grupo-base.',
            'variable_numbers.*.not_in' => 'A dezena variável :input também está nas dezenas fixas.',

            'wheel_size.required' => 'Informe o tamanho da roda.',
            'wheel_size.integer' => 'O tamanho da roda deve ser um número inteiro.',
            'wheel_size.min' => 'O tamanho da roda deve ser de pelo menos 1.',
            'wheel_size.max' => 'O tamanho da roda não pode exceder o número de dezenas variáveis.',
            'wheel_size.size' => 'A soma das dezenas fixas e o tamanho da roda deve ser igual ao tamanho da aposta.',

            // NOVAS MENSAGENS PARA O MÉTODO 'REDUCED'
            'guarantee_hits.required' => 'Informe o número de acertos na base para garantia.',
            'guarantee_hits.integer' => 'O número de acertos na base para garantia deve ser um número inteiro.',
            'guarantee_hits.min' => 'O número de acertos na base para garantia deve ser pelo menos :min.',
            'guarantee_hits.max' => 'O número de acertos na base para garantia não pode exceder :max.',

            'guarantee_points.required' => 'Informe os pontos garantidos.',
            'guarantee_points.integer' => 'Os pontos garantidos devem ser um número inteiro.',
            'guarantee_points.between' => 'Os pontos garantidos devem estar entre :min e :max.',
        ];
    }

    public function toggleNumber(int $number): void
    {
        if ($number < 1 || $number > 25) {
            return;
        }

        if (in_array($number, $this->base_numbers, true)) {
            $this->base_numbers = array_values(
                array_filter(
                    $this->base_numbers,
                    fn (int $selectedNumber): bool => $selectedNumber !== $number
                )
            );

            // Remove dezenas fixas/variáveis se forem desmarcadas do grupo-base
            $this->fixed_numbers = array_values(array_filter($this->fixed_numbers, fn($n) => $n !== $number));
            $this->variable_numbers = array_values(array_filter($this->variable_numbers, fn($n) => $n !== $number));

            if ($this->bet_size > count($this->base_numbers)) {
                $this->bet_size = max(15, count($this->base_numbers));
            }

            $this->resetValidation('base_numbers');
            $this->resetValidation('fixed_numbers');
            $this->resetValidation('variable_numbers');

            return;
        }

        if (count($this->base_numbers) >= 25) {
            $this->addError(
                'base_numbers',
                'O grupo-base pode conter no máximo 25 dezenas.'
            );

            return;
        }

        $this->resetValidation('base_numbers');

        $this->base_numbers[] = $number;

        sort($this->base_numbers);
    }

    // Métodos para toggle de dezenas fixas/variáveis
    public function toggleFixedNumber(int $number): void
    {
        if (!in_array($number, $this->base_numbers, true)) {
            $this->addError('fixed_numbers', "A dezena {$number} não está no grupo-base.");
            return;
        }

        if (in_array($number, $this->fixed_numbers, true)) {
            $this->fixed_numbers = array_values(array_filter($this->fixed_numbers, fn($n) => $n !== $number));
        } elseif (!in_array($number, $this->variable_numbers, true)) { // Não pode ser fixa e variável ao mesmo tempo
            $this->fixed_numbers[] = $number;
            sort($this->fixed_numbers);
        }
        $this->resetValidation('fixed_numbers');
        $this->resetValidation('variable_numbers');
        $this->adjustPlannedBets();
    }

    public function toggleVariableNumber(int $number): void
    {
        if (!in_array($number, $this->base_numbers, true)) {
            $this->addError('variable_numbers', "A dezena {$number} não está no grupo-base.");
            return;
        }

        if (in_array($number, $this->variable_numbers, true)) {
            $this->variable_numbers = array_values(array_filter($this->variable_numbers, fn($n) => $n !== $number));
        } elseif (!in_array($number, $this->fixed_numbers, true)) { // Não pode ser fixa e variável ao mesmo tempo
            $this->variable_numbers[] = $number;
            sort($this->variable_numbers);
        }
        $this->resetValidation('fixed_numbers');
        $this->resetValidation('variable_numbers');
        $this->adjustPlannedBets();
    }

    public function clearNumbers(): void
    {
        $this->base_numbers = [];
        $this->bet_size = 15;
        $this->fixed_numbers = [];
        $this->variable_numbers = [];
        $this->wheel_size = null;
        $this->guarantee_hits = null; // Limpar também os novos campos
        $this->guarantee_points = null; // Limpar também os novos campos
        $this->is_pool = false;
        $this->pool_participants = [];

        $this->resetValidation('base_numbers');
        $this->resetValidation('fixed_numbers');
        $this->resetValidation('variable_numbers');
        $this->resetValidation('wheel_size');
        $this->adjustPlannedBets();
        $this->resetValidation('guarantee_hits'); // Resetar validação
        $this->resetValidation('guarantee_points'); // Resetar validação
        $this->resetValidation('pool_participants');
    }

    #[Computed]
    public function suggestedBetsStats(): array
    {
        $baseCount = count($this->base_numbers);
        $betSize = (int) $this->bet_size;

        if ($baseCount < $betSize) {
            return ['min' => 1, 'ideal' => 1, 'full' => 1];
        }

        $full = \App\Services\Betting\Math\Combinatorics::countCombinations($baseCount, $betSize);

        if ($this->method === 'integral') {
            return ['min' => $full, 'ideal' => $full, 'full' => $full];
        }

        if ($this->method === 'reduced') {
            $points = (int) ($this->guarantee_points ?: 14);
            $hits = (int) ($this->guarantee_hits ?: 15);
            
            $pointsCombinations = \App\Services\Betting\Math\Combinatorics::countCombinations($betSize, $points);
            $basePointsCombinations = \App\Services\Betting\Math\Combinatorics::countCombinations($baseCount, $points);
            
            $min = $pointsCombinations > 0 ? max(1, (int) ceil($basePointsCombinations / $pointsCombinations)) : 1;
            
            $ideal = min($full, $min * 3);
            
            return ['min' => $min, 'ideal' => $ideal, 'full' => $full];
        }

        if ($this->method === 'wheel') {
            $fixedCount = count($this->fixed_numbers);
            $variableCount = count($this->variable_numbers);
            
            if ($fixedCount >= $betSize || $variableCount === 0) {
                return ['min' => 1, 'ideal' => 1, 'full' => 1];
            }
            
            $neededVariable = $betSize - $fixedCount;
            $wheelFull = \App\Services\Betting\Math\Combinatorics::countCombinations($variableCount, $neededVariable);
            
            return ['min' => 1, 'ideal' => max(1, (int) ceil($wheelFull / 2)), 'full' => $wheelFull];
        }

        // Aleatório ou Equilibrado
        return ['min' => 1, 'ideal' => min(100, $full), 'full' => $full];
    }

    public function updatedMethod(): void
    {
        $this->adjustPlannedBets();
    }

    public function updatedBetSize(): void
    {
        $this->adjustPlannedBets();
    }

    private function adjustPlannedBets(): void
    {
        $stats = $this->suggestedBetsStats();
        if ($this->planned_bets < $stats['min']) {
            $this->planned_bets = $stats['min'];
        } elseif ($this->planned_bets > $stats['full']) {
            $this->planned_bets = $stats['full'];
        }
        
        if ($this->method === 'integral') {
            $this->planned_bets = $stats['full'];
        }
    }

    public function selectRandomNumbers(): void
    {
        $smartRandomBetService = app(\App\Services\SmartRandomBetService::class);
        $this->base_numbers = $smartRandomBetService->generateSmartBase(20);

        sort($this->base_numbers);

        $this->bet_size = 15;
        $this->fixed_numbers = [];
        $this->variable_numbers = [];
        $this->wheel_size = null;
        $this->guarantee_hits = null; // Limpar também os novos campos
        $this->guarantee_points = null; // Limpar também os novos campos

        $this->resetValidation('base_numbers');
        $this->resetValidation('fixed_numbers');
        $this->resetValidation('variable_numbers');
        $this->resetValidation('wheel_size');
        $this->resetValidation('guarantee_hits'); // Resetar validação
        $this->resetValidation('guarantee_points'); // Resetar validação
    }

    public function save(): void
    {
        $this->processing = true;

        try {
            $this->validate();

            if ($this->bet_size > count($this->base_numbers)) {
                $this->addError(
                    'bet_size',
                    'O tamanho da aposta não pode ser maior que o grupo-base.'
                );

                return;
            }

            // Validações manuais para o método 'wheel'
            if ($this->method === 'wheel') {
                // 1. Dezenas fixas devem estar no grupo-base
                foreach ($this->fixed_numbers as $number) {
                    if (!in_array($number, $this->base_numbers, true)) {
                        $this->addError('fixed_numbers', "A dezena fixa {$number} não está no grupo-base.");
                        return;
                    }
                }

                // 2. Dezenas variáveis devem estar no grupo-base
                foreach ($this->variable_numbers as $number) {
                    if (!in_array($number, $this->base_numbers, true)) {
                        $this->addError('variable_numbers', "A dezena variável {$number} não está no grupo-base.");
                        return;
                    }
                }

                // 3. Dezenas variáveis não podem estar nas dezenas fixas
                foreach ($this->variable_numbers as $number) {
                    if (in_array($number, $this->fixed_numbers, true)) {
                        $this->addError('variable_numbers', "A dezena variável {$number} também está nas dezenas fixas.");
                        return;
                    }
                }
            }

            // Validações manuais para o método 'reduced'
            if ($this->method === 'reduced') {
                if ($this->guarantee_hits !== null && $this->guarantee_points !== null) {
                    if ($this->guarantee_points >= $this->bet_size) {
                        $this->addError(
                            'guarantee_points',
                            'Os pontos garantidos devem ser menores que o tamanho da aposta.'
                        );
                        return;
                    }
                    if ($this->guarantee_hits < $this->bet_size) {
                        $this->addError(
                            'guarantee_hits',
                            'O número de acertos na base para garantia deve ser maior ou igual ao tamanho da aposta.'
                        );
                        return;
                    }
                    if ($this->guarantee_hits > count($this->base_numbers)) {
                        $this->addError(
                            'guarantee_hits',
                            'O número de acertos na base para garantia não pode ser maior que o grupo-base.'
                        );
                        return;
                    }
                }
            }


            $parameters = null;
            if ($this->method === 'balanced') {
                $parameters = [];
                if ($this->min_even !== null && $this->max_even !== null) {
                    $parameters['even_odd_balance'] = [(int) $this->min_even, (int) $this->max_even];
                }
                if ($this->min_sum !== null && $this->max_sum !== null) {
                    $parameters['sum_range'] = [(int) $this->min_sum, (int) $this->max_sum];
                }
                if ($this->min_primes !== null && $this->max_primes !== null) {
                    $parameters['primes_count'] = [(int) $this->min_primes, (int) $this->max_primes];
                }
                if ($this->min_fibonacci !== null && $this->max_fibonacci !== null) {
                    $parameters['fibonacci_count'] = [(int) $this->min_fibonacci, (int) $this->max_fibonacci];
                }
                if ($this->min_repeated_last_draw !== null && $this->max_repeated_last_draw !== null) {
                    $parameters['repeated_last_draw'] = [(int) $this->min_repeated_last_draw, (int) $this->max_repeated_last_draw];
                }
                if ($this->min_score !== null && $this->max_score !== null) {
                    $parameters['score_range'] = [(int) $this->min_score, (int) $this->max_score];
                }
                $tempDist = [];
                if ($this->min_hot !== null && $this->max_hot !== null) {
                    $tempDist['hot'] = [(int) $this->min_hot, (int) $this->max_hot];
                }
                if ($this->min_neutral !== null && $this->max_neutral !== null) {
                    $tempDist['neutral'] = [(int) $this->min_neutral, (int) $this->max_neutral];
                }
                if ($this->min_cold !== null && $this->max_cold !== null) {
                    $tempDist['cold'] = [(int) $this->min_cold, (int) $this->max_cold];
                }
                if (! empty($tempDist)) {
                    $parameters['temperature_distribution'] = $tempDist;
                }
                if ($this->spread_bets) {
                    $parameters['spread_bets'] = true;
                }
                $weights = [];
                foreach ($this->number_weights as $number => $weight) {
                    if (in_array((int) $number, $this->base_numbers, true) && $weight !== '' && $weight !== null && (float) $weight !== 1.0) {
                        $weights[(int) $number] = (float) $weight;
                    }
                }
                if ($weights !== []) {
                    $parameters['number_weights'] = $weights;
                }
                if (empty($parameters)) {
                    $parameters = null;
                }
            } elseif ($this->method === 'wheel') {
                $parameters = [];
                if (!empty($this->fixed_numbers)) {
                    $parameters['fixed_numbers'] = $this->fixed_numbers;
                }
                if (!empty($this->variable_numbers)) {
                    $parameters['variable_numbers'] = $this->variable_numbers;
                }
                if ($this->wheel_size !== null) {
                    $parameters['wheel_size'] = (int) $this->wheel_size;
                }
                if (empty($parameters)) {
                    $parameters = null;
                }
            } elseif ($this->method === 'reduced') { // NOVO: Lógica para salvar parâmetros do fechamento reduzido
                $parameters = [];
                if ($this->guarantee_hits !== null) {
                    $parameters['reduced_parameters']['guarantee_hits'] = (int) $this->guarantee_hits;
                }
                if ($this->guarantee_points !== null) {
                    $parameters['reduced_parameters']['guarantee_points'] = (int) $this->guarantee_points;
                }
                if (empty($parameters['reduced_parameters'])) {
                    $parameters = null;
                }
            }

            $closing = Closing::create([
                'user_id' => Auth::id(),
                'name' => $this->name,
                'target_contest_number' => $this->target_contest_number,
                'method' => $this->method,
                'base_numbers' => $this->base_numbers,
                'bet_size' => $this->bet_size,
                'planned_bets' => $this->planned_bets,
                'guarantee' => $this->guarantee !== ''
                    ? (int) $this->guarantee
                    : null,
                'budget' => $this->budget !== ''
                    ? $this->budget
                    : null,
                'parameters' => $parameters,
                'status' => 'draft',
                'notes' => $this->notes !== ''
                    ? $this->notes
                    : null,
            ]);

            if ($this->is_pool && !empty($this->pool_participants)) {
                $closing->sharedWith()->sync($this->pool_participants);
            }

            session()->flash(
                'success',
                "Fechamento {$closing->id} criado como rascunho."
            );

            $this->redirectRoute('closings.index');
        } finally {
            $this->processing = false;
        }
    }

    public function with(): array
    {
        $service = app(LotofacilStatisticsService::class);
        $temperatures = $service->getNumberTemperatureClassification(20);
        $lastContestStats = $service->getLastContestFullStatistics();

        // Dezenas que não saíram no último concurso, da mais atrasada para a menos atrasada
        $delayedNumbers = array_values(array_filter(
            $service->getCurrentDelayAnalysis(),
            fn (array $item): bool => $item['delay'] > 0
        ));

        return [
            'numberTemperatures' => $temperatures,
            'lastContestStats' => $lastContestStats,
            'lastDrawnNumbers' => $lastContestStats['drawn_numbers'] ?? [],
            'delayedNumbers' => $delayedNumbers,
            // Dezenas que ainda não saíram no ciclo atual (faltam para fechá-lo)
            'cycleMissingNumbers' => $service->getDecadesCycleAnalysis()['missing_numbers'] ?? [],
            'friends' => Auth::user()->friends(),
        ];
    }
};
?>

<div class="mx-auto max-w-7xl space-y-6">
    <section class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
        <div class="mb-3 flex items-center gap-2 text-sm text-slate-400">
            <a
                href="{{ route('dashboard') }}"
                class="transition hover:text-indigo-600"
            >
                Dashboard
            </a>

            <span>/</span>

            <a
                href="{{ route('closings.index') }}"
                class="transition hover:text-indigo-600"
            >
                Fechamentos
            </a>

            <span>/</span>

            <span class="font-medium text-slate-700">
                Novo fechamento
            </span>
        </div>

        <div class="inline-flex items-center gap-2 rounded-full border border-indigo-100 bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">
            <span class="h-1.5 w-1.5 rounded-full bg-indigo-500"></span>
            Configuração de fechamento
        </div>

        <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900">
            Novo fechamento
        </h1>

        <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500 sm:text-base">
            Defina o grupo-base e os parâmetros que serão utilizados em um futuro fechamento.
        </p>
    </section>

    <div class="grid gap-6 xl:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-2 sm:p-6">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                <div>
                    <h2 class="text-base font-bold text-slate-900">
                        Grupo-base
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Selecione entre 15 e 25 dezenas para formar o grupo-base.
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <span class="rounded-full bg-indigo-50 px-3 py-1.5 text-sm font-bold text-indigo-700">
                        {{ count($base_numbers) }}/25
                    </span>

                    <button
                        type="button"
                        wire:click="clearNumbers"
                        wire:loading.attr="disabled"
                        class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        Limpar
                    </button>
                </div>
            </div>

            {{-- Painel de Estatísticas do Último Concurso para Consulta --}}
            @if ($lastContestStats)
                <div class="mt-4 rounded-xl border border-indigo-100 bg-gradient-to-r from-indigo-50/70 via-slate-50 to-emerald-50/50 p-3.5 text-xs text-slate-700">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-indigo-100/70 pb-2 mb-2.5">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center gap-1 rounded-md bg-indigo-600 px-2 py-0.5 text-[11px] font-bold text-white shadow-sm">
                                Concurso {{ $lastContestStats['contest_number'] }}
                            </span>
                            @if ($lastContestStats['draw_date'])
                                <span class="text-slate-500 font-medium">({{ $lastContestStats['draw_date'] }})</span>
                            @endif
                        </div>

                        <span class="text-[11px] font-semibold text-slate-500">
                            Referência para planejamento do fechamento
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-6">
                        {{-- Soma --}}
                        <div class="rounded-lg bg-white/90 p-2 border border-slate-200/60 shadow-2xs">
                            <span class="text-[10px] font-medium text-slate-400 block uppercase tracking-wider">Soma Total</span>
                            <span class="text-sm font-bold text-slate-900">{{ $lastContestStats['sum'] }}</span>
                            <span class="text-[10px] text-slate-500 block">pontos</span>
                        </div>

                        {{-- Par / Ímpar --}}
                        <div class="rounded-lg bg-white/90 p-2 border border-slate-200/60 shadow-2xs">
                            <span class="text-[10px] font-medium text-slate-400 block uppercase tracking-wider">Par / Ímpar</span>
                            <span class="text-sm font-bold text-slate-900">{{ $lastContestStats['evens'] }}P / {{ $lastContestStats['odds'] }}I</span>
                            <span class="text-[10px] text-slate-500 block">proporção</span>
                        </div>

                        {{-- Repetições do Anterior --}}
                        <div class="rounded-lg bg-white/90 p-2 border border-slate-200/60 shadow-2xs">
                            <span class="text-[10px] font-medium text-slate-400 block uppercase tracking-wider">Repetições</span>
                            <span class="text-sm font-bold text-indigo-700">
                                {{ $lastContestStats['repeated_from_previous'] !== null ? $lastContestStats['repeated_from_previous'].' dezenas' : 'N/A' }}
                            </span>
                            <span class="text-[10px] text-slate-500 block">do conc. anterior</span>
                        </div>

                        {{-- Primos --}}
                        <div class="rounded-lg bg-white/90 p-2 border border-slate-200/60 shadow-2xs">
                            <span class="text-[10px] font-medium text-slate-400 block uppercase tracking-wider">Primos</span>
                            <span class="text-sm font-bold text-slate-900">{{ $lastContestStats['primes'] }}</span>
                            <span class="text-[10px] text-slate-500 block">de 9 possíveis</span>
                        </div>

                        {{-- Fibonacci --}}
                        <div class="rounded-lg bg-white/90 p-2 border border-slate-200/60 shadow-2xs">
                            <span class="text-[10px] font-medium text-slate-400 block uppercase tracking-wider">Fibonacci</span>
                            <span class="text-sm font-bold text-slate-900">{{ $lastContestStats['fibonacci'] }}</span>
                            <span class="text-[10px] text-slate-500 block">de 7 possíveis</span>
                        </div>

                        {{-- Moldura / Centro --}}
                        <div class="rounded-lg bg-white/90 p-2 border border-slate-200/60 shadow-2xs">
                            <span class="text-[10px] font-medium text-slate-400 block uppercase tracking-wider">Moldura / Centro</span>
                            <span class="text-sm font-bold text-slate-900">{{ $lastContestStats['frame'] }}M / {{ $lastContestStats['center'] }}C</span>
                            <span class="text-[10px] text-slate-500 block">distribuição</span>
                        </div>
                    </div>

                    {{-- Dezenas com atraso --}}
                    @if (! empty($delayedNumbers))
                        <div class="mt-3 border-t border-indigo-100/70 pt-2.5">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span class="text-[10px] font-medium text-slate-400 uppercase tracking-wider">Dezenas com atraso</span>
                                <span class="text-[10px] text-slate-400">(concursos sem sair, do maior para o menor)</span>
                            </div>
                            <div class="mt-1.5 flex flex-wrap gap-1.5">
                                @foreach ($delayedNumbers as $item)
                                    @php
                                        $delayColor = match (true) {
                                            $item['delay'] >= 3 => 'bg-rose-100 text-rose-700 border-rose-200',
                                            $item['delay'] === 2 => 'bg-amber-100 text-amber-700 border-amber-200',
                                            default => 'bg-slate-100 text-slate-600 border-slate-200',
                                        };
                                        $pendingCycle = in_array($item['number'], $cycleMissingNumbers, true);
                                    @endphp
                                    <span
                                        data-delayed-number="{{ $item['number'] }}"
                                        @if ($pendingCycle) data-cycle-pending="true" @endif
                                        @class([
                                            'inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-[11px] font-bold',
                                            $delayColor,
                                            'ring-2 ring-indigo-500 ring-offset-1' => $pendingCycle,
                                        ])
                                        title="Dezena {{ sprintf('%02d', $item['number']) }}: {{ $item['delay'] }} {{ $item['delay'] === 1 ? 'concurso' : 'concursos' }} sem sair{{ $pendingCycle ? ' · falta para fechar o ciclo' : '' }}"
                                    >
                                        {{ str_pad($item['number'], 2, '0', STR_PAD_LEFT) }}
                                        <span class="font-medium opacity-70">{{ $item['delay'] }}</span>
                                    </span>
                                @endforeach
                            </div>
                            @if (! empty($cycleMissingNumbers))
                                <div class="mt-2 flex flex-wrap items-center gap-1.5 text-[10px] text-slate-500">
                                    <span class="inline-block h-3.5 w-5 rounded-md bg-white ring-2 ring-indigo-500 ring-offset-1"></span>
                                    Borda: dezena que ainda não saiu no ciclo atual
                                    ({{ count($cycleMissingNumbers) }} {{ count($cycleMissingNumbers) === 1 ? 'dezena falta' : 'dezenas faltam' }} para fechá-lo)
                                </div>
                            @endif
                            <p class="mt-1.5 text-[10px] leading-4 text-slate-400">
                                Referência descritiva: o sorteio não tem memória e uma dezena atrasada, ou que falta para fechar o ciclo, não tem mais chance de sair.
                            </p>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Legenda da marca de dezenas do último concurso --}}
            @if (! empty($lastDrawnNumbers))
                <div class="mt-4 flex items-center gap-2 text-[11px] text-slate-500">
                    <span class="inline-block h-1 w-4 rounded-full bg-emerald-500"></span>
                    Sorteada no último concurso ({{ $lastContestStats['contest_number'] }})
                </div>
            @endif

            <div class="mt-6 grid grid-cols-5 gap-2 sm:grid-cols-8 md:grid-cols-10">
                @foreach (range(1, 25) as $number)
                    @php
                        $selected = in_array($number, $base_numbers, true);
                        $tempInfo = $numberTemperatures[$number] ?? ['temperature' => 'neutral', 'recent_count' => 0, 'delay' => 0];
                        $temp = $tempInfo['temperature'];
                        $wasDrawnLast = in_array($number, $lastDrawnNumbers, true);
                    @endphp

                    <button
                        type="button"
                        wire:key="closing-number-{{ $number }}"
                        wire:click="toggleNumber({{ $number }})"
                        @if ($wasDrawnLast) data-last-drawn="true" @endif
                        title="Dezena {{ sprintf('%02d', $number) }}{{ $wasDrawnLast ? ' (saiu no último concurso)' : '' }} - {{ $temp === 'hot' ? 'Quente (Saiu '.$tempInfo['recent_count'].'x nos ultimos 20 concursos)' : ($temp === 'cold' ? 'Fria (Atrasada ou poucas saídas recentes)' : 'Neutra / Media') }}"
                        @class([
                            'relative flex aspect-square flex-col items-center justify-center rounded-xl border text-sm font-bold transition focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2',
                            'border-indigo-600 bg-indigo-600 text-white shadow-md shadow-indigo-600/20' => $selected,
                            'border-slate-200 bg-slate-50 text-slate-700 hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700' => ! $selected,
                        ])
                    >
                        {{-- Indicador visual de temperatura com ícones SVG --}}
                        <span class="absolute top-1 right-1 flex">
                            @if ($temp === 'hot')
                                <svg class="h-3 w-3 text-amber-500 drop-shadow-xs" viewBox="0 0 20 20" fill="currentColor" title="Dezena Quente">
                                    <path fill-rule="evenodd" d="M12.395 2.553a1 1 0 00-1.45-.385c-.345.23-.614.558-.822.88-.527.82-1.124 1.93-1.64 3.12a20.08 20.08 0 01-1.393 2.748c-.5.845-.964 1.57-1.353 2.052a5.75 5.75 0 00-.737 1.258A6.002 6.002 0 0010 18a6.002 6.002 0 005.894-4.873c.07-.37.106-.75.106-1.127 0-1.197-.333-2.316-.913-3.268a15.733 15.733 0 00-1.89-2.544 19.86 19.86 0 00-.802-.835zM10 16a4 4 0 01-3.92-3.178c.036-.08.08-.16.13-.24.32-.51.72-1.17 1.18-1.95A18.09 18.09 0 008.66 8.01c.42-.98.88-1.87 1.34-2.58.3-.06.6.01.83.21.36.31.75.7 1.15 1.17.48.56.96 1.23 1.38 1.99.45.81.79 1.69.79 2.61A4.002 4.002 0 0110 16z" clip-rule="evenodd" />
                                </svg>
                            @elseif ($temp === 'cold')
                                <svg class="h-3 w-3 text-sky-400 drop-shadow-xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" title="Dezena Fria">
                                    <line x1="12" y1="2" x2="12" y2="22"></line>
                                    <line x1="2" y1="12" x2="22" y2="12"></line>
                                    <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line>
                                    <line x1="19.07" y1="4.93" x2="4.93" y2="19.07"></line>
                                </svg>
                            @endif
                        </span>

                        <span>{{ str_pad($number, 2, '0', STR_PAD_LEFT) }}</span>

                        {{-- Marca inferior: dezena sorteada no último concurso --}}
                        @if ($wasDrawnLast)
                            <span class="absolute bottom-1.5 left-1/2 h-1 w-4 -translate-x-1/2 rounded-full bg-emerald-500 ring-1 ring-white/70"></span>
                        @endif
                    </button>
                @endforeach
            </div>

            {{-- Painel de Relevância / Temperatura do Grupo Base Selecionado --}}
            @php
                $hotCount = 0;
                $neutralCount = 0;
                $coldCount = 0;
                $repeatedLastDrawCount = 0;
                $lastDrawn = app(\App\Services\LotofacilStatisticsService::class)->getLastContestWithSum()['result']['drawn_numbers'] ?? [];
                
                foreach ($base_numbers as $num) {
                    $t = $numberTemperatures[$num]['temperature'] ?? 'neutral';
                    if ($t === 'hot') $hotCount++;
                    elseif ($t === 'cold') $coldCount++;
                    else $neutralCount++;
                    
                    if (in_array($num, $lastDrawn)) {
                        $repeatedLastDrawCount++;
                    }
                }
            @endphp

            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50/70 p-3 text-xs">
                <div class="flex items-center gap-1.5 font-medium text-slate-600">
                    <span class="font-semibold text-slate-800">Composição do Grupo:</span>
                    <span>{{ count($base_numbers) }} dezenas selecionadas</span>
                    @if(count($lastDrawn) > 0)
                        <span class="text-slate-300">|</span>
                        <span class="text-indigo-600 font-semibold">{{ $repeatedLastDrawCount }} repetidas do último sorteio</span>
                    @endif
                </div>

                <div class="flex items-center gap-3">
                    <div class="flex items-center gap-1.5 rounded-lg bg-amber-100/70 px-2.5 py-1 font-semibold text-amber-800 border border-amber-200/50">
                        <svg class="h-3.5 w-3.5 text-amber-500" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M12.395 2.553a1 1 0 00-1.45-.385c-.345.23-.614.558-.822.88-.527.82-1.124 1.93-1.64 3.12a20.08 20.08 0 01-1.393 2.748c-.5.845-.964 1.57-1.353 2.052a5.75 5.75 0 00-.737 1.258A6.002 6.002 0 0010 18a6.002 6.002 0 005.894-4.873c.07-.37.106-.75.106-1.127 0-1.197-.333-2.316-.913-3.268a15.733 15.733 0 00-1.89-2.544 19.86 19.86 0 00-.802-.835zM10 16a4 4 0 01-3.92-3.178c.036-.08.08-.16.13-.24.32-.51.72-1.17 1.18-1.95A18.09 18.09 0 008.66 8.01c.42-.98.88-1.87 1.34-2.58.3-.06.6.01.83.21.36.31.75.7 1.15 1.17.48.56.96 1.23 1.38 1.99.45.81.79 1.69.79 2.61A4.002 4.002 0 0110 16z" clip-rule="evenodd" />
                        </svg>
                        <span>{{ $hotCount }} Quentes</span>
                    </div>

                    <div class="flex items-center gap-1.5 rounded-lg bg-slate-200/60 px-2.5 py-1 font-semibold text-slate-700 border border-slate-300/50">
                        <svg class="h-3.5 w-3.5 text-slate-500" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v1.07A7.002 7.002 0 0116.93 11H18a1 1 0 110 2h-1.07A7.002 7.002 0 0111 18.93V20a1 1 0 11-2 0v-1.07A7.002 7.002 0 013.07 13H2a1 1 0 110-2h1.07A7.002 7.002 0 019 5.07V4a1 1 0 011-1zm0 4a5 5 0 100 10 5 5 0 000-10z" clip-rule="evenodd" />
                        </svg>
                        <span>{{ $neutralCount }} Médias</span>
                    </div>

                    <div class="flex items-center gap-1.5 rounded-lg bg-sky-100/70 px-2.5 py-1 font-semibold text-sky-800 border border-sky-200/50">
                        <svg class="h-3.5 w-3.5 text-sky-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="2" x2="12" y2="22"></line>
                            <line x1="2" y1="12" x2="22" y2="12"></line>
                            <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line>
                            <line x1="19.07" y1="4.93" x2="4.93" y2="19.07"></line>
                        </svg>
                        <span>{{ $coldCount }} Frias</span>
                    </div>
                </div>
            </div>

            @error('base_numbers')
                <p class="mt-4 text-sm font-medium text-rose-600">
                    {{ $message }}
                </p>
            @enderror

            <div class="mt-6 flex flex-wrap justify-end gap-3">
                {{-- Botão de Sugestão Estatística Avançada --}}
                <div x-data="{ open: false, totalBase: 18, repetitions: 9 }" x-effect="repetitions = Math.min(Math.max(Number(repetitions), Math.max(0, Number(totalBase) - 10)), Math.min(15, Number(totalBase)))" class="relative">
                    <button
                        type="button"
                        @click="open = !open"
                        wire:loading.attr="disabled"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-100 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <svg class="h-4 w-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                        Sugerir por Análise Estatística
                    </button>

                    {{-- Popover com os parâmetros --}}
                    <div
                        x-show="open"
                        @click.outside="open = false"
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="transform opacity-0 scale-95"
                        x-transition:enter-end="transform opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-75"
                        x-transition:leave-start="transform opacity-100 scale-100"
                        x-transition:leave-end="transform opacity-0 scale-95"
                        class="absolute right-0 z-30 mt-2 w-80 rounded-2xl border border-emerald-100 bg-white p-5 shadow-xl"
                        style="display: none;"
                    >
                        <div class="border-b border-slate-100 pb-3">
                            <h3 class="text-sm font-bold text-slate-800">
                                Parâmetros do Grupo Estatístico
                            </h3>
                            <p class="text-xs text-slate-500">
                                Considera as repetições do último concurso, a frequência recente, o atraso, o ciclo, a paridade e a moldura/centro.
                            </p>
                        </div>

                        <div class="mt-4 space-y-4">
                            <div>
                                <div class="flex justify-between text-xs font-semibold text-slate-700">
                                    <span>Tamanho da Base:</span>
                                    <span class="text-emerald-700 font-bold" x-text="totalBase + ' dezenas'"></span>
                                </div>
                                <input
                                    type="range"
                                    min="15"
                                    max="25"
                                    step="1"
                                    x-model="totalBase"
                                    class="mt-1.5 w-full h-1.5 bg-slate-200 rounded-lg appearance-none cursor-pointer accent-emerald-600"
                                >
                            </div>

                            <div>
                                <div class="flex justify-between text-xs font-semibold text-slate-700">
                                    <span>Repetições do Último:</span>
                                    <span class="text-indigo-700 font-bold" x-text="repetitions + ' dezenas'"></span>
                                </div>
                                <input
                                    type="range"
                                    :min="Math.max(0, totalBase - 10)"
                                    :max="Math.min(15, totalBase)"
                                    step="1"
                                    x-model="repetitions"
                                    class="mt-1.5 w-full h-1.5 bg-slate-200 rounded-lg appearance-none cursor-pointer accent-indigo-600"
                                >
                            </div>

                            <button
                                type="button"
                                @click="$wire.generateStatisticalBaseNumbers(Number(totalBase), Number(repetitions), false); open = false;"
                                class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-emerald-600 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700"
                            >
                                Aplicar Sugestão
                            </button>
                            <p class="text-[11px] leading-4 text-slate-500">
                                A sugestão é sempre a mesma para os mesmos dados. Depois de aplicar, "Outra opção" no relatório monta outro grupo ao acaso, que pode incluir as menos indicadas.
                            </p>
                        </div>
                    </div>
                </div>

                <button
                    type="button"
                    wire:click="loadLastResultNumbers"
                    wire:loading.attr="disabled"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-sm font-semibold text-indigo-700 shadow-sm transition hover:border-indigo-300 hover:bg-indigo-100 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    Usar último resultado (15 dezenas)
                </button>

                <button
                    type="button"
                    wire:click="selectRandomNumbers"
                    wire:loading.attr="disabled"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <svg
                        class="h-4 w-4"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004 12c0 2.972 1.154 5.667 3.034 7.75M20 20v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                        />
                    </svg>

                    Selecionar 20 aleatórias
                </button>
            </div>

            @if($statisticalReport)
                <div class="mt-6 w-full rounded-2xl border border-emerald-100 bg-emerald-50/50 p-5">
                    <h3 class="flex items-center gap-2 text-sm font-bold text-emerald-800 mb-3">
                        <svg class="h-5 w-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                        Relatório da Geração Estatística
                    </h3>
                    <p class="text-sm text-slate-600 mb-4">
                        A seleção das <strong>{{ $statisticalReport['total_base'] }} dezenas</strong> foi baseada nos seguintes critérios estatísticos:
                    </p>
                    @if (! empty($statisticalReport['criteria']['previous']))
                        <p class="mb-4 rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-medium text-indigo-800">
                            {{ $statisticalReport['criteria']['previous'] }}
                            @if (! empty($statisticalReport['prioritized_numbers']))
                                Dezenas priorizadas:
                                {{ collect($statisticalReport['prioritized_numbers'])->map(fn ($n) => str_pad($n, 2, '0', STR_PAD_LEFT))->implode(', ') }}.
                            @endif
                        </p>
                    @endif

                    <div class="mb-4 flex flex-wrap items-center gap-3 text-xs text-slate-500">
                        <span>
                            {{ ($statisticalReport['seed'] ?? null) === null ? 'Sugestão padrão (sem variação).' : 'Opção '.($statisticalReport['seed'] + 1).' (semente '.$statisticalReport['seed'].').' }}
                        </span>
                        <button
                            type="button"
                            wire:click="generateStatisticalBaseNumbers({{ (int) $statisticalReport['requested_total_base'] }}, {{ (int) $statisticalReport['requested_repetitions'] }}, true)"
                            class="inline-flex items-center rounded-lg border border-emerald-300 bg-white px-2.5 py-1 font-semibold text-emerald-700 hover:bg-emerald-50"
                        >
                            Outra opção
                        </button>
                        @if (($statisticalReport['seed'] ?? null) !== null)
                            <button
                                type="button"
                                wire:click="generateStatisticalBaseNumbers({{ (int) $statisticalReport['requested_total_base'] }}, {{ (int) $statisticalReport['requested_repetitions'] }}, false)"
                                class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-2.5 py-1 font-semibold text-slate-600 hover:bg-slate-50"
                            >
                                Voltar à sugestão padrão
                            </button>
                        @endif
                    </div>

                    @if(! empty($statisticalReport['adjustment']))
                        <p class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-800">
                            {{ $statisticalReport['adjustment'] }}
                        </p>
                    @endif
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="rounded-xl bg-white p-4 border border-emerald-100 shadow-sm">
                            <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-2 flex justify-between">
                                <span>Repetidas do Último ({{ $statisticalReport['repetitions'] }})</span>
                            </h4>
                            <p class="text-xs text-slate-500 mb-3 leading-relaxed">
                                {{ $statisticalReport['criteria']['repeated'] }}
                            </p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($statisticalReport['repeated_list'] as $num)
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-emerald-100 text-emerald-700 text-xs font-semibold">{{ str_pad($num, 2, '0', STR_PAD_LEFT) }}</span>
                                @endforeach
                            </div>
                        </div>
                        
                        <div class="rounded-xl bg-white p-4 border border-emerald-100 shadow-sm">
                            <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-2 flex justify-between">
                                <span>Dezenas Inéditas ({{ $statisticalReport['new_numbers'] }})</span>
                            </h4>
                            <p class="text-xs text-slate-500 mb-3 leading-relaxed">
                                {{ $statisticalReport['criteria']['new'] }}
                            </p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($statisticalReport['new_list'] as $num)
                                    @php
                                        $isCycle = in_array($num, $statisticalReport['cycle_numbers'] ?? []);
                                        $isDelayed = in_array($num, $statisticalReport['delayed_numbers'] ?? []);
                                        
                                        $bgColor = 'bg-slate-100';
                                        $textColor = 'text-slate-700';
                                        
                                        if ($isCycle && $isDelayed) {
                                            $bgColor = 'bg-purple-100';
                                            $textColor = 'text-purple-700';
                                        } elseif ($isCycle) {
                                            $bgColor = 'bg-amber-100';
                                            $textColor = 'text-amber-700';
                                        } elseif ($isDelayed) {
                                            $bgColor = 'bg-rose-100';
                                            $textColor = 'text-rose-700';
                                        }
                                    @endphp
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full {{ $bgColor }} {{ $textColor }} text-xs font-semibold">{{ str_pad($num, 2, '0', STR_PAD_LEFT) }}</span>
                                @endforeach
                            </div>
                            <div class="mt-4 flex flex-wrap gap-3 text-[10px] text-slate-500 font-medium border-t border-slate-100 pt-3">
                                <div class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-amber-100 block"></span> Ciclo de Fechamento</div>
                                <div class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-rose-100 block"></span> Maior Atraso</div>
                                <div class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-purple-100 block"></span> Ciclo & Atraso</div>
                            </div>
                        </div>
                    </div>

                    @if (! empty($statisticalReport['least_indicated']))
                        <div class="mt-4 rounded-xl bg-white p-4 border border-emerald-100 shadow-sm">
                            <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Dupla avaliação</h4>
                            <p class="text-xs text-slate-500 mb-3 leading-relaxed">{{ $statisticalReport['criteria']['cross'] ?? '' }}</p>

                            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                                <div>
                                    <span class="text-[11px] font-semibold text-slate-500">Mais indicadas (maior pontuação)</span>
                                    <div class="mt-1 flex flex-wrap gap-1.5">
                                        @foreach ($statisticalReport['most_indicated'] as $num)
                                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-emerald-100 text-emerald-700 text-xs font-semibold">{{ str_pad($num, 2, '0', STR_PAD_LEFT) }}</span>
                                        @endforeach
                                    </div>
                                </div>
                                <div>
                                    <span class="text-[11px] font-semibold text-slate-500">Menos indicadas (menor pontuação)</span>
                                    <div class="mt-1 flex flex-wrap gap-1.5">
                                        @foreach ($statisticalReport['least_indicated'] as $num)
                                            @php $included = in_array($num, $statisticalReport['least_included'] ?? [], true); @endphp
                                            <span
                                                class="inline-flex items-center justify-center w-6 h-6 rounded-full text-xs font-semibold {{ $included ? 'bg-amber-100 text-amber-800 ring-1 ring-amber-300' : 'bg-slate-100 text-slate-400 line-through' }}"
                                                title="{{ $included ? 'Precisou entrar no grupo' : 'Ficou fora do grupo' }}"
                                            >{{ str_pad($num, 2, '0', STR_PAD_LEFT) }}</span>
                                        @endforeach
                                    </div>
                                    <div class="mt-2 flex flex-wrap gap-3 text-[10px] text-slate-500 font-medium">
                                        <div class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-slate-100 block"></span> Ficou fora</div>
                                        <div class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-amber-100 ring-1 ring-amber-300 block"></span> Precisou entrar</div>
                                    </div>
                                </div>
                            </div>

                            <p class="mt-3 text-[11px] leading-4 text-slate-400">
                                Critério heurístico em acompanhamento: as indicações de cada concurso são registradas antes do sorteio e conferidas depois (ver Análises Lotofácil). Até aqui, nenhum critério alterou de forma comprovada a chance de 60% de cada dezena.
                            </p>
                        </div>
                    @endif
                </div>
            @endif
        </section>

        <aside class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                    <svg
                        class="h-5 w-5"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h6.586a1 1 0 01.707.293l4.414 4.414A1 1 0 0119 8.414V19a2 2 0 01-2 2z"
                        />
                    </svg>
                </div>

                <div>
                    <h2 class="text-base font-bold text-slate-900">
                        Configuração
                    </h2>

                    <p class="text-sm text-slate-500">
                        Parâmetros do fechamento
                    </p>
                </div>
            </div>

            <div class="mt-6 space-y-6">
                <div>
                    <label
                        for="name"
                        class="block text-sm font-semibold text-slate-700"
                    >
                        Nome do fechamento
                    </label>

                    <input
                        id="name"
                        type="text"
                        wire:model="name"
                        placeholder="Ex: Meus números da sorte"
                        autocomplete="off"
                        class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >

                    @error('name')
                        <p class="mt-2 text-sm font-medium text-rose-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div>
                    <label for="target_contest_number" class="block text-sm font-semibold text-slate-700">
                        Concurso alvo
                    </label>
                    <input
                        id="target_contest_number"
                        type="number"
                        min="1"
                        wire:model.live.debounce.500ms="target_contest_number"
                        placeholder="Ex: 3777"
                        class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                    <p class="mt-1 text-xs text-slate-500">
                        Concurso para o qual este fechamento está sendo montado. Se já houver outro fechamento seu para o mesmo concurso, a sugestão estatística monta um grupo diferente, priorizando as dezenas que ficaram de fora.
                    </p>
                    @error('target_contest_number')
                        <p class="mt-2 text-sm font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label
                        for="method"
                        class="block text-sm font-semibold text-slate-700"
                    >
                        Método de geração
                    </label>

                    <select
                        id="method"
                        wire:model.live="method"
                        class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option value="integral">Combinação integral</option>
                        <option value="random">Geração aleatória</option>
                        <option value="balanced">Geração equilibrada</option>
                        <option value="wheel">Sistema de roda</option>
                        <option value="reduced">Fechamento reduzido</option> {{-- Removido "(em breve)" --}}
                    </select>

                    @error('method')
                        <p class="mt-2 text-sm font-medium text-rose-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div>
                    <label
                        for="bet_size"
                        class="block text-sm font-semibold text-slate-700"
                    >
                        Tamanho da aposta
                    </label>

                    <div class="mt-2 flex items-center gap-4">
                        <input
                            id="bet_size"
                            type="range"
                            wire:model.live="bet_size"
                            min="15"
                            max="20"
                            step="1"
                            class="w-full h-2 bg-slate-200 rounded-lg appearance-none cursor-pointer accent-indigo-600"
                        >
                        <span class="text-sm font-bold text-indigo-700 w-12 text-center">{{ $bet_size }}</span>
                    </div>
                    <div class="flex justify-between text-xs text-slate-400 mt-1 px-1">
                        <span>15</span>
                        <span>20</span>
                    </div>

                    @error('bet_size')
                        <p class="mt-2 text-sm font-medium text-rose-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div>
                    <label
                        for="planned_bets"
                        class="block text-sm font-semibold text-slate-700"
                    >
                        Apostas planejadas
                    </label>

                    @php
                        $stats = $this->suggestedBetsStats;
                    @endphp
                    
                    <div class="mt-2 flex items-center gap-4">
                        <input
                            id="planned_bets"
                            type="range"
                            wire:model.live="planned_bets"
                            min="{{ $stats['min'] }}"
                            max="{{ $stats['full'] }}"
                            step="1"
                            class="w-full h-2 bg-slate-200 rounded-lg appearance-none cursor-pointer accent-indigo-600 relative z-10"
                        >
                        <input 
                            type="number" 
                            wire:model.live="planned_bets" 
                            class="w-24 rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-center font-bold text-indigo-700" 
                            min="{{ $stats['min'] }}" 
                            max="{{ $stats['full'] }}"
                        >
                    </div>
                    
                    <div class="relative mt-2 text-xs text-slate-500">
                        @if($stats['full'] > $stats['min'])
                            @php
                                $idealPercent = 50;
                                if($stats['ideal'] > $stats['min'] && $stats['ideal'] < $stats['full']) {
                                    $idealPercent = (($stats['ideal'] - $stats['min']) / ($stats['full'] - $stats['min'])) * 100;
                                }
                            @endphp
                            
                            @if($idealPercent >= 15 || $stats['ideal'] <= $stats['min'])
                            <div class="absolute top-0 flex flex-col items-center" style="left: 0%;">
                                <span class="w-1 h-2 bg-slate-300 rounded block mb-1"></span>
                                <span>Mín ({{ $stats['min'] }})</span>
                            </div>
                            @endif
                            
                            @if($stats['ideal'] > $stats['min'] && $stats['ideal'] < $stats['full'])
                                <div class="absolute top-0 flex flex-col items-center -translate-x-1/2" style="left: {{ $idealPercent }}%;">
                                    <span class="w-1 h-2 bg-indigo-400 rounded block mb-1"></span>
                                    <span class="text-indigo-600 font-bold whitespace-nowrap">Ideal ({{ $stats['ideal'] }})</span>
                                </div>
                            @endif
                            
                            @if($idealPercent <= 85 || $stats['ideal'] >= $stats['full'])
                            <div class="absolute top-0 flex flex-col items-center -translate-x-full" style="left: 100%;">
                                <span class="w-1 h-2 bg-slate-300 rounded block mb-1"></span>
                                <span class="whitespace-nowrap">Max ({{ $stats['full'] }})</span>
                            </div>
                            @endif
                            
                            <div class="h-10"></div> <!-- Espaçador -->
                        @else
                            <div class="text-center text-indigo-600 font-bold">Fixo em {{ $stats['full'] }} apostas</div>
                        @endif
                    </div>

                    @error('planned_bets')
                        <p class="mt-2 text-sm font-medium text-rose-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Campos para o método Balanced --}}
                @if ($method === 'balanced')
                    <div class="space-y-4 rounded-xl border border-indigo-200 bg-indigo-50 p-4">
                        <h3 class="text-base font-bold text-indigo-700">
                            Parâmetros de Equilíbrio
                        </h3>

                        <div>
                            <label
                                for="min_even"
                                class="block text-sm font-semibold text-slate-700"
                            >
                                Dezenas Pares (Mín/Máx)
                            </label>
                            <div class="mt-2 flex gap-2">
                                <input
                                    id="min_even"
                                    type="number"
                                    wire:model="min_even"
                                    placeholder="Mín"
                                    min="0"
                                    max="15"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                <input
                                    type="number"
                                    wire:model="max_even"
                                    placeholder="Máx"
                                    min="0"
                                    max="15"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                            </div>
                            @error('min_even')
                                <p class="mt-2 text-sm font-medium text-rose-600">
                                    {{ $message }}
                                </p>
                            @enderror
                            @error('max_even')
                                <p class="mt-2 text-sm font-medium text-rose-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label
                                for="min_sum"
                                class="block text-sm font-semibold text-slate-700"
                            >
                                Soma das Dezenas (Mín/Máx)
                            </label>
                            <div class="mt-2 flex gap-2">
                                <input
                                    id="min_sum"
                                    type="number"
                                    wire:model="min_sum"
                                    placeholder="Mín"
                                    min="15"
                                    max="300"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                <input
                                    type="number"
                                    wire:model="max_sum"
                                    placeholder="Máx"
                                    min="15"
                                    max="300"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                            </div>
                            @error('min_sum')
                                <p class="mt-2 text-sm font-medium text-rose-600">
                                    {{ $message }}
                                </p>
                            @enderror
                            @error('max_sum')
                                <p class="mt-2 text-sm font-medium text-rose-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label
                                for="min_primes"
                                class="block text-sm font-semibold text-slate-700"
                            >
                                Dezenas Primas (Mín/Máx)
                            </label>
                            <div class="mt-2 flex gap-2">
                                <input
                                    id="min_primes"
                                    type="number"
                                    wire:model="min_primes"
                                    placeholder="Mín"
                                    min="0"
                                    max="9"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                <input
                                    type="number"
                                    wire:model="max_primes"
                                    placeholder="Máx"
                                    min="0"
                                    max="9"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                            </div>
                            @error('min_primes')
                                <p class="mt-2 text-sm font-medium text-rose-600">
                                    {{ $message }}
                                </p>
                            @enderror
                            @error('max_primes')
                                <p class="mt-2 text-sm font-medium text-rose-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label
                                for="min_fibonacci"
                                class="block text-sm font-semibold text-slate-700"
                            >
                                Dezenas Fibonacci (Mín/Máx)
                            </label>
                            <div class="mt-2 flex gap-2">
                                <input
                                    id="min_fibonacci"
                                    type="number"
                                    wire:model="min_fibonacci"
                                    placeholder="Mín"
                                    min="0"
                                    max="7"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                <input
                                    id="max_fibonacci"
                                    type="number"
                                    wire:model="max_fibonacci"
                                    placeholder="Máx"
                                    min="0"
                                    max="7"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                            </div>
                            @error('min_fibonacci')
                                <p class="mt-2 text-sm font-medium text-rose-600">
                                    {{ $message }}
                                </p>
                            @enderror
                            @error('max_fibonacci')
                                <p class="mt-2 text-sm font-medium text-rose-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label
                                for="min_repeated_last_draw"
                                class="block text-sm font-semibold text-slate-700"
                            >
                                Repetidas do Último Sorteio (Mín/Máx)
                            </label>
                            <div class="mt-2 flex gap-2">
                                <input
                                    id="min_repeated_last_draw"
                                    type="number"
                                    wire:model="min_repeated_last_draw"
                                    placeholder="Mín (ex: 8)"
                                    min="0"
                                    max="15"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                <input
                                    id="max_repeated_last_draw"
                                    type="number"
                                    wire:model="max_repeated_last_draw"
                                    placeholder="Máx (ex: 10)"
                                    min="0"
                                    max="15"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                            </div>
                            @error('min_repeated_last_draw')
                                <p class="mt-2 text-sm font-medium text-rose-600">
                                    {{ $message }}
                                </p>
                            @enderror
                            @error('max_repeated_last_draw')
                                <p class="mt-2 text-sm font-medium text-rose-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Faixa de Score (0 a 1000) --}}
                        <div class="pt-2 border-t border-indigo-100">
                            <label
                                for="min_score"
                                class="block text-sm font-semibold text-slate-700"
                            >
                                Faixa de Score / Pontuação (0 a 1.000 pts)
                            </label>
                            <p class="mt-1 text-xs text-slate-500">
                                Filtra apenas apostas cuja pontuação de qualidade esteja dentro da faixa desejada.
                            </p>
                            <div class="mt-2 flex gap-2">
                                <input
                                    id="min_score"
                                    type="number"
                                    wire:model="min_score"
                                    placeholder="Mín (ex: 600)"
                                    min="0"
                                    max="1000"
                                    step="10"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                <input
                                    id="max_score"
                                    type="number"
                                    wire:model="max_score"
                                    placeholder="Máx (ex: 1000)"
                                    min="0"
                                    max="1000"
                                    step="10"
                                    class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                            </div>
                            @error('min_score')
                                <p class="mt-2 text-sm font-medium text-rose-600">
                                    {{ $message }}
                                </p>
                            @enderror
                            @error('max_score')
                                <p class="mt-2 text-sm font-medium text-rose-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Distribuir apostas --}}
                        <div class="pt-2 border-t border-indigo-100">
                            <label for="spread_bets" class="flex items-start gap-3">
                                <input
                                    id="spread_bets"
                                    type="checkbox"
                                    wire:model="spread_bets"
                                    class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                >
                                <span>
                                    <span class="block text-sm font-semibold text-slate-700">Distribuir apostas (mínima sobreposição)</span>
                                    <span class="mt-1 block text-xs text-slate-500">
                                        Entre as combinações que atendem aos filtros, escolhe as que têm menos dezenas em comum com as apostas já geradas.
                                        Aumenta a chance de pelo menos uma aposta premiar, sem mudar o custo. Grupos-base maiores deixam as apostas mais espalhadas.
                                    </span>
                                </span>
                            </label>
                        </div>

                        {{-- Pesos por dezena --}}
                        <div class="pt-2 border-t border-indigo-100 space-y-3" data-number-weights>
                            <div>
                                <h4 class="text-sm font-semibold text-slate-700">Pesos por dezena (opcional)</h4>
                                <p class="mt-1 text-xs text-slate-500">
                                    Favoreça ou evite dezenas do grupo-base na montagem das apostas. Peso 1 é neutro, 0 evita a dezena e valores maiores a favorecem (até 5).
                                    É uma distribuição artificial de geração: não torna a combinação mais provável de ser sorteada, e os filtros acima continuam valendo.
                                </p>
                            </div>
                            @if (count($base_numbers) === 0)
                                <p class="text-xs text-slate-400">Selecione o grupo-base para definir os pesos.</p>
                            @else
                                <div class="grid grid-cols-5 gap-2 sm:grid-cols-8">
                                    @foreach (collect($base_numbers)->sort()->values() as $weightNumber)
                                        <label class="flex flex-col items-center gap-1 text-xs font-bold text-slate-600">
                                            {{ str_pad((string) $weightNumber, 2, '0', STR_PAD_LEFT) }}
                                            <input
                                                type="number"
                                                min="0"
                                                max="5"
                                                step="0.5"
                                                placeholder="1"
                                                wire:model="number_weights.{{ $weightNumber }}"
                                                class="w-full rounded-md border-slate-300 px-1 py-1 text-center text-xs shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                            >
                                        </label>
                                    @endforeach
                                </div>
                                @error('number_weights.*')
                                    <p class="text-sm font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        {{-- Distribuição de Temperatura --}}
                        <div class="pt-2 border-t border-indigo-100 space-y-3">
                            <div>
                                <h4 class="text-sm font-semibold text-slate-700">
                                    Distribuição de Temperatura Recente
                                </h4>
                                <p class="mt-1 text-xs text-slate-500">
                                    Defina a quantidade de dezenas Quentes, Neutras e Frias por aposta, pela frequência nos últimos 20 concursos. A classificação é descritiva: dezenas quentes não têm mais chance de sair.
                                </p>
                            </div>

                            {{-- Quentes --}}
                            <div>
                                <label for="min_hot" class="flex items-center gap-1.5 text-xs font-semibold text-amber-700">
                                    <svg class="h-3.5 w-3.5 text-amber-500" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M12.395 2.553a1 1 0 00-1.45-.385c-.345.23-.614.558-.822.88-.527.82-1.124 1.93-1.64 3.12a20.08 20.08 0 01-1.393 2.748c-.5.845-.964 1.57-1.353 2.052a5.75 5.75 0 00-.737 1.258A6.002 6.002 0 0010 18a6.002 6.002 0 005.894-4.873c.07-.37.106-.75.106-1.127 0-1.197-.333-2.316-.913-3.268a15.733 15.733 0 00-1.89-2.544 19.86 19.86 0 00-.802-.835zM10 16a4 4 0 01-3.92-3.178c.036-.08.08-.16.13-.24.32-.51.72-1.17 1.18-1.95A18.09 18.09 0 008.66 8.01c.42-.98.88-1.87 1.34-2.58.3-.06.6.01.83.21.36.31.75.7 1.15 1.17.48.56.96 1.23 1.38 1.99.45.81.79 1.69.79 2.61A4.002 4.002 0 0110 16z" clip-rule="evenodd" />
                                    </svg>
                                    Dezenas Quentes (🔥 Mín/Máx)
                                </label>
                                <div class="mt-1.5 flex gap-2">
                                    <input
                                        id="min_hot"
                                        type="number"
                                        wire:model="min_hot"
                                        placeholder="Mín (ex: 4)"
                                        min="0"
                                        max="15"
                                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                    <input
                                        id="max_hot"
                                        type="number"
                                        wire:model="max_hot"
                                        placeholder="Máx (ex: 6)"
                                        min="0"
                                        max="15"
                                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                </div>
                                @error('min_hot') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                @error('max_hot') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            {{-- Neutras --}}
                            <div>
                                <label for="min_neutral" class="flex items-center gap-1.5 text-xs font-semibold text-slate-700">
                                    <span class="inline-block h-2 w-2 rounded-full bg-slate-400"></span>
                                    Dezenas Neutras (⚖️ Mín/Máx)
                                </label>
                                <div class="mt-1.5 flex gap-2">
                                    <input
                                        id="min_neutral"
                                        type="number"
                                        wire:model="min_neutral"
                                        placeholder="Mín (ex: 4)"
                                        min="0"
                                        max="15"
                                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                    <input
                                        id="max_neutral"
                                        type="number"
                                        wire:model="max_neutral"
                                        placeholder="Máx (ex: 7)"
                                        min="0"
                                        max="15"
                                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                </div>
                                @error('min_neutral') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                @error('max_neutral') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            {{-- Frias --}}
                            <div>
                                <label for="min_cold" class="flex items-center gap-1.5 text-xs font-semibold text-sky-700">
                                    <svg class="h-3.5 w-3.5 text-sky-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <line x1="12" y1="2" x2="12" y2="22"></line>
                                        <line x1="2" y1="12" x2="22" y2="12"></line>
                                        <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line>
                                        <line x1="19.07" y1="4.93" x2="4.93" y2="19.07"></line>
                                    </svg>
                                    Dezenas Frias (❄️ Mín/Máx)
                                </label>
                                <div class="mt-1.5 flex gap-2">
                                    <input
                                        id="min_cold"
                                        type="number"
                                        wire:model="min_cold"
                                        placeholder="Mín (ex: 3)"
                                        min="0"
                                        max="15"
                                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                    <input
                                        id="max_cold"
                                        type="number"
                                        wire:model="max_cold"
                                        placeholder="Máx (ex: 5)"
                                        min="0"
                                        max="15"
                                        class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                </div>
                                @error('min_cold') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                @error('max_cold') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Campos para o método Wheel --}}
                @if ($method === 'wheel')
                    <div class="space-y-4 rounded-xl border border-indigo-200 bg-indigo-50 p-4">
                        <h3 class="text-base font-bold text-indigo-700">
                            Parâmetros do Sistema de Roda
                        </h3>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700">
                                Dezenas Fixas (presentes em todas as apostas)
                            </label>
                            <div class="mt-2 grid grid-cols-5 gap-2 sm:grid-cols-8 md:grid-cols-10">
                                @foreach ($base_numbers as $number)
                                    <button
                                        type="button"
                                        wire:key="fixed-number-{{ $number }}"
                                        wire:click="toggleFixedNumber({{ $number }})"
                                        @class([
                                            'flex aspect-square items-center justify-center rounded-xl border text-sm font-bold transition focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2',
                                            'border-indigo-600 bg-indigo-600 text-white shadow-md shadow-indigo-600/20' => in_array($number, $fixed_numbers, true),
                                            'border-slate-200 bg-slate-50 text-slate-700 hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700' => ! in_array($number, $fixed_numbers, true),
                                        ])
                                    >
                                        {{ str_pad($number, 2, '0', STR_PAD_LEFT) }}
                                    </button>
                                @endforeach
                            </div>
                            @error('fixed_numbers')
                                <p class="mt-2 text-sm font-medium text-rose-600">
                                    {{ $message }}
                                </p>
                            @enderror
                            @error('fixed_numbers.*')
                                <p class="mt-2 text-sm font-medium text-rose-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700">
                                Dezenas Variáveis (serão combinadas)
                            </label>
                            <div class="mt-2 grid grid-cols-5 gap-2 sm:grid-cols-8 md:grid-cols-10">
                                @foreach ($base_numbers as $number)
                                    @if (!in_array($number, $fixed_numbers, true))
                                        <button
                                            type="button"
                                            wire:key="variable-number-{{ $number }}"
                                            wire:click="toggleVariableNumber({{ $number }})"
                                            @class([
                                                'flex aspect-square items-center justify-center rounded-xl border text-sm font-bold transition focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2',
                                                'border-indigo-600 bg-indigo-600 text-white shadow-md shadow-indigo-600/20' => in_array($number, $variable_numbers, true),
                                                'border-slate-200 bg-slate-50 text-slate-700 hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700' => ! in_array($number, $variable_numbers, true),
                                            ])
                                        >
                                            {{ str_pad($number, 2, '0', STR_PAD_LEFT) }}
                                        </button>
                                    @endif
                                @endforeach
                            </div>
                            @error('variable_numbers')
                                <p class="mt-2 text-sm font-medium text-rose-600">
                                    {{ $message }}
                                </p>
                            @enderror
                            @error('variable_numbers.*')
                                <p class="mt-2 text-sm font-medium text-rose-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label
                                for="wheel_size"
                                class="block text-sm font-semibold text-slate-700"
                            >
                                Tamanho da Roda (quantas variáveis por aposta)
                            </label>

                            <input
                                id="wheel_size"
                                type="number"
                                wire:model="wheel_size"
                                min="1"
                                max="{{ count($variable_numbers) }}"
                                class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >

                            @error('wheel_size')
                                <p class="mt-2 text-sm font-medium text-rose-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>
                    </div>
                @endif

                {{-- NOVOS CAMPOS PARA O MÉTODO REDUCED --}}
                @if ($method === 'reduced')
                    <div class="space-y-4 rounded-xl border border-indigo-200 bg-indigo-50 p-4">
                        <h3 class="text-base font-bold text-indigo-700">
                            Parâmetros de Fechamento Reduzido
                        </h3>

                        <div>
                            <label
                                for="guarantee_hits"
                                class="block text-sm font-semibold text-slate-700"
                            >
                                Acertos na Base para Garantia
                            </label>
                            <p class="mt-1 text-xs text-slate-500">
                                Quantas dezenas do grupo-base precisam ser acertadas para ativar a garantia.
                            </p>
                            <input
                                id="guarantee_hits"
                                type="number"
                                wire:model="guarantee_hits"
                                min="{{ $bet_size }}"
                                max="{{ count($base_numbers) }}"
                                placeholder="Ex: 15 (se acertar 15 dezenas do grupo-base)"
                                class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                            @error('guarantee_hits')
                                <p class="mt-2 text-sm font-medium text-rose-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label
                                for="guarantee_points"
                                class="block text-sm font-semibold text-slate-700"
                            >
                                Pontos Garantidos
                            </label>
                            <p class="mt-1 text-xs text-slate-500">
                                Quantos pontos serão garantidos se a condição de acertos na base for cumprida.
                            </p>
                            <input
                                id="guarantee_points"
                                type="number"
                                wire:model="guarantee_points"
                                min="11"
                                max="{{ $bet_size - 1 }}"
                                placeholder="Ex: 14 (garantir 14 pontos)"
                                class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                            @error('guarantee_points')
                                <p class="mt-2 text-sm font-medium text-rose-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>
                    </div>
                @endif

                <div>
                    <label
                        for="guarantee"
                        class="block text-sm font-semibold text-slate-700"
                    >
                        Garantia (ex: 15 acertos)
                    </label>

                    <input
                        id="guarantee"
                        type="number"
                        wire:model="guarantee"
                        min="15"
                        max="15"
                        placeholder="Não obrigatório"
                        class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >

                    @error('guarantee')
                        <p class="mt-2 text-sm font-medium text-rose-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div>
                    <label
                        for="budget"
                        class="block text-sm font-semibold text-slate-700"
                    >
                        Orçamento (R$)
                    </label>

                    <input
                        id="budget"
                        type="number"
                        wire:model="budget"
                        min="0"
                        step="0.01"
                        placeholder="Não obrigatório"
                        class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >

                    @error('budget')
                        <p class="mt-2 text-sm font-medium text-rose-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- BOLÃO --}}
                <div class="space-y-4 rounded-xl border border-indigo-200 bg-indigo-50/50 p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-indigo-800">
                                Compartilhar como Bolão
                            </h3>
                            <p class="text-xs text-indigo-600/70">
                                Permita que seus amigos visualizem este fechamento.
                            </p>
                        </div>
                        <label class="relative inline-flex cursor-pointer items-center">
                            <input type="checkbox" wire:model.live="is_pool" class="peer sr-only">
                            <div class="peer h-6 w-11 rounded-full bg-slate-200 after:absolute after:left-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:border after:border-gray-300 after:bg-white after:transition-all after:content-[''] peer-checked:bg-indigo-600 peer-checked:after:translate-x-full peer-checked:after:border-white peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 dark:border-gray-600 dark:bg-gray-700 dark:peer-focus:ring-indigo-800"></div>
                        </label>
                    </div>

                    @if ($is_pool)
                        <div class="pt-3 border-t border-indigo-100/60">
                            <label class="block text-sm font-semibold text-slate-700">
                                Participantes do Bolão
                            </label>
                            @if ($friends->isEmpty())
                                <p class="text-xs text-slate-500 mt-2">
                                    Você não possui amigos adicionados para compartilhar. <a href="{{ route('profile') }}" class="text-indigo-600 hover:underline">Adicione amigos aqui</a>.
                                </p>
                            @else
                                <div class="mt-2 space-y-2 max-h-48 overflow-y-auto pr-2 custom-scrollbar">
                                    @foreach ($friends as $friend)
                                        <label class="flex items-center gap-3 p-2 rounded-lg hover:bg-white transition cursor-pointer border border-transparent hover:border-indigo-100">
                                            <input type="checkbox" wire:model="pool_participants" value="{{ $friend->id }}" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                            <div class="flex flex-col">
                                                <span class="text-sm font-medium text-slate-800">{{ $friend->name }}</span>
                                                <span class="text-[10px] text-slate-500">ID: {{ $friend->share_code }}</span>
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                                @error('pool_participants')
                                    <p class="mt-2 text-sm font-medium text-rose-600">
                                        {{ $message }}
                                    </p>
                                @enderror
                            @endif
                        </div>
                    @endif
                </div>

                <div>
                    <label
                        for="notes"
                        class="block text-sm font-semibold text-slate-700"
                    >
                        Observações
                    </label>

                    <textarea
                        id="notes"
                        wire:model="notes"
                        rows="3"
                        maxlength="2000"
                        placeholder="Anote detalhes importantes sobre este fechamento..."
                        class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    ></textarea>

                    @error('notes')
                        <p class="mt-2 text-sm font-medium text-rose-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>
            </div>
        </aside>
    </div>

    <div class="flex justify-end">
        <button
            type="submit"
            wire:click="save"
            wire:loading.attr="disabled"
            wire:target="save"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-indigo-600/20 transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
        >
            <svg
                class="h-4 w-4"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                />
            </svg>

            <span wire:loading.remove wire:target="save">
                Salvar fechamento
            </span>

            <span wire:loading wire:target="save">
                Salvando...
            </span>
        </button>
    </div>
</div>
