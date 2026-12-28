<?php

declare(strict_types=1);

namespace App\Web\Portal\DesignGuide;

/** Samples shown by the guide for the design token and material stylesheets. */
final class DesignTokens
{
    public const STYLESHEET = '/design/guide.css';
    public const ELEVATIONS = [
        0,
        1,
        2,
        3,
        4,
    ];
    private const SHADE_STEPS = [
        50,
        100,
        200,
        300,
        400,
        500,
        600,
        700,
        800,
        900,
    ];
    private const NEUTRAL_STEPS = [
        0,
        ...self::SHADE_STEPS,
    ];

    public const SCALES = [
        'design.aluminum' => [
            'neutral',
            self::NEUTRAL_STEPS,
        ],
        'design.graphite' => [
            'graphite',
            self::NEUTRAL_STEPS,
        ],
        'design.aqua_blue' => [
            'aqua',
            self::SHADE_STEPS,
        ],
    ];

    public const SEMANTICS = [
        'background',
        'text',
        'text-secondary',
        'text-muted',
        'link',
        'accent',
        'border',
        'border-subtle',
        'border-strong',
        'focus',
        'selection',
    ];

    public const MATERIALS = [
        'canvas' => 'design.material_canvas',
        'chrome' => 'design.material_chrome',
        'secondary' => 'design.material_secondary',
        'raised' => 'design.material_raised',
        'inset' => 'design.material_inset',
        'control' => 'design.material_control',
        'selected' => 'design.material_selected',
    ];

    public const EXPERIMENTS = [
        'smooth' => 'design.experiment_smooth',
        'fine' => 'design.experiment_fine',
        'coarse' => 'design.experiment_coarse',
        'standard' => 'design.experiment_standard',
        'strong' => 'design.experiment_strong',
        'flat' => 'design.experiment_flat',
        'unlit' => 'design.experiment_unlit',
        'deep' => 'design.experiment_deep',
        'blue' => 'design.experiment_blue',
    ];
}
