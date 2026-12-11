<?php

namespace App\Http\Controllers;

use App\Models\Lobby;
use App\Models\Interest;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Number of nearest lobby candidates to recommend.
     */
    private const RECOMMENDATION_K = 3;

    /**
     * Display the unified dashboard workflow space.
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        /*
        |--------------------------------------------------------------------------
        | 1. User Initialization
        |--------------------------------------------------------------------------
        */

        $ownedLobbyCount = $user->ownedLobbies()->count();

        // Ensure the user's profile exists.
        if (!$user->profile) {
            $user->profile()->create();
        }

        // Retrieve the current user's unique interest IDs.
        $userInterestIds = $user->interests()
            ->pluck('interests.id')
            ->unique()
            ->values()
            ->toArray();

        $userInterestCount = count($userInterestIds);

        // Dashboard filters.
        $search = trim((string) $request->input('search', ''));
        $interestId = $request->input('interest');

        /*
        |--------------------------------------------------------------------------
        | 2. Recommendation Engine
        |--------------------------------------------------------------------------
        |
        | Jaccard Similarity:
        | J(A,B) = |A ∩ B| / |A ∪ B|
        |
        | Jaccard Distance:
        | D(A,B) = 1 - J(A,B)
        |
        | The system selects the K nearest lobby candidates
        | based on their Jaccard distances.
        |
        */

        $recommendedLobbies = collect();

        // Only generate recommendations if the user has selected interests.
        if ($userInterestCount > 0) {

            $recommendedLobbies = Lobby::has('owner')

                // Exclude the current user's own lobbies.
                ->where('owner_id', '!=', $user->id)

                // Load lobby relationships.
                ->with([
                    'owner',
                    'interests'
                ])

                // Calculate intersection and lobby interest count.
                ->withCount([

                    // Number of shared interests.
                    'interests as matching_interest_count' => function ($query) use ($userInterestIds) {

                        $query->whereIn('interests.id', $userInterestIds);

                    },

                    // Total interests belonging to the lobby.
                    'interests as total_interest_count'

                ])

                // Keep newest lobbies first when scores are equal.
                ->orderByDesc('created_at')

                ->get()

                // Calculate Jaccard Similarity and Distance.
                ->map(function ($lobby) use ($userInterestCount) {

                    // Intersection: shared interests.
                    $intersection = (int) $lobby->matching_interest_count;

                    // Number of interests belonging to this lobby.
                    $lobbyInterestCount = (int) $lobby->total_interest_count;

                    // Union = A + B - Intersection.
                    $union = $userInterestCount
                           + $lobbyInterestCount
                           - $intersection;

                    // Calculate Jaccard Similarity.
                    $jaccardScore = $union > 0
                        ? $intersection / $union
                        : 0;

                    // Calculate Jaccard Distance.
                    $jaccardDistance = 1 - $jaccardScore;

                    // Store recommendation metrics.
                    $lobby->jaccard_score = round($jaccardScore, 4);

                    $lobby->jaccard_distance = round($jaccardDistance, 4);

                    // Convert similarity into percentage.
                    $lobby->match_percentage = round(
                        $jaccardScore * 100,
                        1
                    );

                    return $lobby;
                })

                // Exclude lobbies without shared interests.
                ->filter(function ($lobby) {

                    return $lobby->jaccard_score > 0;

                })

                // Sort by smallest distance.
                // Smaller distance means greater similarity.
                ->sortBy('jaccard_distance')

                // Select the three nearest candidates.
                ->take(self::RECOMMENDATION_K)

                ->values();
        }

        /*
        |--------------------------------------------------------------------------
        | 3. Global Dashboard Search and Interest Filters
        |--------------------------------------------------------------------------
        |
        | These filters affect the regular discovery feed.
        | Recommendations remain independent of search filters.
        |
        */

        $baseQuery = Lobby::has('owner')
            ->with([
                'owner',
                'interests',
                'members' => function ($query) {

                    $query->with('profile');

                }
            ]);

        // Search by lobby name, description, or project goal.
        if ($search !== '') {

            $baseQuery->where(function ($query) use ($search) {

                $query->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('description', 'LIKE', "%{$search}%")
                    ->orWhere('project_goal', 'LIKE', "%{$search}%");

            });
        }

        // Filter by selected interest.
        if ($interestId) {

            $baseQuery->whereHas('interests', function ($query) use ($interestId) {

                $query->where('interests.id', $interestId);

            });
        }

        /*
        |--------------------------------------------------------------------------
        | 4. Newest Lobbies
        |--------------------------------------------------------------------------
        |
        | Fetch the latest six lobbies using dashboard filters.
        |
        */

        $newestLobbies = (clone $baseQuery)
            ->latest()
            ->take(6)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | 5. User's Joined Lobbies
        |--------------------------------------------------------------------------
        |
        | Retrieve lobbies where the current user has an accepted
        | or approved membership.
        |
        */

        $joinedLobbies = Lobby::has('owner')

            ->whereHas('members', function ($query) use ($user) {

                $query->where('lobby_members.user_id', $user->id)
                    ->whereIn('lobby_members.status', [
                        'accepted',
                        'approved'
                    ]);

            })

            ->with([
                'owner',
                'interests',

                'members' => function ($query) {

                    $query->with('profile');

                }
            ])

            ->get();

        /*
        |--------------------------------------------------------------------------
        | 6. Incoming Join Requests
        |--------------------------------------------------------------------------
        |
        | Retrieve pending applications for lobbies owned by the user.
        |
        */

        $ownedLobbiesWithRequests = Lobby::has('owner')

            ->where('owner_id', $user->id)

            ->whereHas('members', function ($query) {

                $query->where('lobby_members.status', 'pending');

            })

            ->with([
                'interests',

                'members' => function ($query) {

                    $query->where('lobby_members.status', 'pending')
                        ->withPivot(
                            'id',
                            'status',
                            'created_at'
                        )
                        ->with('profile');

                }
            ])

            ->get();

        /*
        |--------------------------------------------------------------------------
        | 7. Interest Categories
        |--------------------------------------------------------------------------
        |
        | Retrieve all available interest categories for dashboard filters.
        |
        */

        $allInterests = Interest::all();

        /*
        |--------------------------------------------------------------------------
        | 8. Return Dashboard View
        |--------------------------------------------------------------------------
        */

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
