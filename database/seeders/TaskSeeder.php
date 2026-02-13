<?php

namespace Database\Seeders;

use App\Models\EmailCode;
use App\Models\Task;
use App\Models\TaskHistory;
use App\Models\User;
use Illuminate\Database\Seeder;

class TaskSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('username', 'admin')->first();
        $manager = User::where('username', 'manager1')->first();
        $john = User::where('username', 'john_doe')->first();
        $bob = User::where('username', 'bob')->first();

        $tasks = [
            [
                'title' => 'Implement user authentication',
                'description' => 'Add JWT-based authentication with refresh tokens',
                'status' => 'done',
                'assignee_id' => $john->id,
                'creator_id' => $manager->id,
                'due_date' => '2024-02-06',
                'created_at' => '2024-01-28 10:00:00',
            ],
            [
                'title' => 'Design database schema',
                'description' => 'Create PostgreSQL schema for task management system',
                'status' => 'in_progress',
                'assignee_id' => $john->id,
                'creator_id' => $admin->id,
                'due_date' => '2024-02-11',
                'created_at' => '2024-02-01 09:00:00',
            ],
            [
                'title' => 'Setup CI/CD pipeline',
                'description' => 'Configure GitHub Actions for automated testing and deployment',
                'status' => 'pending',
                'assignee_id' => $bob->id,
                'creator_id' => $admin->id,
                'due_date' => '2024-02-16',
                'created_at' => '2024-02-03 14:00:00',
            ],
            [
                'title' => 'Write API documentation',
                'description' => 'Document all REST API endpoints using OpenAPI specification',
                'status' => 'pending',
                'assignee_id' => null,
                'creator_id' => $manager->id,
                'due_date' => '2024-02-13',
                'created_at' => '2024-02-04 13:00:00',
            ],
            [
                'title' => 'Implement email notifications',
                'description' => 'Send email notifications for task assignments and status changes',
                'status' => 'in_progress',
                'assignee_id' => $john->id,
                'creator_id' => $manager->id,
                'due_date' => '2024-02-09',
                'created_at' => '2024-02-02 10:00:00',
            ],
        ];

        foreach ($tasks as $taskData) {
            $task = Task::create($taskData);

            // Log creation history
            TaskHistory::create([
                'task_id' => $task->id,
                'user_id' => $task->creator_id,
                'action' => 'created',
                'created_at' => $task->created_at,
            ]);

            // Log assignment if assigned
            if ($task->assignee_id) {
                $assignee = User::find($task->assignee_id);
                TaskHistory::create([
                    'task_id' => $task->id,
                    'user_id' => $task->creator_id,
                    'action' => 'assigned',
                    'field' => 'assignee_id',
                    'old_value' => null,
                    'new_value' => "{$assignee->username} (id:{$assignee->id})",
                    'created_at' => $task->created_at,
                ]);
            }
        }

        // Seed a demo email code for admin
        EmailCode::create([
            'email' => 'admin@company.com',
            'code' => '123456',
            'expires_at' => now()->addYear(),
            'used' => false,
        ]);
    }
}
