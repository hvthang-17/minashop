<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Str;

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

public function sendMessage(Request $request)
{
    $request->validate([
        'message' => 'required|string|max:2000',
    ]);

    $userId = Auth::id();

    // Xác định guest token
    $guestToken = null;
    if (!$userId) {
        $guestToken = $request->cookie('chat_token');
        if (!$guestToken) {
            $guestToken = 'guest_' . Str::random(32);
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

    // --- Chuẩn bị dữ liệu cho AI ---
    $products = Product::where('quantity', '>', 0)
        ->get(['name', 'sale_price', 'description'])
        ->map(function ($p) {
            return "{$p->name} - {$p->sale_price} VNĐ - {$p->description}";
        })
        ->toArray();

    $productList = implode("\n", $products);


    $prompt = "Bạn là trợ lý bán hàng cho website mỹ phẩm.
                Dưới đây là danh sách một số sản phẩm hiện có:\n$productList\n
                Hãy trả lời ngắn gọn, trung thực, chỉ dùng thông tin trong danh sách sản phẩm nếu cần.";

    // Lấy 6 tin nhắn gần nhất để làm context
    $history = ChatMessage::query()
        ->where(function ( $q) use ($userId, $guestToken) {
            if ($userId) {
                $q->where('user_id', $userId);
            } else {
                $q->where('guest_token', $guestToken);
            }
        })
        ->latest()
        ->limit(6)
        ->orderBy('created_at', 'asc')
        ->get();

    $contents = [];
    foreach ($history as $msg) {
        $contents[] = [
            "role" => $msg->sender === "user" ? "user" : "model",
            "parts" => [["text" => $msg->message]],
        ];
    }

    // Thêm câu hỏi hiện tại
    $contents[] = [
        "role" => "user",
        "parts" => [["text" => $request->message]],
    ];

    // --- Gọi Gemini API ---
    $aiReply = "Xin lỗi, hiện tại AI chưa được cấu hình.";

    try {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent';
        $payload = [
            "systemInstruction" => [
                "parts" => [["text" => $prompt]]
            ],
            "contents" => $contents,
        ];

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'X-Goog-Api-Key' => env('GOOGLE_GEMINI_API_KEY'),
        ])->post($url, $payload);

        if ($response->successful()) {
            $data = $response->json();
            $aiReply = $data['candidates'][0]['content']['parts'][0]['text']
                ?? "Xin lỗi, tôi chưa hiểu câu hỏi.";
        } else {
            $aiReply = "Xin lỗi, AI không thể xử lý lúc này.";
        }
    } catch (\Throwable $e) {
        $aiReply = "Xin lỗi, hiện tại không thể kết nối AI.";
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
        'bot'  => $botMsg,
    ]);
}

}
