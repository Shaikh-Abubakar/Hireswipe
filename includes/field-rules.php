<?php
declare(strict_types=1);

/*
 * Allowed characters (requirements section 10). The same pattern is used by PHP
 * and, through data-pattern, by JavaScript. Change it here only.
 */
const COMPANY_NAME_PATTERN = "[\\p{L}\\p{M}\\p{N} &.,'’()\\/\\-]+";
const POSITION_PATTERN     = "[\\p{L}\\p{M}\\p{N} &.,'’()\\/\\-]+";

// Seeker fields. Letters in any language, plus the punctuation each one needs.
const PERSON_NAME_PATTERN   = "[\\p{L}\\p{M} .'’\\-]+";
const NATIONALITY_PATTERN   = "[\\p{L}\\p{M} .'’()\\-]+";
const QUALIFICATION_PATTERN = "[\\p{L}\\p{M}\\p{N} &+.,'’()\\/\\-]+";

// TODO: confirm against requirements section 10.
const JOB_TITLE_PATTERN = "[\\p{L}\\p{M}\\p{N} &.,'’()\\/\\-]+";
const JOB_DESCRIPTION_MAX = 2000;

const NAME_MAX = 255;
const ADDRESS_MAX = 255;
const JOB_DETAIL_MAX = 1000;
const LOGO_MAX_BYTES = 1048576; // 1 MB
const LOGO_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
const PICTURE_MAX_BYTES = 1048576; // 1 MB
const PICTURE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
const PDF_TYPES = ['application/pdf' => 'pdf'];
const PDF_MAX_MB = 5;
const TICKET_SLOTS = 5;

function valid_name(string $value, string $pattern): bool {
    return $value !== '' && !too_long($value, NAME_MAX) && preg_match('~^(?:' . $pattern . ')$~uD', $value) === 1;
}
/** One number greater than 0, at most two decimals. */
function positive_salary(string $value): bool {
    return $value !== '' && valid_salary($value) && (float)$value > 0;
}
