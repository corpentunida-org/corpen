<?php

namespace App\Http\Controllers\Interacciones;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Interacciones\IntConversation;
use App\Models\Interacciones\IntConversationParticipant;
use App\Models\Interacciones\IntMessage;
use App\Models\Interacciones\IntRole;
use App\Models\Interacciones\IntWorkspace;
use Illuminate\Support\Facades\Auth;

class IntConversationController extends Controller
{
    private const DIRECT_MESSAGES_WORKSPACE_ID = 4;

    /**
     * Crear una sala contextual vinculada a un modelo (Seguimiento, Interacción, etc.)
     */
    public function storeContextual(Request $request)
    {
        $validated = $request->validate([
            'workspace_id' => 'required|exists:int_workspaces,id',
            'name' => 'required|string|max:255',
            'visibility' => 'required|in:internal,external',
            'chatable_type' => 'nullable|string',
            'chatable_id' => 'nullable|integer',
            'user_ids' => 'nullable|array',
            'user_ids.*' => 'exists:users,id',
            'role_id' => 'required_with:user_ids|exists:int_roles,id'
        ]);

        $currentUserId = $request->user()->getKey();

        $conversation = DB::transaction(function () use ($validated, $currentUserId) {

            $type = (!empty($validated['chatable_type']) && !empty($validated['chatable_id']))
                    ? 'contextual'
                    : 'general';

            $chat = IntConversation::create([
                'workspace_id' => $validated['workspace_id'],
                'type' => $type,
                'visibility' => $validated['visibility'],
                'name' => $validated['name'],
                'chatable_type' => $validated['chatable_type'] ?? null,
                'chatable_id' => $validated['chatable_id'] ?? null,
            ]);

            $adminRole = IntRole::where('slug', 'admin')->first();

            if ($adminRole) {
                IntConversationParticipant::create([
                    'conversation_id' => $chat->id,
                    'user_id' => Auth::id(),
                    'role_id' => $adminRole->id,
                    'joined_at' => now(),
                ]);
            }

            if (!empty($validated['user_ids']) && !empty($validated['role_id'])) {
                foreach ($validated['user_ids'] as $invitadoId) {
                    IntConversationParticipant::create([
                        'conversation_id' => $chat->id,
                        'user_id' => $invitadoId,
                        'role_id' => $validated['role_id'],
                        'joined_at' => now(),
                    ]);
                }
            }

            return $chat;
        });

        return redirect()->route('interactions.chat.index', [
            'workspace_id' => $validated['workspace_id'],
            'chat_id' => $conversation->id
        ])->with('success', 'Sala creada exitosamente.');
    }

    /**
     * Lista para el panel de mensajes (components/messenger-sidebar), que la pide al abrirse.
     */
    public function usuariosDisponibles()
    {
        return response()->json(
            \App\Models\User::where('id', '!=', Auth::id())->orderBy('name', 'asc')->get(['id', 'name'])
        );
    }

    /**
     * Caso de Uso: Iniciar o recuperar un chat privado entre dos personas (Messenger Style)
     */
    public function iniciarChatPrivado(Request $request)
    {
        $validated = $request->validate([
            'target_user_id' => 'required|exists:users,id'
        ]);

        $miId = (int) $request->user()->getKey();
        $suId = (int) $validated['target_user_id'];

        if ($miId === $suId) {
            return back()->with('error', 'No puedes iniciar un chat privado contigo mismo.');
        }

        $conversacion = DB::transaction(function () use ($miId, $suId) {
            IntWorkspace::whereKey(self::DIRECT_MESSAGES_WORKSPACE_ID)
                ->lockForUpdate()
                ->firstOrFail();

            $conversaciones = IntConversation::query()
                ->where('type', 'private')
                ->whereHas('participants', fn ($query) => $query->where('user_id', $miId))
                ->whereHas('participants', fn ($query) => $query->where('user_id', $suId))
                ->whereDoesntHave('participants', fn ($query) => $query->whereNotIn('user_id', [$miId, $suId]))
                ->with('participants')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $chat = $conversaciones->first();

            if ($chat) {
                $chat->workspace_id = self::DIRECT_MESSAGES_WORKSPACE_ID;
                $chat->save();

                $participanteIds = [];
                foreach ($chat->participants as $participante) {
                    $userId = (int) $participante->user_id;
                    if (in_array($userId, $participanteIds, true)) {
                        $participante->delete();
                        continue;
                    }
                    $participanteIds[] = $userId;
                }

                foreach ($conversaciones->skip(1) as $duplicada) {
                    IntMessage::where('conversation_id', $duplicada->id)
                        ->update(['conversation_id' => $chat->id]);

                    foreach ($duplicada->participants as $participante) {
                        $userId = (int) $participante->user_id;
                        if (!in_array($userId, $participanteIds, true)) {
                            IntConversationParticipant::create([
                                'conversation_id' => $chat->id,
                                'user_id' => $userId,
                                'role_id' => $participante->role_id,
                                'joined_at' => $participante->joined_at,
                            ]);
                            $participanteIds[] = $userId;
                        }
                    }

                    $duplicada->delete();
                }

                return $chat;
            }

            $adminRole = IntRole::where('slug', 'admin')->firstOrFail();
            $chat = IntConversation::create([
                'workspace_id' => self::DIRECT_MESSAGES_WORKSPACE_ID,
                'type' => 'private',
                'visibility' => 'internal',
                'name' => null, // El nombre se maneja dinámicamente en la vista
            ]);

            IntConversationParticipant::create([
                'conversation_id' => $chat->id,
                'user_id' => $miId,
                'role_id' => $adminRole->id,
                'joined_at' => now(),
            ]);

            IntConversationParticipant::create([
                'conversation_id' => $chat->id,
                'user_id' => $suId,
                'role_id' => $adminRole->id,
                'joined_at' => now(),
            ]);

            return $chat;
        });

        return redirect()->route('interactions.chat.index', [
            'workspace_id' => $conversacion->workspace_id,
            'chat_id' => $conversacion->id
        ])->with('success', 'Conversación privada iniciada.');
    }

    /**
     * Agregar nuevos participantes a una sala existente
     */
    public function addParticipants(Request $request)
    {
        $validated = $request->validate([
            'conversation_id' => 'required|exists:int_conversations,id',
            'user_ids' => 'required|array',
            'user_ids.*' => 'exists:users,id',
            'role_id' => 'required|exists:int_roles,id'
        ]);

        $conversation = IntConversation::findOrFail($validated['conversation_id']);
        if ($conversation->type === 'private') {
            return back()->with('error', 'No se pueden agregar participantes a un mensaje directo.');
        }

        $agregados = 0;

        foreach ($validated['user_ids'] as $userId) {
            $yaEsParticipante = IntConversationParticipant::where('conversation_id', $validated['conversation_id'])
                                    ->where('user_id', $userId)
                                    ->exists();

            if (!$yaEsParticipante) {
                IntConversationParticipant::create([
                    'conversation_id' => $validated['conversation_id'],
                    'user_id' => $userId,
                    'role_id' => $validated['role_id'],
                    'joined_at' => now(),
                ]);
                $agregados++;
            }
        }

        return $agregados > 0
            ? back()->with('success', $agregados . ' participante(s) agregado(s).')
            : back()->with('info', 'Los usuarios ya pertenecen a la sala.');
    }

    /**
     * Eliminar participante de una sala
     */
    public function removeParticipant(IntConversationParticipant $participant)
    {
        $currentUserRole = IntConversationParticipant::where('conversation_id', $participant->conversation_id)
            ->where('user_id', Auth::id())
            ->first();

        if (!$currentUserRole || $currentUserRole->role->slug !== 'admin') {
            return back()->with('error', 'No tienes permisos de Administrador.');
        }

        if ($participant->conversation->type === 'private') {
            return back()->with('error', 'No se pueden quitar participantes de un mensaje directo.');
        }

        if ($participant->user_id === Auth::id()) {
            return back()->with('error', 'No puedes eliminarte a ti mismo.');
        }

        $participant->delete();

        return back()->with('success', 'Participante removido.');
    }
}
