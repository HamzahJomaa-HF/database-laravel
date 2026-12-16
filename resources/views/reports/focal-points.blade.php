@extends('layouts.app')

@section('title', 'Focal Points & Participants')

@section('styles')
<style>
    :root {
        --fp-primary: #4f46e5;
        --fp-primary-soft: #eef2ff;
        --fp-ink: #0f172a;
        --fp-body: #334155;
        --fp-muted: #64748b;
        --fp-line: #e2e8f0;
        --fp-bg-soft: #f8fafc;
        --fp-green: #059669;  --fp-green-soft: #ecfdf5;
        --fp-amber: #d97706;  --fp-amber-soft: #fffbeb;
        --fp-red: #dc2626;    --fp-red-soft: #fef2f2;
    }

    .fp-page { color: var(--fp-body); }

    /* ── Header ───────────────────────────────── */
    .fp-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1.5rem; margin-bottom: 1.75rem; }
    .fp-header .icon { width: 48px; height: 48px; border-radius: 14px; background: var(--fp-primary-soft); color: var(--fp-primary); display: flex; align-items: center; justify-content: center; font-size: 1.4rem; }
    .fp-header h4 { color: var(--fp-ink); font-weight: 700; margin: 0; letter-spacing: -.01em; }
    .fp-header .sub { color: var(--fp-muted); font-size: .875rem; }
    .fp-email-btn { border-radius: 10px; font-weight: 600; padding: .55rem 1.1rem; }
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

    /* ── Stat cards ───────────────────────────── */
    .fp-stat { display: flex; align-items: center; gap: 1rem; height: 100%; background: #fff; border: 1px solid var(--fp-line); border-radius: 14px; padding: 1.1rem 1.25rem; text-decoration: none; color: inherit; transition: all .18s ease; }
    .fp-stat:hover { border-color: #cbd5e1; box-shadow: 0 8px 24px -12px rgba(15, 23, 42, .18); transform: translateY(-1px); color: inherit; }
    .fp-stat.active { border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-soft); }
    .fp-stat .tile { width: 44px; height: 44px; border-radius: 12px; background: var(--accent-soft); color: var(--accent); display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0; }
    .fp-stat .value { font-size: 1.6rem; font-weight: 700; color: var(--fp-ink); line-height: 1.1; }
    .fp-stat .label { font-size: .8rem; color: var(--fp-muted); }

    /* ── Main card ────────────────────────────── */
    .fp-card { background: #fff; border: 1px solid var(--fp-line); border-radius: 16px; overflow: hidden; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }

    .fp-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; padding: 0 1.25rem; border-bottom: 1px solid var(--fp-line); }
    .fp-tabs { display: flex; gap: 1.75rem; }
    .fp-tabs a { display: inline-flex; align-items: center; gap: .45rem; padding: 1rem 0 .9rem; color: var(--fp-muted); font-weight: 600; font-size: .9rem; text-decoration: none; border-bottom: 2px solid transparent; }
    .fp-tabs a:hover { color: var(--fp-ink); }
    .fp-tabs a.active { color: var(--fp-primary); border-bottom-color: var(--fp-primary); }
    .fp-tabs .count { background: var(--fp-bg-soft); color: var(--fp-muted); border-radius: 99px; font-size: .72rem; padding: .05rem .5rem; }
    .fp-tabs a.active .count { background: var(--fp-primary-soft); color: var(--fp-primary); }

    .fp-filter-toggle { display: inline-flex; align-items: center; gap: .45rem; background: #fff; border: 1px solid var(--fp-line); border-radius: 10px; padding: .45rem .85rem; font-size: .85rem; font-weight: 600; color: var(--fp-body); transition: all .15s; }
    .fp-filter-toggle:hover { border-color: #cbd5e1; color: var(--fp-ink); }
    .fp-filter-toggle:not(.collapsed) { border-color: var(--fp-primary); color: var(--fp-primary); background: var(--fp-primary-soft); }
    .fp-filter-toggle.has-filters { color: var(--fp-primary); border-color: #c7d2fe; }
    .fp-filter-toggle .badge-count { background: var(--fp-primary); color: #fff; border-radius: 99px; font-size: .7rem; padding: .05rem .45rem; }
    .fp-filter-toggle .chevron { font-size: .75rem; transition: transform .2s; }
    .fp-filter-toggle:not(.collapsed) .chevron { transform: rotate(180deg); }

    .fp-filters { background: var(--fp-bg-soft); border-bottom: 1px solid var(--fp-line); padding: 1rem 1.25rem; }
    .fp-filters .form-control, .fp-filters .form-select { font-size: .85rem; border-color: var(--fp-line); border-radius: 10px; }
    .fp-filters .form-control:focus, .fp-filters .form-select:focus { border-color: var(--fp-primary); box-shadow: 0 0 0 3px var(--fp-primary-soft); }
    .fp-filters .input-group-text { background: #fff; border-color: var(--fp-line); border-radius: 10px 0 0 10px; color: var(--fp-muted); }
    .fp-filters .btn { border-radius: 10px; font-size: .85rem; font-weight: 600; }
    .fp-filters .btn-primary { background: var(--fp-primary); border-color: var(--fp-primary); }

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

<div class="container-fluid py-4 fp-page">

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
        <div class="d-flex align-items-center gap-3">
            <div class="icon"><i class="bi bi-people"></i></div>
            <div>
                <h4>Focal Points &amp; Participants</h4>
                <div class="sub">Participant import status for each activity, and the data focal points responsible for it.</div>
            </div>
        </div>
        <button type="button" class="btn btn-primary fp-email-btn" data-bs-toggle="modal" data-bs-target="#fpEmailModal">
            <i class="bi bi-envelope me-1"></i> Email focal points
        </button>
    </div>

    {{-- ── Summary cards (click to filter) ───────────────── --}}
    <div class="row g-3 mb-4">
        @foreach([
            [null,           'Total activities',      $kpis['total'],        'bi-calendar3',          '#4f46e5', '#eef2ff'],
            ['imported',     'Participants imported', $kpis['imported'],     'bi-check2-circle',      '#059669', '#ecfdf5'],
            ['not_imported', 'Not imported yet',      $kpis['not_imported'], 'bi-hourglass-split',    '#d97706', '#fffbeb'],
            ['overdue',      'Overdue',               $kpis['overdue'],      'bi-exclamation-circle', '#dc2626', '#fef2f2'],
        ] as [$key, $label, $value, $icon, $accent, $soft])
            <div class="col-6 col-xl-3">
                <a href="{{ $urlWith(['import_status' => $key]) }}"
                   class="fp-stat {{ $status === $key ? 'active' : '' }}"
                   style="--accent: {{ $accent }}; --accent-soft: {{ $soft }};">
                    <div class="tile"><i class="bi {{ $icon }}"></i></div>
                    <div>
                        <div class="value">{{ number_format($value) }}</div>
                        <div class="label">
                            {{ $label }}
                            @if($key === 'overdue')<span class="d-none d-md-inline"> · activity ended</span>@endif
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="fp-card">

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
            <div class="d-flex align-items-center gap-3">
                @if(!empty($activeFilters))
                    <a href="{{ route('reports.focal-points', ['tab' => $tab]) }}" class="small text-decoration-none text-muted">
                        <i class="bi bi-x-circle me-1"></i>Clear
                    </a>
                @endif
                <button type="button" class="fp-filter-toggle collapsed {{ !empty($activeFilters) ? 'has-filters' : '' }}"
                        data-bs-toggle="collapse" data-bs-target="#fpFilters" aria-expanded="false" aria-controls="fpFilters">
                    <i class="bi bi-sliders"></i> Filters
                    @if(!empty($activeFilters))<span class="badge-count">{{ count($activeFilters) }}</span>@endif
                    <i class="bi bi-chevron-down chevron"></i>
                </button>
            </div>
        </div>

        {{-- ── Filters ───────────────────────────────────── --}}
        <div class="collapse" id="fpFilters">
        <form method="GET" action="{{ route('reports.focal-points') }}" class="fp-filters">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="row g-2 align-items-center">
                <div class="col-xl-3 col-md-6">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search activity…">
                    </div>
                </div>
                <div class="col-xl-2 col-md-6">
                    <select name="import_status" class="form-select">
                        <option value="">All participants</option>
                        <option value="imported"     {{ $status === 'imported' ? 'selected' : '' }}>Imported</option>
                        <option value="not_imported" {{ $status === 'not_imported' ? 'selected' : '' }}>Not imported</option>
                        <option value="overdue"      {{ $status === 'overdue' ? 'selected' : '' }}>Overdue</option>
                    </select>
                </div>
                <div class="col-xl-2 col-md-6">
                    <select name="focal_point" class="form-select">
                        <option value="">All data focal points</option>
                        @foreach($focalPointEmployees as $emp)
                            <option value="{{ $emp->employee_id }}" {{ request('focal_point') == $emp->employee_id ? 'selected' : '' }}>{{ $emp->first_name }} {{ $emp->last_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-xl-2 col-md-6">
                    <select name="created_by" class="form-select">
                        <option value="">Created by anyone</option>
                        @foreach($creators as $emp)
                            <option value="{{ $emp->employee_id }}" {{ request('created_by') == $emp->employee_id ? 'selected' : '' }}>{{ $emp->first_name }} {{ $emp->last_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-xl-2 col-md-8">
                    <div class="input-group">
                        <input type="date" name="start_date" value="{{ request('start_date') }}" class="form-control" title="From date">
                        <input type="date" name="end_date" value="{{ request('end_date') }}" class="form-control" title="To date">
                    </div>
                </div>
                <div class="col-xl-1 col-md-4">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i>Apply</button>
                </div>
            </div>
            @if($errors->any())
                <div class="text-danger small mt-2"><i class="bi bi-exclamation-circle me-1"></i>{{ $errors->first() }}</div>
            @endif
        </form>
        </div>

        {{-- ── By activity ───────────────────────────────── --}}
        @if($tab === 'activities')
            <div class="table-responsive">
                <table class="table fp-table">
                    <thead>
                        <tr>
                            <th style="width: 34%">Activity</th>
                            <th>Date</th>
                            <th>Data focal points</th>
                            <th>Created by</th>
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
                                    @if($implName || $repName)
                                        <div class="fp-roles">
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
                                    @if($creatorName)
                                        <div class="fp-person">
                                            <span class="fp-avatar" style="background:#f1f5f9;color:#475569">{{ $initials($creatorName) }}</span>
                                            <span class="name">{{ $creatorName }}</span>
                                        </div>
                                    @else
                                        <span class="fp-meta">Not recorded</span>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    @if($activity->participants_count > 0)
                                        <a href="{{ route('activity-users.index', ['activity_search' => $activity->activity_title_en ?: $activity->activity_title_ar]) }}"
                                           class="fp-status ok" title="View participants">
                                            {{ number_format($activity->participants_count) }} imported
                                        </a>
                                        <div class="fp-meta mt-1 ps-1">{{ $activity->attended_count }} attended</div>
                                    @elseif($ended)
                                        <span class="fp-status late">Overdue</span>
                                    @else
                                        <span class="fp-status pending">Not imported</span>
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
                            <th style="width: 20%">Completion</th>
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
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="fp-bar flex-grow-1"><span class="{{ $barClass($row->percent) }}" style="width: {{ $row->percent }}%"></span></div>
                                        <span class="small fw-semibold" style="min-width: 36px; color: var(--fp-ink)">{{ $row->percent }}%</span>
                                    </div>
                                </td>
                                <td class="text-end">
                                    @if($row->employee_id)
                                        <a href="{{ $urlWith(['tab' => 'activities', 'focal_point' => $row->employee_id]) }}"
                                           class="btn btn-sm btn-light" style="border-radius: 8px; font-weight: 600;">
                                            View <i class="bi bi-arrow-right-short"></i>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7"><div class="fp-empty"><i class="bi bi-person-badge"></i>No data focal points for these activities.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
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
