<?php

namespace Tests\Feature;

use App\Models\Income;
use App\Models\Outcome;
use App\Models\User;
use App\Services\Recap\RecapWindow;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AnnualRecapTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_recap_window_opens_on_december_24_and_closes_with_the_year(): void
    {
        $window = new RecapWindow;

        $this->assertFalse($window->isOpen(Carbon::create(2026, 12, 23, 23, 59)));
        $this->assertTrue($window->isOpen(Carbon::create(2026, 12, 24, 0, 0)));
        $this->assertTrue($window->isOpen(Carbon::create(2026, 12, 31, 23, 59)));
        $this->assertFalse($window->isOpen(Carbon::create(2027, 1, 1, 0, 0)));
    }

    public function test_recap_flag_is_shared_across_layout_pages_only_inside_the_window(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        Carbon::setTestNow(Carbon::create(2026, 12, 23, 12));

        $this->actingAs($user)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('recap.available', false));

        Carbon::setTestNow(Carbon::create(2026, 12, 26, 12));

        $this->actingAs($user)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('recap.available', true)
                ->where('recap.year', 2026));
    }

    public function test_recap_requires_authentication(): void
    {
        $this->get(route('recap.index'))->assertRedirect(route('login'));
    }

    public function test_recap_aggregates_the_current_year_for_the_authenticated_user_only(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 26, 12));

        $user = User::factory()->create(['email_verified_at' => now(), 'name' => 'Ana Pérez']);
        $otherUser = User::factory()->create(['email_verified_at' => now()]);

        Income::create([
            'concept' => 'Sueldo marzo',
            'amount' => 800,
            'category' => 'Nómina',
            'description' => 'Quincena',
            'user_id' => $user->id,
            'created_at' => Carbon::create(2026, 3, 15, 10),
        ]);

        Outcome::create([
            'concept' => 'Súper',
            'amount' => 300,
            'category' => 'Alimentos y bebidas',
            'description' => 'Compra semanal',
            'user_id' => $user->id,
            'created_at' => Carbon::create(2026, 3, 15, 11),
        ]);

        Outcome::create([
            'concept' => 'Transporte mes',
            'amount' => 150,
            'category' => 'Servicios',
            'user_id' => $user->id,
            'created_at' => Carbon::create(2026, 7, 1, 9),
        ]);

        // Previous year should not leak into this year's recap.
        Outcome::create([
            'concept' => 'Gasto del año pasado',
            'amount' => 5000,
            'category' => 'Compras',
            'user_id' => $user->id,
            'created_at' => Carbon::create(2025, 12, 20, 9),
        ]);

        // Another user's movements must stay out of this recap.
        Income::create([
            'concept' => 'Ingreso ajeno',
            'amount' => 9999,
            'category' => 'Ventas',
            'user_id' => $otherUser->id,
            'created_at' => Carbon::create(2026, 4, 1, 9),
        ]);

        $this->actingAs($user)->get(route('recap.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Recap/Index')
                ->where('recap.year', 2026)
                ->where('recap.user.first_name', 'Ana')
                ->where('recap.summary.income', 800)
                ->where('recap.summary.outcome', 450)
                ->where('recap.summary.net', 350)
                ->where('recap.summary.income_count', 1)
                ->where('recap.summary.outcome_count', 2)
                ->where('recap.peak.date', '2026-03-15')
                ->where('recap.peak.total', 300)
                ->where('recap.peak.top_expense.concept', 'Súper')
                ->where('recap.categories.outcome.0.category', 'Alimentos y bebidas')
                ->where('recap.categories.income.0.category', 'Nómina')
                ->where('recap.monthly.highest_income_month.label', 'Marzo')
                ->where('recap.monthly.highest_outcome_month.label', 'Marzo')
                ->where('recap.payment_methods.outcome.0.method', 'Sin especificar')
                ->where('recap.loans.payments_total', 0)
                ->has('recap.personality.title')
                ->has('recap.facts')
            );
    }

    public function test_recap_handles_a_year_without_movements(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 26, 12));

        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->get(route('recap.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('recap.summary.income', 0)
                ->where('recap.summary.outcome', 0)
                ->where('recap.peak', null)
                ->where('recap.categories.outcome', [])
                ->where('recap.personality.key', 'ghost')
                ->where('recap.personality.title', 'El Misterioso')
            );
    }
}
