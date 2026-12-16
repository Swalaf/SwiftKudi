Hello {{ $recipient->name ?: 'there' }},

{{ $heading ?? $subjectLine }}

@foreach((array) ($paragraphs ?? []) as $paragraph)
{{ $paragraph }}

@endforeach
@foreach((array) ($items ?? []) as $item)
- {{ $item['title'] }}{{ !empty($item['is_new']) ? ' (new)' : '' }}
  {{ $item['location'] }}{{ !empty($item['source']) ? ' · '.$item['source'] : '' }}
  {{ $item['url'] }}

@endforeach
@if(!empty($actionUrl))
{{ $actionLabel }}: {{ $actionUrl }}
@endif
@foreach((array) ($links ?? []) as $label => $url)
{{ $label }}: {{ $url }}
@endforeach
@if(!empty($note))

{{ $note }}
@endif

Join our WhatsApp Channel for daily jobs, scholarships, grants and career tips: https://whatsapp.com/channel/0029VabHgLZ7oQhdM44bQt14
Free forex and gold signals on Telegram: https://t.me/forexsignalive
Need a driver? SpringHire has verified drivers across Nigeria: https://springhire.ng/?utm_source=swiftkudi&utm_medium=email&utm_campaign=crosspromo

--
{{ $reason }}
Email preferences: {{ $preferencesUrl }}
@if(!empty($unsubscribeUrl))
Unsubscribe from these emails: {{ $unsubscribeUrl }}
@endif
