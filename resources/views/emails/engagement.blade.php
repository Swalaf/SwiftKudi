<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $subjectLine }}</title>
</head>
<body style="margin:0;background:#f8fafc;color:#0f172a;font-family:Inter,-apple-system,BlinkMacSystemFont,'Segoe UI',Arial,sans-serif;">
@if(!empty($preheader))
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ $preheader }}</div>
@endif
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#f8fafc;padding:32px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:620px;background:#ffffff;border:1px solid #e2e8f0;border-radius:16px;overflow:hidden;">
                <tr>
                    <td style="padding:24px 28px;border-bottom:1px solid #e2e8f0;">
                        <div style="font-size:22px;font-weight:800;letter-spacing:-0.02em;color:#4f46e5;">SwiftKudi</div>
                    </td>
                </tr>
                <tr>
                    <td style="padding:30px 28px 8px;">
                        <div style="font-size:14px;color:#64748b;margin-bottom:12px;">Hello {{ $recipient->name ?: 'there' }},</div>
                        <h1 style="font-size:22px;line-height:1.35;margin:0 0 14px;color:#0f172a;">{{ $heading ?? $subjectLine }}</h1>
                        @foreach((array) ($paragraphs ?? []) as $paragraph)
                            <p style="font-size:15px;line-height:1.7;color:#334155;margin:0 0 14px;">{{ $paragraph }}</p>
                        @endforeach
                    </td>
                </tr>

                @if(!empty($items) && count($items))
                <tr>
                    <td style="padding:4px 28px 8px;">
                        @foreach($items as $item)
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #e2e8f0;border-radius:12px;margin:0 0 10px;">
                            <tr>
                                <td style="padding:14px 16px;">
                                    <div style="font-size:12px;color:#64748b;margin-bottom:4px;text-transform:uppercase;letter-spacing:0.04em;">
                                        {{ ['job' => 'Job', 'gig' => 'Freelance gig', 'task' => 'Paid task', 'service' => 'Service', 'saved' => 'Saved'][$item['kind']] ?? ucfirst($item['kind']) }}
                                        @if(!empty($item['is_new']))
                                            &nbsp;<span style="color:#047857;font-weight:700;">New</span>
                                        @elseif(!empty($item['date']))
                                            &nbsp;&middot; Posted {{ $item['date']->diffForHumans() }}
                                        @endif
                                    </div>
                                    <a href="{{ $item['url'] }}" style="font-size:16px;font-weight:700;color:#0f172a;text-decoration:none;line-height:1.4;">{{ $item['title'] }}</a>
                                    <div style="font-size:13px;color:#64748b;margin-top:4px;">
                                        {{ $item['location'] }}@if(!empty($item['source'])) &middot; {{ $item['source'] }}@endif
                                    </div>
                                    @if(!empty($item['detail']))
                                        <div style="font-size:13px;color:#334155;margin-top:4px;">{{ $item['detail'] }}</div>
                                    @endif
                                </td>
                            </tr>
                        </table>
                        @endforeach
                    </td>
                </tr>
                @endif

                <tr>
                    <td style="padding:12px 28px 30px;">
                        @if(!empty($actionUrl))
                            <a href="{{ $actionUrl }}" style="display:inline-block;background:#4f46e5;color:#ffffff;text-decoration:none;padding:12px 18px;border-radius:9px;font-size:14px;font-weight:700;">{{ $actionLabel }}</a>
                        @endif
                        @foreach((array) ($links ?? []) as $label => $url)
                            <div style="margin-top:12px;font-size:14px;"><a href="{{ $url }}" style="color:#4f46e5;text-decoration:none;font-weight:600;">{{ $label }} &rarr;</a></div>
                        @endforeach
                        @if(!empty($note))
                            <p style="font-size:13px;line-height:1.6;color:#64748b;margin:18px 0 0;">{{ $note }}</p>
                        @endif
                    </td>
                </tr>
                @include('emails.partials.whatsapp-channel')
                @include('emails.partials.springhire')
                <tr>
                    <td style="padding:20px 28px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:12px;line-height:1.6;color:#64748b;">
                        {{ $reason }}
                        <a href="{{ $preferencesUrl }}" style="color:#4f46e5;">Email preferences</a>
                        @if(!empty($unsubscribeUrl))
                            &middot; <a href="{{ $unsubscribeUrl }}" style="color:#4f46e5;">Unsubscribe from these emails</a>
                        @endif
                        <br>&copy; {{ date('Y') }} {{ config('app.name', 'SwiftKudi') }}.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
