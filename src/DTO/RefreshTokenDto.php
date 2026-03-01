<?php

namespace App\DTO;

final readonly class RefreshTokenDto
{
    public string $token;
    public function __construct(array $data)
    {
        $this->token = $data['token'] ?? '';
    }
}
