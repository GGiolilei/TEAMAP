<?php

namespace App\Http\Controllers;

use App\Models\Lobby;
use App\Models\Interest;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Display the unified dashboard workflow space.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $ownedLobbyCount = $user->ownedLobbies()->count();

        if (!$user->profile) {
            $user->profile()->create();
        }

        $userInterestIds = $user->interests()->pluck('interests.id')->toArray();

        $search = $request->input('search');
        $interestId = $request->input('interest');

        // 1. Build Base Filterable Query Stack
        $baseQuery = Lobby::has('owner')->with([
            'owner',
            'interests',
            'members' => function ($query) {
                $query->with('profile');
            }
        ]);

        // 2. Recommendations + Prioritize ALL Pending Requests (Exclude already accepted/approved)
        $recommendedQuery = Lobby::has('owner')
            ->where('owner_id', '!=', $user->id)
            ->whereDoesntHave('members', function ($q) use ($user) {
                $q->where('lobby_members.user_id', $user->id)
                  ->whereIn('lobby_members.status', ['accepted', 'approved']);
            })
            ->with(['owner', 'interests', 'members'])
            ->withExists(['members as is_pending_request' => function ($q) use ($user) {
                $q->where('lobby_members.user_id', $user->id)
                  ->where('lobby_members.status', 'pending');
            }]);

        if (!empty($userInterestIds)) {
            $recommendedQuery->withCount(['interests as matching_score' => function ($query) use ($userInterestIds) {
                $query->whereIn('interest_id', $userInterestIds);
            }]);
        }

        $recommendedLobbies = $recommendedQuery
            ->orderByDesc('is_pending_request')
            ->when(!empty($userInterestIds), fn ($q) => $q->orderByDesc('matching_score'))
            ->orderByDesc('created_at')
            ->take(12)
            ->get()
            ->map(function ($lobby) {
                $score = $lobby->matching_score ?? 0;
                $percentage = $score * 20;
                $lobby->match_percentage = min($percentage, 100);
                return $lobby;
            });

        // 3. Apply Global Search & Interest Filter
        if ($search) {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('description', 'LIKE', "%{$search}%")
                  ->orWhere('project_goal', 'LIKE', "%{$search}%");
            });
        }

        if ($interestId) {
            $baseQuery->whereHas('interests', function ($q) use ($interestId) {
                $q->where('interests.id', $interestId);
            });
        }

        // 4. Fetch Freshly Discovered Guilds
        $newestLobbies = (clone $baseQuery)
            ->latest()
            ->take(6)
            ->get();

        // 5. Fetch User's Active Approved Lobbies
        $joinedLobbies = Lobby::has('owner')
            ->whereHas('members', function ($q) use ($user) {
                $q->where('lobby_members.user_id', $user->id)
                  ->whereIn('lobby_members.status', ['accepted', 'approved']);
            })
            ->with([
                'owner',
                'interests',
                'members' => function ($query) {
                    $query->with('profile');
                }
            ])
            ->get();

        // 6. Fetch Incoming Pending Applications for Owned Lobbies
        $ownedLobbiesWithRequests = Lobby::has('owner')
            ->where('owner_id', $user->id)
            ->whereHas('members', function ($query) {
                $query->where('lobby_members.status', 'pending');
            })
            ->with([
                'interests',
                'members' => function ($query) {
                    $query->where('lobby_members.status', 'pending')
                          ->withPivot('id', 'status', 'created_at')
                          ->with('profile');
                }
            ])
            ->get();

        $allInterests = Interest::all();

        return view('dashboard', compact(
            'recommendedLobbies',
            'newestLobbies',
            'joinedLobbies',
            'ownedLobbyCount',
            'ownedLobbiesWithRequests',
            'allInterests'
        ));
    }
}