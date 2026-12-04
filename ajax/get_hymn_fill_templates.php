<?php
declare(strict_types=1);

// Returns past services' hymns that match one service setting and observance,
// for the "Fill hymns from" picker on add-service.php and update-service.php.

header('Content-Type: application/json');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/db/service-db-read.php';
require_once __DIR__ . '/../includes/service_form/request.php';
require_once __DIR__ . '/../includes/service_form/hymn_editor.php';
require_once __DIR__ . '/../includes/service_form/hymn_field_definitions.php';

try {
    $serviceSettingsById = [];
    foreach (oflc_service_db_fetch_service_settings($pdo) as $serviceSetting) {
        $serviceSettingsById[(string) $serviceSetting['id']] = $serviceSetting;
    }

    $templates = oflc_service_db_fetch_hymn_fill_templates(
        $pdo,
        $serviceSettingsById,
        oflc_service_db_fetch_hymn_slots($pdo),
        'oflc_service_form_normalize_stanza_text',
        'oflc_build_hymn_field_definitions',
        'oflc_service_form_build_hymn_editor_state',
        [
            'service_setting_id' => (int) ($_GET['service_setting_id'] ?? 0),
            'liturgical_calendar_id' => (int) ($_GET['liturgical_calendar_id'] ?? 0),
            'logic_key' => (string) ($_GET['logic_key'] ?? ''),
            'observance_name' => (string) ($_GET['observance_name'] ?? ''),
        ]
    );

    echo json_encode($templates, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('Hymn fill template lookup failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to load hymn templates.']);
}
