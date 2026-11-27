<?php

namespace Tests\Feature;

use App\Actions\Incomes\CreateIncomeAction;
use App\Actions\Incomes\DeleteIncomeAction;
use App\Actions\Incomes\UpdateIncomeAction;
use App\Models\Income;
use App\Models\User;
use App\Models\UserLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class IncomeSplitTest extends TestCase
{
    use RefreshDatabase;

    private const INITIAL_MONEY = 1000.0;

    /**
     * A creator with two linked users, all with the same available balance.
     *
     * @return array{0: User, 1: User, 2: User}
     */
    private function makeParticipants(): array
    {
        $creator = User::factory()->create(['total_money' => self::INITIAL_MONEY]);
        $first = User::factory()->create(['total_money' => self::INITIAL_MONEY]);
        $second = User::factory()->create(['total_money' => self::INITIAL_MONEY]);

        foreach ([$first, $second] as $linked) {
            UserLink::create([
                'user_id' => $creator->id,
                'linked_user_id' => $linked->id,
                'status' => 'accepted',
            ]);
        }

        return [$creator, $first, $second];
    }

    /**
     * Payload shaped like the validated request data.
     */
    private function incomeData(array $overrides = []): array
    {
        return array_merge([
            'amount' => 300,
            'concept' => 'Venta compartida',
            'category' => 'Ventas',
            'payment_method' => 'Efectivo',
            'description' => null,
            'created_at' => now()->toDateString(),
            'split_enabled' => false,
            'split_with' => [],
            'is_recurring_income' => false,
            'periodicity' => null,
        ], $overrides);
    }

    private function assertMoney(float $expected, float $actual, string $message = ''): void
    {
        $this->assertEqualsWithDelta($expected, $actual, 0.001, $message);
    }

    public function test_creating_a_shared_income_adds_the_share_of_every_participant(): void
    {
        [$creator, $first, $second] = $this->makeParticipants();
        $this->actingAs($creator);

        $income = app(CreateIncomeAction::class)->execute($this->incomeData([
            'amount' => 300,
            'split_enabled' => true,
            'split_with' => [$first->id, $second->id],
        ]));

        // El creador guarda solo su parte proporcional (300 / 3 personas).
        $this->assertMoney(100.0, (float) $income->amount, 'El creador debe guardar su parte proporcional.');
        $this->assertTrue((bool) $income->split_enabled);

        $this->assertMoney(self::INITIAL_MONEY + 100.0, (float) $creator->fresh()->total_money, 'Saldo del creador.');
        $this->assertMoney(self::INITIAL_MONEY + 100.0, (float) $first->fresh()->total_money, 'Saldo del primer vinculado debe incrementarse.');
        $this->assertMoney(self::INITIAL_MONEY + 100.0, (float) $second->fresh()->total_money, 'Saldo del segundo vinculado debe incrementarse.');

        // Un registro para el creador y uno por cada usuario vinculado.
        $this->assertSame(3, Income::count());
        $this->assertSame(2, Income::where('parent_income_id', $income->id)->count());
    }

    public function test_editing_a_shared_income_reverts_the_old_split_and_applies_the_new_one(): void
    {
        [$creator, $first, $second] = $this->makeParticipants();
        $this->actingAs($creator);

        $split = ['split_enabled' => true, 'split_with' => [$first->id, $second->id]];
        $income = app(CreateIncomeAction::class)->execute($this->incomeData(['amount' => 300] + $split));

        $updated = app(UpdateIncomeAction::class)->execute($income, $this->incomeData([
            'amount' => 600,
            'concept' => 'Venta compartida',
        ] + $split));

        $this->assertMoney(200.0, (float) $updated->amount, 'La nueva parte proporcional debe ser 600 / 3.');

        // Ningun monto debe contarse dos veces: el reparto anterior se revierte antes de aplicar el nuevo.
        $this->assertMoney(self::INITIAL_MONEY + 200.0, (float) $creator->fresh()->total_money, 'Saldo del creador.');
        $this->assertMoney(self::INITIAL_MONEY + 200.0, (float) $first->fresh()->total_money, 'Saldo del primer vinculado.');
        $this->assertMoney(self::INITIAL_MONEY + 200.0, (float) $second->fresh()->total_money, 'Saldo del segundo vinculado.');

        $this->assertSame(3, Income::count(), 'Los registros anteriores deben reemplazarse, no duplicarse.');
        $this->assertSame(2, Income::where('parent_income_id', $income->id)->count());
    }

    public function test_editing_a_shared_income_can_remove_the_split(): void
    {
        [$creator, $first, $second] = $this->makeParticipants();
        $this->actingAs($creator);

        $income = app(CreateIncomeAction::class)->execute($this->incomeData([
            'amount' => 300,
            'split_enabled' => true,
            'split_with' => [$first->id, $second->id],
        ]));

        $updated = app(UpdateIncomeAction::class)->execute($income, $this->incomeData([
            'amount' => 150,
            'split_enabled' => false,
            'split_with' => [],
        ]));

        $this->assertMoney(150.0, (float) $updated->amount, 'Sin reparto, el monto se guarda completo.');
        $this->assertFalse((bool) $updated->split_enabled);

        $this->assertMoney(self::INITIAL_MONEY + 150.0, (float) $creator->fresh()->total_money, 'Saldo del creador.');
        $this->assertMoney(self::INITIAL_MONEY, (float) $first->fresh()->total_money, 'El primer vinculado debe recuperar su saldo.');
        $this->assertMoney(self::INITIAL_MONEY, (float) $second->fresh()->total_money, 'El segundo vinculado debe recuperar su saldo.');

        $this->assertSame(1, Income::count(), 'Al quitar el reparto deben eliminarse los registros de los vinculados.');
    }

    public function test_deleting_a_shared_income_reverts_every_participant(): void
    {
        [$creator, $first, $second] = $this->makeParticipants();
        $this->actingAs($creator);

        $income = app(CreateIncomeAction::class)->execute($this->incomeData([
            'amount' => 300,
            'split_enabled' => true,
            'split_with' => [$first->id, $second->id],
        ]));

        app(DeleteIncomeAction::class)->execute($income);

        $this->assertSame(0, Income::count());
        $this->assertMoney(self::INITIAL_MONEY, (float) $creator->fresh()->total_money, 'Saldo del creador debe restaurarse.');
        $this->assertMoney(self::INITIAL_MONEY, (float) $first->fresh()->total_money, 'Saldo del primer vinculado debe restaurarse.');
        $this->assertMoney(self::INITIAL_MONEY, (float) $second->fresh()->total_money, 'Saldo del segundo vinculado debe restaurarse.');
    }

    public function test_bulk_deleting_shared_incomes_reverts_every_participant(): void
    {
        [$creator, $first, $second] = $this->makeParticipants();
        $this->actingAs($creator);

        $income = app(CreateIncomeAction::class)->execute($this->incomeData([
            'amount' => 300,
            'split_enabled' => true,
            'split_with' => [$first->id, $second->id],
        ]));

        $deducted = app(DeleteIncomeAction::class)->executeBulk([$income->id]);

        $this->assertMoney(100.0, $deducted, 'Solo se descuenta la parte del creador en el borrado masivo.');
        $this->assertSame(0, Income::count());
        $this->assertMoney(self::INITIAL_MONEY, (float) $creator->fresh()->total_money, 'Saldo del creador debe restaurarse.');
        $this->assertMoney(self::INITIAL_MONEY, (float) $first->fresh()->total_money, 'Saldo del primer vinculado debe restaurarse.');
        $this->assertMoney(self::INITIAL_MONEY, (float) $second->fresh()->total_money, 'Saldo del segundo vinculado debe restaurarse.');
    }

    public function test_editing_a_regular_income_moves_the_balance_in_the_right_direction(): void
    {
        [$creator] = $this->makeParticipants();
        $this->actingAs($creator);

        $income = app(CreateIncomeAction::class)->execute($this->incomeData(['amount' => 100]));
        $this->assertMoney(self::INITIAL_MONEY + 100.0, (float) $creator->fresh()->total_money);

        // Aumentar el ingreso suma mas saldo.
        $income = app(UpdateIncomeAction::class)->execute($income, $this->incomeData(['amount' => 300]));
        $this->assertMoney(self::INITIAL_MONEY + 300.0, (float) $creator->fresh()->total_money, 'Un ingreso mayor debe sumar mas saldo.');

        // Reducir el ingreso quita la diferencia.
        $income = app(UpdateIncomeAction::class)->execute($income, $this->incomeData(['amount' => 50]));
        $this->assertMoney(self::INITIAL_MONEY + 50.0, (float) $creator->fresh()->total_money, 'Un ingreso menor debe quitar saldo.');
    }

    public function test_creating_a_shared_income_with_custom_amounts_uses_each_share(): void
    {
        [$creator, $first] = $this->makeParticipants();
        $this->actingAs($creator);

        $income = app(CreateIncomeAction::class)->execute($this->incomeData([
            'amount' => 500,
            'split_enabled' => true,
            'split_with' => [$first->id],
            'split_amounts' => [$creator->id => 300, $first->id => 200],
        ]));

        $this->assertMoney(300.0, (float) $income->amount, 'El creador guarda su parte personalizada.');
        $this->assertMoney(500.0, $income->split_total_amount, 'El total debe ser la suma de las partes.');
        $this->assertMoney(self::INITIAL_MONEY + 300.0, (float) $creator->fresh()->total_money);
        $this->assertMoney(self::INITIAL_MONEY + 200.0, (float) $first->fresh()->total_money);

        $this->assertMoney(
            200.0,
            (float) Income::where('parent_income_id', $income->id)->sole()->amount,
            'El vinculado registra su parte personalizada.'
        );
    }

    public function test_uneven_split_assigns_the_leftover_cents_without_losing_money(): void
    {
        [$creator, $first, $second] = $this->makeParticipants();
        $this->actingAs($creator);

        $income = app(CreateIncomeAction::class)->execute($this->incomeData([
            'amount' => 500,
            'split_enabled' => true,
            'split_with' => [$first->id, $second->id],
        ]));

        $this->assertMoney(500.0, $income->split_total_amount, 'Las partes deben sumar exactamente el total.');

        $shares = Income::where('parent_income_id', $income->id)
            ->orderBy('id')
            ->pluck('amount')
            ->map(fn ($amount) => round((float) $amount, 2))
            ->all();

        $this->assertSame([166.67, 166.66], $shares);
        $this->assertMoney(
            self::INITIAL_MONEY + 166.67,
            (float) $creator->fresh()->total_money,
            'El creador recibe uno de los centavos restantes.'
        );
    }

    public function test_shared_income_can_send_zero_to_a_participant(): void
    {
        [$creator, $first] = $this->makeParticipants();
        $this->actingAs($creator);

        $income = app(CreateIncomeAction::class)->execute($this->incomeData([
            'amount' => 500,
            'split_enabled' => true,
            'split_with' => [$first->id],
            'split_amounts' => [$creator->id => 500, $first->id => 0],
        ]));

        $this->assertMoney(500.0, (float) $income->amount);
        $this->assertSame(1, Income::count(), 'Una parte en cero no genera registro para el vinculado.');
        $this->assertMoney(self::INITIAL_MONEY, (float) $first->fresh()->total_money);
    }

    public function test_request_rejects_a_split_without_linked_people(): void
    {
        [$creator] = $this->makeParticipants();
        $this->actingAs($creator);

        $this->post(route('incomes.store'), [
            'amount' => 500,
            'concept' => 'Venta compartida',
            'created_at' => now()->toDateString(),
            'split_enabled' => true,
            'split_with' => [],
            'split_amounts' => [],
        ])->assertSessionHasErrors('split_with');

        $this->assertSame(0, Income::count(), 'Sin otra persona el ingreso no debe guardarse como compartido.');
    }

    public function test_request_rejects_shares_that_do_not_add_up_to_the_total(): void
    {
        [$creator, $first] = $this->makeParticipants();
        $this->actingAs($creator);

        $this->post(route('incomes.store'), [
            'amount' => 500,
            'concept' => 'Venta compartida',
            'created_at' => now()->toDateString(),
            'split_enabled' => true,
            'split_with' => [$first->id],
            'split_amounts' => [$creator->id => 300, $first->id => 100],
        ])->assertSessionHasErrors('split_amounts');

        $this->assertSame(0, Income::count());
    }

    public function test_request_rejects_shares_for_people_outside_the_split(): void
    {
        [$creator, $first] = $this->makeParticipants();
        $stranger = User::factory()->create(['total_money' => self::INITIAL_MONEY]);
        $this->actingAs($creator);

        $this->post(route('incomes.store'), [
            'amount' => 500,
            'concept' => 'Venta compartida',
            'created_at' => now()->toDateString(),
            'split_enabled' => true,
            'split_with' => [$first->id],
            'split_amounts' => [$creator->id => 300, $stranger->id => 200],
        ])->assertSessionHasErrors('split_amounts');

        $this->assertSame(0, Income::count());
        $this->assertMoney(self::INITIAL_MONEY, (float) $stranger->fresh()->total_money);
    }

    public function test_request_accepts_balanced_custom_amounts(): void
    {
        [$creator, $first] = $this->makeParticipants();
        $this->actingAs($creator);

        $this->post(route('incomes.store'), [
            'amount' => 500,
            'concept' => 'Venta compartida',
            'created_at' => now()->toDateString(),
            'split_enabled' => true,
            'split_with' => [$first->id],
            'split_amounts' => [$creator->id => 300, $first->id => 200],
        ])->assertRedirect(route('incomes.index'));

        $this->assertSame(2, Income::count());
        $this->assertMoney(self::INITIAL_MONEY + 300.0, (float) $creator->fresh()->total_money);
        $this->assertMoney(self::INITIAL_MONEY + 200.0, (float) $first->fresh()->total_money);
    }

    public function test_split_total_amount_accessor_rebuilds_the_full_amount(): void
    {
        [$creator, $first, $second] = $this->makeParticipants();
        $this->actingAs($creator);

        $income = app(CreateIncomeAction::class)->execute($this->incomeData([
            'amount' => 300,
            'split_enabled' => true,
            'split_with' => [$first->id, $second->id],
        ]));

        $this->assertMoney(300.0, $income->split_total_amount, 'El formulario de edicion debe recibir el monto total.');
    }

    public function test_linked_users_endpoint_lists_people_to_split_with(): void
    {
        [$creator, $first, $second] = $this->makeParticipants();
        $this->actingAs($creator);

        $this->getJson(route('incomes.get-linked-users'))
            ->assertOk()
            ->assertJsonCount(2, 'linked_users')
            ->assertJsonFragment(['id' => $first->id])
            ->assertJsonFragment(['id' => $second->id]);
    }

    public function test_income_index_and_edit_expose_the_full_shared_amount(): void
    {
        [$creator, $first, $second] = $this->makeParticipants();
        $this->actingAs($creator);

        $income = app(CreateIncomeAction::class)->execute($this->incomeData([
            'amount' => 300,
            'split_enabled' => true,
            'split_with' => [$first->id, $second->id],
        ]));

        $this->get(route('incomes.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('incomes.data.0.amount', 100)
                ->where('incomes.data.0.split_total_amount', 300)
                ->etc());

        $this->get(route('incomes.edit', $income))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('income.split_total_amount', 300)
                ->etc());
    }
}
