<?php

namespace App\Http\Requests\Task;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // handled by policy
    }

    public function rules(): array
    {
        $user = $this->user();

        // Regular user can only update status
        if ($user && $user->isUser()) {
            return [
                'status' => ['required', 'string', 'in:pending,in_progress,done'],
            ];
        }

        // Admin/Manager can update all fields
        return [
            'title' => ['sometimes', 'string', 'max:500'],
            'description' => ['sometimes', 'string'],
            'status' => ['sometimes', 'string', 'in:pending,in_progress,done'],
            'due_date' => ['nullable', 'date', 'date_format:Y-m-d'],
        ];
    }
}
