<?php

namespace App\DTO;

final readonly class LoginUserDto
{
    public string $email;
    public string $password;

    public function __construct(array $data)
    {
        $this->email = $data['email'] ?? '';
        $this->password = $data['password'] ?? '';
    }
}
