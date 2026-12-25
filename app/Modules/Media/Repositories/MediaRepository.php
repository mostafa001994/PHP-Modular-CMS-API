<?php

declare(strict_types=1);

namespace App\Modules\Media\Repositories;

use App\Core\Database\DatabaseManager;
use App\Modules\Media\DTOs\MediaFilterDTO;
use App\Modules\Media\Models\Media;
use InvalidArgumentException;
use PDO;
use RuntimeException;

final class MediaRepository
{
    private const TABLE = 'media';

    private const FILLABLE = [
        'disk',
        'path',
        'original_name',
        'file_name',
        'mime_type',
        'extension',
        'size',
        'title',
        'alt_text',
        'description',
        'uploaded_by',
    ];

    private const METADATA_FIELDS = [
        'title',
        'alt_text',
        'description',
    ];

    public function __construct(
        private readonly DatabaseManager $database
    ) {
    }

    // Create a media record.
    public function create(array $data): Media
    {
        $data = $this->prepareData($data);

        $required = [
            'disk',
            'path',
            'original_name',
            'file_name',
            'mime_type',
            'extension',
            'size',
        ];

        foreach ($required as $field) {
            if (!array_key_exists($field, $data)) {
                throw new InvalidArgumentException(
                    "{$field} is required."
                );
            }
        }

        $statement = $this->database
            ->connection()
            ->prepare("
                INSERT INTO " . self::TABLE . " (
                    disk,
                    path,
                    original_name,
                    file_name,
                    mime_type,
                    extension,
                    size,
                    title,
                    alt_text,
                    description,
                    uploaded_by
                ) VALUES (
                    :disk,
                    :path,
                    :original_name,
                    :file_name,
                    :mime_type,
                    :extension,
                    :size,
                    :title,
                    :alt_text,
                    :description,
                    :uploaded_by
                )
            ");

        $statement->execute([
            'disk' => $data['disk'],
            'path' => $data['path'],
            'original_name' => $data['original_name'],
            'file_name' => $data['file_name'],
            'mime_type' => $data['mime_type'],
            'extension' => $data['extension'],
            'size' => $data['size'],
            'title' => $data['title'] ?? null,
            'alt_text' => $data['alt_text'] ?? null,
            'description' => $data['description'] ?? null,
            'uploaded_by' => $data['uploaded_by'] ?? null,
        ]);

        $id = $this->database
            ->connection()
            ->lastInsertId();

        $media = $this->findById($id);

        if ($media === null) {
            throw new RuntimeException(
                'Media was created but could not be retrieved.'
            );
        }

        return $media;
    }

    // Find media by ID.
    public function findById(int|string $id): ?Media
    {
        $id = $this->validateId($id);

        $statement = $this->database
            ->connection()
            ->prepare("
                SELECT *
                FROM " . self::TABLE . "
                WHERE id = :id
                LIMIT 1
            ");

        $statement->execute([
            'id' => $id,
        ]);

        $media = $statement->fetch(PDO::FETCH_ASSOC);

        return $media === false
            ? null
            : new Media($media);
    }

    // Get filtered and paginated media records.
    public function paginate(MediaFilterDTO $dto): array
    {
        $connection = $this->database->connection();

        [$where, $parameters] = $this->buildFilters($dto);

        $countStatement = $connection->prepare("
            SELECT COUNT(*)
            FROM " . self::TABLE . "
            {$where}
        ");

        $countStatement->execute($parameters);

        $total = (int) $countStatement->fetchColumn();

        $lastPage = max(
            1,
            (int) ceil($total / $dto->per_page)
        );

        $currentPage = min(
            $dto->page,
            $lastPage
        );

        $offset = ($currentPage - 1) * $dto->per_page;

        $statement = $connection->prepare("
            SELECT *
            FROM " . self::TABLE . "
            {$where}
            ORDER BY id DESC
            LIMIT :limit OFFSET :offset
        ");

        foreach ($parameters as $key => $value) {
            $statement->bindValue(
                $key,
                $value,
                PDO::PARAM_STR
            );
        }

        $statement->bindValue(
            ':limit',
            $dto->per_page,
            PDO::PARAM_INT
        );

        $statement->bindValue(
            ':offset',
            $offset,
            PDO::PARAM_INT
        );

        $statement->execute();

        $records = $statement->fetchAll(PDO::FETCH_ASSOC);

        return [
            'data' => array_map(
                fn(array $record): Media => new Media($record),
                $records
            ),
            'current_page' => $currentPage,
            'per_page' => $dto->per_page,
            'total' => $total,
            'last_page' => $lastPage,
        ];
    }

    // Update editable media metadata.
    public function updateMetadata(
        int|string $id,
        array $data
    ): ?Media {
        $id = $this->validateId($id);

        if ($data === []) {
            throw new InvalidArgumentException(
                'No metadata fields were provided.'
            );
        }

        $updates = [];
        $parameters = ['id' => $id];

        foreach ($data as $field => $value) {
            if (!in_array($field, self::METADATA_FIELDS, true)) {
                throw new InvalidArgumentException(
                    "Field cannot be updated: {$field}"
                );
            }

            $updates[] = "{$field} = :{$field}";
            $parameters[$field] = $value;
        }

        $sql = "
            UPDATE " . self::TABLE . "
            SET " . implode(', ', $updates) . ",
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
        ";

        $statement = $this->database
            ->connection()
            ->prepare($sql);

        $statement->execute($parameters);

        return $this->findById($id);
    }

    // Delete a media record by ID.
    public function delete(int|string $id): bool
    {
        $id = $this->validateId($id);

        $statement = $this->database
            ->connection()
            ->prepare("
                DELETE FROM " . self::TABLE . "
                WHERE id = :id
            ");

        $statement->execute([
            'id' => $id,
        ]);

        return $statement->rowCount() > 0;
    }

    // Get all paths referenced by local media records.
    public function getStoredPaths(): array
    {
        $statement = $this->database
            ->connection()
            ->query("
                SELECT path
                FROM " . self::TABLE . "
                WHERE disk = 'local'
            ");

        $paths = $statement->fetchAll(PDO::FETCH_COLUMN);

        return array_values(
            array_filter(
                $paths,
                fn(mixed $path): bool => is_string($path)
                    && $path !== ''
            )
        );
    }

    // Build SQL filters and their bound parameters.
    private function buildFilters(MediaFilterDTO $dto): array
    {
        $conditions = [];
        $parameters = [];

        if ($dto->type === 'image') {
            $conditions[] = "mime_type LIKE :type_mime";
            $parameters[':type_mime'] = 'image/%';
        }

        if ($dto->type === 'video') {
            $conditions[] = "mime_type LIKE :type_mime";
            $parameters[':type_mime'] = 'video/%';
        }

        if ($dto->type === 'document') {
            $conditions[] = "mime_type NOT LIKE :image_mime";
            $conditions[] = "mime_type NOT LIKE :video_mime";

            $parameters[':image_mime'] = 'image/%';
            $parameters[':video_mime'] = 'video/%';
        }

        if ($dto->mime_type !== null) {
            $conditions[] = "mime_type = :mime_type";
            $parameters[':mime_type'] = $dto->mime_type;
        }

        if ($dto->search !== null) {
            $conditions[] = "(
                original_name LIKE :search_name
                OR title LIKE :search_title
                OR description LIKE :search_description
            )";

            $search = '%' . $dto->search . '%';

            $parameters[':search_name'] = $search;
            $parameters[':search_title'] = $search;
            $parameters[':search_description'] = $search;
        }

        $where = $conditions === []
            ? ''
            : 'WHERE ' . implode(' AND ', $conditions);

        return [$where, $parameters];
    }

    // Prepare and validate media data.
    private function prepareData(array $data): array
    {
        foreach ($data as $key => $value) {
            if (!in_array($key, self::FILLABLE, true)) {
                throw new InvalidArgumentException(
                    "Field is not fillable: {$key}"
                );
            }
        }

        foreach ([
            'disk',
            'path',
            'original_name',
            'file_name',
            'mime_type',
            'extension',
        ] as $field) {
            if (
                array_key_exists($field, $data)
                && (
                    !is_string($data[$field])
                    || trim($data[$field]) === ''
                )
            ) {
                throw new InvalidArgumentException(
                    "{$field} must be a non-empty string."
                );
            }
        }

        if (isset($data['size'])) {
            $size = filter_var(
                $data['size'],
                FILTER_VALIDATE_INT
            );

            if ($size === false || $size < 0) {
                throw new InvalidArgumentException(
                    'Size must be a non-negative integer.'
                );
            }

            $data['size'] = $size;
        }

        if (isset($data['uploaded_by'])) {
            $data['uploaded_by'] = $this->validateId(
                $data['uploaded_by']
            );
        }

        return $data;
    }

    // Validate a database ID.
    private function validateId(int|string $id): int
    {
        $validated = filter_var(
            $id,
            FILTER_VALIDATE_INT
        );

        if ($validated === false || $validated < 1) {
            throw new InvalidArgumentException(
                'ID must be a positive integer.'
            );
        }

        return $validated;
    }
}
