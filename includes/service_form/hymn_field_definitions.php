<?php
declare(strict_types=1);

// Hymn field layout for a service setting, shared by add-service.php and ajax/get_hymn_fill_templates.php.

require_once __DIR__ . '/../hymn_layout.php';

function oflc_build_hymn_field_definitions($selected_service_setting_detail, array $hymn_slots): array
{
    $abbreviation = trim((string) ($selected_service_setting_detail['abbreviation'] ?? ''));
    $definitions = [];

    $slot_label = static function (string $slot_name, string $fallback) use ($hymn_slots): string {
        return isset($hymn_slots[$slot_name]['slot_name']) && trim((string) $hymn_slots[$slot_name]['slot_name']) !== ''
            ? (string) $hymn_slots[$slot_name]['slot_name']
            : $fallback;
    };

    if (in_array($abbreviation, ['DS1', 'DS2', 'DS3', 'DS4'], true)) {
        $definitions[] = [
            'index' => 1,
            'label' => $slot_label('Opening Hymn', 'Opening Hymn'),
            'slot_name' => 'Opening Hymn',
            'sort_order' => 1,
            'toggle_name' => null,
            'toggle_label' => null,
        ];
        $definitions[] = [
            'index' => 2,
            'label' => $slot_label('Chief Hymn', 'Chief Hymn'),
            'slot_name' => 'Chief Hymn',
            'sort_order' => 1,
            'toggle_name' => null,
            'toggle_label' => null,
        ];

        for ($distribution_index = 3; $distribution_index <= 7; $distribution_index++) {
            $definitions[] = [
                'index' => $distribution_index,
                'label' => $slot_label('Distribution Hymn', 'Distribution Hymn') . ' ' . ($distribution_index - 2),
                'slot_name' => 'Distribution Hymn',
                'sort_order' => $distribution_index - 2,
                'toggle_name' => null,
                'toggle_label' => null,
            ];
        }

        $definitions[] = [
            'index' => 8,
            'label' => $slot_label('Closing Hymn', 'Closing Hymn'),
            'slot_name' => 'Closing Hymn',
            'sort_order' => 1,
            'toggle_name' => null,
            'toggle_label' => null,
        ];

        return $definitions;
    }

    if (in_array($abbreviation, ['Matins', 'Vespers'], true)) {
        return [
            [
                'index' => 1,
                'label' => $slot_label('Opening Hymn', 'Opening Hymn'),
                'slot_name' => 'Opening Hymn',
                'sort_order' => 1,
                'toggle_name' => null,
                'toggle_label' => null,
            ],
            [
                'index' => 2,
                'label' => $slot_label('Office Hymn', 'Office Hymn'),
                'slot_name' => 'Office Hymn',
                'sort_order' => 1,
                'toggle_name' => null,
                'toggle_label' => null,
            ],
            [
                'index' => 3,
                'label' => $slot_label('Closing Hymn', 'Closing Hymn'),
                'slot_name' => 'Closing Hymn',
                'sort_order' => 1,
                'toggle_name' => null,
                'toggle_label' => null,
            ],
        ];
    }

    $generic_hymn_count = oflc_hymn_layout_get_generic_hymn_count($abbreviation);

    for ($index = 1; $index <= $generic_hymn_count; $index++) {
        $definitions[] = [
            'index' => $index,
            'label' => $slot_label('Other Hymn', 'Other Hymn') . ' ' . $index,
            'slot_name' => 'Other Hymn',
            'sort_order' => $index,
            'toggle_name' => null,
            'toggle_label' => null,
        ];
    }

    return $definitions;
}
