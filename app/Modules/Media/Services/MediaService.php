<?php

declare(strict_types=1);

namespace App\Modules\Media\Services;

use App\Modules\Media\Contracts\StorageDriver;
use App\Modules\Media\DTOs\MediaFilterDTO;
use App\Modules\Media\Models\Media;
use App\Modules\Media\Repositories\MediaRepository;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class MediaService
{
    public function __construct(
        private readonly MediaRepository $repository,
        private readonly StorageDriver $storage,
        private readonly MediaFileValidator $validator
    ) {
    }

    // Upload a file and create its media record.
    public function upload(
        array $file,
        ?int $uploadedBy = null,
        array $metadata = []
    ): Media {
        $validated = $this->validator->validate($file);

        $this->validateMetadata($metadata);

        $directory = date('Y/m');

        $fileName = bin2hex(random_bytes(16))
            . '.'
            . $validated['extension'];

        $path = $this->storage->storeUploadedFile(
            $validated['temporary_path'],
            $directory,
            $fileName
        );

        try {
            return $this->repository->create([
                'disk' => 'local',
                'path' => $path,
                'original_name' => $validated['original_name'],
                'file_name' => $fileName,
                'mime_type' => $validated['mime_type'],
                'extension' => $validated['extension'],
                'size' => $validated['size'],
                'title' => $metadata['title'] ?? null,
                'alt_text' => $metadata['alt_text'] ?? null,
                'description' => $metadata['description'] ?? null,
                'uploaded_by' => $uploadedBy,
            ]);
        } catch (Throwable $exception) {
            try {
                $this->storage->delete($path);
            } catch (Throwable $cleanupException) {
                error_log(
                    'Media upload cleanup failed: '
                    . $cleanupException->getMessage()
                );
            }

            throw $exception;
        }
    }

    // Get paginated media records.
    public function paginate(MediaFilterDTO $dto): array
    {
        return $this->repository->paginate($dto);
    }

    // Find media by ID.
    public function findById(int|string $id): ?Media
    {
        return $this->repository->findById($id);
    }

    // Open a media file for streaming.
    public function openFile(int|string $id): ?array
    {
        $media = $this->repository->findById($id);

        if ($media === null) {
            return null;
        }

        if ($media->getAttribute('disk') !== 'local') {
            throw new RuntimeException(
                'The requested storage disk is not supported.'
            );
        }

        $path = $media->getAttribute('path');

        if (!is_string($path) || $path === '') {
            throw new RuntimeException(
                'The media storage path is invalid.'
            );
        }

        if (!$this->storage->exists($path)) {
            throw new RuntimeException(
                'The media file is missing from storage.'
            );
        }

        return [
            'media' => $media,
            'stream' => $this->storage->openStream($path),
        ];
    }

    // Update media metadata.
    public function update(
        int|string $id,
        array $metadata
    ): ?Media {
        $this->validateMetadata($metadata);

        $media = $this->repository->findById($id);

        if ($media === null) {
            return null;
        }

        return $this->repository->updateMetadata(
            $id,
            $metadata
        );
    }

    // Delete media record and its stored file.
    public function delete(int|string $id): bool
    {
        $media = $this->repository->findById($id);

        if ($media === null) {
            return false;
        }

        $deleted = $this->repository->delete($id);

        if (!$deleted) {
            return false;
        }

        $path = $media->getAttribute('path');

        if (is_string($path) && $path !== '') {
            try {
                $this->storage->delete($path);
            } catch (Throwable $exception) {
                error_log(
                    'Media file deletion failed for ID '
                    . $id
                    . ': '
                    . $exception->getMessage()
                );
            }
        }

        return true;
    }

    // Delete files that are not referenced by media records.
    public function cleanupOrphanedFiles(
        int $olderThanHours = 24
    ): array {
        if ($olderThanHours < 1 || $olderThanHours > 8760) {
            throw new InvalidArgumentException(
                'Cleanup age must be between 1 and 8760 hours.'
            );
        }

        $storedPaths = $this->repository->getStoredPaths();

        $referencedPaths = array_fill_keys(
            $storedPaths,
            true
        );

        $cutoff = time() - ($olderThanHours * 3600);

        $deleted = [];
        $failed = [];

        foreach ($this->storage->listFiles() as $file) {
            $path = $file['path'] ?? null;
            $modifiedAt = $file['modified_at'] ?? null;

            if (
                !is_string($path)
                || $path === ''
                || !is_int($modifiedAt)
            ) {
                continue;
            }

            if (isset($referencedPaths[$path])) {
                continue;
            }

            if ($modifiedAt > $cutoff) {
                continue;
            }

            try {
                if ($this->storage->delete($path)) {
                    $deleted[] = $path;
                }
            } catch (Throwable $exception) {
                $failed[] = [
                    'path' => $path,
                    'message' => $exception->getMessage(),
                ];

                error_log(
                    'Orphan media cleanup failed for '
                    . $path
                    . ': '
                    . $exception->getMessage()
                );
            }
        }

        return [
            'deleted_count' => count($deleted),
            'failed_count' => count($failed),
            'deleted_files' => $deleted,
            'failed_files' => $failed,
        ];
    }

    // Validate optional media metadata.
    private function validateMetadata(array $metadata): void
    {
        $allowedFields = [
            'title',
            'alt_text',
            'description',
        ];

        foreach ($metadata as $key => $value) {
            if (!in_array($key, $allowedFields, true)) {
                throw new InvalidArgumentException(
                    "Unsupported media metadata field: {$key}"
                );
            }

            if ($value !== null && !is_string($value)) {
                throw new InvalidArgumentException(
                    "{$key} must be a string or null."
                );
            }
        }

        $limits = [
            'title' => 190,
            'alt_text' => 255,
        ];

        foreach ($limits as $field => $limit) {
            if (
                isset($metadata[$field])
                && strlen($metadata[$field]) > $limit
            ) {
                throw new InvalidArgumentException(
                    "{$field} must not exceed {$limit} bytes."
                );
            }
        }
    }
}