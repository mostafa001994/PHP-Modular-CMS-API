<?php

declare(strict_types=1);

namespace App\Modules\Media\Services;

use App\Modules\Media\Contracts\StorageDriver;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use FilesystemIterator;

final class LocalStorageDriver implements StorageDriver
{
    private string $rootPath;

    public function __construct()
    {
        $this->rootPath = dirname(__DIR__, 4)
            . DIRECTORY_SEPARATOR
            . 'storage'
            . DIRECTORY_SEPARATOR
            . 'app'
            . DIRECTORY_SEPARATOR
            . 'media';
    }

    // Store an uploaded file and return its relative path.
    public function storeUploadedFile(
        string $temporaryPath,
        string $directory,
        string $fileName
    ): string {
        if (!is_uploaded_file($temporaryPath)) {
            throw new RuntimeException(
                'The provided file is not a valid uploaded file.'
            );
        }

        $directory = $this->normalizePath($directory);
        $fileName = basename($fileName);

        if ($fileName === '' || $fileName === '.' || $fileName === '..') {
            throw new RuntimeException('Invalid file name.');
        }

        $relativePath = $directory === ''
            ? $fileName
            : $directory . '/' . $fileName;

        $destination = $this->absolutePath($relativePath);
        $destinationDirectory = dirname($destination);

        if (
            !is_dir($destinationDirectory)
            && !mkdir($destinationDirectory, 0750, true)
            && !is_dir($destinationDirectory)
        ) {
            throw new RuntimeException(
                'Unable to create the storage directory.'
            );
        }

        if (!move_uploaded_file($temporaryPath, $destination)) {
            throw new RuntimeException(
                'Unable to move the uploaded file.'
            );
        }

        return $relativePath;
    }

    // Delete a stored file.
    public function delete(string $path): bool
    {
        $absolutePath = $this->absolutePath($path);

        if (!is_file($absolutePath)) {
            return false;
        }

        if (is_link($absolutePath)) {
            throw new RuntimeException(
                'Symbolic links cannot be deleted through media storage.'
            );
        }

        if (!unlink($absolutePath)) {
            throw new RuntimeException(
                'Unable to delete the stored file.'
            );
        }

        return true;
    }

    // Check whether a stored file exists.
    public function exists(string $path): bool
    {
        $absolutePath = $this->absolutePath($path);

        return is_file($absolutePath) && !is_link($absolutePath);
    }

    // Open a stored file for reading.
    public function openStream(string $path): mixed
    {
        $absolutePath = $this->absolutePath($path);

        if (!is_file($absolutePath) || is_link($absolutePath)) {
            throw new RuntimeException(
                'The stored file does not exist or is not accessible.'
            );
        }

        $stream = fopen($absolutePath, 'rb');

        if ($stream === false) {
            throw new RuntimeException(
                'Unable to open the stored file.'
            );
        }

        return $stream;
    }

    // List stored files and their metadata.
    public function listFiles(): array
    {
        if (!is_dir($this->rootPath)) {
            return [];
        }

        $files = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $this->rootPath,
                FilesystemIterator::SKIP_DOTS
            )
        );

        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->isLink()) {
                continue;
            }

            $absolutePath = $file->getPathname();

            $relativePath = substr(
                $absolutePath,
                strlen($this->rootPath) + 1
            );

            $relativePath = str_replace(
                DIRECTORY_SEPARATOR,
                '/',
                $relativePath
            );

            $files[] = [
                'path' => $relativePath,
                'size' => $file->getSize(),
                'modified_at' => $file->getMTime(),
            ];
        }

        return $files;
    }

    // Resolve a relative path inside the storage directory.
    private function absolutePath(string $path): string
    {
        $path = $this->normalizePath($path);

        if ($path === '') {
            throw new RuntimeException(
                'Storage path cannot be empty.'
            );
        }

        return $this->rootPath
            . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $path);
    }

    // Normalize and validate a relative storage path.
    private function normalizePath(string $path): string
    {
        $path = str_replace('\\', '/', trim($path));

        if (
            $path === ''
            || str_starts_with($path, '/')
            || preg_match('/^[a-zA-Z]:/', $path) === 1
        ) {
            if ($path === '') {
                return '';
            }

            throw new RuntimeException('Invalid storage path.');
        }

        $segments = explode('/', $path);

        foreach ($segments as $segment) {
            if (
                $segment === ''
                || $segment === '.'
                || $segment === '..'
            ) {
                throw new RuntimeException('Invalid storage path.');
            }
        }

        return implode('/', $segments);
    }
}