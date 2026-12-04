<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/includes/db.php';

// Id reserved by the chapel schedule as a placeholder for custom (non-catechism) entries.
const OFLC_CATECHISM_PLACEHOLDER_ID = 999;

function oflc_catechism_fetch_rows(PDO $pdo): array
{
    $statement = $pdo->query(
        'SELECT id, chief_part, chief_part_id, question, abbreviation, question_order, is_active
         FROM small_catechism_mysql
         WHERE id <> ' . OFLC_CATECHISM_PLACEHOLDER_ID . '
         ORDER BY chief_part_id ASC, question_order ASC, id ASC'
    );

    return $statement->fetchAll();
}

// Counts active links per catechism id. The chapel table may not exist on older installs.
function oflc_catechism_fetch_usage_counts(PDO $pdo, string $table, string $ownerColumn): array
{
    try {
        $statement = $pdo->query(
            'SELECT small_catechism_id, COUNT(DISTINCT ' . $ownerColumn . ') AS total
             FROM ' . $table . '
             WHERE is_active = 1
             GROUP BY small_catechism_id'
        );
    } catch (PDOException $exception) {
        return [];
    }

    $counts = [];
    foreach ($statement->fetchAll() as $row) {
        $counts[(int) $row['small_catechism_id']] = (int) $row['total'];
    }

    return $counts;
}

function oflc_catechism_read_fields(array $data): array
{
    return [
        'chief_part' => trim((string) ($data['chief_part'] ?? '')),
        'chief_part_id' => (int) ($data['chief_part_id'] ?? 0),
        'question' => trim((string) ($data['question'] ?? '')),
        'abbreviation' => trim((string) ($data['abbreviation'] ?? '')),
        'question_order' => (int) ($data['question_order'] ?? 0),
        'is_active' => isset($data['is_active']) ? 1 : 0,
    ];
}

function oflc_catechism_validate(array $fields): ?string
{
    if ($fields['chief_part'] === '' || $fields['question'] === '' || $fields['abbreviation'] === '') {
        return 'Chief part, question and abbreviation are all required.';
    }
    if ($fields['chief_part_id'] < 1 || $fields['question_order'] < 1) {
        return 'Part number and order must be 1 or higher.';
    }
    $length = function_exists('mb_strlen') ? 'mb_strlen' : 'strlen';
    if ($length($fields['chief_part']) > 100 || $length($fields['question']) > 255 || $length($fields['abbreviation']) > 20) {
        return 'Chief part is limited to 100 characters, question to 255 and abbreviation to 20.';
    }

    return null;
}

function oflc_catechism_next_id(PDO $pdo): int
{
    $nextId = (int) $pdo->query(
        'SELECT COALESCE(MAX(id), 0) + 1 FROM small_catechism_mysql WHERE id < ' . OFLC_CATECHISM_PLACEHOLDER_ID
    )->fetchColumn();

    if ($nextId >= OFLC_CATECHISM_PLACEHOLDER_ID) {
        $nextId = (int) $pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM small_catechism_mysql')->fetchColumn();
    }

    return $nextId;
}

function oflc_catechism_redirect(string $type, string $message, ?int $focusId = null): void
{
    $_SESSION['oflc_catechism_flash'] = ['type' => $type, 'message' => $message];
    header('Location: catechism.php' . ($focusId !== null ? '#catechism-row-' . $focusId : ''), true, 303);
    exit;
}

function oflc_catechism_update_row(PDO $pdo, int $id, array $fields): void
{
    $statement = $pdo->prepare(
        'UPDATE small_catechism_mysql
         SET chief_part = :chief_part,
             chief_part_id = :chief_part_id,
             question = :question,
             abbreviation = :abbreviation,
             question_order = :question_order,
             is_active = :is_active
         WHERE id = :id'
    );
    $statement->execute($fields + ['id' => $id]);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $submittedRows = isset($_POST['rows']) && is_array($_POST['rows']) ? $_POST['rows'] : [];
    unset($submittedRows[OFLC_CATECHISM_PLACEHOLDER_ID]);
    $id = 0;

    try {
        if (isset($_POST['save_all'])) {
            $rowsToSave = [];
            foreach ($submittedRows as $rowId => $rowData) {
                $rowId = (int) $rowId;
                if ($rowId <= 0 || !is_array($rowData)) {
                    continue;
                }
                $fields = oflc_catechism_read_fields($rowData);
                $error = oflc_catechism_validate($fields);
                if ($error !== null) {
                    oflc_catechism_redirect('error', 'Nothing was saved. Row "' . ($fields['question'] !== '' ? $fields['question'] : '#' . $rowId) . '": ' . $error, $rowId);
                }
                $rowsToSave[$rowId] = $fields;
            }

            $pdo->beginTransaction();
            foreach ($rowsToSave as $rowId => $fields) {
                oflc_catechism_update_row($pdo, $rowId, $fields);
            }
            $pdo->commit();
            oflc_catechism_redirect('success', 'Saved all ' . count($rowsToSave) . ' catechism parts.');
        }

        if (isset($_POST['save_row'])) {
            $id = (int) $_POST['save_row'];
            if (!isset($submittedRows[$id]) || !is_array($submittedRows[$id])) {
                oflc_catechism_redirect('error', 'That row could not be found.');
            }
            $fields = oflc_catechism_read_fields($submittedRows[$id]);
            $error = oflc_catechism_validate($fields);
            if ($error !== null) {
                oflc_catechism_redirect('error', $error, $id);
            }
            oflc_catechism_update_row($pdo, $id, $fields);
            oflc_catechism_redirect('success', 'Saved "' . $fields['question'] . '".', $id);
        }

        if (isset($_POST['delete_row'])) {
            $id = (int) $_POST['delete_row'];
            if ($id === OFLC_CATECHISM_PLACEHOLDER_ID) {
                oflc_catechism_redirect('error', 'That row is reserved for the chapel schedule and cannot be changed here.');
            }
            $serviceUses = oflc_catechism_fetch_usage_counts($pdo, 'service_small_catechism_db', 'service_id')[$id] ?? 0;
            $chapelUses = oflc_catechism_fetch_usage_counts($pdo, 'chapel_small_catechism_usage_db', 'chapel_schedule_id')[$id] ?? 0;
            if ($serviceUses > 0 || $chapelUses > 0) {
                oflc_catechism_redirect('error', 'This part is used by services or chapel weeks, so it cannot be deleted. Uncheck Active instead.', $id);
            }

            $statement = $pdo->prepare('DELETE FROM small_catechism_mysql WHERE id = :id');
            $statement->execute(['id' => $id]);
            oflc_catechism_redirect('success', 'Deleted the catechism part.');
        }

        if ((string) ($_POST['action'] ?? '') === 'add') {
            $fields = oflc_catechism_read_fields($_POST);
            $error = oflc_catechism_validate($fields);
            if ($error !== null) {
                oflc_catechism_redirect('error', $error);
            }

            $newId = oflc_catechism_next_id($pdo);
            $statement = $pdo->prepare(
                'INSERT INTO small_catechism_mysql
                    (id, chief_part, chief_part_id, question, abbreviation, question_order, is_active)
                 VALUES
                    (:id, :chief_part, :chief_part_id, :question, :abbreviation, :question_order, :is_active)'
            );
            $statement->execute($fields + ['id' => $newId]);
            oflc_catechism_redirect('success', 'Added "' . $fields['question'] . '".', $newId);
        }
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Catechism save failed: ' . $exception->getMessage());
        oflc_catechism_redirect('error', 'The database rejected that change. Nothing was saved.', $id > 0 ? $id : null);
    }

    oflc_catechism_redirect('error', 'Unknown action.');
}

$flash = $_SESSION['oflc_catechism_flash'] ?? null;
unset($_SESSION['oflc_catechism_flash']);

$rows = oflc_catechism_fetch_rows($pdo);
$serviceUsage = oflc_catechism_fetch_usage_counts($pdo, 'service_small_catechism_db', 'service_id');
$chapelUsage = oflc_catechism_fetch_usage_counts($pdo, 'chapel_small_catechism_usage_db', 'chapel_schedule_id');

$chiefParts = [];
$groups = [];
foreach ($rows as $row) {
    $chiefParts[(int) $row['chief_part_id']] = (string) $row['chief_part'];
    $groups[(int) $row['chief_part_id'] . '|' . (string) $row['chief_part']][] = $row;
}
ksort($chiefParts);

$nextPartId = $chiefParts === [] ? 1 : (int) max(array_keys($chiefParts));

function oflc_catechism_h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$page_title = 'Small Catechism';
$stylesheet_files = [
    'css/main.css',
    'css/hymns.css',
    'css/services.css',
    'css/database.css',
    'css/catechism.css',
];
include 'includes/header.php';
?>

<div class="catechism-page">
<h3>Small Catechism</h3>

<p class="catechism-rubric">Edit any rows and press Save All, or Save on a single row. Unchecking Active hides a part from the service and chapel pickers without removing it from past services.</p>

<?php if (is_array($flash)): ?>
    <div class="catechism-message catechism-message-<?php echo $flash['type'] === 'success' ? 'success' : 'error'; ?>" role="status">
        <?php echo oflc_catechism_h($flash['message'] ?? ''); ?>
    </div>
<?php endif; ?>

<datalist id="catechism-chief-parts">
    <?php foreach ($chiefParts as $chiefPart): ?>
        <option value="<?php echo oflc_catechism_h($chiefPart); ?>"></option>
    <?php endforeach; ?>
</datalist>

<form method="post" action="catechism.php" id="catechism-edit-form">
<div class="catechism-toolbar">
    <button type="submit" name="save_all" value="1" class="add-hymn-button catechism-save-all">Save All</button>
</div>

<div class="catechism-head" aria-hidden="true">
    <div>Part #</div>
    <div>Chief Part</div>
    <div>Question</div>
    <div>Abbr.</div>
    <div>Order</div>
    <div>Active</div>
    <div>Used</div>
    <div></div>
</div>

<?php if ($rows === []): ?>
    <div class="catechism-empty">No catechism parts were found in the database.</div>
<?php endif; ?>

<?php foreach ($groups as $groupKey => $groupRows): ?>
    <?php [$groupPartId, $groupPartName] = explode('|', $groupKey, 2); ?>
    <h4 class="catechism-group-title"><?php echo oflc_catechism_h($groupPartId . '. ' . $groupPartName); ?></h4>
    <div class="catechism-list">
        <?php foreach ($groupRows as $row): ?>
            <?php
            $rowId = (int) $row['id'];
            $usedServices = $serviceUsage[$rowId] ?? 0;
            $usedChapel = $chapelUsage[$rowId] ?? 0;
            $inUse = $usedServices > 0 || $usedChapel > 0;
            $namePrefix = 'rows[' . $rowId . ']';
            ?>
            <div class="catechism-row<?php echo (int) $row['is_active'] === 1 ? '' : ' is-inactive'; ?>" id="catechism-row-<?php echo $rowId; ?>">
                <input type="number" name="<?php echo $namePrefix; ?>[chief_part_id]" min="1" value="<?php echo (int) $row['chief_part_id']; ?>" aria-label="Part number" required>
                <input type="text" name="<?php echo $namePrefix; ?>[chief_part]" maxlength="100" list="catechism-chief-parts" value="<?php echo oflc_catechism_h($row['chief_part']); ?>" aria-label="Chief part" required>
                <input type="text" name="<?php echo $namePrefix; ?>[question]" maxlength="255" value="<?php echo oflc_catechism_h($row['question']); ?>" aria-label="Question" required>
                <input type="text" name="<?php echo $namePrefix; ?>[abbreviation]" maxlength="20" value="<?php echo oflc_catechism_h($row['abbreviation']); ?>" aria-label="Abbreviation" required>
                <input type="number" name="<?php echo $namePrefix; ?>[question_order]" min="1" value="<?php echo (int) $row['question_order']; ?>" aria-label="Order" required>
                <label class="catechism-active"><input type="checkbox" name="<?php echo $namePrefix; ?>[is_active]" value="1" <?php echo (int) $row['is_active'] === 1 ? 'checked' : ''; ?> aria-label="Active"></label>
                <div class="catechism-used" title="<?php echo $usedServices; ?> services, <?php echo $usedChapel; ?> chapel weeks">
                    <?php echo $inUse ? $usedServices . ' / ' . $usedChapel : '—'; ?>
                </div>
                <div class="catechism-actions">
                    <button type="submit" name="save_row" value="<?php echo $rowId; ?>" class="add-hymn-button">Save</button>
                    <?php if (!$inUse): ?>
                        <button type="submit" name="delete_row" value="<?php echo $rowId; ?>" class="delete-hymn-button" formnovalidate onclick="return confirm('Delete this catechism part? This cannot be undone.');">Delete</button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>
</form>

<h4 class="catechism-group-title">Add a part</h4>
<form method="post" action="catechism.php" class="catechism-row catechism-add-row">
    <input type="hidden" name="action" value="add">
    <input type="number" name="chief_part_id" min="1" value="<?php echo $nextPartId; ?>" aria-label="Part number" required>
    <input type="text" name="chief_part" maxlength="100" list="catechism-chief-parts" placeholder="Chief part" aria-label="Chief part" required>
    <input type="text" name="question" maxlength="255" placeholder="Question" aria-label="Question" required>
    <input type="text" name="abbreviation" maxlength="20" placeholder="Abbr." aria-label="Abbreviation" required>
    <input type="number" name="question_order" min="1" value="1" aria-label="Order" required>
    <label class="catechism-active"><input type="checkbox" name="is_active" value="1" checked aria-label="Active"></label>
    <div class="catechism-used"></div>
    <div class="catechism-actions">
        <button type="submit" class="add-hymn-button">Add</button>
    </div>
</form>

<p class="catechism-note">Used shows services / chapel weeks that list the part. Parts in use can be hidden with Active but not deleted.</p>
</div>

<?php include 'includes/footer.php'; ?>
