<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\CreateUserDto;
use App\Entity\User;
use App\Exceptions\UserExceptions;
use App\Repository\UserRepository;
use DateInterval;
use DateTimeImmutable;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Service responsible for user authentication and registration.
 *
 * Handles:
 *  - User registration (sign-up)
 *  - User login (sign-in)
 *  - Refresh token rotation
 *
 * Generates both access tokens (JWT) and refresh tokens.
 */
readonly class UserService
{
    /**
     * Refresh token validity in days.
     */
    private const REFRESH_TOKEN_TTL_DAYS = 30;

    public function __construct(
        private UserRepository $userRepository,
        private UserPasswordHasherInterface $passwordHasher,
        private JWTTokenManagerInterface $jwtManager,
    ) {}

    /**
     * Registers a new user and returns authentication tokens.
     *
     * Flow:
     * 1. Checks if email already exists.
     * 2. Hashes user password securely.
     * 3. Generates a refresh token and stores its hash in DB.
     * 4. Generates JWT access token.
     *
     * @param CreateUserDto $dto Data transfer object with email and password
     *
     * @return array{
     *     accessToken: string,
     *     refreshToken: string
     * }
     *
     * @throws UserExceptions If the email is already registered
     */
    public function create(CreateUserDto $dto): array
    {
        if ($this->userRepository->existsByEmail($dto->email)) {
            throw new UserExceptions(UserExceptions::EMAIL_ALREADY_EXISTS);
        }

        $user = new User($dto->email, '');

        // Hash password before storing
        $user->setPassword($this->passwordHasher->hashPassword($user, $dto->password));

        // Generate and hash refresh token
        $refreshTokenPlain = $this->generateRefreshToken();
        $user->setRefreshToken($this->hashRefreshToken($refreshTokenPlain));
        $user->setRefreshTokenExpiredAt((new DateTimeImmutable())->add(new DateInterval('P' . self::REFRESH_TOKEN_TTL_DAYS . 'D')));

        $this->userRepository->save($user, true);

        // Generate JWT access token
        $accessToken = $this->jwtManager->create($user);

        return [
            'accessToken'  => $accessToken,
            'refreshToken' => $refreshTokenPlain,
        ];
    }

    /**
     * Rotates refresh token and issues a new access token.
     *
     * Flow:
     * 1. Validates refresh token existence and expiration.
     * 2. Generates a new refresh token and updates DB.
     * 3. Generates a new access token.
     *
     * @param string $refreshToken Plain refresh token provided by the client
     *
     * @return array{
     *     accessToken: string,
     *     refreshToken: string
     * }
     *
     * @throws UserExceptions If refresh token is invalid or expired
     */
    public function refresh(string $refreshToken): array
    {
        $hashedToken = $this->hashRefreshToken($refreshToken);

        $user = $this->userRepository->findOneByRefreshToken($hashedToken);

        if (!$user) {
            throw new UserExceptions(UserExceptions::INVALID_REFRESH_TOKEN);
        }

        if ($user->getRefreshTokenExpiredAt() < new DateTimeImmutable()) {
            throw new UserExceptions(UserExceptions::REFRESH_TOKEN_EXPIRED);
        }

        $newRefreshTokenPlain = $this->generateRefreshToken();

        $user->setRefreshToken($this->hashRefreshToken($newRefreshTokenPlain));
        $user->setRefreshTokenExpiredAt((new DateTimeImmutable())->add(new DateInterval('P' . self::REFRESH_TOKEN_TTL_DAYS . 'D')));

        $this->userRepository->save($user, true);

        $accessToken = $this->jwtManager->create($user);

        return [
            'accessToken'  => $accessToken,
            'refreshToken' => $newRefreshTokenPlain,
        ];
    }

    /**
     * Authenticates a user by email and password.
     *
     * Flow:
     * 1. Checks if user exists.
     * 2. Verifies password hash.
     * 3. Rotates refresh token and stores it.
     * 4. Returns JWT access token and new refresh token.
     *
     * @param string $email User email
     * @param string $password Plain password
     *
     * @return array{
     *     accessToken: string,
     *     refreshToken: string
     * }
     *
     * @throws UserExceptions If credentials are invalid
     */
    public function login(string $email, string $password): array
    {
        $user = $this->userRepository->findOneByEmail($email);

        if (!$user || !$this->passwordHasher->isPasswordValid($user, $password)) {
            throw new UserExceptions(UserExceptions::INVALID_CREDENTIALS);
        }

        $refreshTokenPlain = $this->generateRefreshToken();

        $user->setRefreshToken($this->hashRefreshToken($refreshTokenPlain));
        $user->setRefreshTokenExpiredAt((new DateTimeImmutable())->add(new DateInterval('P' . self::REFRESH_TOKEN_TTL_DAYS . 'D')));

        $this->userRepository->save($user, true);

        $accessToken = $this->jwtManager->create($user);

        return [
            'accessToken'  => $accessToken,
            'refreshToken' => $refreshTokenPlain,
        ];
    }

    /**
     * Generates a random refresh token.
     *
     * @return string Hexadecimal representation of 64 random bytes
     */
    private function generateRefreshToken(): string
    {
        return bin2hex(random_bytes(64));
    }

    /**
     * Hashes the refresh token before storing in the database.
     *
     * @param string $token Plain refresh token
     * @return string SHA-256 hash of the token
     */
    private function hashRefreshToken(string $token): string
    {
        return hash('sha256', $token);
    }
}
