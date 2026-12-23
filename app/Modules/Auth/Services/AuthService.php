<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Modules\User\DTOs\CreateUserDTO;
use App\Modules\User\Services\UserService;
use DateTimeImmutable;
use RuntimeException;

final class AuthService
{
    public function __construct(
        private readonly OtpService $otpService,
        private readonly UserService $userService,
        private readonly TokenService $tokenService
    ) {
    }

    // Verify OTP, register or login the user, and issue an access token.
    public function authenticate(
        string $mobile,
        string $code
    ): array {
        $mobile = trim($mobile);

        $this->otpService->verifyCode($mobile, $code);

        $user = $this->userService->findByMobile($mobile);

        if ($user === null) {
            $user = $this->userService->create(
                new CreateUserDTO(
                    mobile: $mobile
                )
            );
        }

        if ($user->getAttribute('status') !== 'active') {
            throw new RuntimeException(
                'Your account is not active.'
            );
        }

        $now = new DateTimeImmutable();
        $nowFormatted = $now->format('Y-m-d H:i:s');

        $userData = [
            'last_login_at' => $nowFormatted,
        ];

        if ($user->getAttribute('mobile_verified_at') === null) {
            $userData['mobile_verified_at'] = $nowFormatted;
        }

        $updated = $user->update($userData);

        if ($updated === false) {
            throw new RuntimeException(
                'Could not update user login information.'
            );
        }

        $token = $this->tokenService->issueForUser($user);

        return [
            'token_type' => 'Bearer',
            'access_token' => $token['token'],
            'expires_at' => $token['expires_at'],
            'user' => [
                'id' => $user->getId(),
                'mobile' => $user->getAttribute('mobile'),
                'full_name' => $user->getAttribute('full_name'),
                'email' => $user->getAttribute('email'),
                'status' => $user->getAttribute('status'),
                'mobile_verified_at' => $user->getAttribute(
                    'mobile_verified_at'
                ),
            ],
        ];
    }

    // Revoke the current access token.
    public function logout(int $tokenId): bool
    {
        if ($tokenId <= 0) {
            throw new RuntimeException(
                'Invalid access token.'
            );
        }

        return $this->tokenService->revoke($tokenId);
    }

    // Revoke all access tokens belonging to a user.
    public function logoutAll(int|string $userId): int
    {
        if ((int) $userId <= 0) {
            throw new RuntimeException(
                'Invalid user ID.'
            );
        }

        return $this->tokenService->revokeAllForUser($userId);
    }
}