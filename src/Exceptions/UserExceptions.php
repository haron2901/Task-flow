<?php

declare(strict_types=1);

namespace App\Exceptions;

use AllowDynamicProperties;
use Symfony\Component\HttpKernel\Exception\HttpException;

#[AllowDynamicProperties]
class UserExceptions extends HttpException
{
    public const EMAIL_ALREADY_EXISTS     = 'USER_001';
    public const USER_NOT_FOUND           = 'USER_002';
    public const INVALID_USER_DATA        = 'USER_003';
    public const UNAUTHORIZED_ACTION      = 'USER_004';
    public const INVALID_REFRESH_TOKEN    = 'USER_005';
    public const REFRESH_TOKEN_EXPIRED    = 'USER_006';
    public const INVALID_CREDENTIALS = 'USER_007';

    private const MESSAGES = [
        self::EMAIL_ALREADY_EXISTS  => 'User with this email already exists',
        self::USER_NOT_FOUND        => 'User not found',
        self::INVALID_USER_DATA     => 'Invalid user data provided',
        self::UNAUTHORIZED_ACTION   => 'You are not authorized to perform this action',
        self::INVALID_REFRESH_TOKEN => 'Invalid refresh token',
        self::REFRESH_TOKEN_EXPIRED => 'Refresh token has expired',
        self::INVALID_CREDENTIALS => 'Invalid email or password',
    ];

    private const HTTP_CODES = [
        self::EMAIL_ALREADY_EXISTS  => 409,
        self::USER_NOT_FOUND        => 404,
        self::INVALID_USER_DATA     => 400,
        self::UNAUTHORIZED_ACTION   => 403,
        self::INVALID_REFRESH_TOKEN => 401,
        self::REFRESH_TOKEN_EXPIRED => 401,
        self::INVALID_CREDENTIALS => 401,
    ];

    private string $errorCode;

    public function __construct(string $errorCode, array $parameters = [], \Throwable $previous = null)
    {
        $this->errorCode = $errorCode;

        $message = self::MESSAGES[$errorCode] ?? 'An error occurred';

        foreach ($parameters as $key => $value) {
            $message = str_replace('{' . $key . '}', (string) $value, $message);
        }

        $statusCode = self::HTTP_CODES[$errorCode] ?? 500;

        parent::__construct($statusCode, $message, $previous, [], $statusCode);
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }
}
