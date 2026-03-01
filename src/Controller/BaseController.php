<?php

namespace App\Controller;

use App\Helper\ValidatorHelper;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * BaseController provides shared utilities for API endpoints.
 *
 * Responsibilities:
 *  - Request validation into DTOs
 *  - Standardized JSON error responses
 *  - Dependency injection for common services (e.g., ValidatorHelper)
 *
 * All API controllers should extend this class to avoid repeating boilerplate logic.
 */
class BaseController extends AbstractController
{
    /**
     * ValidatorHelper instance for DTO validation.
     *
     * Injected via constructor. Ensures request payloads are validated consistently.
     *
     * @var ValidatorHelper
     */
    protected ValidatorHelper $validatorHelper;

    /**
     * Constructor.
     *
     * @param ValidatorHelper $validatorHelper A service to validate DTOs.
     */
    public function __construct(ValidatorHelper $validatorHelper)
    {
        $this->validatorHelper = $validatorHelper;
    }

    /**
     * Validates the request body and maps it to a DTO.
     *
     * Flow:
     * 1. Converts request JSON payload to DTO object.
     * 2. Validates DTO using Symfony Validator via ValidatorHelper.
     * 3. Throws HttpException (400 Bad Request) if validation fails.
     *
     * @param Request $request The incoming HTTP request
     * @param class-string $dtoClass The DTO class name to instantiate
     *
     * @return object Returns a fully validated DTO instance
     *
     * @throws HttpException Thrown if validation fails
     */
    protected function validateAndReturnDto(Request $request, string $dtoClass): object
    {
        // Instantiate DTO with request data
        $dto = new $dtoClass($request->toArray());

        // Validate DTO fields using the ValidatorHelper
        $errors = $this->validatorHelper->validate($dto);

        if (!empty($errors)) {
            // Return a standardized 400 response if validation fails
            throw new HttpException(Response::HTTP_BAD_REQUEST, json_encode($errors));
        }

        return $dto;
    }

    /**
     * Returns a standardized JSON error response.
     *
     * Useful for returning validation errors, business logic errors,
     * or generic exceptions in a consistent format.
     *
     * @param string|array $error Single error message or an array of errors
     * @param int $statusCode HTTP status code (default: 400)
     *
     * @return JsonResponse A properly formatted JSON response
     */
    protected function errorResponse(string|array $error, int $statusCode = Response::HTTP_BAD_REQUEST): JsonResponse
    {
        return new JsonResponse(
            is_array($error) ? ['errors' => $error] : ['error' => $error],
            $statusCode
        );
    }
}
