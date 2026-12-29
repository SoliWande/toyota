<?php

return [
    'sizes' => [
        'a4' => ['label' => 'A4', 'width_mm' => 210, 'height_mm' => 297],
        'a3' => ['label' => 'A3', 'width_mm' => 297, 'height_mm' => 420, 'min_dpi' => 300],
        '600x1600' => ['label' => 'Standee', 'width_mm' => 600, 'height_mm' => 1600, 'min_dpi' => 150],
        '800x1800' => ['label' => 'Standee', 'width_mm' => 800, 'height_mm' => 1800, 'min_dpi' => 150],
    ],

    // Approved artwork goes in resources/standee/templates. See the Task 19 tracking file.
    'templates' => [
        'a3' => null,
        '600x1600' => null,
        '800x1800' => null,
    ],
];
