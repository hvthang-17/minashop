<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatMessageRequest;
use App\Models\ChatMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    public function fetchMessages(Request $request)
    {
        if (Auth::check()) {
            $msgs = ChatMessage::where('user_id', Auth::id())
                ->orderBy('created_at', 'asc')
                ->get();
        } else {
            $token = $request->cookie('chat_token');
            $msgs = $token
                ? ChatMessage::where('guest_token', $token)
                    ->orderBy('created_at', 'asc')
                    ->get()
                : collect();
        }

        return response()->json($msgs);
    }

    public function sendMessage(ChatMessageRequest $request, \App\Services\GeminiService $gemini)
    {

        $userId = Auth::id();

        // Xác định guest token
        $guestToken = null;
        if (! $userId) {
            $guestToken = $request->cookie('chat_token');
            if (! $guestToken) {
                $guestToken = 'guest_'.Str::random(32);
                cookie()->queue(cookie('chat_token', $guestToken, 60 * 24 * 180)); // 180 ngày
            }
        }

        // Lưu tin nhắn user
        $userMsg = ChatMessage::create([
            'user_id' => $userId,
            'guest_token' => $userId ? null : $guestToken,
            'sender' => 'user',
            'message' => $request->message,
        ]);

        $medical = preg_match('/chẩn đoán|kê đơn|chữa bệnh|điều trị|viêm da|dị ứng|bỏng da/iu', $request->message);
        $ids = $medical ? [] : $gemini->suggestions($request->message);
        $aiReply = $medical ? 'Mình không thể chẩn đoán hoặc kê đơn. Bạn nên trao đổi với bác sĩ da liễu.' : $gemini->reply($userId, $guestToken, $ids);
        $cards = $gemini->cards($ids);
        if ($ids && ! $cards) {
            $aiReply = 'Sản phẩm vừa hết hàng. Bạn muốn tìm loại khác không?';
        }
        // Lưu phản hồi bot
        $botMsg = ChatMessage::create([
            'user_id' => $userId,
            'guest_token' => $userId ? null : $guestToken,
            'sender' => 'bot',
            'message' => $aiReply,
        ]);

        return response()->json([
            'user' => $userMsg,
            'bot' => $botMsg,
            'products' => $cards,
        ]);
    }
}
