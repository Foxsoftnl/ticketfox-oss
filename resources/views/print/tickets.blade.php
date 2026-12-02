<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $tickets->count() === 1 ? __('Print ticket :number', ['number' => $tickets->first()->number]) : __('Print :count tickets', ['count' => $tickets->count()]) }} - {{ $tenantName }}</title>
    <style>
        @page { size: A4; margin: 15mm 14mm 16mm; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: #e5e7eb; color: #111827; }
        body { font: 10pt/1.45 "Segoe UI", Arial, Helvetica, sans-serif; }
        .toolbar { position: sticky; top: 0; display: flex; gap: 8px; align-items: center; padding: 10px 16px; background: #fff; border-bottom: 1px solid #d1d5db; font-size: 13px; }
        .toolbar button { font: inherit; padding: 6px 12px; border: 1px solid #d1d5db; border-radius: 6px; background: #fff; cursor: pointer; }
        .toolbar button.primary { background: {{ $primary }}; border-color: {{ $primary }}; color: #fff; }
        .toolbar span { margin-left: auto; color: #6b7280; }
        .sheet { width: 210mm; min-height: 297mm; margin: 16px auto; padding: 15mm 14mm 16mm; background: #fff; box-shadow: 0 1px 4px rgba(0,0,0,.15); }
        header { display: flex; align-items: center; gap: 12px; padding-bottom: 8px; border-bottom: 2px solid {{ $primary }}; }
        header img { max-height: 36px; max-width: 160px; }
        header .env { font-weight: 600; font-size: 11pt; }
        header .meta { margin-left: auto; text-align: right; font-size: 8.5pt; color: #6b7280; }
        h1 { margin: 12px 0 2px; font-size: 15pt; font-weight: 600; }
        h1 .nr { color: {{ $primary }}; margin-right: 6px; }
        .sub { color: #4b5563; margin-bottom: 10px; }
        .badges span { display: inline-block; margin-right: 6px; padding: 1px 7px; border: 1px solid #9ca3af; border-radius: 9px; font-size: 8pt; }
        h2 { margin: 14px 0 6px; padding-bottom: 2px; font-size: 10.5pt; font-weight: 600; border-bottom: 1px solid #d1d5db; text-transform: uppercase; letter-spacing: .03em; color: #374151; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; column-gap: 24px; }
        dl { margin: 0; display: grid; grid-template-columns: 38mm 1fr; row-gap: 2px; }
        dt { color: #6b7280; }
        dd { margin: 0; min-height: 1em; word-break: break-word; }
        .body p { margin: 0 0 4px; }
        .body img { max-width: 100%; height: auto; }
        .body blockquote { margin: 4px 0; padding-left: 8px; border-left: 3px solid #d1d5db; color: #4b5563; }
        .action { padding: 6px 0 8px; border-bottom: 1px solid #e5e7eb; break-inside: avoid; page-break-inside: avoid; }
        .action .head { font-size: 8.5pt; color: #4b5563; margin-bottom: 2px; }
        .action .head b { color: #111827; }
        .action.internal { padding-left: 8px; border-left: 3px solid #f59e0b; background: #fffbeb; }
        .tag { display: inline-block; margin-left: 6px; padding: 0 5px; font-size: 7.5pt; border: 1px solid #f59e0b; border-radius: 3px; color: #92400e; }
        .system { font-size: 8.5pt; color: #6b7280; padding: 3px 0; border-bottom: 1px solid #f3f4f6; }
        .empty { color: #9ca3af; font-style: italic; }
        footer { margin-top: 14px; font-size: 8pt; color: #9ca3af; }
        @media print {
            html, body { background: #fff; }
            .toolbar { display: none; }
            .sheet { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
            .sheet + .sheet { break-before: page; page-break-before: always; }
            a { color: inherit; text-decoration: none; }
        }
    </style>
</head>
<body>
<div class="toolbar">
    <button type="button" class="primary" onclick="window.print()">{{ __('Print') }}</button>
    <button type="button" onclick="window.close()">{{ __('Close') }}</button>
    <span>{{ trans_choice(':count ticket|:count tickets', $tickets->count()) }}</span>
</div>

@foreach ($tickets as $t)
    @php
        $caller = $t->caller;
        $org = $t->callerOrganisation ?? $caller?->organisation;
        $loc = $t->callerLocation ?? $caller?->location;
        $phone = $caller ? ($caller->phone ?: $caller->mobile) : $t->caller_phone;
        $email = $caller ? $caller->email : $t->caller_email;
        $status = $t->closed_at ? __('Closed') : ($t->completed_at ? __('Resolved') : $t->status?->name);
        $fmt = fn ($d) => $d?->format('d-m-Y H:i');
        $request = $t->actions->firstWhere('type', 'request');
        $timeline = $t->actions->reject(fn ($a) => $request && $a->is($request));
    @endphp
    <section class="sheet">
        <header>
            @if ($logo)<img src="{{ $logo }}" alt="">@endif
            <div class="env">{{ $tenantName }}</div>
            <div class="meta">{{ $t->line === 2 ? __('Second-line ticket') : __('First-line ticket') }}<br>{{ __('Printed :date by :name', ['date' => now()->format('d-m-Y H:i'), 'name' => $printedBy]) }}</div>
        </header>

        <h1><span class="nr">{{ $t->number }}</span>{{ $t->subject }}</h1>
        <div class="badges">
            @if ($status)<span>{{ $status }}</span>@endif
            @if ($t->is_major)<span>{{ __('Major incident') }}</span>@endif
            @if ($t->on_hold)<span>{{ __('On hold') }}</span>@endif
            @if ($t->isArchived())<span>{{ __('Archived') }}</span>@endif
        </div>

        <h2>{{ __('Requester') }}</h2>
        <div class="grid">
            <dl>
                <dt>{{ __('Name') }}</dt><dd>{{ $t->callerDisplayName() }}</dd>
                <dt>{{ $personNumberLabel }}</dt><dd>{{ $caller?->number }}</dd>
                <dt>{{ __('Organisation') }}</dt><dd>{{ $org?->name }}</dd>
            </dl>
            <dl>
                <dt>{{ __('Site') }}</dt><dd>{{ $loc?->name }}</dd>
                <dt>{{ __('Phone') }}</dt><dd>{{ $phone }}</dd>
                <dt>{{ __('Email') }}</dt><dd>{{ $email }}</dd>
            </dl>
        </div>

        <h2>{{ __('Ticket') }}</h2>
        <div class="grid">
            <dl>
                <dt>{{ __('Line') }}</dt><dd>{{ $t->line === 2 ? __('Second-line') : __('First-line') }}</dd>
                <dt>{{ __('Ticket type') }}</dt><dd>{{ $t->ticketType?->name }}</dd>
                <dt>{{ __('Entry type') }}</dt><dd>{{ $t->entryType?->name }}</dd>
                <dt>{{ __('Category') }}</dt><dd>{{ $t->category?->name }}</dd>
                <dt>{{ __('Subcategory') }}</dt><dd>{{ $t->subcategory?->name }}</dd>
                <dt>{{ __('Object') }}</dt><dd>{{ $t->asset?->title() }}</dd>
                @if ($externalNumber && $t->external_number)
                    <dt>{{ __('External number') }}</dt><dd>{{ $t->external_number }}</dd>
                @endif
                <dt>{{ __('Reported on') }}</dt><dd>{{ $fmt($t->reported_at ?? $t->created_at) }}</dd>
                @if ($t->majorTicket)
                    <dt>{{ __('Major incident') }}</dt><dd>{{ $t->majorTicket->number }} {{ $t->majorTicket->subject }}</dd>
                @endif
            </dl>
            <dl>
                <dt>{{ __('Impact') }}</dt><dd>{{ $t->impact?->name }}</dd>
                <dt>{{ __('Urgency') }}</dt><dd>{{ $t->urgency?->name }}</dd>
                <dt>{{ __('Priority') }}</dt><dd>{{ $t->priority?->name }}</dd>
                <dt>{{ __('Duration') }}</dt><dd>{{ $t->duration?->name }}</dd>
                <dt>{{ __('Target date') }}</dt><dd>{{ $fmt($t->deadline_at) }}</dd>
                <dt>{{ __('Operator group') }}</dt><dd>{{ $t->operatorGroup?->name }}</dd>
                <dt>{{ __('Operator') }}</dt><dd>{{ $t->operator?->name }}</dd>
                <dt>{{ __('Status') }}</dt><dd>{{ $t->status?->name }}</dd>
                <dt>{{ __('Resolved') }}</dt><dd>{{ $fmt($t->completed_at) }}</dd>
                <dt>{{ __('Closed') }}</dt><dd>{{ $fmt($t->closed_at) }}</dd>
                @if ($useClosureCode && $t->closureCode)
                    <dt>{{ __('Closure code') }}</dt><dd>{{ $t->closureCode->name }}</dd>
                @endif
            </dl>
        </div>

        <h2>{{ __('Request (ticket)') }}</h2>
        @if ($request && ! \App\Support\Html::isEmpty($request->body))
            <div class="action">
                <div class="head"><b>{{ $request->authorPerson?->display_name ?? $request->author?->name ?? $t->callerDisplayName() }}</b> · {{ $fmt($request->created_at) }}</div>
                {{-- Inhoud is bij opslaan opgeschoond (Html::clean) --}}
                <div class="body">{!! $request->body !!}</div>
            </div>
        @else
            <p class="empty">{{ __('No request.') }}</p>
        @endif

        <h2>{{ __('Actions') }}</h2>
        @forelse ($timeline as $a)
            @if ($a->type === 'system')
                <div class="system">{{ $fmt($a->created_at) }} · {{ $a->author?->name ?? __('System') }} · {{ strip_tags($a->body) }}</div>
            @else
                <div class="action {{ $a->visible_to_caller ? '' : 'internal' }}">
                    <div class="head">
                        <b>{{ $a->author?->name ?? $a->authorPerson?->display_name ?? __('System') }}</b> · {{ $fmt($a->created_at) }}
                        @if ($a->time_spent_minutes) · {{ __(':minutes min', ['minutes' => $a->time_spent_minutes]) }} @endif
                        @unless ($a->visible_to_caller)<span class="tag">{{ __('Internal') }}</span>@endunless
                    </div>
                    <div class="body">{!! $a->body !!}</div>
                </div>
            @endif
        @empty
            <p class="empty">{{ __('No actions yet.') }}</p>
        @endforelse

        <footer>{{ $tenantName }} · {{ __('Ticket :number', ['number' => $t->number]) }}</footer>
    </section>
@endforeach

@if ($autoPrint)
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 250));</script>
@endif
</body>
</html>
