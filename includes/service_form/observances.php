<?php
declare(strict_types=1);

// Observance, reading, setting and display helpers shared by add-service.php and update-service.php.

function oflc_service_form_get_liturgical_color_display($color): string
{
    $color = trim((string) $color);

    return $color === '' ? '' : strtoupper($color);
}

function oflc_service_form_get_liturgical_color_text_class($color): string
{
    $color = strtolower(trim((string) $color));

    switch ($color) {
        case 'gold':
            return 'service-card-color-gold';
        case 'green':
            return 'service-card-color-green';
        case 'violet':
        case 'purple':
            return 'service-card-color-violet';
        case 'blue':
            return 'service-card-color-blue';
        case 'rose':
        case 'pink':
            return 'service-card-color-rose';
        case 'scarlet':
            return 'service-card-color-scarlet';
        case 'red':
            return 'service-card-color-red';
        case 'black':
            return 'service-card-color-black';
        case 'white':
        case '':
        default:
            return 'service-card-color-dark';
    }
}

function oflc_service_form_clean_reading_text($text, bool $removeAntiphon = false): string
{
    $text = trim((string) $text);
    if ($text === '') {
        return '';
    }

    $text = preg_replace('/\s*\n\s*/', ' ', $text) ?? $text;

    if ($removeAntiphon) {
        $text = preg_replace('/\s*\(antiphon:[^)]+\)/i', '', $text) ?? $text;
    }

    return trim($text);
}

function oflc_service_form_find_service_setting_detail(array $serviceSettings, string $input): ?array
{
    $normalizedInput = strtolower(trim($input));
    if ($normalizedInput === '') {
        return null;
    }

    foreach ($serviceSettings as $serviceSetting) {
        $settingName = strtolower(trim((string) ($serviceSetting['setting_name'] ?? '')));
        $abbreviation = strtolower(trim((string) ($serviceSetting['abbreviation'] ?? '')));

        if ($normalizedInput === $settingName || ($abbreviation !== '' && $normalizedInput === $abbreviation)) {
            return $serviceSetting;
        }
    }

    return null;
}

function oflc_service_form_build_service_setting_catalog_payload(array $serviceSettings): array
{
    $payload = [
        'by_id' => [],
        'name_lookup' => [],
    ];

    foreach ($serviceSettings as $serviceSetting) {
        $serviceSettingId = (int) ($serviceSetting['id'] ?? 0);
        $settingName = trim((string) ($serviceSetting['setting_name'] ?? ''));
        $abbreviation = trim((string) ($serviceSetting['abbreviation'] ?? ''));
        $pageNumber = trim((string) ($serviceSetting['page_number'] ?? ''));

        if ($serviceSettingId <= 0 || $settingName === '') {
            continue;
        }

        $payload['by_id'][$serviceSettingId] = [
            'id' => $serviceSettingId,
            'setting_name' => $settingName,
            'abbreviation' => $abbreviation,
            'page_number' => $pageNumber,
        ];

        $payload['name_lookup'][strtolower($settingName)] = $serviceSettingId;
        if ($abbreviation !== '' && !isset($payload['name_lookup'][strtolower($abbreviation)])) {
            $payload['name_lookup'][strtolower($abbreviation)] = $serviceSettingId;
        }
    }

    return $payload;
}

function oflc_service_form_get_passion_cycle_year_for_service_date(?DateTimeImmutable $serviceDate): ?int
{
    if (!$serviceDate instanceof DateTimeImmutable) {
        return null;
    }

    $year = (int) $serviceDate->format('Y');

    return (($year - 2025) % 4 + 4) % 4 + 1;
}

function oflc_service_form_build_small_catechism_lookup(array $options): array
{
    $lookup = [];

    foreach ($options as $option) {
        $id = (int) ($option['id'] ?? 0);
        if ($id <= 0) {
            continue;
        }

        $label = trim((string) ($option['label'] ?? ''));
        if ($label !== '') {
            $lookup[strtolower($label)] = $id;
        }

        $abbreviation = trim((string) ($option['abbreviation'] ?? ''));
        if ($abbreviation !== '' && !isset($lookup[strtolower($abbreviation)])) {
            $lookup[strtolower($abbreviation)] = $id;
        }
    }

    return $lookup;
}

function oflc_service_form_filter_passion_reading_options_for_service_date(array $options, ?DateTimeImmutable $serviceDate): array
{
    $cycleYear = oflc_service_form_get_passion_cycle_year_for_service_date($serviceDate);
    if ($cycleYear === null) {
        return $options;
    }

    $filtered = array_values(array_filter($options, static function (array $option) use ($cycleYear): bool {
        return (int) ($option['cycle_year'] ?? 0) === $cycleYear;
    }));

    return $filtered !== [] ? $filtered : $options;
}

function oflc_service_form_is_advent_midweek_observance_name(string $name): bool
{
    $normalizedName = strtolower(trim($name));

    return $normalizedName !== ''
        && strpos($normalizedName, 'advent') !== false
        && (strpos($normalizedName, 'midweek') !== false || strpos($normalizedName, 'midwk') !== false);
}

function oflc_service_form_is_lent_midweek_observance_name(string $name): bool
{
    $normalizedName = strtolower(trim($name));

    return $normalizedName !== ''
        && strpos($normalizedName, 'lent') !== false
        && (strpos($normalizedName, 'midweek') !== false || strpos($normalizedName, 'midwk') !== false);
}

function oflc_service_form_humanize_logic_key(string $logicKey): string
{
    $label = str_replace('_', ' ', $logicKey);
    $label = ucwords($label);
    $label = str_replace([' And ', ' Of ', ' Our ', ' The '], [' and ', ' of ', ' our ', ' the '], $label);

    return $label;
}

function oflc_service_form_format_short_weekday(DateTimeImmutable $date): string
{
    switch ($date->format('w')) {
        case '0':
            return 'S';
        case '1':
            return 'M';
        case '2':
            return 'T';
        case '3':
            return 'W';
        case '4':
            return 'R';
        case '5':
            return 'F';
        case '6':
            return 'Sa';
        default:
            return '';
    }
}
