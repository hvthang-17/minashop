<div id="chat-widget">
    <button type="button" id="chat-toggle" aria-label="Hỗ trợ trực tuyến" aria-expanded="false" aria-controls="chat-box">💬</button>

    <div id="chat-box" class="hidden">
        <div id="chat-header">
            <span>Hỗ trợ trực tuyến</span>
            <button id="chat-close" aria-label="Đóng hỗ trợ">&#9587;</button>
        </div>
        <div id="chat-messages" role="log" aria-live="polite">
        </div>
        <div id="chat-input">
            <input type="text" id="message-input" maxlength="2000" aria-label="Tin nhắn" placeholder="Nhập tin nhắn...">
            <button id="send-btn">Gửi</button>
        </div>
    </div>
</div>
