'use strict';
(()=>{
    const { api, base, escape: e, notify } = window.CRM || {};
    const launcher = document.getElementById('chatbotLauncher');
    const widget = document.getElementById('chatbotWidget');
    if (!launcher || !widget) return;

    const toggleBtn = document.getElementById('chatbotToggleBtn');
    const closeBtn = document.getElementById('chatbotCloseBtn');
    const clearBtn = document.getElementById('chatbotClearBtn');
    const closeTipBtn = document.getElementById('closeChatbotTip');
    const greetingTip = document.getElementById('chatbotGreetingBubble');
    const messagesBox = document.getElementById('chatbotMessages');
    const suggestionsBox = document.getElementById('chatbotSuggestions');
    const form = document.getElementById('chatbotForm');
    const input = document.getElementById('chatbotInput');
    const iconOpen = toggleBtn.querySelector('.chatbot-icon-open');
    const iconClose = toggleBtn.querySelector('.chatbot-icon-close');
    const badgeUnread = toggleBtn.querySelector('.chatbot-badge');

    let history = [];
    const storageKey = 'kh360-chatbot-v1';

    function loadHistory() {
        try {
            const saved = JSON.parse(localStorage.getItem(storageKey) || '[]');
            if (Array.isArray(saved) && saved.length > 0) {
                history = saved.slice(-20);
                renderAllMessages();
                return;
            }
        } catch {}
        sendWelcome();
    }

    function saveHistory() {
        try {
            localStorage.setItem(storageKey, JSON.stringify(history.slice(-20)));
        } catch {}
    }

    function sendWelcome() {
        history = [{
            sender: 'bot',
            text: 'Chào bạn! Em là **Trợ lý ảo Khách Hàng 360** 🤖.\nEm có thể giúp bạn tìm kiếm sản phẩm, tra cứu đơn hàng, hướng dẫn đặt hàng không cần tài khoản, hoặc chỉ đường Google Maps & Fanpage Facebook!',
            suggestions: [
                '🔍 Tìm sản phẩm giá tốt',
                '📦 Cách tra cứu đơn hàng?',
                '🛒 Đặt hàng có cần nick không?',
                '📍 Địa chỉ Showroom & Bản đồ',
                '👤 Fanpage Facebook & Hotline'
            ],
            products: [],
            links: []
        }];
        renderAllMessages();
        saveHistory();
    }

    function formatText(text) {
        let safe = e(text);
        safe = safe.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
        safe = safe.replace(/\n/g, '<br>');
        return safe;
    }

    function renderMessage(msg) {
        const wrap = document.createElement('div');
        wrap.className = 'chatbot-msg ' + msg.sender;

        if (msg.sender === 'bot') {
            const avatar = document.createElement('div');
            avatar.className = 'chatbot-avatar';
            avatar.innerHTML = '<i class="bi bi-robot"></i>';
            wrap.appendChild(avatar);
        }

        const bubble = document.createElement('div');
        bubble.className = 'chatbot-bubble shadow-sm';
        bubble.innerHTML = formatText(msg.text);

        if (Array.isArray(msg.products) && msg.products.length > 0) {
            const pBox = document.createElement('div');
            pBox.className = 'mt-2 d-flex flex-column gap-2';
            msg.products.forEach(p => {
                const pItem = document.createElement('div');
                pItem.className = 'chatbot-card-product d-flex align-items-center justify-content-between gap-2';
                pItem.innerHTML = `
                    <div style="min-width:0">
                        <a href="${e(p.url)}" class="fw-semibold text-decoration-none text-body d-block text-truncate" style="font-size:0.83rem">${e(p.ten_san_pham)}</a>
                        <div class="text-primary fw-bold" style="font-size:0.8rem">${e(p.formatted_gia || p.gia)}</div>
                    </div>
                    <a href="${e(p.url)}" class="btn btn-outline-primary btn-sm py-1 px-2 text-nowrap" style="font-size:0.75rem">Xem <i class="bi bi-arrow-right"></i></a>
                `;
                pBox.appendChild(pItem);
            });
            bubble.appendChild(pBox);
        }

        if (Array.isArray(msg.links) && msg.links.length > 0) {
            const lBox = document.createElement('div');
            lBox.className = 'mt-2 d-flex flex-wrap gap-1';
            msg.links.forEach(link => {
                const a = document.createElement('a');
                a.className = 'btn btn-sm btn-outline-primary py-0 px-2';
                a.style.fontSize = '0.78rem';
                a.href = link.url;
                if (link.external) {
                    a.target = '_blank';
                    a.rel = 'noopener';
                    a.innerHTML = e(link.label) + ' <i class="bi bi-box-arrow-up-right ms-1"></i>';
                } else {
                    a.innerHTML = e(link.label);
                }
                lBox.appendChild(a);
            });
            bubble.appendChild(lBox);
        }

        wrap.appendChild(bubble);
        messagesBox.appendChild(wrap);
        scrollToBottom();
    }

    function renderAllMessages() {
        messagesBox.innerHTML = '';
        history.forEach(renderMessage);
        const lastMsg = history[history.length - 1];
        renderSuggestions(lastMsg?.suggestions || []);
    }

    function renderSuggestions(chips) {
        suggestionsBox.innerHTML = '';
        if (!Array.isArray(chips) || chips.length === 0) return;
        chips.forEach(text => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-outline-secondary btn-sm chatbot-chip rounded-pill py-1 px-2';
            btn.textContent = text;
            btn.addEventListener('click', () => {
                sendMessage(text);
            });
            suggestionsBox.appendChild(btn);
        });
    }

    function scrollToBottom() {
        messagesBox.scrollTop = messagesBox.scrollHeight;
    }

    function showTyping() {
        const wrap = document.createElement('div');
        wrap.id = 'chatbotTypingIndicator';
        wrap.className = 'chatbot-msg bot';
        wrap.innerHTML = `
            <div class="chatbot-avatar"><i class="bi bi-robot"></i></div>
            <div class="chatbot-bubble shadow-sm bg-body border">
                <div class="chatbot-typing"><span></span><span></span><span></span></div>
            </div>
        `;
        messagesBox.appendChild(wrap);
        scrollToBottom();
    }

    function hideTyping() {
        document.getElementById('chatbotTypingIndicator')?.remove();
    }

    async function sendMessage(text) {
        const q = String(text || '').trim();
        if (!q) return;

        const userMsg = { sender: 'user', text: q };
        history.push(userMsg);
        renderMessage(userMsg);
        suggestionsBox.innerHTML = '';
        saveHistory();

        showTyping();

        try {
            const data = await api('public', 'chatbot', {}, { message: q });
            hideTyping();
            const botMsg = {
                sender: 'bot',
                text: data.reply || 'Dạ em đã nhận được yêu cầu.',
                products: data.products || [],
                suggestions: data.suggestions || [],
                links: data.links || []
            };
            history.push(botMsg);
            renderMessage(botMsg);
            renderSuggestions(botMsg.suggestions);
            saveHistory();
        } catch (error) {
            hideTyping();
            const errorMsg = {
                sender: 'bot',
                text: 'Xin lỗi bạn, em đang gặp sự cố kết nối: ' + (error.message || 'Lỗi mạng') + '. Bạn vui lòng thử lại sau ít giây.',
                suggestions: ['Thử lại', 'Xem danh sách sản phẩm', 'Trang liên hệ']
            };
            history.push(errorMsg);
            renderMessage(errorMsg);
            renderSuggestions(errorMsg.suggestions);
            saveHistory();
        }
    }

    function toggleChat(open) {
        const isOpen = open !== undefined ? open : widget.classList.contains('d-none');
        if (isOpen) {
            widget.classList.remove('d-none');
            iconOpen.classList.add('d-none');
            iconClose.classList.remove('d-none');
            badgeUnread?.classList.add('d-none');
            greetingTip?.classList.add('d-none');
            scrollToBottom();
            setTimeout(() => input?.focus(), 150);
        } else {
            widget.classList.add('d-none');
            iconOpen.classList.remove('d-none');
            iconClose.classList.add('d-none');
        }
    }

    toggleBtn.addEventListener('click', () => toggleChat());
    closeBtn.addEventListener('click', () => toggleChat(false));
    closeTipBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        greetingTip.classList.add('d-none');
    });

    clearBtn?.addEventListener('click', () => {
        if (confirm('Làm mới lại cuộc trò chuyện?')) {
            sendWelcome();
        }
    });

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const text = input.value.trim();
        if (!text) return;
        input.value = '';
        sendMessage(text);
    });

    loadHistory();
})();
