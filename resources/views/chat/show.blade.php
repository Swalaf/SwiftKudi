@extends('layouts.app')

@section('title', 'Chat with ' . ($otherUser->name ?? 'User'))

@push('styles')
<style>
    .messages-container {
        scroll-behavior: smooth;
    }
    .message-bubble {
        max-width: 75%;
    }
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    .message-enter {
        animation: slideIn 0.3s ease-out;
    }
</style>
@endpush

@section('content')
@php
    $me = auth()->user();
    $isSupport = $conversation->type === 'support';
    $memberView = $isSupport && !$me->is_admin;
    $member = $isSupport ? $conversation->buyer : null;
    $firstName = \Illuminate\Support\Str::before($me->name, ' ');
@endphp
<div class="sk-chat-page">
    <div
        id="chat-config"
        data-conversation-id="{{ $conversation->id }}"
        data-last-message-id="{{ $conversation->messages->max('id') ?? 0 }}"
        data-current-user-id="{{ auth()->id() }}"
        data-send-url="{{ route('chat.send') }}"
        data-messages-url="{{ route('chat.messages', $conversation) }}"
    ></div>

    <div class="sk-chat">
        <header class="sk-chat-head">
            <a href="{{ $me->is_admin && $isSupport ? route('admin.support-inbox') : route('chat.index') }}" class="sk-chat-back" aria-label="Back"><i class="fas fa-chevron-left" aria-hidden="true"></i></a>
            @if($memberView)
                <span class="sk-chat-logo" aria-hidden="true"><i class="fas fa-headset"></i></span>
                <div class="min-w-0 flex-1">
                    <h1>SwiftKudi Support</h1>
                    <p><span class="sk-online-dot" aria-hidden="true"></span>We usually reply within a few hours</p>
                </div>
            @else
                @include('partials.avatar', ['user' => $otherUser, 'class' => 'h-10 w-10 rounded-full'])
                <div class="min-w-0 flex-1">
                    <h1 class="truncate">{{ $otherUser->name ?? 'Unknown User' }}</h1>
                    <p>{{ $isSupport ? 'Support chat' : ucfirst(str_replace('_', ' ', $conversation->type)) }}</p>
                </div>
                @if($conversation->status === 'active')
                    <button type="button" onclick="closeConversation()" class="sk-chat-close">Close</button>
                @else
                    <span class="sk-chip">{{ ucfirst($conversation->status) }}</span>
                @endif
            @endif
        </header>

        @if($isSupport && $me->is_admin && $member)
            <div class="sk-chat-member">
                <span><strong>{{ $member->email }}</strong> · joined {{ $member->created_at->format('j M Y') }} · {{ ucfirst(str_replace('_', ' ', $member->account_type ?: 'member')) }}{{ $member->verified_at ? ' · Verified' : '' }}</span>
                @if(Route::has('admin.users.show'))<a href="{{ route('admin.users.show', $member->id) }}" class="sf-text-link">View member →</a>@endif
            </div>
        @endif

        <div id="messages-container" class="sk-chat-messages">
            @if($memberView)
                <div class="sk-msg sk-msg-other">
                    <div class="sk-bubble sk-bubble-other">
                        <p>Hi {{ $firstName }} 👋 How can we help? Tell us what happened and we'll reply here. We'll also email you when we answer.</p>
                    </div>
                </div>
            @endif
            @forelse($conversation->messages as $message)
                @php $isOwn = $message->sender_id === auth()->id(); @endphp
                <div class="sk-msg {{ $isOwn ? 'sk-msg-own' : 'sk-msg-other' }}">
                    <div class="sk-bubble {{ $isOwn ? 'sk-bubble-own' : 'sk-bubble-other' }}">
                        @if($message->message)<p>{{ $message->message }}</p>@endif
                        @if($message->attachment_path)
                            @php $fileUrl = route('chat.attachment', $message); @endphp
                            @if(str_starts_with((string) $message->attachment_type, 'image/'))
                                <a href="{{ $fileUrl }}" target="_blank" rel="noopener"><img src="{{ $fileUrl }}" alt="Attachment" class="sk-chat-image"></a>
                            @else
                                <a href="{{ $fileUrl }}" target="_blank" rel="noopener" class="sk-chat-file"><i class="fas fa-paperclip" aria-hidden="true"></i> View attachment</a>
                            @endif
                        @endif
                        <small>{{ $message->created_at->format('j M, g:i A') }}@if($isOwn && $message->is_read) · Seen @endif</small>
                    </div>
                </div>
            @empty
                @unless($memberView)
                    <p class="sk-chat-empty">No messages yet. Say hello to start the conversation.</p>
                @endunless
            @endforelse
        </div>

        @if($conversation->status === 'active')
            <div class="sk-chat-compose">
                @if($memberView && $conversation->messages->isEmpty())
                    <div class="sk-chat-topics" aria-label="Common topics">
                        @foreach(['💳 A payment or fee', '👤 My account', '🚩 Report a member', '🐞 Something isn\'t working', '💡 A suggestion'] as $topic)
                            <button type="button" onclick="pickTopic(this)">{{ $topic }}</button>
                        @endforeach
                    </div>
                @endif
                <form id="message-form" class="sk-chat-form">
                    <label class="sk-chat-attach" title="Attach a file or screenshot">
                        <input type="file" id="attachment-input" class="hidden" onchange="handleFileSelect(this)">
                        <i class="fas fa-paperclip" aria-hidden="true"></i><span class="sr-only">Attach a file</span>
                    </label>
                    <textarea name="message" id="message-input" rows="1" placeholder="Write a message…" aria-label="Message" oninput="autoResize(this)" onkeydown="handleKeyDown(event)"></textarea>
                    <button type="submit" class="sk-chat-send" aria-label="Send"><i class="fas fa-paper-plane" aria-hidden="true"></i></button>
                </form>
                <div id="selected-file" class="hidden sk-chat-selected">
                    <span id="file-name"></span>
                    <button type="button" onclick="clearFile()" aria-label="Remove file">✕</button>
                </div>
            </div>
        @else
            <p class="sk-chat-closed">This conversation has been closed.</p>
        @endif
    </div>
</div>

@push('scripts')
<script>
    const chatConfig = document.getElementById('chat-config');
    let selectedFile = null;
    const conversationId = Number(chatConfig?.dataset?.conversationId || 0);
    let lastMessageId = Number(chatConfig?.dataset?.lastMessageId || 0);
    const currentUserId = Number(chatConfig?.dataset?.currentUserId || 0);
    const chatSendUrl = chatConfig?.dataset?.sendUrl || '/chat/send';
    const chatMessagesUrl = chatConfig?.dataset?.messagesUrl || `/chat/${conversationId}/messages`;

    function pickTopic(button) {
        const input = document.getElementById('message-input');
        input.value = button.textContent.replace(/^\S+\s/, '') + ': ';
        input.focus();
        autoResize(input);
    }

    function autoResize(textarea) {
        textarea.style.height = 'auto';
        textarea.style.height = textarea.scrollHeight + 'px';
    }

    function handleKeyDown(event) {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            document.getElementById('message-form').dispatchEvent(new Event('submit'));
        }
    }

    function handleFileSelect(input) {
        if (input.files && input.files[0]) {
            selectedFile = input.files[0];
            document.getElementById('file-name').textContent = selectedFile.name;
            document.getElementById('selected-file').classList.remove('hidden');
        }
    }

    function clearFile() {
        selectedFile = null;
        document.getElementById('attachment-input').value = '';
        document.getElementById('selected-file').classList.add('hidden');
    }

    document.getElementById('message-form').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const input = document.getElementById('message-input');
        const message = input.value.trim();
        
        if (!message && !selectedFile) return;

        const formData = new FormData();
        formData.append('conversation_id', conversationId);
        if (message) formData.append('message', message);
        if (selectedFile) formData.append('attachment', selectedFile);

        try {
            const response = await fetch(chatSendUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: formData
            });

            const data = await response.json();
            
            if (data.success) {
                input.value = '';
                autoResize(input);
                clearFile();
                appendMessage(data.message);
                lastMessageId = Math.max(lastMessageId, data.message.id || 0);
                const container = document.getElementById('messages-container');
                container.scrollTop = container.scrollHeight;
            }
        } catch (error) {
            console.error('Error sending message:', error);
            alert('Failed to send message. Please try again.');
        }
    });

    function escapeHtml(value) {
        return (value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatTime(dateString) {
        try {
            return new Date(dateString).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
        } catch (_) {
            return '';
        }
    }

    function appendMessage(message) {
        const container = document.getElementById('messages-container');
        const isOwn = Number(message.sender_id) === Number(currentUserId);
        const wrapper = document.createElement('div');
        wrapper.className = `sk-msg ${isOwn ? 'sk-msg-own' : 'sk-msg-other'}`;
        let attachmentHtml = '';
        if (message.attachment_path && message.attachment_url) {
            const url = message.attachment_url;
            attachmentHtml = (message.attachment_type || '').startsWith('image/')
                ? `<a href="${url}" target="_blank" rel="noopener"><img src="${url}" alt="Attachment" class="sk-chat-image"></a>`
                : `<a href="${url}" target="_blank" rel="noopener" class="sk-chat-file">📎 View attachment</a>`;
        }

        wrapper.innerHTML = `
            <div class="sk-bubble ${isOwn ? 'sk-bubble-own' : 'sk-bubble-other'}">
                ${message.message ? `<p>${escapeHtml(message.message)}</p>` : ''}
                ${attachmentHtml}
                <small>${formatTime(message.created_at)}</small>
            </div>
        `;
        container.querySelector('.sk-chat-empty')?.remove();
        document.querySelector('.sk-chat-topics')?.remove();

        container.appendChild(wrapper);
    }

    async function pollMessages() {
        try {
            const response = await fetch(`${chatMessagesUrl}?since_id=${lastMessageId}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const data = await response.json();
            if (!data.success || !Array.isArray(data.messages) || data.messages.length === 0) {
                return;
            }

            const container = document.getElementById('messages-container');
            const nearBottom = container.scrollHeight - container.scrollTop - container.clientHeight < 120;

            data.messages.forEach((message) => {
                appendMessage(message);
                lastMessageId = Math.max(lastMessageId, message.id || 0);
            });

            if (nearBottom) {
                container.scrollTop = container.scrollHeight;
            }
        } catch (error) {
            console.error('Message polling failed:', error);
        }
    }

    function closeConversation() {
        if (confirm('Are you sure you want to close this conversation?')) {
            fetch(`/chat/${conversationId}/close`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Content-Type': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        }
    }

    // Scroll to bottom on load
    window.addEventListener('load', function() {
        const container = document.getElementById('messages-container');
        container.scrollTop = container.scrollHeight;

        setInterval(pollMessages, 5000);
    });
</script>
@endpush
@endsection
