<?php

namespace App\Services;

use App\Models\AiChatMessage;
use App\Models\AiChatSession;
use App\Models\AiUserMemory;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class AiChatHistoryService
{
    public function getOrCreateActiveSession(User $user, ?int $sessionId = null, string $channel = 'web'): AiChatSession
    {
        if ($sessionId) {
            $found = AiChatSession::where('user_id', $user->id)->find($sessionId);
            if ($found) {
                return $found;
            }
        }

        $latest = AiChatSession::where('user_id', $user->id)
            ->where('channel', $channel)
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->first();

        if ($latest) {
            return $latest;
        }

        return $this->createNewSession($user, $channel);
    }

    public function createNewSession(User $user, string $channel = 'web'): AiChatSession
    {
        return AiChatSession::create([
            'user_id'         => $user->id,
            'title'           => 'Percakapan Baru',
            'channel'         => $channel,
            'last_message_at' => now(),
        ]);
    }

    public function listSessions(User $user, int $limit = 25): Collection
    {
        return AiChatSession::where('user_id', $user->id)
            ->whereHas('messages')
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['id', 'title', 'channel', 'last_message_at', 'created_at']);
    }

    public function getSessionMessages(User $user, int $sessionId, int $limit = 50): Collection
    {
        return AiChatMessage::where('user_id', $user->id)
            ->where('session_id', $sessionId)
            ->orderBy('id')
            ->limit($limit)
            ->get(['id', 'role', 'content', 'intent', 'metadata', 'created_at']);
    }

    public function getHistoryForPrompt(AiChatSession $session, int $limit = 12): array
    {
        return AiChatMessage::where('session_id', $session->id)
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['role', 'content'])
            ->reverse()
            ->values()
            ->map(fn ($m) => ['role' => $m->role, 'content' => (string) $m->content])
            ->toArray();
    }

    public function appendMessage(
        AiChatSession $session,
        string $role,
        string $content,
        ?string $intent = null,
        ?array $metadata = null
    ): AiChatMessage {
        $msg = AiChatMessage::create([
            'session_id' => $session->id,
            'user_id'    => $session->user_id,
            'role'       => $role,
            'content'    => $content,
            'intent'     => $intent,
            'metadata'   => $metadata,
        ]);

        $updates = ['last_message_at' => now()];
        if ($role === 'user' && ($session->title === null || $session->title === '' || $session->title === 'Percakapan Baru')) {
            $cleanTitle = preg_replace('/\s+/', ' ', trim($content));
            $updates['title'] = Str::limit((string) $cleanTitle, 55, '...');
        }

        $session->update($updates);

        return $msg;
    }

    public function deleteSession(User $user, int $sessionId): bool
    {
        return AiChatSession::where('user_id', $user->id)
            ->where('id', $sessionId)
            ->delete() > 0;
    }

    public function listMemories(User $user, int $limit = 25): Collection
    {
        return AiUserMemory::where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['id', 'fact', 'created_at']);
    }

    public function addMemory(User $user, string $fact, ?int $sessionId = null): AiUserMemory
    {
        $clean = trim(preg_replace('/\s+/', ' ', $fact));
        $existing = AiUserMemory::where('user_id', $user->id)
            ->whereRaw('LOWER(fact) = ?', [mb_strtolower($clean, 'UTF-8')])
            ->first();

        if ($existing) {
            return $existing;
        }

        return AiUserMemory::create([
            'user_id'           => $user->id,
            'fact'              => Str::limit($clean, 500, ''),
            'source_session_id' => $sessionId,
        ]);
    }

    public function deleteMemory(User $user, int $memoryId): bool
    {
        return AiUserMemory::where('user_id', $user->id)
            ->where('id', $memoryId)
            ->delete() > 0;
    }
}
