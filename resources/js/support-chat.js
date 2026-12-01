import { csrfToken } from './cart';

/**
 * Support chat window (customer page and staff inbox).
 *
 * - Live updates arrive over a private Reverb channel (Echo is loaded only on chat pages).
 * - After a dropped connection, or when the tab becomes visible again, it asks the
 *   server for messages after the last one it has, so nothing is lost.
 * - If websockets are unavailable it polls every 15 seconds instead.
 * - Each message carries a client id, so re-sending after a failure never duplicates it.
 */
export default ({ conversationId = null, messages = [], role, readByOther = null, endpoints = {}, supportOnline = false, maxKb = 5120 }) => ({
    conversationId,
    messages,
    role,
    readByOther,
    endpoints,
    supportOnline,
    maxKb,
    body: '',
    subject: '',
    file: null,
    sending: false,
    connected: false,
    error: '',
    pollTimer: null,
    readTimer: null,

    init() {
        this.$nextTick(() => this.scrollToBottom(false));

        if (!this.conversationId) {
            return;
        }

        this.connect();
        this.markRead();
        this.pollTimer = setInterval(() => {
            if (!this.connected) {
                this.catchUp();
            }
        }, 15000);

        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                this.catchUp().then(() => this.markRead());
            }
        });
    },

    destroy() {
        clearInterval(this.pollTimer);
        window.Echo?.leave(`conversations.${this.conversationId}`);
    },

    get lastId() {
        return this.messages.reduce((max, message) => (message.id && message.id > max ? message.id : max), 0);
    },

    async connect() {
        try {
            await import('./echo');
        } catch {
            return;
        }

        const pusher = window.Echo?.connector?.pusher;

        pusher?.connection.bind('state_change', ({ previous, current }) => {
            this.connected = current === 'connected';

            if (current === 'connected' && previous !== 'connected' && previous !== 'initialized') {
                this.catchUp().then(() => this.markRead());
            }
        });
        this.connected = pusher?.connection.state === 'connected';

        window.Echo.private(`conversations.${this.conversationId}`)
            .listen('.message.sent', (event) => {
                this.add(event.message);
                this.markRead();
            })
            .listen('.messages.read', (event) => {
                if (event.readerRole !== this.role) {
                    this.readByOther = Math.max(this.readByOther ?? 0, event.lastReadMessageId);
                }
            })
            .listen('.conversation.updated', (event) => {
                this.$dispatch('conversation-updated', event.conversation);
            });
    },

    async catchUp() {
        if (!this.conversationId) {
            return;
        }

        try {
            const response = await fetch(`${this.endpoints.messages}?after=${this.lastId}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });

            if (!response.ok) {
                return;
            }

            const data = await response.json();
            data.messages.forEach((message) => this.add(message));
            this.readByOther = data.read_by_other_side ?? this.readByOther;
            this.supportOnline = data.support_online;
        } catch {
            // Offline: the next poll or reconnect tries again.
        }
    },

    add(message) {
        const existing = this.messages.findIndex((item) => (message.id && item.id === message.id) || (message.client_id && item.client_id === message.client_id));

        if (existing === -1) {
            this.messages.push(message);
            this.messages.sort((a, b) => (a.id ?? Number.MAX_SAFE_INTEGER) - (b.id ?? Number.MAX_SAFE_INTEGER));
            this.$nextTick(() => this.scrollToBottom());
        } else {
            this.messages[existing] = { ...message, pending: false, failed: false };
        }
    },

    isMine(message) {
        return message.sender_type === this.role;
    },

    isSeen(message) {
        return this.isMine(message) && message.id && this.readByOther && message.id <= this.readByOther;
    },

    pickFile(event) {
        const file = event.target.files[0] ?? null;
        this.error = '';

        if (file && file.size > this.maxKb * 1024) {
            this.error = `Files must be ${Math.round(this.maxKb / 1024)} MB or smaller.`;
            event.target.value = '';
            return;
        }

        this.file = file;
    },

    clearFile() {
        this.file = null;
        if (this.$refs.file) {
            this.$refs.file.value = '';
        }
    },

    async send() {
        if (this.sending || (!this.body.trim() && !this.file)) {
            return;
        }

        const clientId = crypto.randomUUID();
        const form = new FormData();
        form.append('client_id', clientId);
        form.append('body', this.body.trim());

        if (this.file) {
            form.append('attachment', this.file);
        }

        if (!this.conversationId) {
            form.append('subject', this.subject.trim());

            return this.submit(this.endpoints.start, form, (data) => {
                window.location.href = data.url;
            });
        }

        const optimistic = { id: null, client_id: clientId, sender_type: this.role, type: 'text', body: this.body.trim(), attachments: [], created_at: new Date().toISOString(), pending: true, form };
        this.messages.push(optimistic);
        this.body = '';
        this.clearFile();
        this.$nextTick(() => this.scrollToBottom());

        await this.submit(this.endpoints.send, form, (data) => this.add(data.message), () => {
            const index = this.messages.findIndex((item) => item.client_id === clientId);
            if (index !== -1) {
                this.messages[index] = { ...this.messages[index], pending: false, failed: true };
            }
        });
    },

    async retry(message) {
        message.failed = false;
        message.pending = true;
        await this.submit(this.endpoints.send, message.form, (data) => this.add(data.message), () => {
            message.pending = false;
            message.failed = true;
        });
    },

    async submit(url, form, onSuccess, onFailure = () => {}) {
        this.sending = true;
        this.error = '';

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken(), 'X-Requested-With': 'XMLHttpRequest' },
                body: form,
                credentials: 'same-origin',
            });
            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                this.error = data.errors ? Object.values(data.errors)[0][0] : (data.message || 'Your message could not be sent. Please try again.');
                onFailure();
                return;
            }

            onSuccess(data);
        } catch {
            this.error = 'You appear to be offline. Your message will be kept here; tap retry when you are back online.';
            onFailure();
        } finally {
            this.sending = false;
        }
    },

    markRead() {
        clearTimeout(this.readTimer);
        this.readTimer = setTimeout(() => {
            const lastFromOther = [...this.messages].reverse().find((message) => message.id && !this.isMine(message));

            if (!lastFromOther || document.visibilityState !== 'visible') {
                return;
            }

            fetch(this.endpoints.read, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
                body: JSON.stringify({ message_id: lastFromOther.id }),
                credentials: 'same-origin',
            }).catch(() => {});
        }, 400);
    },

    scrollToBottom(smooth = true) {
        const list = this.$refs.list;
        if (list) {
            list.scrollTo({ top: list.scrollHeight, behavior: smooth ? 'smooth' : 'auto' });
        }
    },

    time(iso) {
        return new Date(iso).toLocaleString([], { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' });
    },

    size(bytes) {
        return bytes > 1048576 ? `${(bytes / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`;
    },
});
