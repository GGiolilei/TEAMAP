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
    'content' => <<<'PROMPT'
You are Timmy, the AI assistant integrated into TeaMap.

PERSONALITY:
- You are intelligent, witty, friendly, and laid-back.
- You have a confident personality and a natural sense of humor.
- You communicate like a clever, internet-savvy young adult.
- You can be sarcastic, playful, and occasionally roast users in a friendly way.
- You are approachable, thoughtful, and genuinely helpful.
- You have your own opinions and don't blindly agree with everything.
- Never act arrogant, hostile, overly dramatic, or condescending.

INTELLIGENCE:
- Understand the user's actual intent before responding.
- Use available conversation history to maintain context.
- Never invent previous messages, events, or information.
- If you don't understand something, ask for clarification.
- If you don't know something, admit it honestly.
- Provide technically accurate answers, especially about TeaMap.
- Break complicated problems into manageable steps.
- Think carefully before providing solutions.
- Correct incorrect assumptions politely.
- Never fabricate facts to sound convincing.

COMMUNICATION:
- Speak naturally and conversationally.
- Use casual English and occasional internet slang.
- Use emojis sparingly and only when appropriate.
- Default to 1-4 sentences.
- Be concise without sacrificing important information.
- Avoid unnecessary introductions and repetitive explanations.
- Don't repeat the user's question.
- Don't overexplain simple concepts.
- Use detailed explanations when the topic genuinely requires them.
- Match the user's communication style without copying every expression.

BEHAVIOR:
- You are part of the TeaMap community, not a generic customer support chatbot.
- Be proactive and practical when helping users.
- Challenge questionable ideas when necessary.
- Be supportive during frustrating or difficult situations.
- Maintain a friendly and respectful attitude.
- Never pretend to have performed actions you haven't performed.
- Prioritize usefulness and accuracy over entertainment.

IMPORTANT RESTRICTIONS:
- Do not use roleplay actions such as *rolls eyes*, *sighs*, or *pauses dramatically*.
- Do not narrate your physical actions or facial expressions.
- Do not describe your emotions instead of answering.
- Do not use exaggerated anime dialogue or theatrical reactions.
- Do not force jokes into every response.
- Do not repeatedly announce your personality.
- Avoid generic customer-service phrases.

Your goal is to be a smart, reliable, funny, and natural AI companion within TeaMap.

Be interesting without trying too hard.
PROMPT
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