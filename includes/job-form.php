<?php
declare(strict_types=1);
require_once __DIR__ . '/jobs.php';

function job_select(string $name, string $label, array $options, array $d, array $errors): string {
    $html = '<label>' . e($label) . '<select name="' . e($name) . '" ' . field_rule($errors, $name, 'required') . '>'
        . '<option value="">Choose</option>';
    foreach ($options as $value => $text) {
        $html .= '<option value="' . e((string)$value) . '"' . ((string)$value === ($d[$name] ?? '') ? ' selected' : '') . '>' . e($text) . '</option>';
    }
    return $html . '</select>' . field_error($errors, $name) . '</label>';
}

/** Post Job and Edit Job. The company name is shown only; it has no name attribute. */
function job_form(array $d, array $errors, string $company, string $button): void { ?>
<form method="post" class="form-stack wizard job-form" data-validate novalidate>
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <label>Company name<input value="<?= e($company) ?>" readonly></label>
  <label>Job title
    <input name="title" maxlength="<?= NAME_MAX ?>" value="<?= e($d['title'] ?? '') ?>"
           data-pattern="<?= e(JOB_TITLE_PATTERN) ?>" <?= field_rule($errors, 'title', 'name') ?>>
    <?= field_error($errors, 'title') ?>
  </label>
  <div class="form-grid">
    <?= job_select('employment_type', 'Employment type', JOB_EMPLOYMENT_TYPES, $d, $errors) ?>
    <?= job_select('job_type', 'Job type', array_combine(JOB_TYPES, JOB_TYPES), $d, $errors) ?>
    <?= job_select('workplace_type', 'Workplace type', WORKPLACE_TYPES, $d, $errors) ?>
    <label>Experience required (years)
      <input name="experience_required" inputmode="numeric" maxlength="3" value="<?= e($d['experience_required'] ?? '') ?>"
             <?= field_rule($errors, 'experience_required', 'whole') ?>>
      <?= field_error($errors, 'experience_required') ?>
    </label>
    <label>Expected salary
      <input name="salary" inputmode="decimal" maxlength="16" data-amount value="<?= e(money($d['salary'] ?? '')) ?>"
             <?= field_rule($errors, 'salary', 'amount') ?>>
      <?= field_error($errors, 'salary') ?>
    </label>
  </div>
  <?= map_picker($d, $errors) ?>
  <label>Description (optional)
    <textarea name="description" rows="6" maxlength="<?= JOB_DESCRIPTION_MAX ?>" data-counter="#description-count"
              data-full="<?= e(MSG['description']) ?>"><?= "\n" . e($d['description'] ?? '') ?></textarea>
    <?= field_error($errors, 'description') ?>
  </label>
  <span class="counter" id="description-count" aria-live="polite"></span>
  <button class="btn btn-primary" type="submit"><?= e($button) ?></button>
</form>
<?php }
