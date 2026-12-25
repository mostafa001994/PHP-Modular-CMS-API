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
            } catch (Throwable) {
                // Preserve the original repository exception.
            }

            throw $exception;
        }
    }

    // Get paginated media records.
    public function paginate(MediaFilterDTO $dto): array
    {
        return $this->repository->paginate(
            $dto->per_page,
            $dto->page
        );
    }

    // Find media by ID.
    public function findById(int|string $id): ?Media
    {
        return $this->repository->findById($id);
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

        if (
            is_string($path)
            && $path !== ''
        ) {
            $this->storage->delete($path);
        }

        return true;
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