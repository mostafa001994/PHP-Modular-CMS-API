<?php

declare(strict_types=1);

namespace App\Modules\Auth\Controllers;

use App\Core\Http\Controllers\BaseController;
use App\Core\Http\JsonResponse;
use App\Core\Http\Request;
use App\Modules\Auth\Requests\RequestOtpRequest;
use App\Modules\Auth\Requests\VerifyOtpRequest;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Auth\Services\OtpService;
use InvalidArgumentException;
use RuntimeException;

final class OtpController extends BaseController
{
    public function __construct(
        private readonly OtpService $otpService,
        private readonly AuthService $authService
    ) {
    }

    public function requestCode(Request $request): never
    {
        $formRequest = new RequestOtpRequest($request);

        $mobile = $formRequest->input('mobile');

        $userAgent = $request->header('User-Agent');

        try {
            $this->otpService->requestCode(
                mobile: $mobile,
                ip: $request->ip(),
                userAgent: is_string($userAgent)
                    ? substr($userAgent, 0, 500)
                    : null
            );

            JsonResponse::success(
                data: null,
                message: 'Verification code sent successfully.'
            );
        } catch (RuntimeException $exception) {
            JsonResponse::error(
                message: $exception->getMessage(),
                statusCode: 422
            );
        }
    }

    public function verify(Request $request): never
    {
        $formRequest = new VerifyOtpRequest($request);

        $mobile = $formRequest->input('mobile');
        $code = $formRequest->input('code');

        try {
            $result = $this->authService->authenticate(
                mobile: $mobile,
                code: $code
            );

            JsonResponse::success(
                data: $result,
                message: 'You have successfully authenticated.'
            );
        } catch (
            RuntimeException | InvalidArgumentException $exception
        ) {
            JsonResponse::error(
                message: $exception->getMessage(),
                statusCode: 422
            );
        }
    }
}