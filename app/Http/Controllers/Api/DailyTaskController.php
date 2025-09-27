<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DailyTask;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DailyTaskController extends Controller
{
    /**
     * List user's tasks
     */
    public function index(Request $request): JsonResponse
    {
        $query = DailyTask::with('user');

        // Apply role-based filtering
        if (auth()->user()->role === User::ROLE_CLIENT) {
            $query->where('user_id', auth()->id());
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by priority
        if ($request->has('priority')) {
            $query->where('priority', $request->priority);
        }

        // Filter by date
        if ($request->has('date')) {
            $query->whereDate('task_date', $request->date);
        }

        // Filter by user (Admin/Manager only)
        if ($request->has('user_id') && in_array(auth()->user()->role, [User::ROLE_ADMIN, User::ROLE_OFFICE_STAFF])) {
            $query->where('user_id', $request->user_id);
        }

        $tasks = $query->orderBy('created_at', 'desc')
                      ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $tasks
        ]);
    }

    /**
     * Create new task
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'task_title' => 'required|string|max:255',
            'task_description' => 'required|string',
            'task_date' => 'required|date',
            'priority' => ['required', 'string', Rule::in(array_keys(DailyTask::getPriorities()))],
            'due_date' => 'nullable|date|after_or_equal:task_date',
            'remarks' => 'nullable|string|max:1000',
            'user_id' => 'nullable|exists:users,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        // Set user_id based on role
        $userId = $request->user_id;
        if (auth()->user()->role === User::ROLE_CLIENT) {
            $userId = auth()->id();
        } elseif (!$userId) {
            $userId = auth()->id();
        }

        $task = DailyTask::create([
            'user_id' => $userId,
            'task_title' => $request->task_title,
            'task_description' => $request->task_description,
            'task_date' => $request->task_date,
            'priority' => $request->priority,
            'due_date' => $request->due_date,
            'remarks' => $request->remarks,
            'status' => DailyTask::STATUS_PENDING,
        ]);

        $task->load('user');

        return response()->json([
            'success' => true,
            'message' => 'Task created successfully',
            'data' => $task
        ], 201);
    }

    /**
     * Get task details
     */
    public function show(DailyTask $task): JsonResponse
    {
        // Check if user can view this task
        if (auth()->user()->role === User::ROLE_CLIENT && $task->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to view this task'
            ], 403);
        }

        $task->load('user');

        return response()->json([
            'success' => true,
            'data' => $task
        ]);
    }

    /**
     * Update task
     */
    public function update(Request $request, DailyTask $task): JsonResponse
    {
        // Check if user can update this task
        if (auth()->user()->role === User::ROLE_CLIENT && $task->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to update this task'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'task_title' => 'sometimes|required|string|max:255',
            'task_description' => 'sometimes|required|string',
            'task_date' => 'sometimes|required|date',
            'priority' => ['sometimes', 'required', 'string', Rule::in(array_keys(DailyTask::getPriorities()))],
            'due_date' => 'nullable|date|after_or_equal:task_date',
            'remarks' => 'nullable|string|max:1000',
            'status' => ['sometimes', 'required', 'string', Rule::in(array_keys(DailyTask::getStatuses()))]
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $task->update($request->only([
            'task_title', 'task_description', 'task_date', 'priority', 'due_date', 'remarks', 'status'
        ]));

        $task->load('user');

        return response()->json([
            'success' => true,
            'message' => 'Task updated successfully',
            'data' => $task
        ]);
    }

    /**
     * Delete task
     */
    public function destroy(DailyTask $task): JsonResponse
    {
        // Check if user can delete this task
        if (auth()->user()->role === User::ROLE_CLIENT && $task->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to delete this task'
            ], 403);
        }

        $task->delete();

        return response()->json([
            'success' => true,
            'message' => 'Task deleted successfully'
        ]);
    }

    /**
     * Update task status
     */
    public function updateStatus(Request $request, DailyTask $task): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'status' => ['required', 'string', Rule::in(array_keys(DailyTask::getStatuses()))]
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $updateData = ['status' => $request->status];
        
        // Set completed_at if marking as completed
        if ($request->status === DailyTask::STATUS_COMPLETED) {
            $updateData['completed_at'] = now();
        }

        $task->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'Task status updated successfully',
            'data' => [
                'id' => $task->id,
                'status' => $task->status,
                'formatted_status' => $task->formatted_status,
            ]
        ]);
    }

    /**
     * Mark task as completed
     */
    public function markComplete(DailyTask $task): JsonResponse
    {
        $task->markAsCompleted();

        return response()->json([
            'success' => true,
            'message' => 'Task marked as completed',
            'data' => [
                'id' => $task->id,
                'status' => $task->status,
                'completed_at' => $task->completed_at,
            ]
        ]);
    }

    /**
     * Get tasks by status
     */
    public function getByStatus(Request $request, string $status): JsonResponse
    {
        if (!in_array($status, array_keys(DailyTask::getStatuses()))) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid status'
            ], 400);
        }

        $query = DailyTask::with('user')->where('status', $status);

        // Apply role-based filtering
        if (auth()->user()->role === User::ROLE_CLIENT) {
            $query->where('user_id', auth()->id());
        }

        $tasks = $query->orderBy('created_at', 'desc')
                      ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $tasks
        ]);
    }

    /**
     * Get tasks by priority
     */
    public function getByPriority(Request $request, string $priority): JsonResponse
    {
        if (!in_array($priority, array_keys(DailyTask::getPriorities()))) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid priority'
            ], 400);
        }

        $query = DailyTask::with('user')->where('priority', $priority);

        // Apply role-based filtering
        if (auth()->user()->role === User::ROLE_CLIENT) {
            $query->where('user_id', auth()->id());
        }

        $tasks = $query->orderBy('created_at', 'desc')
                      ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $tasks
        ]);
    }

    /**
     * Get overdue tasks
     */
    public function getOverdue(Request $request): JsonResponse
    {
        $query = DailyTask::with('user')
                         ->where('due_date', '<', now())
                         ->where('status', '!=', DailyTask::STATUS_COMPLETED);

        // Apply role-based filtering
        if (auth()->user()->role === User::ROLE_CLIENT) {
            $query->where('user_id', auth()->id());
        }

        $tasks = $query->orderBy('due_date', 'asc')
                      ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $tasks
        ]);
    }

    /**
     * Get tasks by date
     */
    public function getByDate(Request $request, string $date): JsonResponse
    {
        $query = DailyTask::with('user')->whereDate('task_date', $date);

        // Apply role-based filtering
        if (auth()->user()->role === User::ROLE_CLIENT) {
            $query->where('user_id', auth()->id());
        }

        $tasks = $query->orderBy('created_at', 'desc')
                      ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $tasks
        ]);
    }

    /**
     * Get tasks by user (Admin/Manager only)
     */
    public function getByUser(Request $request, int $userId): JsonResponse
    {
        if (!in_array(auth()->user()->role, [User::ROLE_ADMIN, User::ROLE_OFFICE_STAFF])) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to view other users\' tasks'
            ], 403);
        }

        $tasks = DailyTask::with('user')
                         ->where('user_id', $userId)
                         ->orderBy('created_at', 'desc')
                         ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $tasks
        ]);
    }

    /**
     * Assign task to user (Admin/Manager only)
     */
    public function assignTask(Request $request): JsonResponse
    {
        if (!in_array(auth()->user()->role, [User::ROLE_ADMIN, User::ROLE_OFFICE_STAFF])) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to assign tasks'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'task_title' => 'required|string|max:255',
            'task_description' => 'required|string',
            'task_date' => 'required|date',
            'priority' => ['required', 'string', Rule::in(array_keys(DailyTask::getPriorities()))],
            'due_date' => 'nullable|date|after_or_equal:task_date',
            'remarks' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $task = DailyTask::create([
            'user_id' => $request->user_id,
            'task_title' => $request->task_title,
            'task_description' => $request->task_description,
            'task_date' => $request->task_date,
            'priority' => $request->priority,
            'due_date' => $request->due_date,
            'remarks' => $request->remarks,
            'status' => DailyTask::STATUS_PENDING,
        ]);

        $task->load('user');

        return response()->json([
            'success' => true,
            'message' => 'Task assigned successfully',
            'data' => $task
        ], 201);
    }
}
