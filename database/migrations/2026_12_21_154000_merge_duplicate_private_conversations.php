<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const DIRECT_MESSAGES_WORKSPACE_ID = 4;

    public function up(): void
    {
        $privateConversations = DB::table('int_conversations')
            ->where('type', 'private')
            ->orderBy('id')
            ->get(['id', 'workspace_id']);
        $directWorkspaceExists = DB::table('int_workspaces')
            ->where('id', self::DIRECT_MESSAGES_WORKSPACE_ID)
            ->exists();

        $conversationsByPair = [];

        foreach ($privateConversations as $conversation) {
            $participantIds = DB::table('int_conversation_participants')
                ->where('conversation_id', $conversation->id)
                ->distinct()
                ->orderBy('user_id')
                ->pluck('user_id')
                ->map(static fn ($id) => (int) $id)
                ->all();

            if (count($participantIds) !== 2) {
                continue;
            }

            if ($directWorkspaceExists && (int) $conversation->workspace_id !== self::DIRECT_MESSAGES_WORKSPACE_ID) {
                DB::table('int_conversations')
                    ->where('id', $conversation->id)
                    ->update(['workspace_id' => self::DIRECT_MESSAGES_WORKSPACE_ID]);
            }

            $pairKey = implode(':', $participantIds);
            $conversationsByPair[$pairKey][] = (int) $conversation->id;
        }

        foreach ($conversationsByPair as $conversationIds) {
            if (count($conversationIds) < 2) {
                continue;
            }

            DB::transaction(function () use ($conversationIds): void {
                sort($conversationIds);
                $canonicalId = array_shift($conversationIds);
                $participantIds = DB::table('int_conversation_participants')
                    ->where('conversation_id', $canonicalId)
                    ->distinct()
                    ->pluck('user_id')
                    ->map(static fn ($id) => (int) $id)
                    ->all();

                foreach ($conversationIds as $duplicateId) {
                    $duplicateParticipants = DB::table('int_conversation_participants')
                        ->where('conversation_id', $duplicateId)
                        ->get(['user_id', 'role_id', 'joined_at']);

                    foreach ($duplicateParticipants as $participant) {
                        $userId = (int) $participant->user_id;
                        if (!in_array($userId, $participantIds, true)) {
                            DB::table('int_conversation_participants')->insert([
                                'conversation_id' => $canonicalId,
                                'user_id' => $userId,
                                'role_id' => $participant->role_id,
                                'joined_at' => $participant->joined_at,
                            ]);
                            $participantIds[] = $userId;
                        }
                    }

                    DB::table('int_messages')
                        ->where('conversation_id', $duplicateId)
                        ->update(['conversation_id' => $canonicalId]);

                    DB::table('int_conversation_participants')
                        ->where('conversation_id', $duplicateId)
                        ->delete();

                    DB::table('int_conversations')
                        ->where('id', $duplicateId)
                        ->delete();
                }

                $seenParticipants = [];
                $canonicalParticipants = DB::table('int_conversation_participants')
                    ->where('conversation_id', $canonicalId)
                    ->orderBy('id')
                    ->get(['id', 'user_id']);

                foreach ($canonicalParticipants as $participant) {
                    $userId = (int) $participant->user_id;
                    if (in_array($userId, $seenParticipants, true)) {
                        DB::table('int_conversation_participants')
                            ->where('id', $participant->id)
                            ->delete();
                        continue;
                    }
                    $seenParticipants[] = $userId;
                }
            });
        }
    }

    public function down(): void
    {
        // Merged histories cannot be split back into their original conversations.
    }
};
