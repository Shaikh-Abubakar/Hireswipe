<?php
declare(strict_types=1);

/*
 * One-question-per-screen wizard, shared by the employer and job seeker setup.
 *
 * $wizard = [
 *   'name'     => 'employer',                  // session key
 *   'path'     => 'onboarding/employer.php',
 *   'userId'   => 12,
 *   'steps'    => ['key' => [
 *       'title'    => 'Question?',
 *       'hint'     => 'Short help text',
 *       'fields'   => ['post_name'],           // POST values kept in the draft
 *       'render'   => fn(array $data, array $errors): string,
 *       'validate' => fn(array $data): array,  // field => message, empty when valid
 *       'capture'  => fn(array &$data): array, // optional, for file uploads
 *   ]],
 *   'complete' => fn(array $data),             // save to the database and redirect
 * ];
 *
 * A step can be opened only when every earlier step passes validate(), so
 * changing the URL or the form data cannot skip ahead.
 */

function &wizard_draft(string $name, int $userId): array {
    if (($_SESSION['wizard'][$name]['userId'] ?? null) !== $userId) {
        $_SESSION['wizard'][$name] = ['userId' => $userId, 'data' => [], 'errors' => []];
    }
    return $_SESSION['wizard'][$name];
}

/** Handles the request. Returns what wizard_render() needs, or redirects. */
function wizard_run(array $wizard): array {
    $draft = &wizard_draft($wizard['name'], $wizard['userId']);
    $steps = $wizard['steps'];
    $keys = array_keys($steps);
    $last = count($keys) - 1;
    $go = fn(int $i) => redirect($wizard['path'] . '?step=' . $keys[max(0, $i)]);

    // Furthest step allowed: the first one that is not valid yet.
    $reachable = function () use (&$draft, $steps, $keys, $last): int {
        foreach ($keys as $i => $key) {
            if ($steps[$key]['validate']($draft['data'])) return $i;
        }
        return $last;
    };

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // PHP empties $_POST when the request is larger than post_max_size.
        if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            flash('error', MSG['upload_too_big']);
            $go($reachable());
        }
        verify_csrf();
        $i = array_search(post('step'), $keys, true);
        $allowed = $reachable();
        if ($i === false || $i > $allowed) $go($allowed);

        $step = $steps[$keys[$i]];
        foreach ($step['fields'] as $field) {
            $draft['data'][$field] = str_replace("\r\n", "\n", post($field));
        }
        $errors = isset($step['capture']) ? $step['capture']($draft['data']) : [];
        if (post('nav') === 'back') $go($i - 1);

        $errors = $errors ?: $step['validate']($draft['data']);
        if ($errors) {
            $draft['errors'] = [$keys[$i] => $errors];
            $go($i);
        }
        if ($i < $last) $go($i + 1);

        $allowed = $reachable();
        foreach ($keys as $j => $key) {
            if ($steps[$key]['validate']($draft['data'])) $go($j);
        }
        $data = $draft['data'];
        $wizard['complete']($data);   // redirects on success
        $go($allowed);
    }

    $allowed = $reachable();
    $requested = $_GET['step'] ?? null;
    $i = $requested === null ? $allowed : array_search($requested, $keys, true);
    if ($i === false || $i > $allowed) $go($allowed);

    $errors = $draft['errors'][$keys[$i]] ?? [];
    $draft['errors'] = [];
    return ['key' => $keys[$i], 'index' => $i, 'total' => count($keys),
            'step' => $steps[$keys[$i]], 'data' => $draft['data'], 'errors' => $errors];
}

function wizard_clear(string $name): void { unset($_SESSION['wizard'][$name]); }

// ---------- Questions used by both wizards ----------
function text_step(string $field, string $label, string $pattern, string $placeholder, string $autocomplete): callable {
    return fn(array $data, array $errors): string =>
        '<label>' . e($label) . '<input name="' . e($field) . '" maxlength="' . NAME_MAX . '" autocomplete="' . e($autocomplete)
        . '" placeholder="' . e($placeholder) . '" value="' . e($data[$field] ?? '') . '" pattern="' . e($pattern) . '" required '
        . field_rule($errors, $field, 'name') . '>' . field_error($errors, $field) . '</label>';
}

/** One radio button per option. */
function choice_step(string $field, string $label, array $options): callable {
    return function (array $data, array $errors) use ($field, $label, $options): string {
        $html = '<div class="choice-list" role="radiogroup" aria-label="' . e($label) . '">';
        $rule = ' ' . field_rule($errors, $field, 'choice'); // on the first button only
        foreach ($options as $value => $text) {
            $checked = ($data[$field] ?? '') === (string)$value ? ' checked' : '';
            $html .= '<label><input type="radio" name="' . e($field) . '" value="' . e((string)$value) . '" required' . $checked . $rule . '>' . e($text) . '</label>';
            $rule = '';
        }
        return $html . '</div>' . field_error($errors, $field);
    };
}

function money_step(string $field, string $label): callable {
    return fn(array $data, array $errors): string =>
        '<label>' . e($label) . '<input name="' . e($field) . '" inputmode="decimal" maxlength="13" placeholder="40000" required value="'
        . e($data[$field] ?? '') . '" ' . field_rule($errors, $field, 'money') . '>' . field_error($errors, $field) . '</label>';
}

/**
 * capture() helper for a single file. Keeps the path in $data[$key], with
 * {$key}_name and {$key}_size. With no new file, the earlier one stays.
 */
function capture_file(array &$data, string $key, string $field, string $folder, array $types, int $maxMb, callable $ready): array {
    try {
        $upload = save_upload($field, $folder, $types, $maxMb);
    } catch (DomainException $ex) {
        return [$field => $ex->getMessage()];
    }
    if (!$upload) return [];
    if (!$ready($upload['path'])) {
        delete_uploads($upload);
        return [$field => MSG[$field]];
    }
    if (!empty($data[$key])) delete_uploads(['path' => $data[$key]]); // replaced
    $data[$key] = $upload['path'];
    $data[$key . '_name'] = $upload['name'];
    $data[$key . '_size'] = $upload['size'];
    return [];
}

/**
 * Saves a finished wizard: moves draft files to their folders, writes the rows
 * in one transaction, switches the role and opens the role's home page.
 *
 * $moves  = [draft path => final folder]
 * $insert = fn(PDO $pdo, array $final) where $final maps draft path => final path
 */
function wizard_complete(string $role, array $user, array $moves, callable $insert): never {
    $root = __DIR__ . '/../';
    $final = [];
    $pdo = null;
    try {
        foreach ($moves as $draft => $folder) {
            if (!is_dir($root . "uploads/$folder")) mkdir($root . "uploads/$folder", 0755, true);
            $target = "uploads/$folder/" . basename($draft);
            if (!rename($root . $draft, $root . $target)) throw new RuntimeException('Cannot move upload to ' . $target);
            $final[$draft] = $target;
        }
        $pdo = db();
        $pdo->beginTransaction();
        $insert($pdo, $final);
        set_active_role($user, $role);
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo?->inTransaction()) $pdo->rollBack();
        foreach ($final as $draft => $target) rename($root . $target, $root . $draft); // keep the draft usable
        // A second tab or double click finished first.
        if ($ex instanceof PDOException && $ex->getCode() === '23000' && has_profile((int)$user['id'], $role)) {
            foreach (array_keys($moves) as $draft) delete_uploads(['path' => $draft]);
            wizard_clear($role);
            redirect("$role/home.php");
        }
        throw $ex;
    }
    wizard_clear($role);
    redirect("$role/home.php");
}

/** Progress bar, the current question, Back and Next. */
function wizard_render(array $view): void {
    $number = $view['index'] + 1;
    $isLast = $number === $view['total'];
    ?>
<link rel="stylesheet" href="<?= e(url('assets/css/wizard.css') . '?v=' . filemtime(__DIR__ . '/../assets/css/wizard.css')) ?>">
<div class="wizard">
<div class="wizard-progress">
  <span>Step <?= $number ?> of <?= (int)$view['total'] ?></span>
  <progress value="<?= $number ?>" max="<?= (int)$view['total'] ?>" aria-label="Setup progress"></progress>
</div>
<div class="auth-heading"><h1><?= e($view['step']['title']) ?></h1><p><?= e($view['step']['hint']) ?></p></div>
<form method="post" enctype="multipart/form-data" class="form-stack">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="step" value="<?= e($view['key']) ?>">
  <?= $view['step']['render']($view['data'], $view['errors']) ?>
  <div class="wizard-nav">
    <?php /* Next comes first in the HTML so the Enter key means Next. */ ?>
    <button class="btn btn-primary" type="submit" name="nav" value="next"><?= $isLast ? 'Finish setup' : 'Next' ?></button>
    <?php if ($view['index'] > 0): ?><button class="btn btn-ghost" type="submit" name="nav" value="back" formnovalidate>Back</button><?php endif; ?>
  </div>
</form>
</div>
<?php
}
