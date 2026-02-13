<?php

namespace App\Repositories;

use App\Models\EmailCode;

class EmailCodeRepository
{
    public function create(array $data): EmailCode
    {
        return EmailCode::create($data);
    }

    public function invalidatePrevious(string $email): void
    {
        EmailCode::where('email', $email)
            ->where('used', false)
            ->update(['used' => true]);
    }

    public function findValidCode(string $email, string $code): ?EmailCode
    {
        return EmailCode::where('email', $email)
            ->where('code', $code)
            ->where('used', false)
            ->latest()
            ->first();
    }

    public function markUsed(EmailCode $emailCode): void
    {
        $emailCode->update(['used' => true]);
    }
}
