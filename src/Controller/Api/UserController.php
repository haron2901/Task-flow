<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Controller\BaseController;
use App\DTO\CreateUserDto;
use App\DTO\LoginUserDto;
use App\DTO\RefreshTokenDto;
use App\Helper\ValidatorHelper;
use App\Service\UserService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Handles authentication-related endpoints:
 * - User registration
 * - User login
 * - Access token refresh
 *
 * This controller contains no business logic.
 * All authentication logic is delegated to UserService.
 */
final class UserController extends BaseController
{
    /**
     * Constructor.
     *
     * @param ValidatorHelper $validatorHelper Responsible for request validation and DTO mapping.
     * @param UserService     $userService     Contains authentication business logic.
     */
    public function __construct(
        ValidatorHelper $validatorHelper,
        private readonly UserService $userService,
    ) {
        parent::__construct($validatorHelper);
    }

    /**
     * Registers a new user.
     *
     * Flow:
     * 1. Validates incoming request payload.
     * 2. Delegates user creation to the service layer.
     * 3. Returns access and refresh tokens.
     *
     * @param Request $request HTTP request containing user registration data.
     *
     * @return JsonResponse Returns 201 Created with authentication tokens.
     */
    #[Route('/sign-up', name: 'auth_register', methods: ['POST'])]
    public function register(Request $request): JsonResponse
    {
        $dto = $this->validateAndReturnDto($request, CreateUserDto::class);

        $result = $this->userService->create($dto);

        return $this->json($result, JsonResponse::HTTP_CREATED);
    }

    /**
     * Authenticates an existing user.
     *
     * Flow:
     * 1. Validates login credentials.
     * 2. Verifies user existence and password.
     * 3. Rotates refresh token.
     * 4. Returns new access and refresh tokens.
     *
     * @param Request $request HTTP request containing email and password.
     *
     * @return JsonResponse Returns authentication tokens.
     */
    #[Route('/sign-in', name: 'auth_login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        $dto = $this->validateAndReturnDto($request, LoginUserDto::class);

        $result = $this->userService->login(
            $dto->email,
            $dto->password
        );

        return $this->json($result);
    }

    /**
     * Refreshes authentication tokens.
     *
     * Flow:
     * 1. Accepts a valid refresh token.
     * 2. Verifies token integrity and expiration.
     * 3. Rotates refresh token.
     * 4. Generates new access token.
     *
     * This endpoint must be publicly accessible
     * because access tokens may already be expired.
     *
     * @param Request $request HTTP request containing refresh token.
     *
     * @return JsonResponse Returns new access and refresh tokens.
     */
    #[Route('/refresh', name: 'auth_refresh', methods: ['POST'])]
    public function refresh(Request $request): JsonResponse
    {
        $dto = $this->validateAndReturnDto($request, RefreshTokenDto::class);

        $result = $this->userService->refresh($dto->refreshToken);

        return $this->json($result);
    }
}
