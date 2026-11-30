@include('mail.partials.layout-start')
@php($total = array_sum($digest['counts']))
<h1 style="font-size:20px;font-weight:600;margin:0 0 6px;color:#0f172a;">{{ __('Daily digest') }}</h1>
<p style="margin:0 0 16px;font-size:14px;color:#334155;">
    @if ($total === 0)
        {{ __('All clear: no open findings across :count clients.', ['count' => $digest['clients_total']]) }}
    @else
        {{ __(':critical critical, :warning warnings and :info info across :clients of :total clients. :new new since yesterday.', [
            'critical' => $digest['counts']['critical'], 'warning' => $digest['counts']['warning'], 'info' => $digest['counts']['info'],
            'clients' => $digest['clients_with_findings'], 'total' => $digest['clients_total'], 'new' => $digest['new'],
        ]) }}
    @endif
</p>
@if (count($digest['briefings'] ?? []) > 0)
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:18px;background:#f0fdfa;border:1px solid #ccfbf1;border-radius:10px;">
        <tr><td style="padding:14px 16px;">
            <div style="font-size:11px;font-weight:600;letter-spacing:0.06em;text-transform:uppercase;color:#0f766e;">{{ __('AI briefing') }}</div>
            @foreach ($digest['briefings'] as $briefing)
                <div style="margin-top:10px;font-size:14px;">
                    <a href="{{ route('clients.edit', $briefing->client_id) }}" style="color:#0f172a;text-decoration:none;font-weight:600;">{{ $briefing->client->name }}:</a>
                    <span style="color:#334155;">{{ $briefing->headline }}</span>
                    @if (! empty($briefing->priorities[0]['title']))
                        <div style="margin-top:2px;font-size:13px;color:#475569;">{{ __('First') }}: {{ $briefing->priorities[0]['title'] }}</div>
                    @endif
                </div>
            @endforeach
            <div style="margin-top:10px;font-size:12px;color:#64748b;">{{ __('Written by an AI agent. Check it against the evidence before acting.') }}</div>
        </td></tr>
    </table>
@endif
@foreach ($digest['groups'] as $severity => $findings)
    @if (count($findings) > 0)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:12px;">
            @foreach ($findings as $finding)
                @include('mail.partials.finding-row', ['finding' => $finding, 'isNew' => $finding->isNewSince($digest['since'])])
            @endforeach
        </table>
        @if ($digest['more'][$severity] > 0)
            <p style="font-size:12px;color:#64748b;">{{ __('… and :count more.', ['count' => $digest['more'][$severity]]) }}</p>
        @endif
    @endif
@endforeach
<p style="margin:18px 0 0;">
    <a href="{{ route('findings.index') }}" style="display:inline-block;background:#0f172a;color:#ffffff;padding:10px 18px;border-radius:8px;text-decoration:none;font-size:14px;font-weight:600;">{{ __('Open the findings inbox') }}</a>
</p>
@include('mail.partials.layout-end')
