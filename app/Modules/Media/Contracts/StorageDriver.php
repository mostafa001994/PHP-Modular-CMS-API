<?php

declare(strict_types=1);

namespace App\Modules\Media\Contracts;

interface StorageDriver
{
    // Store an uploaded file and return its relative path.
    public function storeUploadedFile(
        string $temporaryPath,
        string $directory,
        string $fileName
    ): string;

    // Delete a stored file.
    public function delete(string $path): bool;

    // Check whether a stored file exists.
    public function exists(string $path): bool;

    // Open a stored file for reading.
    public function openStream(string $path): mixed;

    // List stored files and their metadata.
    public function listFiles(): array;
}