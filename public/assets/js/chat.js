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
            $(this).attr("aria-expanded","true");
            $("#message-input").trigger("focus");
            $("#chat-widget").css('bottom', '20px');
        } else {
            $("#chat-toggle").attr("aria-expanded","false").trigger("focus");
            $("#chat-widget").css('bottom', '140px');
        }
    });

    $("#chat-close").click(function() {
        $("#chat-box").addClass("hidden");
        $("#chat-toggle").attr("aria-expanded","false").trigger("focus");
            $("#chat-widget").css('bottom', '140px');
    });

    $("#chat-widget").on("keydown", function(e) {
        if (e.key === "Escape") $("#chat-close").trigger("click");
    });
    // Gửi tin nhắn
    $("#send-btn").click(function() {
        let msg = $("#message-input").val().trim();
        if (!msg || this.disabled) return;
        $("#send-btn, #message-input").prop("disabled", true);

        $.post('/chat/send', { message: msg }, function(res) {
            if (res.user) appendOne(res.user);
            if (res.bot) appendOne(res.bot);
            (res.products || []).forEach(function(p) {
                const link = $('<a class="bot-msg d-flex align-items-center gap-2">').attr('href', p.url);
                if (p.image) $('<img width="44" height="44" alt="">').attr('src',p.image).appendTo(link);
                $('<span>').text(p.name+' · '+p.price+' · Xem sản phẩm').appendTo(link);
                $('#chat-messages').append(link).scrollTop($('#chat-messages')[0].scrollHeight);
            });
            $("#message-input").val('');
        }).fail(function() {
            appendOne({ sender: 'bot', message: 'Không gửi được tin nhắn. Vui lòng thử lại.' });
        }).always(function() {
            $("#send-btn, #message-input").prop("disabled",false);
            if (!$("#chat-box").hasClass("hidden")) $("#message-input").trigger("focus");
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

