<?php

namespace Tests\Feature;

use App\Models\Lobby;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_can_be_moved_to_in_progress(): void
    {
        $user = User::factory()->create();
        $lobby = Lobby::create([
            'owner_id' => $user->id,
            'name' => 'Test Lobby',
        ]);
        $task = $lobby->tasks()->create([
            'title' => 'Test task',
            'user_id' => $user->id,
            'status' => 'todo',
        ]);

        $response = $this
            ->actingAs($user)
            ->postJson(route('tasks.updateStatus', $task), ['status' => 'in_progress']);

        $response->assertOk();
        $this->assertSame('in_progress', $task->fresh()->status);
    }
}
