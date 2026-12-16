<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Mail\FocalPointReminder;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Super Admin report: for every activity, who the focal points are, who
 * created it, and whether its participants (Activity Users) have been
 * imported yet — so missing participant lists can be chased with the
 * responsible focal points.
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
        ]);

        $tab   = $request->get('tab') === 'focal_points' ? 'focal_points' : 'activities';
        $today = now()->toDateString();

        // ── Base query: activities + participant counts, with every filter applied ──
        $query = $this->filteredActivities($request, $today);

        // ── KPIs: every filter EXCEPT the participants status, so the cards keep
        //    showing the full imported / not-imported split and act as the switch ──
        $kpiQuery = $this->filteredActivities(new Request($request->except('import_status')), $today);
        $kpiRow = DB::query()->fromSub($kpiQuery, 'f')->selectRaw("
            COUNT(*)                                                         AS total,
            COUNT(*) FILTER (WHERE participants_count > 0)                   AS imported,
            COUNT(*) FILTER (WHERE participants_count = 0)                   AS not_imported,
            COUNT(*) FILTER (WHERE participants_count = 0 AND is_completed)  AS overdue,
            COALESCE(SUM(participants_count), 0)                             AS participants
        ")->first();

        $kpis = [
            'total'        => (int) $kpiRow->total,
            'imported'     => (int) $kpiRow->imported,
            'not_imported' => (int) $kpiRow->not_imported,
            'overdue'      => (int) $kpiRow->overdue,
            'participants' => (int) $kpiRow->participants,
        ];
        $kpis['percent'] = $kpis['total'] > 0 ? (int) round($kpis['imported'] * 100 / $kpis['total']) : 0;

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
                ->orderByRaw('(COALESCE(pc.participants_count, 0) = 0 AND COALESCE(activities.end_date, activities.start_date)::date < ?) DESC', [$today])
                ->orderByDesc('activities.start_date')
                ->paginate($request->get('per_page', 25))
                ->withQueryString();
        }

        // ── Tab 2: one row per focal point over the filtered activities ──
        $focalPointRows = collect();
        if ($tab === 'focal_points') {
            $filtered = DB::query()->fromSub((clone $query)->reorder(), 'f')
                ->select('activity_id', 'participants_count', 'is_completed');

            $focalPointRows = DB::table('activity_focal_points as afp')
                ->joinSub($filtered, 'f', 'f.activity_id', '=', 'afp.activity_id')
                ->join('rp_focalpoints as rf', 'rf.rp_focalpoints_id', '=', 'afp.rp_focalpoints_id')
                ->leftJoin('employees as e', 'e.employee_id', '=', 'rf.employee_id')
                ->whereNull('afp.deleted_at')
                ->groupBy('rf.employee_id', 'e.first_name', 'e.last_name', 'e.email', 'rf.name')
                ->selectRaw("
                    rf.employee_id,
                    COALESCE(NULLIF(TRIM(CONCAT(e.first_name, ' ', e.last_name)), ''), rf.name) AS name,
                    e.email,
                    COUNT(DISTINCT afp.activity_id)                                                         AS activities,
                    COUNT(DISTINCT afp.activity_id) FILTER (WHERE f.participants_count > 0)                 AS imported,
                    COUNT(DISTINCT afp.activity_id) FILTER (WHERE f.participants_count = 0)                 AS not_imported,
                    COUNT(DISTINCT afp.activity_id) FILTER (WHERE f.participants_count = 0 AND f.is_completed) AS overdue
                ")
                ->orderByDesc('overdue')
                ->orderByDesc('not_imported')
                ->orderBy('name')
                ->get()
                ->map(function ($row) {
                    $row->percent = $row->activities > 0 ? (int) round($row->imported * 100 / $row->activities) : 0;
                    return $row;
                });
        }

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

        // Active filter chips (label => query key)
        $activeFilters = $this->activeFilterLabels($request, $focalPointEmployees, $creators);

        // ── Email modal: data focal points (with an email) and how many of their
        //    activities are still missing participants ──
        $emailRecipients = $this->dataFocalPointsWithPending($today);

        return view('reports.focal-points', compact(
            'tab', 'kpis', 'activities', 'focalPointRows',
            'focalPointEmployees', 'creators', 'activeFilters', 'today', 'emailRecipients'
        ));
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
        $counts = DB::table('activity_users')->whereNull('deleted_at')
            ->selectRaw('activity_id, COUNT(*) AS c')->groupBy('activity_id');

        return DB::table('activity_focal_points as afp')
            ->join('rp_focalpoints as rf', 'rf.rp_focalpoints_id', '=', 'afp.rp_focalpoints_id')
            ->join('employees as e', 'e.employee_id', '=', 'rf.employee_id')
            ->join('activities as a', 'a.activity_id', '=', 'afp.activity_id')
            ->leftJoinSub($counts, 'pc', 'pc.activity_id', '=', 'a.activity_id')
            ->whereNull('afp.deleted_at')
            ->whereNull('a.deleted_at')
            ->groupBy('e.employee_id', 'e.first_name', 'e.last_name', 'e.email')
            ->selectRaw("
                e.employee_id,
                TRIM(CONCAT(e.first_name, ' ', e.last_name)) AS name,
                e.email,
                COUNT(DISTINCT a.activity_id) FILTER (WHERE COALESCE(pc.c, 0) = 0) AS pending,
                COUNT(DISTINCT a.activity_id) FILTER (WHERE COALESCE(pc.c, 0) = 0
                    AND COALESCE(a.end_date, a.start_date)::date < ?) AS overdue
            ", [$today])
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
        $counts = DB::table('activity_users')->whereNull('deleted_at')
            ->selectRaw('activity_id, COUNT(*) AS c')->groupBy('activity_id');

        $row = DB::table('activities as a')
            ->leftJoinSub($counts, 'pc', 'pc.activity_id', '=', 'a.activity_id')
            ->whereNull('a.deleted_at')
            ->whereExists(fn ($q) => $q->from('activity_focal_points as afp')
                ->join('rp_focalpoints as rf', 'rf.rp_focalpoints_id', '=', 'afp.rp_focalpoints_id')
                ->whereColumn('afp.activity_id', 'a.activity_id')
                ->whereNull('afp.deleted_at')
                ->where('rf.employee_id', $employeeId))
            ->selectRaw("
                COUNT(*)                                          AS total,
                COUNT(*) FILTER (WHERE COALESCE(pc.c, 0) > 0)     AS imported,
                COUNT(*) FILTER (WHERE COALESCE(pc.c, 0) = 0)     AS missing,
                COUNT(*) FILTER (WHERE COALESCE(pc.c, 0) = 0
                    AND COALESCE(a.end_date, a.start_date)::date < ?) AS overdue,
                COALESCE(SUM(pc.c), 0)                            AS participants
            ", [$today])
            ->first();

        $summary = array_map('intval', (array) $row);
        $summary['percent'] = $summary['total'] > 0 ? (int) round($summary['imported'] * 100 / $summary['total']) : 0;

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
            ->selectRaw('activities.*, (COALESCE(end_date, start_date)::date < ?) AS is_completed', [$today])
            ->orderBy('start_date')
            ->get();
    }

    /**
     * Activities with participant counts and an "is_completed" flag, with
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
            ->selectRaw('(COALESCE(activities.end_date, activities.start_date)::date < ?) AS is_completed', [$today]);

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
                $query->whereRaw('COALESCE(pc.participants_count, 0) > 0');
                break;
            case 'not_imported':
                $query->whereRaw('COALESCE(pc.participants_count, 0) = 0');
                break;
            case 'overdue': // activity finished, participants still missing
                $query->whereRaw('COALESCE(pc.participants_count, 0) = 0')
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
            'imported' => 'Participants imported', 'not_imported' => 'Participants not imported', 'overdue' => 'Needs attention',
        ][$request->import_status] ?? $request->import_status;
        if ($request->filled('focal_point'))   $labels['focal_point'] = 'Focal point: ' . ($name($focalPointEmployees, $request->focal_point) ?? '—');
        if ($request->filled('created_by'))    $labels['created_by'] = 'Created by: ' . ($name($creators, $request->created_by) ?? '—');
        if ($request->filled('start_date'))    $labels['start_date'] = 'From ' . $request->start_date;
        if ($request->filled('end_date'))      $labels['end_date'] = 'To ' . $request->end_date;

        return $labels;
    }
}
