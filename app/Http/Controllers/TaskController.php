<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\TaskCreatedMail;
use App\Mail\TaskCompletedMail;

class TaskController extends Controller
{
    public function index(Request $req)
    {
        $perPage = min((int) $req->query('per_page', 10), 100);

        $q = Task::query()
            ->when($req->status, fn($b) => $b->where('status', $req->status))
            ->when($req->priority, fn($b) => $b->where('priority', $req->priority))
            ->latest();

        $paginator = $q->paginate($perPage)->appends($req->query());

        return TaskResource::collection($paginator);
    }

    public function show(Task $task)
    {
        return new TaskResource($task);
    }

    public function store(TaskRequest $req)
    {
        $task = Task::create($req->validated());
        Mail::to(auth()->user()->email)->queue(new TaskCreatedMail($task));
        return (new TaskResource($task))
            ->response()
            ->setStatusCode(201);
    }

    public function update(TaskRequest $req, Task $task)
    {
        $task->update($req->validated());
        return new TaskResource($task);
    }

    public function complete(Task $task)
    {
        $task->update(['status' => 'done']);
        Mail::to(auth()->user()->email)->queue(new TaskCompletedMail($task));
        return new TaskResource($task);
    }

    public function destroy(Task $task)
    {
        $task->delete();
        return response()->noContent();
    }
}
