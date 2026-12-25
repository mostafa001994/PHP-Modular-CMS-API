<?php

declare(strict_types=1);

namespace App\Modules\Media\Services;

use finfo;
use InvalidArgumentException;
use RuntimeException;

final class MediaFileValidator
{
    private const ALLOWED_TYPES = [
        'jpg' => ['image/jpeg', 10 * 1024 * 1024],
        'jpeg' => ['image/jpeg', 10 * 1024 * 1024],
        'png' => ['image/png', 10 * 1024 * 1024],
        'gif' => ['image/gif', 10 * 1024 * 1024],
        'webp' => ['image/webp', 10 * 1024 * 1024],

        'pdf' => ['application/pdf', 20 * 1024 * 1024],
        'doc' => ['application/msword', 20 * 1024 * 1024],
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            20 * 1024 * 1024,
        ],
        'xls' => ['application/vnd.ms-excel', 20 * 1024 * 1024],
        'xlsx' => [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            20 * 1024 * 1024,
        ],
        'ppt' => ['application/vnd.ms-powerpoint', 20 * 1024 * 1024],
        'pptx' => [
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            20 * 1024 * 1024,
        ],
        'txt' => ['text/plain', 5 * 1024 * 1024],
        'csv' => ['text/plain', 5 * 1024 * 1024],

        'mp4' => ['video/mp4', 100 * 1024 * 1024],
        'webm' => ['video/webm', 100 * 1024 * 1024],
    ];

    // Validate an uploaded file and return its verified metadata.
    public function validate(array $file): array
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

        if (!is_int($error) && !ctype_digit((string) $error)) {
            throw new InvalidArgumentException('Invalid upload error code.');
        }

        $error = (int) $error;

        if ($error !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException(
                $this->uploadErrorMessage($error)
            );
        }

        $temporaryPath = $file['tmp_name'] ?? null;

        if (
            !is_string($temporaryPath)
            || $temporaryPath === ''
            || !is_uploaded_file($temporaryPath)
        ) {
            throw new InvalidArgumentException(
                'The uploaded file is invalid.'
            );
        }

        $originalName = $file['name'] ?? null;

        if (!is_string($originalName) || trim($originalName) === '') {
            throw new InvalidArgumentException(
                'The original file name is invalid.'
            );
        }

        $originalName = str_replace('\\', '/', $originalName);
        $originalName = basename($originalName);

        if (
            $originalName === ''
            || strlen($originalName) > 255
        ) {
            throw new InvalidArgumentException(
                'The original file name must not exceed 255 bytes.'
            );
        }

        $extension = strtolower(
            pathinfo($originalName, PATHINFO_EXTENSION)
        );

        if (!isset(self::ALLOWED_TYPES[$extension])) {
            throw new InvalidArgumentException(
                'This file extension is not allowed.'
            );
        }

        $size = filesize($temporaryPath);

        if ($size === false || $size < 1) {
            throw new InvalidArgumentException(
                'The uploaded file is empty or unreadable.'
            );
        }

        [$expectedMime, $maxSize] = self::ALLOWED_TYPES[$extension];

        if ($size > $maxSize) {
            throw new InvalidArgumentException(
                'The uploaded file exceeds the maximum allowed size.'
            );
        }

        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        $actualMime = $fileInfo->file($temporaryPath);

        if (!is_string($actualMime) || $actualMime === '') {
            throw new RuntimeException(
                'Unable to detect the uploaded file MIME type.'
            );
        }

        if ($actualMime !== $expectedMime) {
            throw new InvalidArgumentException(
                'The file content does not match its extension.'
            );
        }

        return [
            'temporary_path' => $temporaryPath,
            'original_name' => $originalName,
            'extension' => $extension,
            'mime_type' => $actualMime,
            'size' => $size,
        ];
    }

    // Convert PHP upload error codes into readable messages.
    private function uploadErrorMessage(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE,
            UPLOAD_ERR_FORM_SIZE => 'The uploaded file is too large.',
            UPLOAD_ERR_PARTIAL => 'The file was only partially uploaded.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'The temporary upload directory is missing.',
            UPLOAD_ERR_CANT_WRITE => 'The server could not write the uploaded file.',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload.',
            default => 'An unknown upload error occurred.',
        };
    }
}