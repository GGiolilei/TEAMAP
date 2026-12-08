<?php

namespace App\Http\Controllers;

use App\Models\Lobby;
use App\Models\Channel;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChannelController extends Controller
{
    public function index(Lobby $lobby)
    {
        $userId = auth()->id();

        $isAuthorized = $lobby->owner_id === $userId || $lobby->members()
            ->where('users.id', $userId)
            ->whereIn('lobby_members.status', ['accepted', 'approved'])
            ->exists();

        if (!$isAuthorized) {
            return redirect()
                ->route('dashboard')
                ->with('warning', 'Access Denied: Only members approved by the lobby owner can access this chat.');
        }

        // Load relationships so they are available in your Blade layout
        $lobby->load(['channels.messages.user', 'members', 'owner']);

        return view('chat.index', compact('lobby'));
    }

    /**
     * Show the form for creating a new channel.
     */
    public function create(Lobby $lobby)
    {
        // Security Guard: Only the lobby organizer can build new channels
        if (auth()->id() !== $lobby->owner_id) {
            abort(403, 'Only the workspace organizer can create new channels.');
        }

        return view('channel.create', compact('lobby'));
    }

    /**
     * Store a newly created channel in storage.
     */
    public function store(Request $request, Lobby $lobby)
    {
        if (auth()->id() !== $lobby->owner_id) {
            abort(403, 'Unauthorized action.');
        }

        // 1. Clean the incoming name input FIRST to remove '#' and force slug format
        $rawName = $request->input('name');
        $cleanedName = Str::slug(str_replace('#', '', $rawName));

        // 2. Merge it back into the request payload so the validator checks the clean string
        $request->merge(['name' => $cleanedName]);

        // 3. Validate against duplicate channel names within the same lobby
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:50',
                'unique:channels,name,NULL,id,lobby_id,' . $lobby->id,
            ],
            'description' => 'nullable|string|max:150',
        ], [
            'name.unique' => 'A channel with this name already exists in this workspace.',
        ]);

        // 4. Persist and redirect directly into the newly created channel
        $channel = $lobby->channels()->create($validated);

        return redirect()
            ->route('chat.index', ['lobby' => $lobby->id, 'channel' => $channel->id])
            ->with('success', "Channel #{$cleanedName} was created successfully!");
    }
}