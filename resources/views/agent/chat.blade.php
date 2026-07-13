<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Product Chat — {{ config('app.name', 'Laravel') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700" rel="stylesheet" />
        <style>
            :root {
                --ink: #12231a;
                --muted: #5f6f66;
                --line: #d7e0d9;
                --panel: #ffffff;
                --stage: #e8efe9;
                --stage-deep: #d4e0d7;
                --bot: #edf4ef;
                --user: #1f6b4a;
                --user-text: #f7fff9;
                --accent: #1f6b4a;
                --shadow: 0 18px 50px rgba(18, 35, 26, 0.14);
            }

            * { box-sizing: border-box; margin: 0; padding: 0; }

            body {
                min-height: 100vh;
                font-family: "DM Sans", ui-sans-serif, system-ui, sans-serif;
                color: var(--ink);
                background:
                    radial-gradient(circle at top left, rgba(31, 107, 74, 0.12), transparent 35%),
                    linear-gradient(160deg, #f4f8f5 0%, var(--stage) 45%, #f7faf8 100%);
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 1.25rem;
            }

            .page {
                width: min(100%, 420px);
                display: flex;
                flex-direction: column;
                gap: 0.85rem;
            }

            .back {
                display: inline-flex;
                align-items: center;
                gap: 0.4rem;
                color: var(--muted);
                text-decoration: none;
                font-size: 0.875rem;
                font-weight: 500;
                width: fit-content;
            }

            .back:hover { color: var(--ink); }

            .chat-shell {
                height: min(86vh, 780px);
                min-height: 580px;
                background: var(--panel);
                border: 1px solid var(--line);
                border-radius: 1.35rem;
                box-shadow: var(--shadow);
                overflow: hidden;
                display: flex;
                flex-direction: column;
            }

            .chat-header {
                flex-shrink: 0;
                display: flex;
                align-items: center;
                gap: 0.85rem;
                padding: 0.95rem 1rem;
                border-bottom: 1px solid var(--line);
                background: linear-gradient(180deg, #ffffff 0%, #f8fbf9 100%);
            }

            .avatar {
                width: 2.6rem;
                height: 2.6rem;
                border-radius: 999px;
                background: linear-gradient(145deg, #2f8f66, #1f6b4a);
                color: white;
                display: grid;
                place-items: center;
                font-weight: 700;
                font-size: 0.85rem;
                flex-shrink: 0;
            }

            .chat-header h1 {
                font-size: 1rem;
                font-weight: 700;
                line-height: 1.2;
            }

            .status {
                display: inline-flex;
                align-items: center;
                gap: 0.35rem;
                margin-top: 0.15rem;
                color: var(--muted);
                font-size: 0.78rem;
            }

            .status::before {
                content: "";
                width: 0.45rem;
                height: 0.45rem;
                border-radius: 999px;
                background: #22a06b;
                box-shadow: 0 0 0 3px rgba(34, 160, 107, 0.18);
            }

            .messages {
                flex: 1;
                min-height: 0;
                overflow-y: auto;
                padding: 1.1rem 0.9rem 0.75rem;
                background:
                    linear-gradient(180deg, rgba(255,255,255,0.55), rgba(255,255,255,0.2)),
                    repeating-linear-gradient(
                        -12deg,
                        transparent,
                        transparent 10px,
                        rgba(31, 107, 74, 0.015) 10px,
                        rgba(31, 107, 74, 0.015) 11px
                    ),
                    var(--stage-deep);
                display: flex;
                flex-direction: column;
                gap: 0.7rem;
            }

            .day-chip {
                align-self: center;
                background: rgba(255,255,255,0.8);
                border: 1px solid rgba(215, 224, 217, 0.9);
                color: var(--muted);
                font-size: 0.72rem;
                font-weight: 600;
                letter-spacing: 0.02em;
                padding: 0.28rem 0.7rem;
                border-radius: 999px;
                margin-bottom: 0.25rem;
            }

            .row {
                display: flex;
                align-items: flex-end;
                gap: 0.45rem;
                max-width: 100%;
                animation: rise 0.22s ease-out;
            }

            .row.user { justify-content: flex-end; }
            .row.bot { justify-content: flex-start; }

            .mini-avatar {
                width: 1.55rem;
                height: 1.55rem;
                border-radius: 999px;
                background: linear-gradient(145deg, #2f8f66, #1f6b4a);
                color: #fff;
                font-size: 0.55rem;
                font-weight: 700;
                display: grid;
                place-items: center;
                flex-shrink: 0;
                margin-bottom: 0.15rem;
            }

            .bubble {
                max-width: min(82%, 17.5rem);
                padding: 0.7rem 0.85rem 0.55rem;
                border-radius: 1.05rem;
                font-size: 0.9rem;
                line-height: 1.45;
                white-space: pre-wrap;
                word-break: break-word;
                box-shadow: 0 1px 1px rgba(18, 35, 26, 0.04);
            }

            .row.bot .bubble {
                background: var(--bot);
                color: var(--ink);
                border: 1px solid rgba(215, 224, 217, 0.95);
                border-bottom-left-radius: 0.3rem;
            }

            .row.user .bubble {
                background: var(--user);
                color: var(--user-text);
                border-bottom-right-radius: 0.3rem;
            }

            .meta {
                display: block;
                margin-top: 0.35rem;
                font-size: 0.68rem;
                opacity: 0.7;
                text-align: right;
            }

            .empty {
                margin: auto;
                text-align: center;
                color: var(--muted);
                max-width: 16rem;
                padding: 1.5rem 0.5rem;
            }

            .empty strong {
                display: block;
                color: var(--ink);
                font-size: 0.95rem;
                margin-bottom: 0.35rem;
            }

            .empty p { font-size: 0.82rem; line-height: 1.45; }

            .composer {
                flex-shrink: 0;
                border-top: 1px solid var(--line);
                background: #fff;
                padding: 0.75rem 0.8rem 0.9rem;
            }

            .composer form {
                display: flex;
                align-items: center;
                gap: 0.55rem;
                background: #f4f8f5;
                border: 1px solid var(--line);
                border-radius: 999px;
                padding: 0.35rem 0.35rem 0.35rem 0.95rem;
            }

            .composer input {
                flex: 1;
                border: 0;
                background: transparent;
                outline: none;
                font: inherit;
                font-size: 0.92rem;
                color: var(--ink);
                min-width: 0;
            }

            .composer input::placeholder { color: #8a9a90; }

            .composer button {
                width: 2.4rem;
                height: 2.4rem;
                border: 0;
                border-radius: 999px;
                background: var(--accent);
                color: white;
                display: grid;
                place-items: center;
                cursor: pointer;
                flex-shrink: 0;
                transition: opacity 0.15s ease, transform 0.15s ease;
            }

            .composer button:hover { transform: translateY(-1px); }
            .composer button:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }

            .typing {
                display: inline-flex;
                gap: 0.28rem;
                align-items: center;
                min-height: 1.1rem;
            }

            .typing span {
                width: 0.35rem;
                height: 0.35rem;
                border-radius: 999px;
                background: #7f9487;
                animation: bounce 1s infinite ease-in-out;
            }

            .typing span:nth-child(2) { animation-delay: 0.15s; }
            .typing span:nth-child(3) { animation-delay: 0.3s; }

            @keyframes bounce {
                0%, 80%, 100% { transform: translateY(0); opacity: 0.45; }
                40% { transform: translateY(-3px); opacity: 1; }
            }

            @keyframes rise {
                from { opacity: 0; transform: translateY(6px); }
                to { opacity: 1; transform: translateY(0); }
            }

            @media (max-width: 480px) {
                body { padding: 0; align-items: stretch; }
                .page { width: 100%; gap: 0; min-height: 100vh; }
                .back { padding: 0.85rem 1rem 0.35rem; }
                .chat-shell {
                    height: calc(100vh - 2.5rem);
                    min-height: 0;
                    border-radius: 1.1rem 1.1rem 0 0;
                    border-left: 0;
                    border-right: 0;
                    border-bottom: 0;
                }
            }
        </style>
    </head>
    <body>
        <div class="page">
            <a class="back" href="{{ url('/') }}">← Back home</a>

            <section
                class="chat-shell"
                data-agent-chat
                data-endpoint="{{ route('products.lookup') }}"
            >
                <header class="chat-header">
                    <div class="avatar" aria-hidden="true">PC</div>
                    <div>
                        <h1>Product Chat</h1>
                        <div class="status">Online · stock & details</div>
                    </div>
                </header>

                <div class="messages" data-messages>
                    <div class="day-chip">Today</div>
                    <div class="empty" data-empty>
                        <strong>Ask about any product</strong>
                        <p>Type a product name, or ask for “lowest price” / “highest price” to see details and stock.</p>
                    </div>
                </div>

                <div class="composer">
                    <form data-form>
                        @csrf
                        <input
                            data-input
                            type="text"
                            name="message"
                            placeholder="Product name, lowest price, highest price…"
                            autocomplete="off"
                        />
                        <button type="submit" data-submit aria-label="Send">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M4 12h14M12 5l7 7-7 7" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </button>
                    </form>
                </div>
            </section>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                document.querySelectorAll('[data-agent-chat]').forEach((root) => {
                    const endpoint = root.dataset.endpoint;
                    const messagesEl = root.querySelector('[data-messages]');
                    const form = root.querySelector('[data-form]');
                    const input = root.querySelector('[data-input]');
                    const submit = root.querySelector('[data-submit]');
                    const csrf = form.querySelector('input[name="_token"]')?.value;

                    const nowLabel = () => {
                        const d = new Date();
                        return d.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
                    };

                    const clearEmpty = () => {
                        messagesEl.querySelector('[data-empty]')?.remove();
                    };

                    const appendMessage = (role, content, { typing = false } = {}) => {
                        clearEmpty();

                        const row = document.createElement('div');
                        row.className = `row ${role === 'user' ? 'user' : 'bot'}`;

                        if (role !== 'user') {
                            const avatar = document.createElement('div');
                            avatar.className = 'mini-avatar';
                            avatar.textContent = 'PC';
                            row.appendChild(avatar);
                        }

                        const bubble = document.createElement('div');
                        bubble.className = 'bubble';

                        if (typing) {
                            bubble.innerHTML = '<div class="typing"><span></span><span></span><span></span></div>';
                            row.dataset.typing = 'true';
                        } else {
                            bubble.textContent = content;
                            const meta = document.createElement('span');
                            meta.className = 'meta';
                            meta.textContent = nowLabel();
                            bubble.appendChild(meta);
                        }

                        row.appendChild(bubble);
                        messagesEl.appendChild(row);
                        messagesEl.scrollTop = messagesEl.scrollHeight;

                        return row;
                    };

                    const setLoading = (loading) => {
                        submit.disabled = loading;
                        input.disabled = loading;
                    };

                    const sendMessage = async (message) => {
                        const trimmed = message.trim();
                        if (!trimmed) return;

                        appendMessage('user', trimmed);
                        input.value = '';
                        setLoading(true);

                        const typingRow = appendMessage('bot', '', { typing: true });

                        try {
                            const response = await fetch(endpoint, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrf,
                                },
                                body: JSON.stringify({ message: trimmed }),
                            });

                            const data = await response.json();
                            typingRow.remove();

                            if (!response.ok) {
                                throw new Error(data.message ?? 'Request failed.');
                            }

                            appendMessage('bot', data.text ?? 'No details found.');
                        } catch (error) {
                            typingRow.remove();
                            appendMessage('bot', `Sorry — ${error.message}`);
                        } finally {
                            setLoading(false);
                            input.focus();
                        }
                    };

                    form.addEventListener('submit', (event) => {
                        event.preventDefault();
                        sendMessage(input.value);
                    });
                });
            });
        </script>
    </body>
</html>
