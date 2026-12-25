<?php

declare(strict_types=1);

namespace App\Modules\Media\Controllers;

use App\Core\Http\Controllers\BaseController;
use App\Core\Http\JsonResponse;
use App\Core\Http\Request;
use App\Core\Http\Resources\ResourceCollection;
use App\Modules\Media\DTOs\MediaFilterDTO;
use App\Modules\Media\Models\Media;
use App\Modules\Media\Requests\UpdateMediaRequest;
use App\Modules\Media\Requests\UploadMediaRequest;
use App\Modules\Media\Resources\MediaResource;
use App\Modules\Media\Services\MediaService;
use InvalidArgumentException;
use Throwable;

final class MediaController extends BaseController
{
    public function __construct(
        private readonly MediaService $mediaService
    ) {
    }

    // Get paginated media records.
    public function index(Request $request): never
    {
        $filterDTO = MediaFilterDTO::fromQuery(
            $request->query()
        );

        try {
            $result = $this->mediaService->paginate($filterDTO);

            $media = new ResourceCollection(
                array_map(
                    fn(Media $item): MediaResource => new MediaResource($item),
                    $result['data']
                )
            );
        } catch (Throwable $exception) {
            JsonResponse::error(
                message: 'Unable to retrieve media records.',
                statusCode: 500
            );
        }

        JsonResponse::paginated(
            data: $media,
            pagination: $result,
            message: 'Media records retrieved successfully.'
        );
    }

    // Get a media record by ID.
    public function show(
        Request $request,
        array $parameters
    ): never {
        try {
            $media = $this->mediaService->findById(
                $parameters['id']
            );
        } catch (InvalidArgumentException $exception) {
            JsonResponse::error(
                message: $exception->getMessage(),
                statusCode: 422
            );
        } catch (Throwable $exception) {
            JsonResponse::error(
                message: 'Unable to retrieve the media record.',
                statusCode: 500
            );
        }

        if ($media === null) {
            JsonResponse::error(
                message: 'Media not found.',
                statusCode: 404
            );
        }

        JsonResponse::success(
            data: new MediaResource($media),
            message: 'Media retrieved successfully.'
        );
    }

    // Upload a new media file.
    public function store(Request $request): never
    {
        try {
            $file = $request->file('file');

            if ($file === null) {
                JsonResponse::error(
                    message: 'No file was provided.',
                    statusCode: 422
                );
            }

            $formRequest = new UploadMediaRequest($request);

            $user = $request->user();

            $uploadedBy = $user?->getId();

            if ($uploadedBy !== null) {
                $uploadedBy = (int) $uploadedBy;
            }

            $media = $this->mediaService->upload(
                $file,
                $uploadedBy,
                $formRequest->validated()
            );
        } catch (InvalidArgumentException $exception) {
            JsonResponse::error(
                message: $exception->getMessage(),
                statusCode: 422
            );
        } catch (Throwable $exception) {
            JsonResponse::error(
                message: 'Unable to upload the media file.',
                statusCode: 500
            );
        }

        JsonResponse::success(
            data: new MediaResource($media),
            message: 'Media uploaded successfully.',
            statusCode: 201
        );
    }

    // Update media metadata.
    public function update(
        Request $request,
        array $parameters
    ): never {
        try {
            $formRequest = new UpdateMediaRequest($request);

            $media = $this->mediaService->update(
                $parameters['id'],
                $formRequest->validated()
            );
        } catch (InvalidArgumentException $exception) {
            JsonResponse::error(
                message: $exception->getMessage(),
                statusCode: 422
            );
        } catch (Throwable $exception) {
            JsonResponse::error(
                message: 'Unable to update the media record.',
                statusCode: 500
            );
        }

        if ($media === null) {
            JsonResponse::error(
                message: 'Media not found.',
                statusCode: 404
            );
        }

        JsonResponse::success(
            data: new MediaResource($media),
            message: 'Media metadata updated successfully.'
        );
    }

    // Delete a media record and its stored file.
    public function destroy(
        Request $request,
        array $parameters
    ): never {
        try {
            $deleted = $this->mediaService->delete(
                $parameters['id']
            );
        } catch (InvalidArgumentException $exception) {
            JsonResponse::error(
                message: $exception->getMessage(),
                statusCode: 422
            );
        } catch (Throwable $exception) {
            JsonResponse::error(
                message: 'Unable to delete the media file.',
                statusCode: 500
            );
        }

        if (!$deleted) {
            JsonResponse::error(
                message: 'Media not found.',
                statusCode: 404
            );
        }

        JsonResponse::success(
            data: [
                'id' => (int) $parameters['id'],
            ],
            message: 'Media deleted successfully.'
        );
    }
}
