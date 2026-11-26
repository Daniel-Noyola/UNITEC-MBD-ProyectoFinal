<?php
declare(strict_types=1);

/**
 * Guarda una imagen de portada subida desde un formulario en `app/up/books/`.
 * Valida tamaño (máx. 2 MB), extensión y tipo MIME real mediante Fileinfo.
 *
 * @param array<string, mixed> $file Entrada de `$_FILES['portada']`
 * @return array{ok: bool, path: ?string, error: ?string}
 */
function saveBookCoverUpload(array $file, string $isbn): array
{
    $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null, 'error' => null];
    }

    if ($errorCode !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => null, 'error' => 'No se pudo recibir la imagen de portada. Intente de nuevo.'];
    }

    $maxBytes = 2 * 1024 * 1024;
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
        return ['ok' => false, 'path' => null, 'error' => 'La imagen de portada debe pesar menos de 2 MB.'];
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_file($tmpName)) {
        return ['ok' => false, 'path' => null, 'error' => 'Archivo temporal de portada no válido.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = (string) $finfo->file($tmpName);

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowedMimes[$mimeType])) {
        return ['ok' => false, 'path' => null, 'error' => 'Formato de imagen no permitido. Use JPG, PNG o WebP.'];
    }

    $targetDir = __DIR__ . '/../up/books';
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        return ['ok' => false, 'path' => null, 'error' => 'No fue posible preparar el directorio de portadas en el servidor.'];
    }

    $cleanIsbn = preg_replace('/[^0-9A-Za-z]/', '', $isbn);
    $cleanIsbn = $cleanIsbn !== '' ? $cleanIsbn : 'book';
    $filename = sprintf('cover_%s_%s.%s', $cleanIsbn, bin2hex(random_bytes(4)), $allowedMimes[$mimeType]);
    $destination = $targetDir . '/' . $filename;

    $moved = is_uploaded_file($tmpName)
        ? move_uploaded_file($tmpName, $destination)
        : rename($tmpName, $destination);

    if (!$moved) {
        return ['ok' => false, 'path' => null, 'error' => 'No se pudo guardar la imagen de portada en el servidor.'];
    }

    return [
        'ok' => true,
        'path' => 'books/' . $filename,
        'error' => null,
    ];
}

/**
 * Elimina un archivo de portada anterior dentro de `app/up/` de forma segura.
 */
function deleteBookCoverFile(?string $relativePath): void
{
    if ($relativePath === null || trim($relativePath) === '') {
        return;
    }

    $baseDir = realpath(__DIR__ . '/../up');
    if ($baseDir === false) {
        return;
    }

    $candidate = realpath($baseDir . DIRECTORY_SEPARATOR . ltrim($relativePath, '/\\'));
    if ($candidate === false || !str_starts_with($candidate, $baseDir . DIRECTORY_SEPARATOR)) {
        return;
    }

    if (is_file($candidate)) {
        @unlink($candidate);
    }
}
