<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Task\StoreCommentRequest;
use App\Http\Resources\TaskCommentResource;
use App\Models\Task;
use App\Repositories\TaskCommentRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Vazifa izohlari
 */
class TaskCommentController extends Controller
{
    public function __construct(
        private TaskCommentRepository $commentRepository,
    ) {}

    /**
     * Izohlar ro'yxati
     * @urlParam task integer required Example: 1
     */
    public function index(Request $request, Task $task): JsonResponse
    {
        $user = $request->user();

        if ($user->isUser() && $task->assignee_id !== $user->id) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'FORBIDDEN', 'message' => 'Bu vazifani ko\'rish huquqingiz yo\'q.'],
            ], 403);
        }

        $comments = $this->commentRepository->listByTask($task);

        return response()->json([
            'success' => true,
            'data' => TaskCommentResource::collection($comments),
        ]);
    }

    /**
     * Izoh qo'shish
     * @urlParam task integer required Example: 1
     * @bodyParam content string required Max 5000. Example: Bu vazifa yaxshi ketayapti!
     */
    public function store(StoreCommentRequest $request, Task $task): JsonResponse
    {
        $user = $request->user();

        if ($user->isUser() && $task->assignee_id !== $user->id) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'FORBIDDEN', 'message' => 'Bu vazifaga izoh qo\'shish huquqingiz yo\'q.'],
            ], 403);
        }

        $comment = $this->commentRepository->create([
            'task_id' => $task->id,
            'user_id' => $user->id,
            'content' => $request->input('content'),
        ]);

        return response()->json([
            'success' => true,
            'data' => new TaskCommentResource($comment),
            'message' => 'Izoh muvaffaqiyatli qo\'shildi.',
        ], 201);
    }
}
