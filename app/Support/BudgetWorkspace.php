<?php

declare(strict_types=1);

namespace App\Support;

final class BudgetWorkspace
{
    /** Reactivar solo despues de adaptar la planeacion a las nuevas variables. */
    public const PREVIOUS_PLANNING_ENABLED = false;

    public const PATH = '/finanzas/presupuesto-gestion/variables';

    public const CATEGORIES = [
        'ingresos' => [
            'title' => 'Presupuestos de Ingresos',
            'description' => 'Variables que servirán de base para presupuestar los ingresos de la empresa.',
        ],
        'costos-gastos' => [
            'title' => 'Presupuestos de Costos y Gastos',
            'description' => 'Variables que servirán de base para presupuestar los costos y gastos de la operación.',
        ],
        'financieros' => [
            'title' => 'Presupuestos Financieros',
            'description' => 'Variables que servirán de base para presupuestar la actividad financiera.',
        ],
    ];
}
