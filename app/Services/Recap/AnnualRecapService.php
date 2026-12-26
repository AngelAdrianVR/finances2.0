<?php

namespace App\Services\Recap;

use App\Models\Income;
use App\Models\Investment;
use App\Models\Loan;
use App\Models\Outcome;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Builds the yearly recap payload for a single user: every figure is
 * scoped to that user and to the calendar year that is ending.
 */
class AnnualRecapService
{
    private const MONTH_LABELS = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
    ];

    private const WEEKDAY_LABELS = [
        0 => 'Domingo', 1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles',
        4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado',
    ];

    public function __construct(
        private readonly RecapPersonalityResolver $personalityResolver,
    ) {}

    public function build(User $user, ?int $year = null): array
    {
        $year ??= (int) now()->year;
        $start = Carbon::createFromDate($year, 1, 1)->startOfDay();
        $end = Carbon::createFromDate($year, 12, 31)->endOfDay();
        $isCurrentYear = $year === (int) now()->year;

        $incomes = Income::where('user_id', $user->id)
            ->whereBetween('created_at', [$start, $end])
            ->orderBy('created_at')
            ->get(['id', 'amount', 'category', 'concept', 'payment_method', 'created_at', 'user_id']);

        $outcomes = Outcome::where('user_id', $user->id)
            ->whereBetween('created_at', [$start, $end])
            ->orderBy('created_at')
            ->get(['id', 'amount', 'category', 'concept', 'payment_method', 'description', 'created_at', 'user_id']);

        $incomeTotal = round((float) $incomes->sum('amount'), 2);
        $outcomeTotal = round((float) $outcomes->sum('amount'), 2);
        $net = round($incomeTotal - $outcomeTotal, 2);

        $monthsElapsed = $isCurrentYear ? max((int) now()->month, 1) : 12;
        $dailyAverage = round($outcomeTotal / max(1, $this->elapsedDays($start, $end, $isCurrentYear)), 2);

        $outcomeCategories = $this->categoryBreakdown($outcomes);
        $incomeCategories = $this->categoryBreakdown($incomes);

        $personality = $this->personalityResolver->resolve([
            'income' => $incomeTotal,
            'outcome' => $outcomeTotal,
            'net' => $net,
            'savings_rate' => $this->savingsRate($incomeTotal, $outcomeTotal),
            'top_category' => $outcomeCategories[0]['category'] ?? null,
        ]);

        return [
            'year' => $year,
            'is_current_year' => $isCurrentYear,
            'user' => [
                'name' => $user->name,
                'first_name' => $this->firstName($user->name),
            ],
            'summary' => [
                'income' => $incomeTotal,
                'outcome' => $outcomeTotal,
                'net' => $net,
                'savings_rate' => $this->savingsRate($incomeTotal, $outcomeTotal),
                'income_count' => $incomes->count(),
                'outcome_count' => $outcomes->count(),
                'movement_count' => $incomes->count() + $outcomes->count(),
                'months_elapsed' => $monthsElapsed,
                'avg_monthly_income' => round($incomeTotal / $monthsElapsed, 2),
                'avg_monthly_outcome' => round($outcomeTotal / $monthsElapsed, 2),
                'daily_average_outcome' => $dailyAverage,
            ],
            'peak' => $this->buildPeak($outcomes),
            'categories' => [
                'outcome' => $outcomeCategories,
                'income' => $incomeCategories,
            ],
            'concepts' => [
                'outcome' => $this->topConcepts($outcomes),
                'income' => $this->topConcepts($incomes),
            ],
            'monthly' => $this->monthlySeries($incomes, $outcomes),
            'payment_methods' => [
                'outcome' => $this->paymentMethodBreakdown($outcomes),
                'income' => $this->paymentMethodBreakdown($incomes),
            ],
            'loans' => $this->buildLoans($user, $start, $end),
            'investments' => $this->buildInvestments($user),
            'personality' => $personality,
            'facts' => $this->buildFacts($incomes, $outcomes, $year),
        ];
    }

    private function elapsedDays(Carbon $start, Carbon $end, bool $isCurrentYear): int
    {
        if (! $isCurrentYear) {
            return (int) $start->diffInDays($end) + 1;
        }

        return (int) $start->diffInDays(now()->startOfDay()) + 1;
    }

    private function savingsRate(float $income, float $outcome): float
    {
        if ($income <= 0.0) {
            return 0.0;
        }

        return round((($income - $outcome) / $income) * 100, 1);
    }

    private function firstName(string $name): string
    {
        return trim(explode(' ', $name)[0] ?? '');
    }

    private function categoryBreakdown(Collection $movements): array
    {
        $totals = [];

        foreach ($movements as $movement) {
            $key = $movement->category ?: 'Otro';
            $totals[$key] = ($totals[$key] ?? 0.0) + (float) $movement->amount;
        }

        arsort($totals);
        $grandTotal = array_sum($totals);

        return collect($totals)
            ->map(fn (float $total, string $category) => [
                'category' => $category,
                'total' => round($total, 2),
                'percentage' => $grandTotal > 0 ? round(($total / $grandTotal) * 100, 1) : 0.0,
            ])
            ->values()
            ->all();
    }

    private function paymentMethodBreakdown(Collection $movements): array
    {
        $totals = [];

        foreach ($movements as $movement) {
            $key = $movement->payment_method ?: 'Sin especificar';
            $totals[$key] = ($totals[$key] ?? 0.0) + (float) $movement->amount;
        }

        arsort($totals);
        $grandTotal = array_sum($totals);

        return collect($totals)
            ->map(fn (float $total, string $method) => [
                'method' => $method,
                'total' => round($total, 2),
                'percentage' => $grandTotal > 0 ? round(($total / $grandTotal) * 100, 1) : 0.0,
            ])
            ->values()
            ->all();
    }

    private function topConcepts(Collection $movements): array
    {
        return $movements
            ->groupBy(fn ($movement) => $movement->concept ?: 'Sin concepto')
            ->map(fn (Collection $group, string $concept) => [
                'concept' => $concept,
                'total' => round((float) $group->sum('amount'), 2),
                'count' => $group->count(),
                'category' => $group->first()->category,
            ])
            ->sortByDesc('total')
            ->take(5)
            ->values()
            ->all();
    }

    /**
     * Day with the highest spending, plus the busiest day by movement count.
     */
    private function buildPeak(Collection $outcomes): ?array
    {
        if ($outcomes->isEmpty()) {
            return null;
        }

        $byDay = $outcomes
            ->groupBy(fn ($outcome) => Carbon::parse($outcome->created_at)->toDateString())
            ->map(fn (Collection $group, string $day) => [
                'date' => $day,
                'total' => round((float) $group->sum('amount'), 2),
                'count' => $group->count(),
            ])
            ->sortByDesc('total')
            ->values();

        $peak = $byDay->first();
        $date = Carbon::parse($peak['date']);

        $busiest = $byDay->sortByDesc('count')->first();
        $busiestDate = Carbon::parse($busiest['date']);

        return [
            'date' => $peak['date'],
            'label' => sprintf('%d de %s', $date->day, mb_strtolower(self::MONTH_LABELS[$date->month])),
            'weekday' => self::WEEKDAY_LABELS[$date->dayOfWeek],
            'total' => $peak['total'],
            'count' => $peak['count'],
            'busiest_day' => [
                'date' => $busiest['date'],
                'label' => sprintf('%d de %s', $busiestDate->day, mb_strtolower(self::MONTH_LABELS[$busiestDate->month])),
                'weekday' => self::WEEKDAY_LABELS[$busiestDate->dayOfWeek],
                'count' => $busiest['count'],
                'total' => $busiest['total'],
            ],
            'top_expense' => (function () use ($outcomes) {
                $top = $outcomes->sortByDesc('amount')->first();

                return [
                    'concept' => $top->concept ?: 'Sin concepto',
                    'category' => $top->category ?: 'Otro',
                    'amount' => round((float) $top->amount, 2),
                    'date' => Carbon::parse($top->created_at)->toDateString(),
                ];
            })(),
        ];
    }

    private function monthlySeries(Collection $incomes, Collection $outcomes): array
    {
        $incomeByMonth = array_fill(1, 12, 0.0);
        $outcomeByMonth = array_fill(1, 12, 0.0);

        foreach ($incomes as $income) {
            $month = (int) Carbon::parse($income->created_at)->month;
            $incomeByMonth[$month] += (float) $income->amount;
        }

        foreach ($outcomes as $outcome) {
            $month = (int) Carbon::parse($outcome->created_at)->month;
            $outcomeByMonth[$month] += (float) $outcome->amount;
        }

        $months = [];

        for ($month = 1; $month <= 12; $month++) {
            $months[] = [
                'month' => $month,
                'label' => self::MONTH_LABELS[$month],
                'income' => round($incomeByMonth[$month], 2),
                'outcome' => round($outcomeByMonth[$month], 2),
                'net' => round($incomeByMonth[$month] - $outcomeByMonth[$month], 2),
            ];
        }

        $topIncomeMonth = collect($months)->sortByDesc('income')->first();
        $topOutcomeMonth = collect($months)->sortByDesc('outcome')->first();

        return [
            'months' => $months,
            'highest_income_month' => $topIncomeMonth['income'] > 0 ? [
                'month' => $topIncomeMonth['month'],
                'label' => $topIncomeMonth['label'],
                'total' => $topIncomeMonth['income'],
            ] : null,
            'highest_outcome_month' => $topOutcomeMonth['outcome'] > 0 ? [
                'month' => $topOutcomeMonth['month'],
                'label' => $topOutcomeMonth['label'],
                'total' => $topOutcomeMonth['outcome'],
            ] : null,
        ];
    }

    private function buildLoans(User $user, Carbon $start, Carbon $end): array
    {
        $loans = Loan::where('user_id', $user->id)->get(['id', 'type', 'amount', 'status', 'loan_date', 'user_id']);

        $payments = Payment::whereIn('loan_id', $loans->pluck('id'))
            ->whereBetween('date', [$start, $end])
            ->get(['id', 'loan_id', 'amount', 'interest', 'capital', 'date']);

        $loansByType = fn (string $type) => $loans->where('type', $type);

        $given = $loansByType('Otorgado');
        $received = $loansByType('Recibido');

        $givenPayments = $payments->whereIn('loan_id', $given->pluck('id'));
        $receivedPayments = $payments->whereIn('loan_id', $received->pluck('id'));

        return [
            'given' => [
                'count' => $given->count(),
                'amount' => round((float) $given->sum('amount'), 2),
                'payments' => round((float) $givenPayments->sum('amount'), 2),
                'interest' => round((float) $givenPayments->sum('interest'), 2),
                'capital' => round((float) $givenPayments->sum('capital'), 2),
                'active_count' => $given->where('status', 'En curso')->count(),
            ],
            'received' => [
                'count' => $received->count(),
                'amount' => round((float) $received->sum('amount'), 2),
                'payments' => round((float) $receivedPayments->sum('amount'), 2),
                'interest' => round((float) $receivedPayments->sum('interest'), 2),
                'capital' => round((float) $receivedPayments->sum('capital'), 2),
                'active_count' => $received->where('status', 'En curso')->count(),
            ],
            'payments_total' => round((float) $payments->sum('amount'), 2),
            'interest_total' => round((float) $payments->sum('interest'), 2),
            'new_loans' => $loans->whereBetween('loan_date', [$start, $end])->count(),
        ];
    }

    private function buildInvestments(User $user): array
    {
        $investments = Investment::where('user_id', $user->id)->get(['id', 'amount', 'annual_rate', 'user_id']);

        return [
            'count' => $investments->count(),
            'amount' => round((float) $investments->sum('amount'), 2),
            'projected_annual_interest' => round(
                $investments->sum(fn (Investment $investment) => $investment->amount * ($investment->annual_rate / 100)),
                2
            ),
        ];
    }

    /**
     * Small, shareable "fun facts" computed from the actual records.
     */
    private function buildFacts(Collection $incomes, Collection $outcomes, int $year): array
    {
        $facts = [];

        if ($outcomes->isNotEmpty()) {
            $weekdayTotals = array_fill(0, 7, 0.0);
            $weekdayCounts = array_fill(0, 7, 0);

            foreach ($outcomes as $outcome) {
                $weekday = (int) Carbon::parse($outcome->created_at)->dayOfWeek;
                $weekdayTotals[$weekday] += (float) $outcome->amount;
                $weekdayCounts[$weekday]++;
            }

            arsort($weekdayTotals);
            $topWeekday = (int) array_key_first($weekdayTotals);
            $facts[] = [
                'key' => 'weekday',
                'label' => self::WEEKDAY_LABELS[$topWeekday],
                'text' => 'es el día en que más gastas',
            ];

            $withDescription = $outcomes->filter(fn ($outcome) => filled($outcome->description ?? null))->count();

            if ($withDescription > 0) {
                $facts[] = [
                    'key' => 'described',
                    'label' => (string) $withDescription,
                    'text' => 'gastos con notas o descripción',
                ];
            }
        }

        $peakMonth = collect($outcomes)
            ->groupBy(fn ($outcome) => (int) Carbon::parse($outcome->created_at)->month)
            ->map(fn (Collection $group) => (float) $group->sum('amount'))
            ->sortDesc();

        if ($peakMonth->isNotEmpty()) {
            $month = (int) $peakMonth->keys()->first();
            $facts[] = [
                'key' => 'month',
                'label' => self::MONTH_LABELS[$month],
                'text' => 'fue tu mes más intenso en gastos',
            ];
        }

        if ($incomes->isNotEmpty()) {
            $topSource = $incomes->groupBy(fn ($income) => $income->category ?: 'Otro')
                ->map(fn (Collection $group) => (float) $group->sum('amount'))
                ->sortDesc()
                ->keys()
                ->first();

            $facts[] = [
                'key' => 'source',
                'label' => $topSource,
                'text' => 'fue tu principal fuente de ingresos',
            ];
        }

        $facts[] = [
            'key' => 'year',
            'label' => (string) $year,
            'text' => 'el año que pusiste en números',
        ];

        return $facts;
    }
}
