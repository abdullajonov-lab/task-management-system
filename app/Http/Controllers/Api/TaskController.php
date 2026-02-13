<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Task\AssignTaskRequest;
use App\Http\Requests\Task\StoreTaskRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Repositories\UserRepository;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Vazifalar
 *
 * Vazifalarni yaratish, ko'rish, tahrirlash va o'chirish.
 */
class TaskController extends Controller
{
    public function __construct(
        private TaskService $taskService,
        private UserRepository $userRepository,
    ) {}

    /**
     * Vazifalar ro'yxati
     *
     * @queryParam status string Filter: `pending`, `in_progress`, `done`. Example: pending
     * @queryParam assignee_id integer Filter by assignee. Example: 3
     * @queryParam search string Search title/description. Example: authentication
     */
    public function index(Request $request): JsonResponse
    {
        $result = $this->taskService->list(
            $request->only(['status', 'assignee_id', 'search']),
            $request->user(),
        );

        return response()->json([
            'success' => true,
            'data' => TaskResource::collection($result['data']),
            'meta' => $result['meta'],
        ]);
    }

    /**
     * Vazifa yaratish
     *
     * @bodyParam title string required Max 500. Example: API endpointlarini yozish
     * @bodyParam description string required Example: REST API hujjatlashtirish
     * @bodyParam assignee_id integer Example: 3
     * @bodyParam status string Enum: `pending`, `in_progress`, `done`. Example: pending
     * @bodyParam due_date string Format: `Y-m-d`. Example: 2024-03-15
     */
    public function store(StoreTaskRequest $request): JsonResponse
    {
        if ($assigneeId = $request->input('assignee_id')) {
            if (!$this->taskService->isAssigneeActive($assigneeId)) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'VALIDATION_ERROR', 'message' => 'Tanlangan foydalanuvchi faol emas.'],
                ], 400);
            }
        }

        $task = $this->taskService->create($request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'data' => new TaskResource($task),
            'message' => 'Vazifa muvaffaqiyatli yaratildi.',
        ], 201);
    }

    /**
     * Vazifani ko'rish
     * @urlParam task integer required Vazifa IDsi. Example: 1
     */
    public function show(Request $request, Task $task): JsonResponse
    {
        $user = $request->user();

        if ($user->isUser() && $task->assignee_id !== $user->id) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'FORBIDDEN', 'message' => 'Bu vazifani ko\'rish huquqingiz yo\'q.'],
            ], 403);
        }

        $task = $this->taskService->show($task);

        return response()->json([
            'success' => true,
            'data' => new TaskResource($task),
        ]);
    }

    /**
     * Vazifani yangilash
     * @urlParam task integer required Example: 2
     * @bodyParam title string Example: Yangilangan sarlavha
     * @bodyParam description string Example: Yangilangan tavsif
     * @bodyParam status string Enum: `pending`, `in_progress`, `done`. Example: in_progress
     * @bodyParam due_date string Format: `Y-m-d`. Example: 2024-03-20
     */
    public function update(UpdateTaskRequest $request, Task $task): JsonResponse
    {
        $user = $request->user();

        if ($user->isUser()) {
            if ($task->assignee_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'FORBIDDEN', 'message' => 'Bu vazifani yangilash huquqingiz yo\'q.'],
                ], 403);
            }
            $data = $request->only(['status']);
        } else {
            $data = $request->validated();
        }

        $task = $this->taskService->update($task, $data, $user);

        return response()->json([
            'success' => true,
            'data' => new TaskResource($task),
            'message' => 'Vazifa muvaffaqiyatli yangilandi.',
        ]);
    }

    /**
     * Vazifani o'chirish
     * @urlParam task integer required Example: 5
     */
    public function destroy(Request $request, Task $task): JsonResponse
    {
        $user = $request->user();

        if (!$user->isAdmin() && !$user->isManager()) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'FORBIDDEN', 'message' => "Bu vazifani o'chirish huquqingiz yo'q."],
            ], 403);
        }

        $this->taskService->delete($task, $user);

        return response()->json([
            'success' => true,
            'message' => "Vazifa muvaffaqiyatli o'chirildi.",
        ]);
    }

    /**
     * Foydalanuvchini tayinlash
     * @urlParam task integer required Example: 4
     * @bodyParam assignee_id integer required Example: 3
     */
    public function assign(AssignTaskRequest $request, Task $task): JsonResponse
    {
        $assignee = $this->userRepository->findById($request->input('assignee_id'));

        if (!$assignee || !$assignee->isActive()) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'VALIDATION_ERROR', 'message' => 'Tanlangan foydalanuvchi faol emas.'],
            ], 400);
        }

        $task = $this->taskService->assign($task, $assignee, $request->user());

        return response()->json([
            'success' => true,
            'data' => new TaskResource($task),
            'message' => 'Foydalanuvchi vazifaga biriktirildi.',
        ]);
    }

    /**
     * Foydalanuvchini olib tashlash
     * @urlParam task integer required Example: 1
     */
    public function unassign(Request $request, Task $task): JsonResponse
    {
        $user = $request->user();

        if (!$user->isAdmin() && !$user->isManager()) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'FORBIDDEN', 'message' => 'Bu amalni bajara olmaysiz.'],
            ], 403);
        }

        if (!$task->assignee_id) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'VALIDATION_ERROR', 'message' => 'Bu vazifaga foydalanuvchi biriktirilmagan.'],
            ], 400);
        }

        $task = $this->taskService->unassign($task, $user);

        return response()->json([
            'success' => true,
            'data' => new TaskResource($task),
            'message' => 'Foydalanuvchi vazifadan olib tashlandi.',
        ]);
    }
}
