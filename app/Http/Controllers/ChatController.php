<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\Lobby;
use App\Models\Message;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    /**
     * Reusable gatekeeper check: returns true only for the lobby owner
     * or members explicitly accepted/approved by the owner.
     */
    private function authorizeLobbyAccess(Lobby $lobby): bool
    {
        $userId = auth()->id();

        if (!$userId) {
            return false;
        }

        if ($lobby->owner_id === $userId) {
            return true;
        }

        return $lobby->members()
            ->where('users.id', $userId)
            ->whereIn('lobby_members.status', ['accepted', 'approved'])
            ->exists();
    }

    /**
     * Display the main chat lobby interface.
     */
    public function index(Lobby $lobby)
    {
        if (!$this->authorizeLobbyAccess($lobby)) {
            return redirect()
                ->route('dashboard')
                ->with('warning', 'Access Denied: You must be an approved team member to access this chat workspace.');
        }

        // Load relationships for the Blade layout
        $lobby->load(['channels.messages.user', 'members', 'owner']);

        // Fetch lobbies the user owns or is an accepted member of
        $joinedLobbies = auth()->user()->lobbies;

        return view('chat.index', compact('lobby', 'joinedLobbies'));
    }

    /**
     * Show the conversation pane for an active workspace party.
     */
    public function show(Lobby $lobby)
    {
        if (!$this->authorizeLobbyAccess($lobby)) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'You must be an approved team member to open this communication feed.');
        }

        $messages = $lobby->messages()->with('user')->oldest()->take(100)->get();
        $joinedLobbies = auth()->user()->lobbies;

        return view('chat.index', compact('lobby', 'messages', 'joinedLobbies'));
    }

    /**
     * Store and push a newly transmitted message.
     */
    public function store(Request $request, Lobby $lobby)
    {
        if (!$this->authorizeLobbyAccess($lobby)) {
            abort(403, 'Unauthorized: Only members approved by the lobby owner can send messages.');
        }

        $validated = $request->validate([
            'content' => 'required|string|max:2000',
        ]);

        $message = $lobby->messages()->create([
            'user_id' => auth()->id(),
            'content' => $validated['content'],
        ]);

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'id'        => $message->id,
                'user_id'   => $message->user_id,
                'user_name' => $message->user->name ?? 'Anonymous',
                'content'   => $message->content,
                'time'      => $message->created_at->format('g:i A'),
            ]);
        }

        return redirect()->back();
    }

    /**
     * Stream new messages in real-time using Server-Sent Events (SSE).
     */
    public function stream(Request $request, $channelId)
    {
        // Resolve the lobby (handles both lobby_id directly or via Channel model)
        $lobby = Lobby::find($channelId) ?? Channel::find($channelId)?->lobby;

        if (!$lobby || !$this->authorizeLobbyAccess($lobby)) {
            abort(403, 'Unauthorized stream access.');
        }

        return response()->stream(function () use ($channelId, $request) {
            set_time_limit(0);

            $lastId = (int) $request->query('lastId', 0);
            $timeout = 30;
            $start = time();

            while ((time() - $start) < $timeout) {
                $newMessages = Message::where('lobby_id', $channelId)
                    ->where('id', '>', $lastId)
                    ->with('user')
                    ->oldest()
                    ->get();

                if ($newMessages->isNotEmpty()) {
                    foreach ($newMessages as $msg) {
                        echo "data: " . json_encode([
                            'id'        => $msg->id,
                            'user_id'   => $msg->user_id,
                            'user_name' => $msg->user->name ?? 'Anonymous',
                            'content'   => $msg->content,
                            'time'      => $msg->created_at->format('g:i A'),
                        ]) . "\n\n";

                        $lastId = $msg->id;
                    }

                    if (ob_get_level() > 0) {
                        ob_flush();
                    }
                    flush();
                }

                sleep(2);
            }
        }, 2000, [
            'Content-Type'      => 'text/event-stream',
            'Cache-Control'     => 'no-cache',
            'Connection'        => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}