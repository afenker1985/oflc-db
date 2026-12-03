<?php
declare(strict_types=1);

// Hymn editor helpers shared by add-service.php and update-service.php.

require_once __DIR__ . '/request.php';

function oflc_service_form_find_definition_index(array $definitions, string $slotName, int $sortOrder = 1): ?int
{
    foreach ($definitions as $definition) {
        if ((string) ($definition['slot_name'] ?? '') === $slotName && (int) ($definition['sort_order'] ?? 1) === $sortOrder) {
            return (int) ($definition['index'] ?? 0);
        }
    }

    return null;
}

function oflc_service_form_find_definition_index_by_display_order(array $definitions, int $displaySortOrder): ?int
{
    if ($displaySortOrder <= 0) {
        return null;
    }

    foreach ($definitions as $definition) {
        if ((int) ($definition['index'] ?? 0) === $displaySortOrder) {
            return $displaySortOrder;
        }
    }

    return null;
}

function oflc_service_form_normalize_hymn_slot_name(string $slotName): string
{
    if ($slotName === 'Processional Hymn') {
        return 'Opening Hymn';
    }

    if ($slotName === 'Recessional Hymn') {
        return 'Closing Hymn';
    }

    return $slotName;
}

function oflc_service_form_build_hymn_editor_state(array $definitions, array $usageRows): array
{
    $hymns = [];
    $order = [];
    foreach ($definitions as $definition) {
        $definitionIndex = (int) ($definition['index'] ?? 0);
        if ($definitionIndex <= 0) {
            continue;
        }

        $hymns[$definitionIndex] = '';
        $order[] = 'base:' . $definitionIndex;
    }

    $state = [
        'hymns' => $hymns,
        'stanzas' => [],
        'extra_rows' => [],
        'order' => $order,
        'next_extra_id' => 1,
    ];
    $slotOccurrenceCounts = [];
    $definitionCount = count($definitions);
    $canRepairOtherHymnRowsByPosition = $definitionCount > 0 && (oflc_hymn_layout_get_mode($definitions) === 'generic' || count($usageRows) <= $definitionCount);

    foreach ($usageRows as $row) {
        $slotName = oflc_service_form_normalize_hymn_slot_name(trim((string) ($row['slot_name'] ?? '')));
        $displaySortOrder = (int) ($row['sort_order'] ?? 0);
        $label = oflc_service_db_format_hymn_label($row);
        $targetIndex = null;

        if ($label === '') {
            continue;
        }

        if ($slotName !== '' && $slotName !== 'Other Hymn') {
            $slotOccurrenceCounts[$slotName] = ($slotOccurrenceCounts[$slotName] ?? 0) + 1;
            $targetIndex = oflc_service_form_find_definition_index($definitions, $slotName, $slotOccurrenceCounts[$slotName]);
            if ($targetIndex === null) {
                $targetIndex = oflc_service_form_find_definition_index($definitions, $slotName, 1);
            }
        } elseif ($canRepairOtherHymnRowsByPosition) {
            $targetIndex = oflc_service_form_find_definition_index_by_display_order($definitions, $displaySortOrder);
        }

        if ($targetIndex !== null && isset($state['hymns'][$targetIndex]) && $state['hymns'][$targetIndex] === '') {
            $state['hymns'][$targetIndex] = $label;
            $state['stanzas'][$targetIndex] = oflc_service_form_normalize_stanza_text($row['stanzas'] ?? '');
            continue;
        }

        $extraKey = 'extra:' . $state['next_extra_id'];
        $state['next_extra_id']++;
        $state['extra_rows'][] = [
            'key' => $extraKey,
            'value' => $label,
            'slot_name' => $slotName === 'Distribution Hymn' ? 'Distribution Hymn' : 'Other Hymn',
            'stanzas' => oflc_service_form_normalize_stanza_text($row['stanzas'] ?? ''),
        ];
        if ($displaySortOrder > 0) {
            array_splice(
                $state['order'],
                min(max($displaySortOrder - 1, 0), count($state['order'])),
                0,
                [$extraKey]
            );
        } else {
            $state['order'][] = $extraKey;
        }
    }

    return $state;
}

function oflc_service_form_resolve_hymn_id(string $value, array $lookupByKey): ?int
{
    $value = trim($value);
    if ($value === '') {
        return null;
    }

    if (!isset($lookupByKey[$value]) || (int) $lookupByKey[$value] <= 0) {
        return null;
    }

    return (int) $lookupByKey[$value];
}
