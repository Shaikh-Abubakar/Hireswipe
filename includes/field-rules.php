<?php
declare(strict_types=1);

/*
 * Allowed characters for server-side form validation. Change a pattern here only.
 */
const COMPANY_NAME_PATTERN = "[\\p{L}\\p{M}\\p{N} ._]+";
const POSITION_PATTERN     = "[\\p{L}\\p{M}\\p{N} ._]+";

const PERSON_NAME_PATTERN   = "[\\p{L}\\p{M}\\p{N} ._]+";
const NATIONALITY_PATTERN   = "[\\p{L}\\p{M}\\p{N} ._]+";
const QUALIFICATION_PATTERN = "[\\p{L}\\p{M}\\p{N} ._]+";

const JOB_TITLE_PATTERN = "[\\p{L}\\p{M}\\p{N} ._]+";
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
