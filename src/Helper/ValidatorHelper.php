<?php

namespace App\Helper;

use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Validator\ConstraintViolationListInterface;

class ValidatorHelper
{
    public function __construct(private ValidatorInterface $validator) {}

    /**
     * Validates a DTO object and returns a structured list of errors if any.
     *
     * @param object $dto
     * @return array|null Array of validation errors or null if valid
     */
    public function validate(object $dto): ?array
    {
        $errors = $this->validator->validate($dto);

        if (count($errors) === 0) {
            return null;
        }

        $result = [];

        foreach ($errors as $error) {
            $field = $error->getPropertyPath();
            $result[$field][] = $error->getMessage();
        }

        return $result;
    }
}
