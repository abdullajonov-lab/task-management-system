<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Database\Eloquent\Collection;

class UserService
{
    public function __construct(
        private UserRepository $userRepository,
    ) {}

    public function list(array $filters): array
    {
        return [
            'data' => $this->userRepository->list($filters),
            'meta' => [
                'total_users' => $this->userRepository->totalCount(),
                'active_users' => $this->userRepository->activeCount(),
                'pending_approval' => $this->userRepository->pendingCount(),
            ],
        ];
    }

    public function show(User $user): User
    {
        return $user;
    }

    public function updateRole(User $user, ?string $role): User
    {
        return $this->userRepository->update($user, ['role' => $role]);
    }

    public function updateStatus(User $user, string $status): User
    {
        return $this->userRepository->update($user, ['status' => $status]);
    }

    public function assignable(?string $search = null): Collection
    {
        return $this->userRepository->assignable($search);
    }
}
