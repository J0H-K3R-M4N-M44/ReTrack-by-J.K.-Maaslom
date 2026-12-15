/**
 * RepairTrack Live Chat (adaptive AJAX polling)
 * Used on both Customer Portal and Technician Ticket Workspace.
 */
(function () {
    const container = document.getElementById('rt-chat-widget');
    if (!container) return;

    const pollUrl = new URL(container.dataset.pollUrl, window.location.href);
    const sendUrl = container.dataset.sendUrl;
    const currentRole = container.dataset.currentRole; // 'customer' or 'staff'
    const csrfToken = container.dataset.csrf;

    const messagesEl = document.getElementById('rt-chat-messages');
    const formEl = document.getElementById('rt-chat-form');
    const inputEl = document.getElementById('rt-chat-input');
    const statusEl = document.getElementById('rt-chat-status');
    const connectionEl = document.getElementById('rt-chat-connection');
    const sendButton = formEl.querySelector('button[type="submit"]');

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
        const nearBottom = messagesEl.scrollHeight - messagesEl.scrollTop - messagesEl.clientHeight < 48;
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
        if (nearBottom || items.some(msg => (msg.sender_type === 'customer') === (currentRole === 'customer'))) {
            messagesEl.scrollTop = messagesEl.scrollHeight;
        }
    }

    let timer;
    let pending = false;
    let pollAgain = false;
    let delay = 5000;

    async function pollMessages() {
        clearTimeout(timer);
        if (pending) {
            pollAgain = true;
            return;
        }
        if (document.hidden || isTerminal) return;
        pending = true;
        try {
            pollUrl.searchParams.set('after_id', String(lastId));
            const res = await fetch(pollUrl, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: AbortSignal.timeout(10000),
            });
            if (!res.ok) throw new Error('Polling failed');
            const data = await res.json();
            if (connectionEl) connectionEl.textContent = '';
            if (data.messages && data.messages.length > 0) {
                appendMessages(data.messages);
                delay = 5000;
            } else {
                delay = Math.min(delay + 5000, 30000);
            }
        } catch {
            delay = Math.min(delay * 2, 30000);
            if (connectionEl) connectionEl.textContent = 'Could not refresh messages. Retrying…';
        } finally {
            pending = false;
            timer = setTimeout(pollMessages, pollAgain ? 0 : delay);
            pollAgain = false;
        }
    }

    formEl.addEventListener('submit', async function (e) {
        e.preventDefault();
        const text = inputEl.value.trim();
        if (!text || inputEl.disabled) return;

        inputEl.disabled = true;
        if (sendButton) sendButton.disabled = true;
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
                delay = 5000;
                if (isTerminal) appendMessages([data.message]);
                else pollMessages();
                inputEl.value = '';
                if (statusEl) statusEl.textContent = '';
            } else {
                if (statusEl) statusEl.textContent = data.error || 'Failed to send message.';
            }
        } catch (err) {
            if (statusEl) statusEl.textContent = 'Network error sending message.';
        } finally {
            const focusWasInForm = formEl.contains(document.activeElement) || document.activeElement === document.body;
            inputEl.disabled = false;
            if (sendButton) sendButton.disabled = false;
            if (focusWasInForm) inputEl.focus();
        }
    });

    // Scroll to bottom initially
    messagesEl.scrollTop = messagesEl.scrollHeight;
    // Pause in hidden tabs and resume immediately on return.
    if (!isTerminal) {
        timer = setTimeout(pollMessages, delay);
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) {
                pollMessages();
            }
        });
    }
})();
