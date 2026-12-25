<?php

declare(strict_types=1);

namespace App\Modules\Media\Controllers;

use App\Core\Http\Controllers\BaseController;
use App\Core\Http\JsonResponse;
use App\Core\Http\Request;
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
}