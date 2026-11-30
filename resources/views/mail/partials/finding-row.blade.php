@php
    // Same pills as the app: tinted background, darker text, hairline ring.
    $colors = ['critical' => ['#fff1f2', '#be123c', '#fecdd3'], 'warning' => ['#fffbeb', '#92400e', '#fde68a'], 'info' => ['#f0f9ff', '#0369a1', '#bae6fd']];
    [$bg, $fg, $ring] = $colors[$finding->severity->value];
    $pill = 'display:inline-block;padding:1px 8px;border-radius:6px;font-size:11px;font-weight:600;';
    $analysis = $finding->relationLoaded('analysis') ? $finding->analysis : null;
@endphp
<tr>
    <td style="padding:12px 0 12px 12px;border-bottom:1px solid #f1f5f9;border-left:3px solid {{ $fg }};vertical-align:top;">
        <span style="{{ $pill }}background:{{ $bg }};color:{{ $fg }};border:1px solid {{ $ring }};">{{ $finding->severity->label() }}</span>
        @if ($isNew ?? false)
            <span style="{{ $pill }}background:#f0fdfa;color:#115e59;border:1px solid #99f6e4;">{{ __('New') }}</span>
        @endif
        @if ($finding->status === \App\Domain\Findings\Enums\FindingStatus::Acknowledged)
            <span style="{{ $pill }}background:#f5f3ff;color:#6d28d9;border:1px solid #ddd6fe;">{{ __('Acknowledged') }}</span>
        @endif
        <span style="font-size:12px;color:#64748b;">{{ $finding->client?->name }} · {{ $finding->checkLabel() }}</span>
        <div style="margin-top:5px;font-size:14px;">
            <a href="{{ route('findings.show', $finding) }}" style="color:#0f172a;text-decoration:none;font-weight:600;">{{ $finding->title() }}</a>
        </div>
        @if ($analysis && ! $analysis->isStaleFor($finding))
            <div style="margin-top:3px;font-size:13px;color:#475569;"><span style="color:#0f766e;font-weight:600;">{{ __('AI agent') }}:</span> {{ $analysis->summary }}</div>
        @endif
        <div style="font-size:12px;color:#64748b;margin-top:3px;">{{ __('Detected') }} {{ $finding->opened_at->locale(app()->getLocale())->diffForHumans() }}</div>
    </td>
</tr>
