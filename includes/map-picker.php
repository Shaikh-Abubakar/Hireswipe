<?php
declare(strict_types=1);
require_once __DIR__ . '/field-rules.php';

/*
 * Address search and map pin (Leaflet + OpenStreetMap). Posts three fields:
 * address, latitude, longitude. Place inside a <form data-validate> on a page
 * that loads app.js. Used by the employer wizard; the seeker profile and job
 * posting call the same two functions.
 */

function location_errors(array $data): array {
    $errors = [];
    $address = (string)($data['address'] ?? '');
    if ($address === '' || too_long($address, ADDRESS_MAX)) $errors['address'] = MSG['address'];
    foreach (['latitude' => 90, 'longitude' => 180] as $field => $limit) {
        $value = (string)($data[$field] ?? '');
        if (!preg_match('/^-?\d{1,3}(\.\d{1,7})?$/D', $value) || abs((float)$value) > $limit) {
            $errors['latitude'] = MSG['latitude'];
        }
    }
    return $errors;
}

function map_picker(array $data, array $errors): string {
    ob_start(); ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<div class="map-picker" data-map-picker
     data-msg-empty="<?= e(MSG['search_empty']) ?>" data-msg-none="<?= e(MSG['search_none']) ?>"
     data-msg-failed="<?= e(MSG['search_failed']) ?>" data-msg-map="<?= e(MSG['map_failed']) ?>">
  <label>Address
    <input name="address" maxlength="<?= ADDRESS_MAX ?>" autocomplete="street-address" placeholder="Street, area, city"
           value="<?= e($data['address'] ?? '') ?>" <?= field_rule($errors, 'address', 'required') ?>>
    <?= field_error($errors, 'address') ?>
  </label>
  <button class="btn btn-small btn-ghost" type="button" data-search>Search</button>
  <p class="map-status" data-status role="status"></p>
  <ul class="map-results" data-results></ul>
  <div class="map-canvas" data-canvas role="application" aria-label="Map. Click to place the pin, or drag the pin."></div>
  <button class="btn btn-small btn-ghost" type="button" data-centre>Place pin at map centre</button>
  <input type="hidden" name="latitude" value="<?= e($data['latitude'] ?? '') ?>" <?= field_rule($errors, 'latitude', 'required') ?>>
  <input type="hidden" name="longitude" value="<?= e($data['longitude'] ?? '') ?>">
  <?= field_error($errors, 'latitude') ?>
</div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="<?= e(url('assets/js/map-picker.js')) ?>"></script>
<?php
    return (string)ob_get_clean();
}
