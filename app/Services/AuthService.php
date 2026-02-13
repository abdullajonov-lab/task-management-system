<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\EmailCodeRepository;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Two\User as SocialiteUser;

class AuthService
{
    public function __construct(
        private UserRepository $userRepository,
        private EmailCodeRepository $emailCodeRepository,
    ) {}

    public function register(array $data): User
    {
        return $this->userRepository->create([
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password'],
            'status' => 'pending',
            'role' => null,
        ]);
    }

    public function attemptLogin(string $login, string $password): ?User
    {
        $user = $this->userRepository->findByLogin($login);

        if (!$user || !$user->password || !Hash::check($password, $user->password)) {
            return null;
        }

        return $user;
    }

    public function generateEmailCode(string $email): void
    {
        $this->emailCodeRepository->invalidatePrevious($email);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $this->emailCodeRepository->create([
            'email' => $email,
            'code' => $code,
            'expires_at' => now()->addMinutes(5),
        ]);

        Log::info("Email verification code for {$email}: {$code}");
    }

    public function verifyEmailCode(string $email, string $code): bool
    {
        $emailCode = $this->emailCodeRepository->findValidCode($email, $code);

        if (!$emailCode || !$emailCode->isValid()) {
            return false;
        }

        $this->emailCodeRepository->markUsed($emailCode);

        return true;
    }

    public function handleGoogleUser(SocialiteUser $googleUser): User
    {
        $user = $this->userRepository->findByEmail($googleUser->getEmail());

        if ($user) {
            if (!$user->google_id) {
                $this->userRepository->update($user, ['google_id' => $googleUser->getId()]);
            }
            return $user;
        }

        $username = Str::slug($googleUser->getName(), '_');
        $baseUsername = $username;
        $counter = 1;
        while ($this->userRepository->usernameExists($username)) {
            $username = $baseUsername . '_' . $counter++;
        }

        return $this->userRepository->create([
            'username' => $username,
            'email' => $googleUser->getEmail(),
            'password' => null,
            'google_id' => $googleUser->getId(),
            'status' => 'pending',
            'role' => null,
        ]);
    }

    public function createToken(User $user): string
    {
        return $user->createToken('auth-token')->plainTextToken;
    }
}
