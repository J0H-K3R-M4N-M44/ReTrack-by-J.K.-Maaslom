/**
 * RepairTrack Live Chat (AJAX polling every 5 seconds)
 * Used on both Customer Portal and Technician Ticket Workspace.
 */
(function () {
    const container = document.getElementById('rt-chat-widget');
    if (!container) return;

    const ticketId = container.dataset.ticketId;
    const pollUrl = container.dataset.pollUrl;
    const sendUrl = container.dataset.sendUrl;
    const currentRole = container.dataset.currentRole; // 'customer' or 'staff'
    const csrfToken = container.dataset.csrf;

    const messagesEl = document.getElementById('rt-chat-messages');
    const formEl = document.getElementById('rt-chat-form');
    const inputEl = document.getElementById('rt-chat-input');
    const statusEl = document.getElementById('rt-chat-status');

    const lastIdInitial = parseInt(container.dataset.lastId || '0', 10);
    const isTerminal = container.dataset.terminal === '1';

    let lastId = lastIdInitial;

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    }

    function appendMessages(items) {
        if (!items || !items.length) return;
        const emptyNotice = messagesEl.querySelector('.rt-chat-empty');
        if (emptyNotice) emptyNotice.remove();

        items.forEach(msg => {
            const isMine = (currentRole === 'customer' && msg.sender_type === 'customer') ||
                           (currentRole !== 'customer' && msg.sender_type !== 'customer');
            const bubble = document.createElement('div');
            bubble.className = 'chat-bubble ' + (isMine ? 'chat-bubble-mine' : 'chat-bubble-theirs');
            bubble.innerHTML =
                '<div class="chat-meta"><strong>' + escapeHtml(msg.sender_name) + '</strong> · ' +
                escapeHtml(msg.sender_type.toUpperCase()) + ' · ' + escapeHtml(msg.created_at) + '</div>' +
                '<div>' + escapeHtml(msg.message).replace(/\n/g, '<br>') + '</div>';
            messagesEl.appendChild(bubble);
            lastId = Math.max(lastId, parseInt(msg.id, 10));
        });
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    async function pollMessages() {
        if (document.hidden || isTerminal) return;
        try {
            const res = await fetch(pollUrl + '?after_id=' + encodeURIComponent(lastId), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) return;
            const data = await res.json();
            if (data.messages && data.messages.length > 0) {
                appendMessages(data.messages);
            }
        } catch (err) {
            // Silent retry on next 5s tick
        }
    }

    formEl.addEventListener('submit', async function (e) {
        e.preventDefault();
        const text = inputEl.value.trim();
        if (!text) return;

        inputEl.disabled = true;
        if (statusEl) statusEl.textContent = 'Sending...';

        try {
            const body = new URLSearchParams();
            body.append('_csrf', csrfToken);
            body.append('message', text);

            const res = await fetch(sendUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: body.toString()
            });
            const data = await res.json();
            if (res.ok && data.message) {
                appendMessages([data.message]);
                inputEl.value = '';
                if (statusEl) statusEl.textContent = '';
            } else {
                if (statusEl) statusEl.textContent = data.error || 'Failed to send message.';
            }
        } catch (err) {
            if (statusEl) statusEl.textContent = 'Network error sending message.';
        } finally {
            inputEl.disabled = false;
            inputEl.focus();
        }
    });

    // Scroll to bottom initially
    messagesEl.scrollTop = messagesEl.scrollHeight;
    // Poll every 5 seconds while ticket is active & tab is visible
    if (!isTerminal) {
        setInterval(pollMessages, 5000);
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) {
                pollMessages();
            }
        });
    }
})();
