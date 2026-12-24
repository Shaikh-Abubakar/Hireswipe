<?php
declare(strict_types=1);

/**
 * Saves one optional upload. Returns null if no file was chosen.
 * $index picks one file from an input named like ticket_pdf[0].
 * Throws DomainException with a message that is safe to show to the user.
 */
function save_upload(string $field, string $folder, array $types, int $maxMb, ?int $index = null): ?array {
    $file = $_FILES[$field] ?? null;
    if ($file && $index !== null) {
        $file = isset($file['error'][$index])
            ? array_map(fn($values) => $values[$index] ?? null, $file) : null;
    }
    // An array here means the form was tampered with.
    if (!$file || !is_int($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) return null;

    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            throw new DomainException(MSG['upload_server_limit']);
        case UPLOAD_ERR_PARTIAL:
            throw new DomainException(MSG['upload_partial']);
        default: // no temp folder, disk not writable, blocked by an extension
            error_log('HireSwipe: upload error code ' . $file['error']);
            throw new DomainException(GENERIC_ERROR);
    }
    if ($file['size'] > $maxMb * 1024 * 1024) throw new DomainException(sprintf(MSG['upload_size'], $maxMb));

    // Check the real content type, not the name or type the browser sent.
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($types[$mime])) {
        throw new DomainException(sprintf(MSG['upload_type'], strtoupper(implode(' or ', $types))));
    }

    $dir = __DIR__ . '/../uploads/' . $folder;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new RuntimeException('Cannot create ' . $dir);

    $name = bin2hex(random_bytes(16)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], "$dir/$name")) throw new RuntimeException('Cannot save upload to ' . $dir);

    $original = preg_replace('/[\x00-\x1F\x7F]/', '', mb_scrub(basename((string)$file['name'])));
    return [
        'path' => "uploads/$folder/$name",
        'name' => mb_substr((string)$original, 0, 255),
        'size' => (int)$file['size'],
    ];
}

/** True only for a file we saved in $folder that still passes the size and type checks. */
function upload_ready(string $path, string $folder, array $types, int $maxBytes): bool {
    $pattern = '~^uploads/' . preg_quote($folder, '~') . '/[a-f0-9]{32}\.(' . implode('|', $types) . ')$~D';
    if (!preg_match($pattern, $path)) return false;
    $file = __DIR__ . '/../' . $path;
    if (!is_file($file) || filesize($file) > $maxBytes) return false;
    return isset($types[(new finfo(FILEINFO_MIME_TYPE))->file($file)]);
}

function square_image(string $path): bool {
    $dimensions = @getimagesize(__DIR__ . '/../' . $path);
    return $dimensions !== false && $dimensions[0] === $dimensions[1];
}

/** Removes files already saved when they are replaced or the save fails. */
function delete_uploads(?array ...$uploads): void {
    foreach (array_filter($uploads) as $upload) {
        $path = __DIR__ . '/../' . $upload['path'];
        if (is_file($path)) unlink($path);
    }
}

/** Removes abandoned files from the temporary folders (drafts that were never finished). */
function purge_temp_uploads(int $maxAgeSeconds = 86400): void {
    foreach (['tmp', 'tmp-private'] as $folder) {
        foreach (glob(__DIR__ . "/../uploads/$folder/*.{jpg,png,webp,pdf}", GLOB_BRACE) ?: [] as $path) {
            if (filemtime($path) < time() - $maxAgeSeconds) @unlink($path);
        }
    }
}

function format_size(int $bytes): string {
    return $bytes < 1048576 ? max(1, (int)round($bytes / 1024)) . ' KB' : number_format($bytes / 1048576, 1) . ' MB';
}
