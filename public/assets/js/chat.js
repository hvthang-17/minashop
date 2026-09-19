$(document).ready(function() {

    // Setup CSRF cho Ajax Laravel
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    // Toggle mở/đóng chat
    $("#chat-toggle").click(function() {
        $("#chat-box").toggleClass("hidden");
        if (!$("#chat-box").hasClass("hidden")) {
            loadMessages();
            $("#chat-widget").css('bottom', '20px');
        } else {
            $("#chat-widget").css('bottom', '140px');
        }
    });

    $("#chat-close").click(function() {
        $("#chat-box").addClass("hidden");
        $("#chat-widget").css('bottom', '140px');
    });

    // Gửi tin nhắn
    $("#send-btn").click(function() {
        let msg = $("#message-input").val().trim();
        if (!msg) return;

        $.post('/chat/send', { message: msg }, function(res) {
            if (res.user) appendOne(res.user);
            if (res.bot) appendOne(res.bot);
            $("#message-input").val('');
        }).fail(function() {
            appendOne({ sender: 'bot', message: 'Lỗi: Không gửi được tin nhắn.' });
        });
    });

    // Enter để gửi
    $("#message-input").keypress(function(e) {
        if (e.which === 13) {
            $("#send-btn").click();
            return false;
        }
    });

    // Load tin nhắn cũ
    function loadMessages() {
        $("#chat-messages").html('');
        $.get('/chat/messages', function(msgs) {
            if (!msgs || msgs.length === 0) {
                $("#chat-messages").append(`<div class="bot-msg">Xin chào! Tôi có thể giúp gì cho bạn?</div>`);
                return;
            }
            msgs.forEach(function(m) { appendOne(m); });
            $('#chat-messages').scrollTop($('#chat-messages')[0].scrollHeight);
        });
    }

    // Append tin nhắn vào khung chat
    function appendOne(m) {
        let cls = m.sender === 'user' ? 'user-msg' : 'bot-msg';
        $("#chat-messages").append(`<div class="${cls}">${escapeHtml(m.message)}</div>`);
        $('#chat-messages').scrollTop($('#chat-messages')[0].scrollHeight);
    }

    // Escape HTML để chống XSS
    function escapeHtml(text) {
        return $('<div/>').text(text).html();
    }

});

