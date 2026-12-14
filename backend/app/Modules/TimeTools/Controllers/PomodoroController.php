<?php

namespace App\Modules\TimeTools\Controllers;

use App\Models\User;
use App\Modules\TimeTools\Models\PomodoroSession;
use App\Modules\TimeTools\Requests\StorePomodoroSessionRequest;
use App\Modules\TimeTools\Requests\UpdatePomodoroSessionRequest;
use App\Modules\TimeTools\Resources\PomodoroSessionResource;
use App\Modules\TimeTools\Services\PomodoroService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class PomodoroController
{
    public function __construct(private readonly PomodoroService $pomodoro) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('viewAny', PomodoroSession::class);

        return PomodoroSessionResource::collection($this->pomodoro->listForUser($user))
            ->additional([
                'meta' => $this->pomodoro->todaySummary($user),
            ]);
    }

    public function store(StorePomodoroSessionRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('create', PomodoroSession::class);

        return PomodoroSessionResource::make($this->pomodoro->start($user, $request->validated()))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdatePomodoroSessionRequest $request, PomodoroSession $pomodoroSession): PomodoroSessionResource
    {
        Gate::authorize('update', $pomodoroSession);

        /** @var User $user */
        $user = $request->user();

        return PomodoroSessionResource::make(
            $this->pomodoro->transition($user, $pomodoroSession, $request->validated('action')),
        );
    }

    public function destroy(PomodoroSession $pomodoroSession): Response
    {
        Gate::authorize('delete', $pomodoroSession);

        $this->pomodoro->delete($pomodoroSession);

        return response()->noContent();
    }
}
