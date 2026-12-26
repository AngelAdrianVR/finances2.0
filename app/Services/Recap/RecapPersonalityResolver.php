<?php

namespace App\Services\Recap;

/**
 * Turns the yearly numbers into a friendly "financial personality" for the recap.
 */
class RecapPersonalityResolver
{
    private const CATEGORY_TRAITS = [
        'Alimentos y bebidas' => 'La mesa es tu centro de operaciones: cada comida es una pequeña celebración.',
        'Transporte' => 'Vives en movimiento: el camino también es parte de tu historia.',
        'Servicios' => 'Tu hogar es tu fortaleza y lo mantienes funcionando sin fallas.',
        'Compras' => 'Encontrar el detalle perfecto es tu debilidad… y tu forma de celebrar.',
        'Salud y bienestar' => 'Cuidarte es tu prioridad y tu cartera lo agradece.',
        'Entretenimiento' => 'Coleccionas experiencias: la vida está para disfrutarla.',
        'Educación y desarrollo personal' => 'Inviertes en ti: cada curso y cada libro suman.',
        'Otro' => 'Tienes gustos únicos y un presupuesto que sigue tu propio ritmo.',
    ];

    private const DEFAULT_TRAIT = 'Tus movimientos cuentan una historia muy tuya.';

    /**
     * @param  array{income: float, outcome: float, net: float, savings_rate: float, top_category: ?string}  $metrics
     * @return array{key: string, title: string, tagline: string, description: string, emoji: string}
     */
    public function resolve(array $metrics): array
    {
        $income = (float) ($metrics['income'] ?? 0);
        $outcome = (float) ($metrics['outcome'] ?? 0);
        $rate = (float) ($metrics['savings_rate'] ?? 0);
        $topCategory = $metrics['top_category'] ?? null;

        [$key, $title, $emoji] = match (true) {
            $income === 0.0 && $outcome === 0.0 => ['ghost', 'El Misterioso', '👻'],
            $income === 0.0 => ['explorer', 'El Explorador', '🧭'],
            $rate >= 40 => ['architect', 'El Arquitecto del Ahorro', '🏛️'],
            $rate >= 20 => ['strategist', 'El Estratega', '🧠'],
            $rate >= 5 => ['equilibrist', 'El Equilibrista', '⚖️'],
            $rate >= 0 => ['survivor', 'El Superviviente', '🛟'],
            default => ['free-spirit', 'El Espíritu Libre', '🔥'],
        };

        $tagline = match (true) {
            $income === 0.0 && $outcome === 0.0 => 'Casi no dejaste rastro este año.',
            $income === 0.0 => 'Registraste gastos, pero ningún ingreso. El próximo año es para darle la vuelta.',
            $rate >= 40 => 'Guardaste el '.$this->formatPercent($rate).' de todo lo que entró. Nivel leyenda.',
            $rate >= 20 => 'Guardaste el '.$this->formatPercent($rate).' de tus ingresos. Decisión tras decisión.',
            $rate >= 5 => 'Guardaste el '.$this->formatPercent($rate).' de lo que ingresaste. Paso a paso.',
            $rate >= 0 => 'Cerrar en positivo ya es ganar: te quedó el '.$this->formatPercent($rate).' de lo que ingresaste.',
            default => 'Gastaste '.$this->formatPercent($rate).' más de lo que ingresaste. Año intenso, sin duda.',
        };

        return [
            'key' => $key,
            'title' => $title,
            'tagline' => $tagline,
            'description' => self::CATEGORY_TRAITS[$topCategory] ?? self::DEFAULT_TRAIT,
            'emoji' => $emoji,
        ];
    }

    private function formatPercent(float $value): string
    {
        return number_format(abs($value), 1).'%';
    }
}
