@extends('layouts.app')

@section('title', 'Focal Points & Participants')

@section('styles')
<style>
    :root {
        --fp-primary: #4f46e5;
        --fp-primary-soft: #eef2ff;
        --fp-ink: #1e293b;
        --fp-body: #334155;
        --fp-muted: #64748b;
        --fp-line: #e2e8f0;
        --fp-bg-soft: #f8fafc;
        --fp-green: #059669;  --fp-green-soft: #ecfdf5;
        --fp-amber: #b45309;  --fp-amber-soft: #fffbeb;
        --fp-red: #dc2626;    --fp-red-soft: #fef2f2;
        /* The four states, same colours in every chart */
        --st-imported: #059669;
        --st-not-ended: #f59e0b;
        --st-overdue: #dc2626;
        --st-no-data: #94a3b8;
    }

    .fp-page { color: var(--fp-body); }

    /* ── Header ───────────────────────────────── */
    .fp-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 1rem; }
    .fp-header h4 { color: var(--fp-ink); font-weight: 800; margin: 0; }
    .fp-header h4 i { color: var(--fp-primary); }
    .fp-header .sub { color: var(--fp-muted); font-size: .82rem; margin-top: .2rem; }
    .fp-email-btn { border-radius: 8px; font-weight: 600; padding: .5rem 1rem; background: var(--fp-primary); border-color: var(--fp-primary); }

    /* ── Report area (swapped in place when a filter changes) ── */
    #fpReport { position: relative; transition: opacity .15s; }
    #fpReport.is-loading { opacity: .55; pointer-events: none; }
    .fp-progress { position: fixed; top: 0; left: 0; right: 0; height: 3px; z-index: 2000; overflow: hidden; display: none; }
    .fp-progress.on { display: block; }
    .fp-progress::after { content: ""; position: absolute; inset: 0 60% 0 0; background: var(--fp-primary); animation: fpSlide 1s infinite linear; }
    @@keyframes fpSlide { from { transform: translateX(-100%); } to { transform: translateX(250%); } }

    .fp-tile { background: #fff; border: 1px solid var(--fp-line); border-radius: 12px; box-shadow: 0 1px 3px rgba(15, 23, 42, .05); min-width: 0; }

    /* ── Slicers ──────────────────────────────── */
    .fp-slicers { padding: .85rem 1rem; margin-bottom: 1rem; }
    .fp-slicer-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: .75rem; }
    .fp-slicers label { display: block; font-size: .72rem; font-weight: 600; color: var(--fp-muted); margin-bottom: .25rem; }
    .fp-slicers .form-control, .fp-slicers .form-select { font-size: .84rem; border-color: var(--fp-line); border-radius: 8px; color: var(--fp-ink); }
    .fp-slicers .form-select { padding-right: 2rem; text-overflow: ellipsis; }
    .fp-slicers input[type=date] { padding-left: .5rem; padding-right: .4rem; }
    .fp-slicers .form-control:focus, .fp-slicers .form-select:focus { border-color: var(--fp-primary); box-shadow: 0 0 0 3px var(--fp-primary-soft); }
    .fp-slicers .is-on { border-color: var(--fp-primary); background-color: var(--fp-primary-soft); }
    .fp-slicer-toggle { display: none; width: 100%; background: none; border: 0; padding: .25rem 0; font-weight: 600; color: var(--fp-ink); text-align: left; }
    .fp-chips { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; margin-top: .75rem; }
    .fp-chip { display: inline-flex; align-items: center; gap: .35rem; max-width: 100%; background: var(--fp-primary-soft); color: #3730a3; border-radius: 6px; padding: .2rem .55rem; font-size: .78rem; font-weight: 600; text-decoration: none; }
    .fp-chip:hover { background: #e0e7ff; color: #3730a3; }
    .fp-clear { font-size: .78rem; font-weight: 600; color: var(--fp-muted); margin-left: .25rem; }

    /* ── KPI cards ────────────────────────────── */
    .fp-kpis { display: grid; grid-template-columns: repeat(5, 1fr); gap: 1rem; margin-bottom: 1rem; }
    .fp-kpi { display: block; padding: .9rem 1.1rem; border-top: 4px solid var(--accent); text-decoration: none; color: inherit; transition: box-shadow .15s; }
    a.fp-kpi:hover { box-shadow: 0 6px 18px -8px rgba(15, 23, 42, .25); color: inherit; }
    .fp-kpi.active { box-shadow: 0 0 0 2px var(--accent); }
    .fp-kpi .kl { font-size: .8rem; font-weight: 600; color: var(--fp-muted); }
    .fp-kpi .kl i { color: var(--accent); margin-right: .3rem; }
    .fp-kpi .kv { font-size: 1.9rem; font-weight: 700; color: var(--fp-ink); line-height: 1.2; margin-top: .15rem; }
    .fp-kpi .ks { font-size: .76rem; color: var(--fp-muted); }

    /* ── Charts ───────────────────────────────── */
    .fp-charts { display: grid; grid-template-columns: repeat(12, 1fr); gap: 1rem; margin-bottom: 1rem; }
    .fp-chart { padding: 1rem 1.2rem 1.1rem; display: flex; flex-direction: column; }
    .fp-chart h6 { font-size: .92rem; font-weight: 700; color: var(--fp-ink); margin: 0 0 .85rem; }
    .c-4 { grid-column: span 4; } .c-6 { grid-column: span 6; } .c-8 { grid-column: span 8; }

    .fp-legend { display: flex; flex-wrap: wrap; gap: .3rem 1rem; font-size: .76rem; color: var(--fp-muted); margin-bottom: .75rem; }
    .fp-key { display: inline-block; width: 10px; height: 10px; border-radius: 3px; background: var(--k); margin-right: .4rem; flex-shrink: 0; }

    .fp-donut { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 1rem 1.25rem; flex: 1; }
    .fp-donut .ring { position: relative; width: 168px; height: 168px; flex-shrink: 0; }
    .fp-donut .mid { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; pointer-events: none; }
    .fp-donut .mid b { font-size: 1.75rem; font-weight: 700; color: var(--fp-ink); line-height: 1.1; }
    .fp-donut .mid span { font-size: .76rem; color: var(--fp-muted); }
    .fp-donut .keys { flex: 1 1 170px; }
    .fp-donut .keys a { display: flex; align-items: center; padding: .45rem .5rem; border-radius: 8px; font-size: .82rem; color: var(--fp-body); text-decoration: none; }
    .fp-donut .keys a:hover, .fp-donut .keys a.on { background: #f1f5f9; }
    .fp-donut .keys .n { margin-left: auto; padding-left: .5rem; font-weight: 700; color: var(--fp-ink); font-variant-numeric: tabular-nums; }
    .fp-plot { position: relative; flex: 1; min-height: 230px; }
    .fp-plot canvas { position: absolute; inset: 0; }

    /* Horizontal stacked bars: every row is a link that filters the page */
    .fp-rows { max-height: 330px; overflow-y: auto; margin: 0 -.5rem; }
    .fp-row { display: grid; grid-template-columns: minmax(0, 38%) 1fr 2.2rem; align-items: center; gap: .75rem; padding: .42rem .5rem; border-radius: 8px; text-decoration: none; color: var(--fp-body); font-size: .82rem; }
    a.fp-row:hover { background: #f1f5f9; color: var(--fp-ink); }
    .fp-row.dim { opacity: .38; } .fp-row.dim:hover { opacity: .8; }
    .fp-row .nm { overflow-wrap: anywhere; line-height: 1.3; }
    .fp-row .track { display: flex; gap: 2px; height: 16px; }
    .fp-row .track i { display: block; background: var(--k); min-width: 3px; }
    .fp-row .track i:last-child { border-radius: 0 4px 4px 0; }
    .fp-row .n { text-align: right; font-weight: 700; color: var(--fp-ink); font-variant-numeric: tabular-nums; }
    .fp-none { flex: 1; display: flex; align-items: center; justify-content: center; min-height: 140px; color: var(--fp-muted); font-size: .85rem; text-align: center; }

    @@media (max-width: 1199.98px) {
        .fp-kpis { grid-template-columns: repeat(3, 1fr); }
        .c-4, .c-8 { grid-column: span 12; }
    }
    @@media (max-width: 767.98px) {
        .fp-kpis { grid-template-columns: repeat(2, 1fr); gap: .75rem; }
        .fp-kpi:last-child { grid-column: span 2; }
        .c-6 { grid-column: span 12; }
        .fp-email-btn { width: 100%; }
        .fp-slicer-toggle { display: block; }
        .fp-slicer-grid { display: none; grid-template-columns: 1fr 1fr; margin-top: .6rem; }
        .fp-slicers.open .fp-slicer-grid { display: grid; }
        .fp-slicers.open .chevron { transform: rotate(180deg); display: inline-block; }
        .fp-slicer-grid > div { grid-column: span 2; }
        .fp-slicer-grid > .f-date { grid-column: span 1; }
    }
    @@media (prefers-reduced-motion: reduce) { .fp-progress::after { animation: none; inset: 0; } }

    .fp-roles { margin-top: .45rem; display: flex; flex-direction: column; gap: .15rem; }
    .fp-roles .role { font-size: .78rem; color: var(--fp-muted); }
    .fp-roles .role b { font-weight: 600; color: var(--fp-body); }
    .fp-recipients { max-height: 260px; overflow-y: auto; border: 1px solid var(--fp-line); border-radius: 10px; }
    .fp-recipients label { display: flex; align-items: center; gap: .65rem; padding: .55rem .8rem; border-bottom: 1px solid var(--fp-line); cursor: pointer; margin: 0; }
    .fp-recipients label:last-child { border-bottom: 0; }
    .fp-recipients label:hover { background: #f8fafc; }
    .fp-recipients .meta { font-size: .78rem; color: var(--fp-muted); }

    /* ── Progress bars ────────────────────────── */
    .fp-bar { height: 6px; background: #eef2f7; border-radius: 99px; overflow: hidden; }
    .fp-bar > span { display: block; height: 100%; border-radius: 99px; background: var(--fp-green); }
    .fp-bar > span.mid { background: var(--fp-primary); }
    .fp-bar > span.low { background: var(--fp-amber); }

    /* ── Main card ────────────────────────────── */
    .fp-card { background: #fff; border: 1px solid var(--fp-line); border-radius: 12px; overflow: hidden; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }

    .fp-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; padding: 0 1.25rem; border-bottom: 1px solid var(--fp-line); }
    .fp-tabs { display: flex; gap: 1.75rem; }
    .fp-tabs a { display: inline-flex; align-items: center; gap: .45rem; padding: 1rem 0 .9rem; color: var(--fp-muted); font-weight: 600; font-size: .9rem; text-decoration: none; border-bottom: 2px solid transparent; }
    .fp-tabs a:hover { color: var(--fp-ink); }
    .fp-tabs a.active { color: var(--fp-primary); border-bottom-color: var(--fp-primary); }
    .fp-tabs .count { background: var(--fp-bg-soft); color: var(--fp-muted); border-radius: 99px; font-size: .72rem; padding: .05rem .5rem; }
    .fp-tabs a.active .count { background: var(--fp-primary-soft); color: var(--fp-primary); }

    /* ── Table ────────────────────────────────── */
    .fp-table { margin: 0; font-size: .875rem; }
    .fp-table thead th { background: #fff; color: var(--fp-muted); font-size: .72rem; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; padding: .8rem 1.25rem; border-bottom: 1px solid var(--fp-line); white-space: nowrap; }
    .fp-table td { padding: 1rem 1.25rem; vertical-align: middle; border-color: #f1f5f9; }
    .fp-table tbody tr { transition: background .12s; }
    .fp-table tbody tr:hover { background: #fafbff; }

    .fp-title { color: var(--fp-ink); font-weight: 600; text-decoration: none; }
    .fp-title:hover { color: var(--fp-primary); }
    .fp-meta { color: var(--fp-muted); font-size: .78rem; }

    .fp-person { display: flex; align-items: center; gap: .6rem; }
    .fp-person + .fp-person { margin-top: .45rem; }
    .fp-avatar { width: 30px; height: 30px; border-radius: 50%; background: var(--fp-primary-soft); color: var(--fp-primary); font-size: .7rem; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .fp-person .name { color: var(--fp-ink); font-weight: 500; }

    .fp-status { display: inline-flex; align-items: center; gap: .4rem; font-size: .78rem; font-weight: 600; padding: .3rem .7rem; border-radius: 99px; white-space: nowrap; text-decoration: none; }
    .fp-status::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
    .fp-status.ok      { background: var(--fp-green-soft); color: var(--fp-green); }
    .fp-status.pending { background: var(--fp-amber-soft); color: var(--fp-amber); }
    .fp-status.late    { background: var(--fp-red-soft);   color: var(--fp-red); }
    .fp-status.neutral { background: #f1f5f9; color: #475569; }
    .fp-statuses { display: inline-flex; flex-wrap: wrap; gap: .35rem; }
    @@media (min-width: 768px) { .fp-statuses { flex-wrap: nowrap; } }
    a.fp-status.ok:hover { background: #d1fae5; }

    .fp-empty { padding: 4rem 1rem; text-align: center; color: var(--fp-muted); }
    .fp-empty i { font-size: 2.2rem; color: #cbd5e1; display: block; margin-bottom: .5rem; }

    .fp-footer { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .75rem; padding: .85rem 1.25rem; border-top: 1px solid var(--fp-line); background: #fff; }
    .fp-footer .pagination { margin: 0; }
</style>
@endsection

@section('content')
@php
    $urlWith = fn (array $override) => route('reports.focal-points', array_filter(
        array_merge(request()->except('page'), $override), fn ($v) => $v !== null && $v !== ''
    ));
    $initials = function (?string $name) {
        $parts = preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
        return strtoupper(mb_substr($parts[0] ?? '?', 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
    };
    $barClass = fn (int $pct) => $pct >= 80 ? '' : ($pct >= 40 ? 'mid' : 'low');
    $status = request('import_status');
@endphp

<div class="fp-page">

    @foreach(['success' => 'success', 'error' => 'danger'] as $flash => $variant)
        @if(session($flash))
            <div class="alert alert-{{ $variant }} alert-dismissible fade show" role="alert">
                <i class="bi {{ $variant === 'success' ? 'bi-check-circle' : 'bi-exclamation-triangle' }} me-1"></i>{{ session($flash) }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
    @endforeach

    {{-- ── Header ─────────────────────────────────────────── --}}
    <div class="fp-header">
        <div>
            <h4><i class="bi bi-bar-chart-line me-2"></i>Focal Points Dashboard</h4>
            <div class="sub">Click any card, bar or slice to filter the page. Click it again to undo.</div>
        </div>
        <button type="button" class="btn btn-primary fp-email-btn" data-bs-toggle="modal" data-bs-target="#fpEmailModal">
            <i class="bi bi-envelope me-1"></i> Email focal points
        </button>
    </div>

    <div class="fp-progress" id="fpProgress"></div>
    <div id="fpReport" aria-live="polite">

    {{-- ── Slicers ───────────────────────────────────────── --}}
    <form method="GET" action="{{ route('reports.focal-points') }}" class="fp-tile fp-slicers" id="fpSlicers">
        <input type="hidden" name="tab" value="{{ $tab }}">
        @if(request('month'))<input type="hidden" name="month" value="{{ request('month') }}">@endif
        <button type="button" class="fp-slicer-toggle" id="fpSlicerToggle"><i class="bi bi-funnel me-1"></i> Filters <i class="bi bi-chevron-down small chevron"></i></button>
        <div class="fp-slicer-grid">
            <div class="f-search">
                <label for="sl_search">Activity</label>
                <input type="search" id="sl_search" name="search" value="{{ request('search') }}" class="form-control {{ request('search') ? 'is-on' : '' }}" placeholder="Search by title…">
            </div>
            <div>
                <label for="sl_status">Status</label>
                <select id="sl_status" name="import_status" class="form-select {{ $status ? 'is-on' : '' }}">
                    <option value="">All</option>
                    @foreach(['imported' => 'Imported', 'not_imported' => 'Not imported', 'not_ended' => 'Not ended · Not imported', 'overdue_imported' => 'Overdue · Imported', 'overdue' => 'Overdue · Not imported', 'no_data' => 'No data'] as $key => $label)
                        <option value="{{ $key }}" {{ $status === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="sl_type">Activity type</label>
                <select id="sl_type" name="activity_type" class="form-select {{ request('activity_type') ? 'is-on' : '' }}">
                    <option value="">All</option>
                    @foreach($activityTypes as $type)
                        <option value="{{ $type }}" {{ request('activity_type') === $type ? 'selected' : '' }}>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            @foreach([['focal_point', 'Data focal point', $focalPointEmployees], ['created_by', 'Created by', $creators]] as [$field, $label, $people])
                <div>
                    <label for="sl_{{ $field }}">{{ $label }}</label>
                    <select id="sl_{{ $field }}" name="{{ $field }}" class="form-select {{ request($field) ? 'is-on' : '' }}">
                        <option value="">All</option>
                        @foreach($people as $emp)
                            <option value="{{ $emp->employee_id }}" {{ request($field) == $emp->employee_id ? 'selected' : '' }}>{{ $emp->first_name }} {{ $emp->last_name }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach
            <div class="f-date">
                <label for="sl_from">From</label>
                <input type="date" id="sl_from" name="start_date" value="{{ request('start_date') }}" class="form-control {{ request('start_date') ? 'is-on' : '' }}">
            </div>
            <div class="f-date">
                <label for="sl_to">To</label>
                <input type="date" id="sl_to" name="end_date" value="{{ request('end_date') }}" class="form-control {{ request('end_date') ? 'is-on' : '' }}">
            </div>
        </div>
        @if($errors->hasAny(['start_date', 'end_date']))
            <div class="text-danger small mt-2"><i class="bi bi-exclamation-circle me-1"></i>{{ $errors->first('start_date') ?: $errors->first('end_date') }}</div>
        @endif
        @if(!empty($activeFilters))
            <div class="fp-chips">
                @foreach($activeFilters as $key => $label)
                    <a href="{{ $urlWith([$key => null]) }}" class="fp-chip" title="Remove this filter">{{ $label }} <i class="bi bi-x-lg"></i></a>
                @endforeach
                <a href="{{ route('reports.focal-points', ['tab' => $tab]) }}" class="fp-clear">Clear all</a>
            </div>
        @endif
    </form>

    {{-- ── KPI cards ─────────────────────────────────────── --}}
    @php
        // Activities marked "No data" have nothing to import, so they are not part of the %
        $pct = fn (int $n) => $kpis['expected'] > 0 ? round($n * 100 / $kpis['expected']) . '% of ' . number_format($kpis['expected']) . ' with data' : 'None expected';
        // Click a selected item again to undo it
        $toggle = fn (string $key, $value) => $urlWith([$key => request($key) == $value ? null : $value]);
    @endphp
    <div class="fp-kpis">
        @foreach([
            [null,           'Activities',             $kpis['total'],        'bi-calendar3',          '#4f46e5', $kpis['no_data'] > 0 ? number_format($kpis['no_data']) . ' marked "No data"' : 'All statuses'],
            ['imported',     'Imported',               $kpis['imported'],     'bi-check2-circle',      '#059669', $pct($kpis['imported'])],
            ['not_imported', 'Not imported',           $kpis['not_imported'], 'bi-hourglass-split',    '#f59e0b', $pct($kpis['not_imported'])],
            ['overdue',      'Overdue · Not imported', $kpis['overdue'],      'bi-exclamation-circle', '#dc2626', $kpis['overdue'] > 0 ? 'Ended, participants missing' : 'Nothing overdue'],
        ] as [$key, $label, $value, $icon, $accent, $sub])
            <a href="{{ $key ? $toggle('import_status', $key) : $urlWith(['import_status' => null]) }}"
               class="fp-tile fp-kpi {{ $key && $status === $key ? 'active' : '' }}" style="--accent: {{ $accent }}">
                <div class="kl"><i class="bi {{ $icon }}"></i>{{ $label }}</div>
                <div class="kv">{{ number_format($value) }}</div>
                <div class="ks">{{ $sub }}</div>
            </a>
        @endforeach
        <div class="fp-tile fp-kpi" style="--accent: #0ea5e9">
            <div class="kl"><i class="bi bi-people"></i>Participants</div>
            <div class="kv">{{ number_format($kpis['participants']) }}</div>
            <div class="ks">{{ $kpis['imported'] > 0 ? 'About ' . number_format($kpis['participants'] / $kpis['imported']) . ' per imported activity' : 'None imported yet' }}</div>
        </div>
    </div>

    {{-- ── Charts ────────────────────────────────────────── --}}
    @php
        $states = [
            'imported'  => ['Imported', '--st-imported'],
            'not_ended' => ['Not ended · Not imported', '--st-not-ended'],
            'overdue'   => ['Overdue · Not imported', '--st-overdue'],
            'no_data'   => ['No data', '--st-no-data'],
        ];
        $lit = match ($status) {
            'imported', 'overdue_imported' => ['imported'],
            'not_imported' => ['not_ended', 'overdue'],
            'not_ended', 'overdue', 'no_data' => [$status],
            default => array_keys($states),
        };
        $barSets = [
            ['Activities by data focal point', 'focal_point', $charts['focal_points']->map(fn ($r) => (object) [
                'value' => $r->employee_id, 'name' => $r->name, 'total' => (int) $r->activities, 'imported' => (int) $r->imported,
                'not_ended' => $r->not_imported - $r->overdue, 'overdue' => (int) $r->overdue, 'no_data' => (int) $r->no_data]), 'No data focal points for these activities.'],
            ['Activities by type', 'activity_type', $charts['types']->map(fn ($r) => (object) [
                'value' => $r->name, 'name' => $r->name ?? 'No type', 'total' => (int) $r->total, 'imported' => (int) $r->imported,
                'not_ended' => (int) $r->not_ended, 'overdue' => (int) $r->overdue, 'no_data' => (int) $r->no_data]), 'No activities match these filters.'],
        ];
    @endphp
    <div class="fp-charts">
        <section class="fp-tile fp-chart c-4">
            <h6>Import status</h6>
            @if($kpis['total'] > 0)
                <div class="fp-donut">
                    <div class="ring">
                        <canvas id="fpDonut" role="img" aria-label="{{ $kpis['percent'] }}% of activities with data have participants imported"></canvas>
                        <div class="mid"><b>{{ $kpis['percent'] }}%</b><span>imported</span></div>
                    </div>
                    <div class="keys">
                        @foreach($states as $key => [$label, $color])
                            <a href="{{ $toggle('import_status', $key) }}" class="{{ $status === $key ? 'on' : '' }}">
                                <span class="fp-key" style="--k: var({{ $color }})"></span>{{ $label }}<span class="n">{{ number_format($kpis[$key]) }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="fp-none">No activities match these filters.</div>
            @endif
        </section>

        <section class="fp-tile fp-chart c-8">
            <h6>Activities by start month</h6>
            @if($charts['months']->isNotEmpty())
                <div class="fp-legend">@foreach($states as [$label, $color])<span><span class="fp-key" style="--k: var({{ $color }})"></span>{{ $label }}</span>@endforeach</div>
                <div class="fp-plot"><canvas id="fpMonths" role="img" aria-label="Activities per month by import status"></canvas></div>
            @else
                <div class="fp-none">No activities match these filters.</div>
            @endif
        </section>

        @foreach($barSets as [$title, $param, $rows, $empty])
            <section class="fp-tile fp-chart c-6">
                <h6>{{ $title }}</h6>
                @if($rows->isNotEmpty())
                    @php $max = max(1, $rows->max('total')); @endphp
                    <div class="fp-legend">@foreach($states as [$label, $color])<span><span class="fp-key" style="--k: var({{ $color }})"></span>{{ $label }}</span>@endforeach</div>
                    <div class="fp-rows">
                        @foreach($rows as $row)
                            @php
                                $tip = $row->name . "\n" . collect($states)->map(fn ($s, $k) => $s[0] . ': ' . $row->$k)->implode("\n");
                                $dim = request($param) && request($param) != $row->value;
                                $tag = $row->value ? 'a' : 'div';
                            @endphp
                            <{{ $tag }} @if($row->value) href="{{ $toggle($param, $row->value) }}" @endif class="fp-row {{ $dim ? 'dim' : '' }}" title="{{ $tip }}">
                                <span class="nm" dir="auto">{{ $row->name }}</span>
                                <span class="track">
                                    @foreach($states as $key => [$label, $color])
                                        @if($row->$key > 0)<i style="--k: var({{ $color }}); width: {{ round($row->$key * 100 / $max, 2) }}%"></i>@endif
                                    @endforeach
                                </span>
                                <span class="n">{{ $row->total }}</span>
                            </{{ $tag }}>
                        @endforeach
                    </div>
                @else
                    <div class="fp-none">{{ $empty }}</div>
                @endif
            </section>
        @endforeach
    </div>

    @php
        $chartData = [
            'states' => collect($states)->map(fn ($s, $k) => [
                'key' => $k, 'label' => $s[0], 'color' => $s[1], 'count' => $kpis[$k],
                'lit' => in_array($k, $lit, true), 'url' => $toggle('import_status', $k),
            ])->values(),
            'months' => $charts['months']->map(fn ($m) => $m + [
                'lit' => !request('month') || request('month') === $m['key'], 'url' => $toggle('month', $m['key']),
            ])->values(),
        ];
    @endphp
    <script type="application/json" id="fpChartData">@json($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>

    <div class="fp-card" id="fpDetails">

        {{-- ── Tabs ──────────────────────────────────────── --}}
        <div class="fp-toolbar">
            <nav class="fp-tabs">
                <a href="{{ $urlWith(['tab' => 'activities']) }}" class="{{ $tab === 'activities' ? 'active' : '' }}">
                    <i class="bi bi-list-ul"></i> By activity
                    @if($tab === 'activities')<span class="count">{{ $activities->total() }}</span>@endif
                </a>
                <a href="{{ $urlWith(['tab' => 'focal_points']) }}" class="{{ $tab === 'focal_points' ? 'active' : '' }}">
                    <i class="bi bi-person-badge"></i> By data focal point
                    @if($tab === 'focal_points')<span class="count">{{ $focalPointRows->count() }}</span>@endif
                </a>
            </nav>
        </div>

        {{-- ── By activity ───────────────────────────────── --}}
        @if($tab === 'activities')
            <div class="table-responsive">
                <table class="table fp-table">
                    <thead>
                        <tr>
                            <th style="width: 38%">Activity</th>
                            <th>Date</th>
                            <th>Data focal points</th>
                            <th>Status</th>
                            <th>Participants</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($activities as $activity)
                            @php
                                $start = $activity->start_date ? \Carbon\Carbon::parse($activity->start_date) : null;
                                $end   = $activity->end_date ? \Carbon\Carbon::parse($activity->end_date) : null;
                                $ended = ($end ?? $start)?->toDateString() < $today;
                                $focalNames = $activity->focalPoints->map(fn ($fp) => $fp->employee
                                    ? trim($fp->employee->first_name . ' ' . $fp->employee->last_name)
                                    : $fp->name)->filter()->values();
                                $creatorName = $activity->creator ? trim($activity->creator->first_name . ' ' . $activity->creator->last_name) : null;
                                $empNames = fn ($list) => $list->map(fn ($e) => trim($e->first_name . ' ' . $e->last_name))->filter()->implode(', ') ?: null;
                                $implName = $empNames($activity->implementationFocalPoints);
                                $repName  = $empNames($activity->reportingFocalPoints);
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('activities.edit', $activity->activity_id) }}" class="fp-title">
                                        {{ $activity->activity_title_en ?: $activity->activity_title_ar }}
                                    </a>
                                    @if($activity->activity_type)
                                        <div class="fp-meta mt-1">{{ $activity->activity_type }}</div>
                                    @endif
                                    @if($implName || $repName || $creatorName)
                                        <div class="fp-roles">
                                            @if($creatorName)<span class="role"><i class="bi bi-person me-1"></i>Created by: <b>{{ $creatorName }}</b></span>@endif
                                            @if($implName)<span class="role"><i class="bi bi-gear me-1"></i>Implementation: <b>{{ $implName }}</b></span>@endif
                                            @if($repName)<span class="role"><i class="bi bi-file-earmark-text me-1"></i>Reporting: <b>{{ $repName }}</b></span>@endif
                                        </div>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    <div class="fp-title" style="font-weight: 500">{{ $start ? $start->format('d M Y') : '—' }}</div>
                                    @if($end && $start && !$end->isSameDay($start))
                                        <div class="fp-meta">to {{ $end->format('d M Y') }}</div>
                                    @endif
                                </td>
                                <td>
                                    @forelse($focalNames as $name)
                                        <div class="fp-person">
                                            <span class="fp-avatar">{{ $initials($name) }}</span>
                                            <span class="name">{{ $name }}</span>
                                        </div>
                                    @empty
                                        <span class="fp-meta">No data focal point</span>
                                    @endforelse
                                </td>
                                <td>
                                    <div class="fp-statuses">
                                        @if($activity->import_state === 'no_data')
                                            <span class="fp-status neutral">No data</span>
                                        @elseif($ended)
                                            <span class="fp-status late">Overdue</span>
                                        @else
                                            <span class="fp-status neutral">Not ended yet</span>
                                        @endif
                                        @if($activity->participants_count > 0)
                                            <span class="fp-status ok">Imported</span>
                                        @elseif($activity->import_state !== 'no_data')
                                            <span class="fp-status pending">Not imported</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-nowrap">
                                    @if($activity->participants_count > 0)
                                        <a href="{{ route('activity-users.index', ['activity_search' => $activity->activity_title_en ?: $activity->activity_title_ar]) }}"
                                           class="fw-semibold" title="View participants">{{ number_format($activity->participants_count) }}</a>
                                        <span class="fp-meta">({{ $activity->attended_count }} attended)</span>
                                    @else
                                        <span class="fp-meta">0</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="fp-empty"><i class="bi bi-inbox"></i>No activities match these filters.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($activities->total() > 0)
                <div class="fp-footer">
                    <small class="text-muted">Showing {{ $activities->firstItem() }}–{{ $activities->lastItem() }} of {{ $activities->total() }} activities</small>
                    {{ $activities->links('pagination::bootstrap-5') }}
                </div>
            @endif

        {{-- ── By focal point ────────────────────────────── --}}
        @else
            <div class="table-responsive">
                <table class="table fp-table">
                    <thead>
                        <tr>
                            <th style="width: 28%">Data focal point</th>
                            <th class="text-center">Activities</th>
                            <th class="text-center">Imported</th>
                            <th class="text-center">Not imported</th>
                            <th class="text-center">Overdue</th>
                            <th class="text-center">No data</th>
                            <th style="width: 18%">Completion</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($focalPointRows as $row)
                            <tr>
                                <td>
                                    <div class="fp-person">
                                        <span class="fp-avatar">{{ $initials($row->name) }}</span>
                                        <div>
                                            <div class="name">{{ $row->name }}</div>
                                            @if($row->email)<div class="fp-meta">{{ $row->email }}</div>@endif
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center fw-semibold" style="color: var(--fp-ink)">{{ $row->activities }}</td>
                                <td class="text-center" style="color: var(--fp-green)">{{ $row->imported }}</td>
                                <td class="text-center" style="color: var(--fp-amber)">{{ $row->not_imported }}</td>
                                <td class="text-center">
                                    @if($row->overdue > 0)
                                        <span class="fp-status late">{{ $row->overdue }}</span>
                                    @else
                                        <span class="fp-meta">0</span>
                                    @endif
                                </td>
                                <td class="text-center fp-meta">{{ $row->no_data }}</td>
                                <td>
                                    @if($row->imported + $row->not_imported > 0)
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="fp-bar flex-grow-1"><span class="{{ $barClass($row->percent) }}" style="width: {{ $row->percent }}%"></span></div>
                                        <span class="small fw-semibold" style="min-width: 36px; color: var(--fp-ink)">{{ $row->percent }}%</span>
                                    </div>
                                    @else
                                        <span class="fp-meta">Nothing to import</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if($row->employee_id)
                                        <a href="{{ $urlWith(['tab' => 'activities', 'focal_point' => $row->employee_id]) }}"
                                           class="btn btn-sm btn-light text-nowrap" style="border-radius: 8px; font-weight: 600;">
                                            View <i class="bi bi-arrow-right-short"></i>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8"><div class="fp-empty"><i class="bi bi-person-badge"></i>No data focal points for these activities.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    </div>{{-- /#fpReport --}}
</div>

{{-- ── Email focal points modal ─────────────────────────── --}}
@php
    $emailErrors = $errors->hasAny(['employee_ids', 'subject', 'message', 'cc']);
    $oldIds = old('employee_ids', $emailRecipients->where('pending', '>', 0)->pluck('employee_id')->all());
@endphp
<div class="modal fade" id="fpEmailModal" tabindex="-1" aria-labelledby="fpEmailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="POST" action="{{ route('reports.focal-points.email') }}" class="modal-content" id="fpEmailForm">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="fpEmailModalLabel"><i class="bi bi-envelope me-2"></i>Email data focal points</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @if($emailErrors)
                    <div class="alert alert-danger py-2 small">
                        @foreach(['employee_ids', 'subject', 'message', 'cc'] as $f)
                            @error($f)<div>{{ $message }}</div>@enderror
                        @endforeach
                    </div>
                @endif

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label fw-semibold mb-0">Recipients <span class="text-danger">*</span></label>
                    <div class="d-flex gap-2 small">
                        <a href="#" data-fp-select="pending">With missing participants</a>
                        <span class="text-muted">·</span>
                        <a href="#" data-fp-select="all">All</a>
                        <span class="text-muted">·</span>
                        <a href="#" data-fp-select="none">None</a>
                    </div>
                </div>
                <input type="text" class="form-control form-control-sm mb-2" id="fpRecipientSearch" placeholder="Search focal points…">
                <div class="fp-recipients mb-1">
                    @forelse($emailRecipients as $r)
                        <label data-name="{{ strtolower($r->name . ' ' . $r->email) }}">
                            <input type="checkbox" class="form-check-input mt-0" name="employee_ids[]" value="{{ $r->employee_id }}"
                                   data-pending="{{ $r->pending }}" {{ in_array($r->employee_id, $oldIds) ? 'checked' : '' }}
                                   {{ $r->email ? '' : 'disabled' }}>
                            <span class="fp-avatar">{{ $initials($r->name) }}</span>
                            <span class="flex-grow-1">
                                <span class="d-block fw-semibold" style="color: var(--fp-ink)">{{ $r->name }}</span>
                                <span class="meta">{{ $r->email ?: 'No email on file' }}</span>
                            </span>
                            @if($r->overdue > 0)
                                <span class="fp-status late">{{ $r->overdue }} overdue</span>
                            @endif
                            @if($r->pending > 0)
                                <span class="fp-status pending">{{ $r->pending }} missing</span>
                            @else
                                <span class="fp-status ok">Up to date</span>
                            @endif
                        </label>
                    @empty
                        <div class="p-3 text-muted small">No data focal points are assigned to any activity yet.</div>
                    @endforelse
                </div>
                <div class="small text-muted mb-3"><span id="fpSelectedCount">0</span> selected</div>

                <div class="mb-3">
                    <label class="form-label fw-semibold" for="fpEmailCc">CC <span class="text-muted fw-normal small">(optional)</span></label>
                    <input type="text" class="form-control @error('cc') is-invalid @enderror" id="fpEmailCc" name="cc" maxlength="1000"
                           value="{{ old('cc', config('activities.notifications.reminder_cc')) }}" placeholder="e.g. manager@hariri-foundation.org, team@hariri-foundation.org">
                    <div class="d-flex justify-content-between align-items-center mt-1">
                        <div class="form-text mt-0">Separate several addresses with commas. CC'd people get a copy of every email sent.</div>
                        @if(auth('employee')->user()?->email)
                            <div class="form-check mb-0 ms-3 text-nowrap">
                                <input type="hidden" name="cc_me" value="0">
                                <input class="form-check-input" type="checkbox" name="cc_me" value="1" id="fpCcMe" {{ old('cc_me') ? 'checked' : '' }}>
                                <label class="form-check-label small" for="fpCcMe">CC me</label>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="fpEmailSubject">Subject <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="fpEmailSubject" name="subject" maxlength="200" required
                           value="{{ old('subject', 'Reminder: participants to import for your activities') }}">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="fpEmailMessage">Message <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="fpEmailMessage" name="message" rows="5" maxlength="5000" required>{{ old('message', "Kindly make sure the participants of your activities are collected and imported into Nova as soon as possible.\n\nThank you for your cooperation.") }}</textarea>
                    <div class="form-text">Each email starts with "Dear &lt;name&gt;,", followed by your message, a summary table of their activities and a link to import participants.</div>
                </div>
                <div class="form-check">
                    <input type="hidden" name="include_activities" value="0">
                    <input class="form-check-input" type="checkbox" name="include_activities" value="1" id="fpIncludeActivities"
                           {{ old('include_activities', '1') ? 'checked' : '' }}>
                    <label class="form-check-label" for="fpIncludeActivities">
                        Also list each activity still missing participants (with dates and status)
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="fpEmailSubmit">
                    <i class="bi bi-send me-1"></i>Send email
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// Dashboard: charts + filtering without a full page reload
(function () {
    const page = @json(route('reports.focal-points', [], false));
    const report = document.getElementById('fpReport');
    const progress = document.getElementById('fpProgress');
    let charts = [], request = null, slicersOpen = false;

    const css = name => getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    const shade = (color, lit) => lit ? color : color + '40';

    function draw() {
        charts.forEach(c => c.destroy());
        charts = [];
        if (!window.Chart) return;
        const data = JSON.parse(document.getElementById('fpChartData').textContent);
        const states = data.states.map(s => ({ ...s, color: css(s.color) }));
        const pointer = (e, hits) => { e.native.target.style.cursor = hits.length ? 'pointer' : 'default'; };
        const tooltip = { backgroundColor: '#1e293b', padding: 10, cornerRadius: 8, boxPadding: 5, usePointStyle: true };
        Chart.defaults.font.family = "'Segoe UI', Tahoma, Geneva, Verdana, sans-serif";
        Chart.defaults.color = '#64748b';

        const donut = document.getElementById('fpDonut');
        if (donut) {
            const total = states.reduce((sum, s) => sum + s.count, 0);
            charts.push(new Chart(donut, {
                type: 'doughnut',
                data: { labels: states.map(s => s.label), datasets: [{
                    data: states.map(s => s.count),
                    backgroundColor: states.map(s => shade(s.color, s.lit)),
                    borderColor: '#fff', borderWidth: 2, hoverOffset: 4,
                }] },
                options: {
                    cutout: '72%', maintainAspectRatio: false, layout: { padding: 4 }, animation: { duration: 350 },
                    onHover: pointer, onClick: (e, hits) => { if (hits.length) load(states[hits[0].index].url); },
                    plugins: { legend: { display: false }, tooltip: { ...tooltip, callbacks: {
                        label: c => ` ${c.raw} (${Math.round(c.raw * 100 / total)}%)` } } },
                },
            }));
        }

        const months = document.getElementById('fpMonths');
        if (months) {
            // Only the top part of each column gets rounded corners
            const isTop = (m, i) => m && !states.slice(i + 1).some(s => m[s.key] > 0);
            charts.push(new Chart(months, {
                type: 'bar',
                data: { labels: data.months.map(m => m.label), datasets: states.map((s, i) => ({
                    label: s.label, data: data.months.map(m => m[s.key]),
                    backgroundColor: data.months.map(m => shade(s.color, m.lit)),
                    maxBarThickness: 24, borderColor: '#fff', borderWidth: { top: i < states.length - 1 ? 2 : 0 }, borderSkipped: false,
                    borderRadius: c => isTop(data.months[c.dataIndex], i) ? { topLeft: 4, topRight: 4 } : 0,
                })) },
                options: {
                    maintainAspectRatio: false, animation: { duration: 350 }, interaction: { mode: 'index', intersect: false },
                    onHover: pointer, onClick: (e, hits) => { if (hits.length) load(data.months[hits[0].index].url); },
                    scales: {
                        x: { stacked: true, grid: { display: false }, border: { color: '#cbd5e1' }, ticks: { maxRotation: 0, autoSkipPadding: 12 } },
                        y: { stacked: true, beginAtZero: true, border: { display: false }, grid: { color: '#eef2f7' }, ticks: { precision: 0, maxTicksLimit: 6 } },
                    },
                    plugins: { legend: { display: false }, tooltip: { ...tooltip, callbacks: {
                        footer: items => 'Total: ' + items.reduce((sum, i) => sum + i.raw, 0) } } },
                },
            }));
        }
    }

    async function load(url, push = true) {
        request?.abort();
        const mine = request = new AbortController();
        const focused = document.activeElement?.id;
        report.classList.add('is-loading');
        progress.classList.add('on');
        try {
            const res = await fetch(url, { signal: mine.signal, credentials: 'same-origin', headers: { Accept: 'text/html' } });
            const next = new DOMParser().parseFromString(await res.text(), 'text/html').getElementById('fpReport');
            if (!res.ok || !next) throw new Error('Unexpected response');
            charts.forEach(c => c.destroy());
            charts = [];
            report.innerHTML = next.innerHTML;
            if (push) history.pushState({}, '', res.url);
            document.getElementById('fpSlicers').classList.toggle('open', slicersOpen);
            window.novaInitTables?.();
            draw();
            if (focused) document.getElementById(focused)?.focus({ preventScroll: true });
        } catch (error) {
            if (error.name === 'AbortError') return;
            window.location.href = url; // fall back to a normal page load
            return;
        }
        report.classList.remove('is-loading');
        progress.classList.remove('on');
    }

    function applySlicers() {
        const params = new URLSearchParams();
        new FormData(document.getElementById('fpSlicers')).forEach((v, k) => { if (String(v).trim()) params.set(k, String(v).trim()); });
        load(page + '?' + params);
    }

    report.addEventListener('click', e => {
        if (e.target.closest('#fpSlicerToggle')) {
            slicersOpen = document.getElementById('fpSlicers').classList.toggle('open');
            return;
        }
        const link = e.target.closest('a[href]');
        if (!link || e.ctrlKey || e.metaKey || e.shiftKey || new URL(link.href).pathname !== page) return;
        e.preventDefault();
        const paging = link.closest('.pagination');
        load(link.href).then(() => { if (paging) document.getElementById('fpDetails').scrollIntoView({ block: 'start' }); });
    });
    report.addEventListener('submit', e => { e.preventDefault(); applySlicers(); });
    report.addEventListener('change', e => {
        if (!e.target.closest('#fpSlicers')) return;
        // Ignore a year that is still being typed (e.g. 0002)
        if (e.target.type === 'date' && e.target.value && e.target.value < '1900') return;
        applySlicers();
    });
    window.addEventListener('popstate', () => load(window.location.href, false));

    draw();
})();
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('fpEmailForm');
    if (!form) return;
    const boxes = () => Array.from(form.querySelectorAll('input[name="employee_ids[]"]:not(:disabled)'));
    const counter = document.getElementById('fpSelectedCount');
    const refresh = () => { counter.textContent = boxes().filter(b => b.checked).length; };

    form.addEventListener('change', refresh);
    form.querySelectorAll('[data-fp-select]').forEach(link => link.addEventListener('click', function (e) {
        e.preventDefault();
        const mode = this.dataset.fpSelect;
        boxes().forEach(b => {
            if (b.closest('label').style.display === 'none') return;
            b.checked = mode === 'all' || (mode === 'pending' && Number(b.dataset.pending) > 0);
        });
        refresh();
    }));
    document.getElementById('fpRecipientSearch').addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        form.querySelectorAll('.fp-recipients label').forEach(l => {
            l.style.display = !q || l.dataset.name.includes(q) ? '' : 'none';
        });
    });
    form.addEventListener('submit', function (e) {
        if (!boxes().some(b => b.checked)) {
            e.preventDefault();
            alert('Please select at least one focal point to email.');
            return;
        }
        const btn = document.getElementById('fpEmailSubmit');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Sending…';
    });
    refresh();

    @if($emailErrors)
        new bootstrap.Modal(document.getElementById('fpEmailModal')).show();
    @endif
});
</script>
@endsection
