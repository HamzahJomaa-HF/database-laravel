<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Mail\FocalPointReminder;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Super Admin report: for every activity, who the focal points are, who
 * created it, and whether its participants (Activity Users) have been
 * imported yet. "Imported" means at least one Activity User, whether added one
 * by one or by bulk import. "Overdue" means the activity has ended. Activities
 * marked "No data" (contains_data = false) expect no participants, so they never
 * count as not imported or overdue.
 *
 * Two views of the same (filtered) activities:
 *  - tab=activities    one row per activity
 *  - tab=focal_points  one row per focal point, with their import progress
 */
class FocalPointReportController extends Controller
{
    public function index(Request $request)
    {
        /** @var Employee|null $viewer */
        $viewer = Auth::guard('employee')->user();
        abort_unless($viewer && $viewer->isSuperAdmin(), 403, 'This page is available to Super Admins only.');

        $request->validate([
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date|after_or_equal:start_date',
            'month'      => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ]);

        $tab   = $request->get('tab') === 'focal_points' ? 'focal_points' : 'activities';
        $today = now()->toDateString();

        // ── Base query: activities + participant counts, with every filter applied ──
        $query = $this->filteredActivities($request, $today);

        // ── KPIs: every filter EXCEPT the participants status, so the cards keep
        //    showing the full imported / not-imported split and act as the switch ──
        $kpiQuery = $this->filteredActivities(new Request($request->except('import_status')), $today);
        $kpiRow = DB::query()->fromSub($kpiQuery, 'f')->selectRaw("
            COALESCE(SUM(participants_count), 0) AS participants,
        " . self::SPLIT)->first();

        $kpis = [
            'total'        => (int) $kpiRow->total,
            'imported'     => (int) $kpiRow->imported,
            'not_imported' => (int) $kpiRow->not_ended + (int) $kpiRow->overdue,
            'not_ended'    => (int) $kpiRow->not_ended,
            'overdue'      => (int) $kpiRow->overdue,
            'no_data'      => (int) $kpiRow->no_data,
            'participants' => (int) $kpiRow->participants,
        ];
        // Completion is measured over the activities that should have data
        $kpis['expected'] = $kpis['total'] - $kpis['no_data'];
        $kpis['percent']  = $this->percent($kpis['imported'], $kpis['expected']);

        // ── Tab 1: activities (paginated) ──
        $activities = null;
        if ($tab === 'activities') {
            $activities = $query
                ->with([
                    'creator:employee_id,first_name,last_name',
                    'implementationFocalPoints:employee_id,first_name,last_name',
                    'reportingFocalPoints:employee_id,first_name,last_name',
                    'focalPoints' => fn ($q) => $q->whereNull('activity_focal_points.deleted_at')
                        ->with('employee:employee_id,first_name,last_name,email'),
                ])
                // Needs attention first: finished activities with no participants imported
                ->orderByRaw('(' . self::STATE . " = 'overdue') DESC", [$today])
                ->orderByDesc('activities.start_date')
                ->paginate($request->get('per_page', 25))
                ->withQueryString();
        }

        // ── Tab 2: one row per focal point over the filtered activities ──
        $focalPointRows = collect();
        if ($tab === 'focal_points') {
            $focalPointRows = $this->focalPointRows($query);
        }

        // ── Charts: each one ignores its own filter, so the other bars stay
        //    visible (dimmed) and can be clicked to switch the selection ──
        $charts = [
            'months'       => $this->monthlySplit($this->filteredActivities(new Request($request->except('month')), $today)),
            'types'        => $this->typeSplit($this->filteredActivities(new Request($request->except('activity_type')), $today)),
            'focal_points' => $this->focalPointRows($this->filteredActivities(new Request($request->except('focal_point')), $today)),
        ];

        // ── Dropdowns ──
        $focalPointEmployees = Employee::whereIn('employee_id', DB::table('rp_focalpoints')
                ->join('activity_focal_points', 'activity_focal_points.rp_focalpoints_id', '=', 'rp_focalpoints.rp_focalpoints_id')
                ->whereNull('activity_focal_points.deleted_at')
                ->whereNotNull('rp_focalpoints.employee_id')
                ->select('rp_focalpoints.employee_id'))
            ->orderBy('first_name')
            ->get(['employee_id', 'first_name', 'last_name']);

        $creators = Employee::whereIn('employee_id', Activity::whereNotNull('created_by')->select('created_by'))
            ->orderBy('first_name')
            ->get(['employee_id', 'first_name', 'last_name']);

        $activityTypes = Activity::whereNotNull('activity_type')->where('activity_type', '<>', '')
            ->distinct()->orderBy('activity_type')->pluck('activity_type');

        // Active filter chips (label => query key)
        $activeFilters = $this->activeFilterLabels($request, $focalPointEmployees, $creators);

        // ── Email modal: data focal points (with an email) and how many of their
        //    activities are still missing participants ──
        $emailRecipients = $this->dataFocalPointsWithPending($today);

        return view('reports.focal-points', compact(
            'tab', 'kpis', 'activities', 'focalPointRows',
            'focalPointEmployees', 'creators', 'activityTypes', 'activeFilters', 'today', 'emailRecipients', 'charts'
        ));
    }

    /**
     * The one state each activity is in. Needs "activities" and the participant
     * counts joined as "pc"; the single binding is today's date.
     */
    private const STATE = "(CASE
        WHEN COALESCE(pc.participants_count, 0) > 0 THEN 'imported'
        WHEN activities.contains_data = false THEN 'no_data'
        WHEN COALESCE(activities.end_date, activities.start_date)::date < ? THEN 'overdue'
        ELSE 'not_ended' END)";

    /** Columns counting every state (they add up to the total). */
    private const SPLIT = "
        COUNT(*)                                             AS total,
        COUNT(*) FILTER (WHERE import_state = 'imported')    AS imported,
        COUNT(*) FILTER (WHERE import_state = 'not_ended')   AS not_ended,
        COUNT(*) FILTER (WHERE import_state = 'overdue')     AS overdue,
        COUNT(*) FILTER (WHERE import_state = 'no_data')     AS no_data
    ";

    private function percent(int $part, int $whole): int
    {
        return $whole > 0 ? (int) round($part * 100 / $whole) : 0;
    }

    /** Participants entered per activity. */
    private function participantCounts()
    {
        return DB::table('activity_users')->whereNull('deleted_at')
            ->selectRaw('activity_id, COUNT(*) AS participants_count')->groupBy('activity_id');
    }

    /** Activities per start month, with empty months filled in (latest 24 months). */
    private function monthlySplit($query)
    {
        $rows = DB::query()->fromSub($query, 'f')->whereNotNull('start_date')
            ->selectRaw("to_char(start_date, 'YYYY-MM') AS bucket," . self::SPLIT)
            ->groupBy('bucket')->orderBy('bucket')->get()->keyBy('bucket');

        if ($rows->isEmpty()) {
            return collect();
        }

        $last  = Carbon::createFromFormat('!Y-m', $rows->keys()->last());
        $month = Carbon::createFromFormat('!Y-m', $rows->keys()->first())->max($last->copy()->subMonths(23));

        $months = collect();
        for (; $month <= $last; $month = $month->copy()->addMonth()) {
            $row = $rows->get($month->format('Y-m'));
            $months->push([
                'key'       => $month->format('Y-m'),
                'label'     => $month->format('M Y'),
                'imported'  => (int) ($row->imported ?? 0),
                'not_ended' => (int) ($row->not_ended ?? 0),
                'overdue'   => (int) ($row->overdue ?? 0),
                'no_data'   => (int) ($row->no_data ?? 0),
            ]);
        }

        return $months;
    }

    /** Activities per activity type, biggest first. */
    private function typeSplit($query)
    {
        return DB::query()->fromSub($query, 'f')
            ->selectRaw("NULLIF(activity_type, '') AS name," . self::SPLIT)
            ->groupByRaw("NULLIF(activity_type, '')")
            ->orderByDesc('total')->orderBy('name')->get();
    }

    /** One row per data focal point over the given activities, most overdue first. */
    private function focalPointRows($query)
    {
        $filtered = DB::query()->fromSub((clone $query)->reorder(), 'f')
            ->select('activity_id', 'import_state');

        return DB::table('activity_focal_points as afp')
            ->joinSub($filtered, 'f', 'f.activity_id', '=', 'afp.activity_id')
            ->join('rp_focalpoints as rf', 'rf.rp_focalpoints_id', '=', 'afp.rp_focalpoints_id')
            ->leftJoin('employees as e', 'e.employee_id', '=', 'rf.employee_id')
            ->whereNull('afp.deleted_at')
            ->groupBy('rf.employee_id', 'e.first_name', 'e.last_name', 'e.email')
            // Names only separate people who are not linked to an employee
            ->groupByRaw('CASE WHEN rf.employee_id IS NULL THEN rf.name END')
            ->selectRaw("
                rf.employee_id,
                COALESCE(NULLIF(TRIM(CONCAT(e.first_name, ' ', e.last_name)), ''), MIN(rf.name)) AS name,
                e.email,
                COUNT(DISTINCT afp.activity_id)                                                              AS activities,
                COUNT(DISTINCT afp.activity_id) FILTER (WHERE f.import_state = 'imported')                   AS imported,
                COUNT(DISTINCT afp.activity_id) FILTER (WHERE f.import_state IN ('not_ended', 'overdue'))    AS not_imported,
                COUNT(DISTINCT afp.activity_id) FILTER (WHERE f.import_state = 'overdue')                    AS overdue,
                COUNT(DISTINCT afp.activity_id) FILTER (WHERE f.import_state = 'no_data')                    AS no_data
            ")
            ->orderByDesc('overdue')
            ->orderByDesc('not_imported')
            ->orderBy('name')
            ->get()
            ->map(function ($row) {
                $row->percent = $this->percent((int) $row->imported, $row->imported + $row->not_imported);
                return $row;
            });
    }

    /**
     * Email the selected data focal points. Optionally appends to each email
     * the list of their activities that still have no participants imported.
     */
    public function email(Request $request)
    {
        /** @var Employee|null $viewer */
        $viewer = Auth::guard('employee')->user();
        abort_unless($viewer && $viewer->isSuperAdmin(), 403, 'This page is available to Super Admins only.');

        $data = $request->validate([
            'employee_ids'       => 'required|array|min:1',
            'employee_ids.*'     => 'uuid|exists:employees,employee_id',
            'subject'            => 'required|string|max:200',
            'message'            => 'required|string|max:5000',
            'include_activities' => 'nullable|boolean',
            'cc'                 => 'nullable|string|max:1000',
            'cc_me'              => 'nullable|boolean',
        ], [
            'employee_ids.required' => 'Please select at least one focal point to email.',
        ]);

        // CC: comma / semicolon / space separated addresses (+ optionally the sender)
        $cc = collect(preg_split('/[\s,;]+/', (string) ($data['cc'] ?? ''), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($e) => strtolower(trim($e)));
        $invalidCc = $cc->reject(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL));
        if ($invalidCc->isNotEmpty()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'cc' => 'Invalid CC email address: ' . $invalidCc->implode(', '),
            ]);
        }
        if ($request->boolean('cc_me') && $viewer->email) {
            $cc->push(strtolower($viewer->email));
        }
        $cc = $cc->unique()->values();

        $today       = now()->toDateString();
        $withList    = $request->boolean('include_activities');
        $senderName  = trim($viewer->first_name . ' ' . $viewer->last_name);
        $employees   = Employee::whereIn('employee_id', $data['employee_ids'])->get();

        // Mail transport from the server .env (online: microsoft-graph via no-reply@)
        $mailer = config('activities.notifications.mailer');

        $sent = 0;
        $failed = [];
        foreach ($employees as $employee) {
            $name = trim($employee->first_name . ' ' . $employee->last_name);
            if (empty($employee->email)) {
                $failed[] = "{$name} (no email)";
                continue;
            }

            $pending = $withList ? $this->pendingActivitiesFor($employee->employee_id, $today) : collect();
            $summary = $this->summaryFor($employee->employee_id, $today);
            $ccFor   = $cc->reject(fn ($e) => $e === strtolower($employee->email))->all();

            try {
                $mail = Mail::mailer($mailer)->to($employee->email);
                if ($ccFor) {
                    $mail->cc($ccFor);
                }
                $mail->send(new FocalPointReminder(
                    $data['subject'], $data['message'], $name, $senderName, $pending, $summary
                ));
                $sent++;
            } catch (\Throwable $e) {
                Log::error('Focal point reminder email failed', ['employee_id' => $employee->employee_id, 'error' => $e->getMessage()]);
                $failed[] = $name;
            }
        }

        $back = redirect()->back();
        if ($sent > 0) {
            $msg = "Email sent to {$sent} focal point" . ($sent === 1 ? '' : 's') . '.';
            if (in_array($mailer, ['log', 'array'], true)) {
                // Local machines: nothing leaves the server, it is only written to the log
                $msg .= " (Mail driver is \"{$mailer}\" on this server, so the email was written to the log, not delivered.)";
            }
            $back->with('success', $msg);
        }
        if ($failed) {
            $back->with('error', 'Could not email: ' . implode(', ', $failed) . '.');
        }
        return $back;
    }

    /**
     * Every employee linked as a data focal point, with how many of their
     * activities have no participants imported (and how many of those are finished).
     */
    private function dataFocalPointsWithPending(string $today)
    {
        return DB::table('activity_focal_points as afp')
            ->join('rp_focalpoints as rf', 'rf.rp_focalpoints_id', '=', 'afp.rp_focalpoints_id')
            ->join('employees as e', 'e.employee_id', '=', 'rf.employee_id')
            ->join('activities', 'activities.activity_id', '=', 'afp.activity_id')
            ->leftJoinSub($this->participantCounts(), 'pc', 'pc.activity_id', '=', 'activities.activity_id')
            ->whereNull('afp.deleted_at')
            ->whereNull('activities.deleted_at')
            ->groupBy('e.employee_id', 'e.first_name', 'e.last_name', 'e.email')
            ->selectRaw("
                e.employee_id,
                TRIM(CONCAT(e.first_name, ' ', e.last_name)) AS name,
                e.email,
                COUNT(DISTINCT activities.activity_id) FILTER (WHERE " . self::STATE . " IN ('not_ended', 'overdue')) AS pending,
                COUNT(DISTINCT activities.activity_id) FILTER (WHERE " . self::STATE . " = 'overdue') AS overdue
            ", [$today, $today])
            ->orderByDesc('overdue')
            ->orderByDesc('pending')
            ->orderBy('name')
            ->get();
    }

    /**
     * Participant import summary over every activity where this employee is a data focal point.
     *
     * @return array{total:int, imported:int, missing:int, overdue:int, participants:int, percent:int}
     */
    private function summaryFor(string $employeeId, string $today): array
    {
        $states = DB::table('activities')
            ->leftJoinSub($this->participantCounts(), 'pc', 'pc.activity_id', '=', 'activities.activity_id')
            ->whereNull('activities.deleted_at')
            ->whereExists(fn ($q) => $q->from('activity_focal_points as afp')
                ->join('rp_focalpoints as rf', 'rf.rp_focalpoints_id', '=', 'afp.rp_focalpoints_id')
                ->whereColumn('afp.activity_id', 'activities.activity_id')
                ->whereNull('afp.deleted_at')
                ->where('rf.employee_id', $employeeId))
            ->selectRaw(self::STATE . ' AS import_state, COALESCE(pc.participants_count, 0) AS participants_count', [$today]);

        $row = DB::query()->fromSub($states, 's')
            ->selectRaw('COALESCE(SUM(participants_count), 0) AS participants, ' . self::SPLIT)->first();

        // "No data" activities have nothing to import, so they are left out
        $summary = [
            'total'        => $row->total - $row->no_data,
            'imported'     => (int) $row->imported,
            'missing'      => $row->not_ended + $row->overdue,
            'overdue'      => (int) $row->overdue,
            'participants' => (int) $row->participants,
        ];
        $summary['percent'] = $this->percent($summary['imported'], $summary['total']);

        return $summary;
    }

    /** Activities where this employee is a data focal point and no participants are imported. */
    private function pendingActivitiesFor(string $employeeId, string $today)
    {
        return Activity::query()
            ->whereHas('focalPoints', fn ($q) => $q->whereNull('activity_focal_points.deleted_at')
                ->where('rp_focalpoints.employee_id', $employeeId))
            ->whereNotExists(fn ($q) => $q->from('activity_users')
                ->whereColumn('activity_users.activity_id', 'activities.activity_id')
                ->whereNull('activity_users.deleted_at'))
            ->where(fn ($q) => $q->whereNull('contains_data')->orWhere('contains_data', true))
            ->selectRaw('activities.*, (COALESCE(end_date, start_date)::date < ?) AS is_completed', [$today])
            ->orderBy('start_date')
            ->get();
    }

    /**
     * Activities with participant counts and their import state, with
     * every filter from the request applied.
     */
    private function filteredActivities(Request $request, string $today)
    {
        $participantCounts = DB::table('activity_users')
            ->whereNull('deleted_at')
            ->selectRaw('activity_id, COUNT(*) AS participants_count, '
                . 'COUNT(*) FILTER (WHERE attended = true) AS attended_count, '
                . 'COUNT(*) FILTER (WHERE invited = true) AS invited_count')
            ->groupBy('activity_id');

        $query = Activity::query()
            ->leftJoinSub($participantCounts, 'pc', 'pc.activity_id', '=', 'activities.activity_id')
            ->select('activities.*')
            ->selectRaw('COALESCE(pc.participants_count, 0) AS participants_count')
            ->selectRaw('COALESCE(pc.attended_count, 0) AS attended_count')
            ->selectRaw('COALESCE(pc.invited_count, 0) AS invited_count')
            ->selectRaw(self::STATE . ' AS import_state', [$today]);

        if ($request->filled('search')) {
            foreach (preg_split('/\s+/', trim($request->search), -1, PREG_SPLIT_NO_EMPTY) as $word) {
                $query->where(function ($q) use ($word) {
                    $q->where('activities.activity_title_en', 'ilike', "%{$word}%")
                      ->orWhere('activities.activity_title_ar', 'ilike', "%{$word}%");
                });
            }
        }

        switch ($request->import_status) {
            case 'imported':
            case 'not_ended': // still running or upcoming, participants not entered yet
            case 'overdue':   // activity finished, participants still missing
            case 'no_data':   // marked as having no data to import
                $query->whereRaw(self::STATE . ' = ?', [$today, $request->import_status]);
                break;
            case 'not_imported':
                $query->whereRaw(self::STATE . " IN ('not_ended', 'overdue')", [$today]);
                break;
            case 'overdue_imported': // activity finished, participants entered
                $query->whereRaw(self::STATE . " = 'imported'", [$today])
                      ->whereRaw('COALESCE(activities.end_date, activities.start_date)::date < ?', [$today]);
                break;
        }

        if ($request->filled('focal_point')) {
            $query->whereHas('focalPoints', function ($q) use ($request) {
                $q->whereNull('activity_focal_points.deleted_at')
                  ->where('rp_focalpoints.employee_id', $request->focal_point);
            });
        }

        if ($request->filled('created_by')) {
            $query->where('activities.created_by', $request->created_by);
        }

        if ($request->filled('activity_type')) {
            $query->where('activities.activity_type', $request->activity_type);
        }

        if ($request->filled('month')) {
            $query->whereRaw("to_char(activities.start_date, 'YYYY-MM') = ?", [$request->month]);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('activities.start_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereRaw('COALESCE(activities.end_date, activities.start_date)::date <= ?', [$request->end_date]);
        }

        return $query;
    }

    /**
     * Human-readable labels for the filters currently applied.
     *
     * @return array<string, string> query key => label
     */
    private function activeFilterLabels(Request $request, $focalPointEmployees, $creators): array
    {
        $labels = [];
        $name = fn ($list, $id) => optional($list->firstWhere('employee_id', $id), fn ($e) => trim("{$e->first_name} {$e->last_name}"));

        if ($request->filled('search'))        $labels['search'] = 'Title: "' . $request->search . '"';
        if ($request->filled('import_status')) $labels['import_status'] = [
            'imported' => 'Imported', 'not_imported' => 'Not imported',
            'not_ended' => 'Not ended · Not imported',
            'overdue_imported' => 'Overdue · Imported', 'overdue' => 'Overdue · Not imported',
            'no_data' => 'No data',
        ][$request->import_status] ?? $request->import_status;
        if ($request->filled('focal_point'))   $labels['focal_point'] = 'Focal point: ' . ($name($focalPointEmployees, $request->focal_point) ?? '—');
        if ($request->filled('created_by'))    $labels['created_by'] = 'Created by: ' . ($name($creators, $request->created_by) ?? '—');
        if ($request->filled('activity_type')) $labels['activity_type'] = 'Type: ' . $request->activity_type;
        if ($request->filled('month'))         $labels['month'] = 'Month: ' . Carbon::createFromFormat('!Y-m', $request->month)->format('M Y');
        if ($request->filled('start_date'))    $labels['start_date'] = 'From ' . $request->start_date;
        if ($request->filled('end_date'))      $labels['end_date'] = 'To ' . $request->end_date;

        return $labels;
    }
}
