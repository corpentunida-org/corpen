<?php

namespace App\Http\Controllers\Interacciones;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Interacciones\IntConversation;
use App\Models\Interacciones\IntWorkspace;

class IntChatController extends Controller
{
    /**
     * Carga la vista principal del Centro de Chat con soporte para 
     * Workspaces, Conversaciones, Mensajes y Participantes con Roles.
     */
    public function index(Request $request)
    {
        $userId = (int) $request->user()->id;
        $loadUserConversations = static fn ($query) => $query
            ->forParticipant($userId)
            ->withCount('messages')
            ->with(['latestMessage', 'participants.user']);

        // Cargar solo las conversaciones donde el usuario participa.
        $workspaces = IntWorkspace::where('status', 'active')
            ->with(['area', 'conversations' => $loadUserConversations])
            ->get();

        $activeWorkspace = null;
        $activeConversation = null;
        $messages = collect();
        $participants = collect();
        $workspaceId = $request->input('workspace_id');

        if ($request->filled('chat_id')) {
            $activeConversation = IntConversation::forParticipant($userId)
                ->with([
                    'messages' => fn ($query) => $query
                        ->with('user')
                        ->orderBy('created_at')
                        ->orderBy('id'),
                    'participants.user',
                    'participants.role',
                ])
                ->findOrFail($request->input('chat_id'));

            $workspaceId = $activeConversation->workspace_id;
            $messages = $activeConversation->messages;
            $participants = $activeConversation->participants;
        }

        if ($workspaceId !== null && $workspaceId !== '') {
            $activeWorkspace = IntWorkspace::with([
                'conversations' => $loadUserConversations,
            ])->find($workspaceId);
        }

        // 4. Enviar todas las variables necesarias a la vista
        return view('interactions.chat.index', compact(
            'workspaces', 
            'activeWorkspace', 
            'activeConversation', 
            'messages',
            'participants' // Lista de invitados con sus roles
        ));
    }
}