<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class CreateUserDto
{
    #[Assert\NotBlank(message: "Email is required")]
    #[Assert\Email(message: "Email is not valid")]
    public string $email;

    #[Assert\NotBlank(message: "Password is required")]
    #[Assert\Length(
        min: 8,
        max: 255,
        minMessage: "Password must be at least {{ limit }} characters",
        maxMessage: "Password cannot be longer than {{ limit }} characters"
    )]
    #[Assert\Regex(
        pattern: '/^(?=.*[A-Z])(?=.*[!@#$%^&*()\-_=+{};:,<.>]).+$/',
        message: "Password must contain at least one uppercase letter and one special character"
    )]
    #[Assert\Regex(
        pattern: '/[A-Z]/',
        message: "Password must contain at least one uppercase letter"
    )]
    #[Assert\Regex(
        pattern: '/[!@#$%^&*()\-_=+{};:,<.>]/',
        message: "Password must contain at least one special character"
    )]
    public string $password;

    public function __construct(array $data)
    {
        $this->email = $data['email'] ?? '';
        $this->password = $data['password'] ?? '';
    }
}
