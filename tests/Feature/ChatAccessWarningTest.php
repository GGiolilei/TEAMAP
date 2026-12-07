<?php

namespace Tests\Feature;

use App\Models\Lobby;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatAccessWarningTest extends TestCase
{
    use RefreshDatabase;

    public function test_unapproved_user_sees_chat_access_warning_modal(): void
    {
        $owner = User::factory()->create();
        $user = User::factory()->create();
        $lobby = Lobby::create([
            'owner_id' => $owner->id,
            'name' => 'Private Lobby',
        ]);
        $message = 'Access Denied: You must be an approved team member to access this chat workspace.';

        $this->actingAs($user)
            ->get(route('lobbies.show', $lobby))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('warning', $message);

        $response = $this->get(route('dashboard'));

        $response
            ->assertOk()
            ->assertSee('role="alertdialog"', false)
            ->assertSeeText($message);

        $this->assertSame(1, substr_count($response->getContent(), $message));
    }
}
