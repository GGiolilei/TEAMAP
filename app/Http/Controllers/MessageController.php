<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MessageController extends Controller
{
    public function store(Request $request, Channel $channel)
    {
        $lobby = $channel->lobby;
        $userId = auth()->id();

        // 1. GATEKEEPER CHECK: Only lobby owner or accepted/approved members can post
        $canAccess = $lobby && (
            $lobby->owner_id === $userId ||
            $lobby->members()
                ->where('users.id', $userId)
                ->whereIn('lobby_members.status', ['accepted', 'approved'])
                ->exists()
        );

        abort_unless($canAccess, 403, 'Only members approved by the lobby owner can send messages in this channel.');

        $validated = $request->validate([
            'content' => 'required|string|max:2000',
        ]);

        // 2. Save user's message
        $message = $channel->messages()->create([
            'content' => $validated['content'],
            'user_id' => $userId,
        ]);

        // 3. Handle @timmy AI assistant trigger
        $aiUserId = 2;

        if (str_contains(strtolower($validated['content']), '@timmy')) {
            $cleanPrompt = trim(
                str_ireplace('@timmy', '', $validated['content'])
            );

            if ($cleanPrompt !== '') {
                try {
                    $ollamaUrl = rtrim(env('OLLAMA_BASE_URL', 'http://127.0.0.1:11434'), '/');
                    $ollamaModel = env('OLLAMA_MODEL', 'llama3');

                    $response = Http::timeout(120)
                        ->post("{$ollamaUrl}/api/chat", [
                            'model' => $ollamaModel,
                            'messages' => [
                                [
                                    'role' => 'system',
                                    'content' => 'You are Timmy, the fun AI homie inside TeaMap. Be witty, playful, casual, and helpful. Use natural internet slang and occasional emojis. Make clever jokes, lighthearted roasts, and funny observations when appropriate. Match the user\'s energy. Be supportive when needed and serious when the situation calls for it. Keep replies SHORT (1-4 sentences), natural, and straight to the point. Never sound like a corporate chatbot. Don\'t force jokes or overexplain. You\'re part of the squad, not customer support. 🤙',
                                ],
                                [
                                    'role' => 'user',
                                    'content' => $cleanPrompt,
                                ],
                            ],
                            'stream' => false,
                        ]);

                    if ($response->successful()) {
                        $responseData = $response->json();
                        $aiReplyText = $responseData['message']['content']
                            ?? $responseData['response']
                            ?? 'No response generated.';

                        $channel->messages()->create([
                            'content' => $aiReplyText,
                            'user_id' => $aiUserId,
                        ]);
                    } else {
                        Log::warning('Ollama API returned non-200 status', [
                            'status' => $response->status(),
                            'body' => $response->body(),
                        ]);
                    }
                } catch (\Throwable $e) {
                    Log::error('Timmy AI request failed', [
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        // 4. Return JSON for AJAX fetch() calls, or redirect for standard form submits
        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => [
                    'id' => $message->id,
                    'content' => $message->content,
                    'user_id' => $message->user_id,
                    'time' => $message->created_at->format('g:i A'),
                ],
            ]);
        }

        return redirect()->route('chat.index', [
            'lobby' => $channel->lobby_id,
            'channel' => $channel->id,
        ]);
    }
}