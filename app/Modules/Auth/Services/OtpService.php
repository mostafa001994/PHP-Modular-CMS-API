<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Contracts\SmsSenderInterface;
use App\Modules\Auth\Repositories\OtpVerificationRepository;
use DateTimeImmutable;
use RuntimeException;

final class OtpService
{
    private const OTP_LENGTH = 6;
    private const OTP_EXPIRY_MINUTES = 2;
    private const RESEND_COOLDOWN_SECONDS = 60;
    private const MAX_ATTEMPTS = 5;
    private const MAX_MOBILE_REQUESTS_PER_HOUR = 5;
    private const MAX_IP_REQUESTS_PER_HOUR = 20;

    public function __construct(
        private readonly OtpVerificationRepository $repository,
        private readonly SmsSenderInterface $smsSender
    ) {
    }

    public function requestCode(
        string $mobile,
        ?string $ip = null,
        ?string $userAgent = null
    ): void {
        $mobile = trim($mobile);

        if ($mobile === '') {
            throw new RuntimeException('Mobile number is required.');
        }

        $now = new DateTimeImmutable();
        $latest = $this->repository->findLatestByMobile($mobile);

        if ($latest !== null) {
            $lastCreatedAt = new DateTimeImmutable($latest['created_at']);
            $nextAllowedAt = $lastCreatedAt->modify(
                '+' . self::RESEND_COOLDOWN_SECONDS . ' seconds'
            );

            if ($now < $nextAllowedAt) {
                throw new RuntimeException(
                    'Please wait before requesting another OTP.'
                );
            }
        }

        $oneHourAgo = $now->modify('-1 hour');

        if (
            $this->repository->countByMobileSince($mobile, $oneHourAgo)
            >= self::MAX_MOBILE_REQUESTS_PER_HOUR
        ) {
            throw new RuntimeException(
                'OTP request limit exceeded for this mobile number.'
            );
        }

        if ($ip !== null && $ip !== '') {
            if (
                $this->repository->countByIpSince($ip, $oneHourAgo)
                >= self::MAX_IP_REQUESTS_PER_HOUR
            ) {
                throw new RuntimeException(
                    'OTP request limit exceeded for this IP address.'
                );
            }
        }

        $code = $this->generateCode();

        $codeHash = password_hash($code, PASSWORD_DEFAULT);

        if ($codeHash === false) {
            throw new RuntimeException('Could not hash OTP code.');
        }

        $expiresAt = $now->modify(
            '+' . self::OTP_EXPIRY_MINUTES . ' minutes'
        );

        $this->repository->create(
            mobile: $mobile,
            codeHash: $codeHash,
            expiresAt: $expiresAt,
            ip: $ip,
            userAgent: $userAgent
        );

        $this->smsSender->send(
            $mobile,
            "Your verification code is: {$code}"
        );
    }

    public function verifyCode(string $mobile, string $code): bool
    {
        $mobile = trim($mobile);

        if (
            $mobile === ''
            || preg_match('/^[0-9]{6}$/', $code) !== 1
        ) {
            throw new RuntimeException('Invalid OTP code.');
        }

        $otp = $this->repository->findLatestByMobile($mobile);

        if ($otp === null) {
            throw new RuntimeException('OTP code not found.');
        }

        if ($otp['verified_at'] !== null) {
            throw new RuntimeException('OTP code has already been used.');
        }

        if ((int) $otp['attempts'] >= self::MAX_ATTEMPTS) {
            throw new RuntimeException(
                'Maximum OTP verification attempts exceeded.'
            );
        }

        $now = new DateTimeImmutable();
        $expiresAt = new DateTimeImmutable($otp['expires_at']);

        if ($now >= $expiresAt) {
            throw new RuntimeException('OTP code has expired.');
        }

        if (!password_verify($code, $otp['code_hash'])) {
            $this->repository->incrementAttempts((int) $otp['id']);

            throw new RuntimeException('Invalid OTP code.');
        }

        $this->repository->markAsVerified((int) $otp['id']);

        return true;
    }

    private function generateCode(): string
    {
        return str_pad(
            (string) random_int(0, 999999),
            self::OTP_LENGTH,
            '0',
            STR_PAD_LEFT
        );
    }
}
