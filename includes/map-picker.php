<?php
declare(strict_types=1);
require_once __DIR__ . '/field-rules.php';

function location_errors(array $data): array {
    $errors = [];
    $address = (string)($data['address'] ?? '');
    if ($address === '' || too_long($address, ADDRESS_MAX)) $errors['address'] = MSG['address'];
    $postalCode = (string)($data['postal_code'] ?? '');
    if (!preg_match('/^\d{6}$/D', $postalCode)) $errors['postal_code'] = MSG['postal_code'];
    return $errors;
}

function map_picker(array $data, array $errors): string {
    ob_start(); ?>
<div class="location-fields">
  <label>Address
    <input name="address" maxlength="<?= ADDRESS_MAX ?>" autocomplete="street-address"
           placeholder="Street, area, city" value="<?= e($data['address'] ?? '') ?>"
           required
           <?= field_rule($errors, 'address', 'required') ?>>
    <?= field_error($errors, 'address') ?>
  </label>
  <label>PIN code
    <input name="postal_code" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" placeholder="6-digit PIN code"
           value="<?= e($data['postal_code'] ?? '') ?>" required
           <?= field_rule($errors, 'postal_code', 'required') ?>>
    <?= field_error($errors, 'postal_code') ?>
  </label>
</div>
<?php
    return (string)ob_get_clean();
}
