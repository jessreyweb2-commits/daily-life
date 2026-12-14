<?php

namespace App\Modules\Planner\Controllers;

use App\Models\User;
use App\Modules\Planner\Models\Task;
use App\Modules\Planner\Requests\StoreTaskRequest;
use App\Modules\Planner\Requests\UpdateTaskNotesRequest;
use App\Modules\Planner\Requests\UpdateTaskRequest;
use App\Modules\Planner\Resources\TaskResource;
use App\Modules\Planner\Services\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class TaskController
{
    public function __construct(private readonly TaskService $tasks) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        /** @var User $user */
        $user = $request->user();

        Gate::authorize('viewAny', Task::class);

        return TaskResource::collection(
            $this->tasks->listForDate($user, $validated['date'] ?? null),
        );
    }

    public function store(StoreTaskRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('create', Task::class);

        return TaskResource::make($this->tasks->create($user, $request->validated()))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateTaskRequest $request, Task $task): TaskResource
    {
        Gate::authorize('update', $task);

        /** @var User|null $user */
        $user = $request->user();

        return TaskResource::make($this->tasks->update($task, $request->validated(), $user?->timezone));
    }

    public function updateNotes(UpdateTaskNotesRequest $request, Task $task): TaskResource
    {
        Gate::authorize('update', $task);

        return TaskResource::make(
            $this->tasks->updateNotes($task, $request->validated('notes')),
        );
    }

    public function destroy(Task $task): Response
    {
        Gate::authorize('delete', $task);

        $this->tasks->delete($task);

        return response()->noContent();
    }

    public function deadlines(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('viewAny', Task::class);

        return TaskResource::collection($this->tasks->deadlines($user));
    }
}
