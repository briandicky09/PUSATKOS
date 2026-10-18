<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Kos;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ChatController extends Controller
{
    /**
     * Tampilkan daftar percakapan pengguna.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = Conversation::with(['kos', 'customer', 'owner', 'latestMessage']);

        if ($user->isOwner()) {
            $query->where('owner_id', $user->id);
        } else {
            $query->where('customer_id', $user->id);
        }

        $conversations = $query->orderByDesc('last_message_at')->get();
        $activeConversation = $conversations->first();

        return view('chat.index', compact('conversations', 'activeConversation'));
    }

    /**
     * Tampilkan percakapan tertentu.
     */
    public function show(Request $request, Conversation $conversation): View
    {
        $user = $request->user();

        if ($conversation->customer_id !== $user->id && $conversation->owner_id !== $user->id) {
            abort(403, 'Akses ditolak.');
        }

        // Tandai pesan sebagai dibaca
        $conversation->messages()
            ->where('sender_id', '!=', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $query = Conversation::with(['kos', 'customer', 'owner', 'latestMessage']);
        if ($user->isOwner()) {
            $query->where('owner_id', $user->id);
        } else {
            $query->where('customer_id', $user->id);
        }
        $conversations = $query->orderByDesc('last_message_at')->get();

        $conversation->load(['messages.sender', 'kos', 'customer', 'owner']);
        $activeConversation = $conversation;

        return view('chat.index', compact('conversations', 'activeConversation'));
    }

    /**
     * Memulai percakapan baru terkait kos.
     */
    public function start(Request $request, Kos $kos): RedirectResponse
    {
        $user = $request->user();

        if ($user->id === $kos->owner_id) {
            return redirect()->back()->with('error', 'Anda adalah pemilik kos ini.');
        }

        $conversation = Conversation::firstOrCreate(
            [
                'kos_id' => $kos->id,
                'customer_id' => $user->id,
                'owner_id' => $kos->owner_id,
            ],
            [
                'last_message_at' => now(),
            ]
        );

        $route = $user->isOwner() ? 'owner.chat.show' : 'member.chat.show';

        return redirect()->route($route, $conversation->id);
    }

    /**
     * Kirim pesan dalam percakapan.
     */
    public function send(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = $request->user();

        if ($conversation->customer_id !== $user->id && $conversation->owner_id !== $user->id) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $conversation->messages()->create([
            'sender_id' => $user->id,
            'message' => $validated['message'],
            'is_read' => false,
        ]);

        $conversation->update(['last_message_at' => now()]);

        $route = $user->isOwner() ? 'owner.chat.show' : 'member.chat.show';

        return redirect()->route($route, $conversation->id);
    }

    /**
     * Endpoint polling AJAX untuk pesan terbaru (JSON).
     */
    public function poll(Request $request, Conversation $conversation): JsonResponse
    {
        $user = $request->user();

        if ($conversation->customer_id !== $user->id && $conversation->owner_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $afterId = $request->query('after_id', 0);
        $messages = $conversation->messages()
            ->with('sender')
            ->where('id', '>', (int) $afterId)
            ->orderBy('id', 'asc')
            ->get();

        return response()->json([
            'messages' => $messages,
        ]);
    }
}
