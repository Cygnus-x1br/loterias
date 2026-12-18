<?php

namespace Tests\Feature\Pages;

use App\Models\Bet;
use App\Models\Closing;
use App\Models\HistoricalResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class ClosingsPlacedGroupsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /**
     * @param  array<int, int>  $numbers
     */
    private function createContest(int $contestNumber, array $numbers): HistoricalResult
    {
        return HistoricalResult::create([
            'contest_number' => $contestNumber,
            'draw_date' => '2026-12-10',
            'drawn_numbers' => $numbers,
            'drawn_numbers_hash' => HistoricalResult::generateDrawnNumbersHash($numbers),
            'score' => 500,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function placedClosing(array $attributes = []): Closing
    {
        return Closing::factory()->create(array_merge([
            'user_id' => $this->user->id,
            'name' => 'Fechamento apostado',
            'method' => 'balanced',
            'status' => 'placed',
            'base_numbers' => range(1, 18),
            'bet_size' => 15,
            'planned_bets' => 2,
            'parameters' => ['even_odd_balance' => [6, 9], 'spread_bets' => true],
            'contest_number' => 3000,
            'target_contest_number' => 3000,
        ], $attributes));
    }

    public function test_page_requires_authentication(): void
    {
        $this->get(route('closings.placed_groups'))->assertRedirect(route('login'));
    }

    public function test_page_renders_for_authenticated_user(): void
    {
        $this->actingAs($this->user)
            ->get(route('closings.placed_groups'))
            ->assertOk()
            ->assertSee('Grupos-base apostados');
    }

    public function test_lists_only_placed_and_checked_closings_of_the_user(): void
    {
        $this->placedClosing(['name' => 'Apostado A']);
        $this->placedClosing(['name' => 'Conferido B', 'status' => 'checked']);
        $this->placedClosing(['name' => 'Rascunho C', 'status' => 'draft']);
        $this->placedClosing(['name' => 'Gerado D', 'status' => 'completed']);
        $this->placedClosing(['name' => 'De outro usuário', 'user_id' => User::factory()->create()->id]);

        $this->actingAs($this->user);

        Volt::test('pages.closings.placed-groups')
            ->assertSee('Apostado A')
            ->assertSee('Conferido B')
            ->assertDontSee('Rascunho C')
            ->assertDontSee('Gerado D')
            ->assertDontSee('De outro usuário');
    }

    public function test_summarizes_hits_and_numbers_outside_the_base_group(): void
    {
        // Sorteio: 1..13 (13 no grupo 1..18) + 20 e 25 (fora do grupo)
        $this->createContest(3000, [...range(1, 13), 20, 25]);

        $closing = $this->placedClosing();
        Bet::factory()->create(['user_id' => $this->user->id, 'closing_id' => $closing->id, 'numbers' => range(1, 15)]);
        Bet::factory()->create(['user_id' => $this->user->id, 'closing_id' => $closing->id, 'numbers' => range(3, 17)]);

        $this->actingAs($this->user);

        $groups = Volt::test('pages.closings.placed-groups')->viewData('groups');
        $summary = $groups->first()['summary'];

        $this->assertSame(13, $summary['base_hits']);
        $this->assertSame([20, 25], $summary['drawn_not_in_base']);
        $this->assertSame(13, $summary['best_hits']);
        $this->assertSame(1, $summary['tiers'][13]);
        $this->assertSame(1, $summary['tiers'][11]);
        $this->assertSame(2, $summary['bets_count']);
        $this->assertSame('hit', $summary['grid'][1]);
        $this->assertSame('base', $summary['grid'][14]);
        $this->assertSame('missed', $summary['grid'][20]);
        $this->assertSame('out', $summary['grid'][22]);
        $this->assertSame('Geração equilibrada', $groups->first()['method_label']);
        $this->assertContains(['label' => 'Pares por aposta', 'value' => '6 a 9'], $summary['parameters']);
    }

    public function test_drawn_numbers_outside_group_use_colorblind_safe_style(): void
    {
        $this->createContest(3000, [...range(1, 13), 20, 25]);
        $this->placedClosing();

        $this->actingAs($this->user);

        Volt::test('pages.closings.placed-groups')
            ->assertSeeHtml('border-dashed border-blue-950 bg-blue-700')
            ->assertDontSeeHtml('bg-rose-500');
    }

    public function test_shows_generation_data_and_parameters(): void
    {
        $this->placedClosing([
            'method' => 'reduced',
            'parameters' => ['reduced_parameters' => ['guarantee_hits' => 14, 'guarantee_points' => 11]],
        ]);

        $this->actingAs($this->user);

        Volt::test('pages.closings.placed-groups')
            ->assertSee('Fechamento reduzido')
            ->assertSee('Acertos no grupo-base (condição)')
            ->assertSee('Pontos pedidos');
    }

    public function test_handles_contest_without_registered_result(): void
    {
        $this->placedClosing(['contest_number' => 9999, 'target_contest_number' => 9999]);

        $this->actingAs($this->user);

        $component = Volt::test('pages.closings.placed-groups')
            ->assertSee('Resultado deste concurso ainda não cadastrado');

        $summary = $component->viewData('groups')->first()['summary'];
        $this->assertNull($summary['base_hits']);
        $this->assertNull($summary['best_hits']);
    }

    public function test_filters_by_contest_number_and_method(): void
    {
        $this->placedClosing(['name' => 'Concurso 3000']);
        $this->placedClosing(['name' => 'Concurso 3001', 'method' => 'random', 'contest_number' => 3001, 'target_contest_number' => 3001]);

        $this->actingAs($this->user);

        Volt::test('pages.closings.placed-groups')
            ->set('search', '3001')
            ->assertSee('Concurso 3001')
            ->assertDontSee('Concurso 3000')
            ->set('search', '')
            ->set('method', 'balanced')
            ->assertSee('Concurso 3000')
            ->assertDontSee('Concurso 3001');
    }
}
