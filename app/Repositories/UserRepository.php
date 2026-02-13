<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class UserRepository
{
    public function create(array $data): User
    {
        return User::create($data);
    }

    public function findById(int $id): ?User
    {
        return User::find($id);
    }

    public function findByLogin(string $login): ?User
    {
        return User::where('username', $login)
            ->orWhere('email', $login)
            ->first();
    }

    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    public function usernameExists(string $username): bool
    {
        return User::where('username', $username)->exists();
    }

    public function update(User $user, array $data): User
    {
        $user->update($data);

        return $user->fresh();
    }

    public function list(array $filters = []): Collection
    {
        $query = User::query();

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    public function assignable(?string $search = null): Collection
    {
        $query = User::where('status', 'active')
            ->whereNotNull('role');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('username')->get();
    }

    public function totalCount(): int
    {
        return User::count();
    }

    public function activeCount(): int
    {
        return User::where('status', 'active')->count();
    }

    public function pendingCount(): int
    {
        return User::where('status', 'pending')->count();
    }
}
