<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\Lobby;
use App\Models\Channel;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});
Broadcast::channel('lobby.{lobbyId}', function ($user, $lobbyId) {
    $lobby = Lobby::find($lobbyId);

    return $lobby && $lobby->canAccessChat($user->id);
});
Broadcast::channel('chat.{channelId}', function ($user, $channelId) {
    $channel = Channel::with('lobby')->find($channelId);
    if (!$channel || !$channel->lobby) {
        return false;
    }

    $lobby = $channel->lobby;
    return $lobby->owner_id === $user->id || $lobby->members()
        ->where('users.id', $user->id)
        ->whereIn('lobby_members.status', ['accepted', 'approved'])
        ->exists();
});

Broadcast::channel('lobby.{lobbyId}', function ($user, $lobbyId) {
    $lobby = Lobby::find($lobbyId);
    if (!$lobby) {
        return false;
    }

    $allowed = $lobby->owner_id === $user->id || $lobby->members()
        ->where('users.id', $user->id)
        ->whereIn('lobby_members.status', ['accepted', 'approved'])
        ->exists();

    return $allowed ? ['id' => $user->id, 'name' => $user->name] : false;
});
Broadcast::channel('huddle.{channelId}', function ($user, $channelId) {
    $user->loadMissing('profile');

    return [
        'id'     => $user->id,
        'name'   => $user->name,
        'avatar' => $user->avatar_url,
    ];
});