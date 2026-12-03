<?php
declare(strict_types=1);

// Reads and normalizes submitted service form values (shared by add-service.php and update-service.php).

function oflc_service_form_request_value(array $data, string $key, string $default = ''): string
{
    if (!isset($data[$key])) {
        return $default;
    }

    return trim((string) $data[$key]);
}

function oflc_service_form_request_values(array $data, string $key): array
{
    if (!isset($data[$key])) {
        return [];
    }

    $value = $data[$key];
    if (!is_array($value)) {
        $value = [$value];
    }

    return array_values(array_filter(array_map(static function ($item): string {
        return trim((string) $item);
    }, $value), static function (string $item): bool {
        return $item !== '';
    }));
}

function oflc_service_form_normalize_stanza_text($value): string
{
    $value = trim((string) $value);
    if ($value === '') {
        return '';
    }

    $value = preg_replace('/\s+/', ' ', $value) ?? $value;

    return trim($value);
}

function oflc_service_form_request_stanza_map(array $data, string $key): array
{
    $value = $data[$key] ?? [];
    if (!is_array($value)) {
        return [];
    }

    $map = [];
    foreach ($value as $rowKey => $rowValue) {
        $normalizedKey = trim((string) $rowKey);
        if ($normalizedKey === '') {
            continue;
        }

        $map[$normalizedKey] = oflc_service_form_normalize_stanza_text($rowValue);
    }

    return $map;
}

function oflc_service_form_parse_hymn_row_order(array $data): array
{
    $raw = trim((string) ($data['hymn_row_order'] ?? ''));
    if ($raw === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return [];
    }

    $order = [];
    foreach ($decoded as $key) {
        $key = trim((string) $key);
        if ($key !== '') {
            $order[] = $key;
        }
    }

    return array_values(array_unique($order));
}
