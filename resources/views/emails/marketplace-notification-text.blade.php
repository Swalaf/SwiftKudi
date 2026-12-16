Hello {{ $recipient->name ?: 'there' }},

{{ $subjectLine }}

{{ $messageText }}

{{ $actionLabel }}: {{ $actionUrl }}

Join our WhatsApp Channel for daily jobs, scholarships, grants and career tips: https://whatsapp.com/channel/0029VabHgLZ7oQhdM44bQt14
Free forex and gold signals on Telegram: https://t.me/forexsignalive
Need a driver? SpringHire has verified drivers across Nigeria: https://springhire.ng/?utm_source=swiftkudi&utm_medium=email&utm_campaign=crosspromo

This is a notification about activity on your SwiftKudi account.
Manage email preferences: {{ $preferencesUrl ?? url('/settings/notification-preferences') }}

© {{ date('Y') }} {{ config('app.name', 'SwiftKudi') }}
