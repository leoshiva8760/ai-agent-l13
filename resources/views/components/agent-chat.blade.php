@props([
    'endpoint' => route('products.lookup'),
    'title' => 'Product Lookup',
    'subtitle' => 'Type a product name to see details and available quantity',
    'placeholder' => 'Enter a product name, e.g. Wireless Earbuds Pro',
    'suggestions' => [
        'Wireless Earbuds Pro',
        'Clean Code',
        'Yoga Mat Premium',
        'Denim Jacket',
    ],
])

<div
    {{ $attributes->merge(['class' => 'flex flex-col w-full max-w-2xl mx-auto bg-white dark:bg-[#161615] rounded-lg shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] dark:shadow-[inset_0px_0px_0px_1px_#fffaed2d] overflow-hidden']) }}
    data-agent-chat
    data-endpoint="{{ $endpoint }}"
>
    <header class="px-5 py-4 border-b border-[#e3e3e0] dark:border-[#3E3E3A]">
        <h1 class="text-lg font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">{{ $title }}</h1>
        <p class="text-sm text-[#706f6c] dark:text-[#A1A09A] mt-0.5">{{ $subtitle }}</p>
    </header>

    <div
        data-messages
        class="flex-1 min-h-80 max-h-[32rem] overflow-y-auto px-5 py-4 space-y-4 bg-[#FDFDFC] dark:bg-[#0a0a0a]"
    >
        <div class="text-sm text-[#706f6c] dark:text-[#A1A09A] text-center py-8">
            Type a product name to see price, description, and quantity in stock.
        </div>
    </div>

    @if (count($suggestions) > 0)
        <div class="px-5 py-3 border-t border-[#e3e3e0] dark:border-[#3E3E3A] flex flex-wrap gap-2">
            @foreach ($suggestions as $suggestion)
                <button
                    type="button"
                    data-suggestion="{{ $suggestion }}"
                    class="text-xs px-3 py-1.5 rounded-full border border-[#e3e3e0] dark:border-[#3E3E3A] text-[#1b1b18] dark:text-[#EDEDEC] hover:border-[#19140035] dark:hover:border-[#62605b] transition-colors"
                >
                    {{ $suggestion }}
                </button>
            @endforeach
        </div>
    @endif

    <form data-form class="px-5 py-4 border-t border-[#e3e3e0] dark:border-[#3E3E3A] flex gap-2">
        @csrf
        <input
            data-input
            type="text"
            name="message"
            placeholder="{{ $placeholder }}"
            autocomplete="off"
            class="flex-1 rounded-md border border-[#e3e3e0] dark:border-[#3E3E3A] bg-white dark:bg-[#161615] px-3 py-2 text-sm text-[#1b1b18] dark:text-[#EDEDEC] placeholder:text-[#706f6c] dark:placeholder:text-[#A1A09A] focus:outline-none focus:ring-2 focus:ring-[#f53003]/30 dark:focus:ring-[#FF4433]/30"
        />
        <button
            type="submit"
            data-submit
            class="shrink-0 px-4 py-2 rounded-md bg-[#1b1b18] dark:bg-[#EDEDEC] text-white dark:text-[#1b1b18] text-sm font-medium hover:opacity-90 disabled:opacity-50 disabled:cursor-not-allowed transition-opacity"
        >
            Send
        </button>
    </form>
</div>

@once
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                document.querySelectorAll('[data-agent-chat]').forEach((root) => {
                    const endpoint = root.dataset.endpoint;
                    const messagesEl = root.querySelector('[data-messages]');
                    const form = root.querySelector('[data-form]');
                    const input = root.querySelector('[data-input]');
                    const submit = root.querySelector('[data-submit]');
                    const csrf = form.querySelector('input[name="_token"]')?.value;

                    const escapeHtml = (value) => {
                        const div = document.createElement('div');
                        div.textContent = value;
                        return div.innerHTML;
                    };

                    const formatJson = (value) => {
                        try {
                            return JSON.stringify(
                                typeof value === 'string' ? JSON.parse(value) : value,
                                null,
                                2
                            );
                        } catch {
                            return typeof value === 'string' ? value : JSON.stringify(value, null, 2);
                        }
                    };

                    const appendMessage = (role, content, meta = null) => {
                        const wrapper = document.createElement('div');
                        wrapper.className = role === 'user'
                            ? 'flex justify-end'
                            : 'flex justify-start';

                        const bubble = document.createElement('div');
                        bubble.className = role === 'user'
                            ? 'max-w-[85%] rounded-lg rounded-br-sm bg-[#1b1b18] dark:bg-[#EDEDEC] text-white dark:text-[#1b1b18] px-4 py-2.5 text-sm whitespace-pre-wrap'
                            : 'max-w-[85%] rounded-lg rounded-bl-sm bg-white dark:bg-[#161615] border border-[#e3e3e0] dark:border-[#3E3E3A] px-4 py-2.5 text-sm text-[#1b1b18] dark:text-[#EDEDEC] whitespace-pre-wrap';

                        bubble.textContent = content;
                        wrapper.appendChild(bubble);

                        if (meta) {
                            const details = document.createElement('details');
                            details.className = 'mt-2 max-w-[85%] text-xs';
                            details.innerHTML = `
                                <summary class="cursor-pointer text-[#706f6c] dark:text-[#A1A09A] hover:text-[#1b1b18] dark:hover:text-[#EDEDEC]">
                                    Tool activity
                                </summary>
                                <pre class="mt-2 p-3 rounded-md bg-[#FDFDFC] dark:bg-[#0a0a0a] border border-[#e3e3e0] dark:border-[#3E3E3A] overflow-x-auto text-[11px] leading-relaxed">${escapeHtml(meta)}</pre>
                            `;
                            wrapper.appendChild(details);
                        }

                        messagesEl.appendChild(wrapper);
                        messagesEl.scrollTop = messagesEl.scrollHeight;
                    };

                    const setLoading = (loading) => {
                        submit.disabled = loading;
                        input.disabled = loading;
                        submit.textContent = loading ? 'Looking up…' : 'Send';
                    };

                    const sendMessage = async (message) => {
                        const trimmed = message.trim();
                        if (!trimmed) {
                            return;
                        }

                        const placeholder = messagesEl.querySelector('.text-center');
                        if (placeholder) {
                            placeholder.remove();
                        }

                        appendMessage('user', trimmed);
                        input.value = '';
                        setLoading(true);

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

                            if (!response.ok) {
                                throw new Error(data.message ?? 'Request failed.');
                            }

                            const toolMeta = (data.tool_calls?.length || data.tool_results?.length)
                                ? formatJson({
                                    tool_calls: data.tool_calls ?? [],
                                    tool_results: data.tool_results ?? [],
                                })
                                : null;

                            appendMessage('assistant', data.text ?? '', toolMeta);
                        } catch (error) {
                            appendMessage('assistant', `Error: ${error.message}`);
                        } finally {
                            setLoading(false);
                            input.focus();
                        }
                    };

                    form.addEventListener('submit', (event) => {
                        event.preventDefault();
                        sendMessage(input.value);
                    });

                    root.querySelectorAll('[data-suggestion]').forEach((button) => {
                        button.addEventListener('click', () => {
                            sendMessage(button.dataset.suggestion);
                        });
                    });
                });
            });
        </script>
    @endpush
@endonce
