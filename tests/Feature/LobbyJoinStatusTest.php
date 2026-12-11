<?php

namespace Tests\Feature;

use App\Models\Lobby;
use App\Models\LobbyMember;
use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LobbyJoinStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_join_request_shows_pending_status_and_disables_join_button(): void
    {
        $owner = User::factory()->create();
        $user = User::factory()->create();
        $lobby = Lobby::create([
            'owner_id' => $owner->id,
            'name' => 'Test Lobby',
        ]);

        $this->actingAs($user)
            ->post(route('lobby.join', $lobby))
            ->assertRedirect();

        $response = $this->get(route('lobbies.index'));

        $response
            ->assertOk()
            ->assertSeeText('Pending')
            ->assertSee('disabled', false)
            ->assertDontSee('Request to Join');
    }

    public function test_accepted_member_sees_joined_status_and_can_open_chat(): void
    {
        $owner = User::factory()->create();
        $user = User::factory()->create();
        $lobby = Lobby::create([
            'owner_id' => $owner->id,
            'name' => 'Test Lobby',
        ]);
        LobbyMember::create([
            'lobby_id' => $lobby->id,
            'user_id' => $user->id,
            'status' => 'accepted',
        ]);

        $response = $this->actingAs($user)->get(route('lobbies.index'));

        $response
            ->assertOk()
            ->assertSeeText('Joined')
            ->assertSeeText('Open Chat')
            ->assertDontSee('disabled', false);
    }

    public function test_lobby_owner_can_view_pending_applicants_portfolios_on_dashboard(): void
    {
        $owner = User::factory()->create();
        $applicant = User::factory()->create();
        $lobby = Lobby::create([
            'owner_id' => $owner->id,
            'name' => 'Portfolio Review Lobby',
        ]);
        LobbyMember::create([
            'lobby_id' => $lobby->id,
            'user_id' => $applicant->id,
            'status' => 'pending',
        ]);
        Portfolio::create([
            'user_id' => $applicant->id,
            'title' => 'Sample Project PDF',
            'type' => 'pdf',
            'file_path' => 'portfolios/sample.pdf',
        ]);
        Portfolio::create([
            'user_id' => $applicant->id,
            'title' => 'Sample GitHub Project',
            'type' => 'github',
            'github_url' => 'https://github.com/example/project',
        ]);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('Applicant portfolio')
            ->assertSeeText('Sample Project PDF')
            ->assertSee('storage/portfolios/sample.pdf', false)
            ->assertSeeText('Sample GitHub Project')
            ->assertSee('https://github.com/example/project', false);
    }

    public function test_applicant_portfolio_is_only_shown_to_owner_with_pending_requests(): void
    {
        $owner = User::factory()->create();
        $applicant = User::factory()->create();
        $lobby = Lobby::create([
            'owner_id' => $owner->id,
            'name' => 'Portfolio Review Lobby',
        ]);
        LobbyMember::create([
            'lobby_id' => $lobby->id,
            'user_id' => $applicant->id,
            'status' => 'pending',
        ]);
        Portfolio::create([
            'user_id' => $applicant->id,
            'title' => 'Private Review Project',
            'type' => 'github',
            'github_url' => 'https://github.com/example/private-review',
        ]);

        $this->actingAs($applicant)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Private Review Project')
            ->assertDontSee('https://github.com/example/private-review', false);
    }
}
