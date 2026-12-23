<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Activity;
use App\Models\RpComponent;
use App\Models\RpActivity;
use App\Models\RpAction;
use App\Models\ActionPlan; 
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Program;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\RpActivityMapping;
use App\Models\Portfolio;
use App\Models\PortfolioActivity;
use App\Exports\ActivitiesExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use App\Mail\ActivityFocalPointAssigned;
use App\Mail\ActivitySupportRequested;
use App\Services\ActivityCalendarService;
use App\Support\Venues;
use Illuminate\Validation\Rule;

class ActivityController extends Controller
{
    private const SCHEDULE_ATTRIBUTES = [
        'schedule_days'              => 'days',
        'schedule_days.*.date'       => 'date of day :position',
        'schedule_days.*.start_time' => 'start time of day :position',
        'schedule_days.*.end_time'   => 'end time of day :position',
    ];

    private const SCHEDULE_MESSAGES = [
        'end_time.after'                           => 'The end time must be after the start time.',
        'schedule_days.required'                   => 'Please add at least 2 days.',
        'schedule_days.min'                        => 'A multi-day activity needs at least 2 days.',
        'schedule_days.*.date.required'            => 'Day :position: the date is required.',
        'schedule_days.*.date.distinct'            => 'Day :position: this date is used more than once.',
        'schedule_days.*.start_time.required_with' => 'Day :position: enter the start time too.',
        'schedule_days.*.end_time.required_with'   => 'Day :position: enter the end time too.',
        'schedule_days.*.end_time.after'           => 'Day :position: the end time must be after the start time.',
    ];

    /** Validation for the 3 schedule options (see activities/partials/schedule-fields). */
    private function scheduleRules(Request $request): array
    {
        $rules = ['schedule_type' => 'nullable|in:dates,datetime,multi_day'];

        if ($request->schedule_type === 'multi_day') {
            return $rules + [
                'schedule_days'              => 'required|array|min:2|max:60',
                'schedule_days.*.date'       => 'required|date_format:Y-m-d|distinct',
                'schedule_days.*.start_time' => 'nullable|date_format:H:i|required_with:schedule_days.*.end_time',
                'schedule_days.*.end_time'   => 'nullable|date_format:H:i|required_with:schedule_days.*.start_time|after:schedule_days.*.start_time',
            ];
        }

        $rules += [
            'start_date' => 'required|date',
            'end_date'   => 'nullable|date|after_or_equal:start_date',
        ];

        if ($request->schedule_type === 'datetime') {
            $rules += [
                'start_time' => 'required|date_format:H:i',
                'end_time'   => 'required|date_format:H:i|after:start_time',
            ];
        }

        return $rules;
    }

    /**
     * Complete the validated data with every schedule column, clearing those of
     * the options not chosen. For a multi-day activity start_date / end_date are
     * its first and last day, so filters, reports and reminders keep working.
     */
    private function withSchedule(array $validated): array
    {
        $type = $validated['schedule_type'] ?? 'dates';
        $schedule = [
            'schedule_type' => $type,
            'start_time'    => $type === 'datetime' ? $validated['start_time'] : null,
            'end_time'      => $type === 'datetime' ? $validated['end_time'] : null,
            'schedule_days' => null,
        ];

        if ($type === 'multi_day') {
            $days = collect($validated['schedule_days'])->sortBy('date')->values();
            $schedule['schedule_days'] = $days->map(fn ($day) => [
                'date'       => $day['date'],
                'start_time' => $day['start_time'] ?? null,
                'end_time'   => $day['end_time'] ?? null,
            ])->all();
            $schedule['start_date'] = $days->first()['date'];
            $schedule['end_date'] = $days->last()['date'];
        }

        return array_merge($validated, $schedule);
    }

    /**
     * Display a listing of activities.
     */
    public function index(Request $request)
    {
        $request->validate([
            'start_date_from' => 'nullable|date',
            'end_date_to' => 'nullable|date|after_or_equal:start_date_from',
            'contains_data' => 'nullable|in:0,1,unset',
        ]);

        // Start query
        $query = Activity::query();

        // Scope activities to the logged-in employee's own focal-point assignments,
        // unless they can see all Activities records (admin/super admin, or a role
        // granted 'full' access to the Activities module).
        $employee = Auth::guard('employee')->user();
        $query->visibleTo($employee);

        // Check if any search parameters exist
        $hasSearch = $request->anyFilled([
            'title',
            'activity_type',
            'venue',
            'parent_venue',
            'status',
            'start_date_from',
            'end_date_to',
            'contains_data'
        ]);

        // Apply filters
        if ($request->filled('title')) {
            $query->where(function ($q) use ($request) {
                $q->where('activity_title_en', 'ilike', '%' . $request->title . '%')
                    ->orWhere('activity_title_ar', 'ilike', '%' . $request->title . '%');
            });
        }

        if ($request->filled('activity_type')) {
            $query->where('activity_type', $request->activity_type);
        }

        if ($request->filled('venue')) {
            $query->where('venue', 'ilike', '%' . $request->venue . '%');
        }

        if ($request->filled('parent_venue')) {
            $query->where('parent_venue', $request->parent_venue);
        }

        // Fixed status filter logic
        if ($request->filled('status')) {
            // Day-based; an activity without end_date is a one-day activity.
            $today = now()->toDateString();
            switch ($request->status) {
                case 'upcoming':
                    $query->whereDate('start_date', '>', $today);
                    break;
                case 'ongoing':
                    $query->whereDate('start_date', '<=', $today)
                        ->whereRaw('COALESCE(end_date, start_date)::date >= ?', [$today]);
                    break;
                case 'completed':
                    $query->whereRaw('COALESCE(end_date, start_date)::date < ?', [$today]);
                    break;
                // Activities have no cancellation field, so there is no 'cancelled' status.
            }
        }

        if ($request->filled('start_date_from')) {
            $query->whereDate('start_date', '>=', $request->start_date_from);
        }

        if ($request->filled('end_date_to')) {
            // whereDate() can't take a raw expression in Laravel 12 — compare the cast date directly
            $query->whereRaw('COALESCE(end_date, start_date)::date <= ?', [$request->end_date_to]);
        }

        if ($request->filled('contains_data')) {
            $query->containsData($request->contains_data);
        }

        // Get paginated results
        $perPage = $request->get('per_page', 20);
        $activities = $query->orderBy('start_date', 'desc')->paginate($perPage);

        // Preserve query parameters for pagination links
        $activities->appends($request->all());

        // Activity-type dropdown built from the values actually stored
        $activityTypes = Activity::whereNotNull('activity_type')
            ->where('activity_type', '!=', '')
            ->distinct()
            ->orderBy('activity_type')
            ->pluck('activity_type');

        return view('activities.index', compact('activities', 'hasSearch', 'activityTypes'));
    }

    /**
     * Show the form for creating a new activity.
     */
    public function create()
    {
        $actionPlans = ActionPlan::orderBy('title')->get(['action_plan_id', 'title', 'start_date', 'end_date']);
        $portfolios = Portfolio::orderBy('created_at', 'desc')->get(['portfolio_id', 'name', 'description', 'type', 'external_id']);
        $selectedActionPlanIdSingle = null;
        $rpComponents = RpComponent::whereNull('deleted_at')->orderBy('code')->get(['rp_components_id', 'code', 'name', 'action_plan_id']);
        $selectedComponentIdSingle = null;
        $selectedRpActivityIds = [];
        $programs = Program::whereIn('program_type', ['Center', 'Local Program', 'Flagship'])->orderBy('name')->get(['program_id', 'name', 'external_id']);
        $selected_program = [];
        $selected_project_ids = [];
        $projects = collect();

        return view('activities.create', compact(
            'actionPlans',
            'selectedActionPlanIdSingle',
            'rpComponents',
            'selectedComponentIdSingle',
            'selectedRpActivityIds',
            'programs',
            'selected_program',
            'selected_project_ids',
            'projects',
            'portfolios'
        ));
    }

    /**
     * Store a newly created activity in storage.
     */
    public function store(Request $request)
    {
        try {
            DB::beginTransaction();

            $validated = $request->validate([
                'activity_title_en' => 'required_without:activity_title_ar|string|max:255',
                'activity_title_ar' => 'required|string|max:255',
                'activity_type' => 'required|string|max:100',
                'projects' => 'nullable|array',
                ...$this->scheduleRules($request),
                'venue' => 'nullable|string|max:255',
                'parent_venue' => ['nullable', Rule::in(Venues::parents())],
                'content_network' => 'nullable|string',
                'experts' => 'nullable|string',
                'rp_component_id' => 'nullable|exists:rp_components,rp_components_id',
                'rp_activities' => 'nullable|array',
                'focal_points' => 'required|array|min:1',
                'implementation_focal_points' => 'nullable|array',
                'implementation_focal_points.*' => 'uuid|exists:employees,employee_id',
                'reporting_focal_points' => 'nullable|array',
                'reporting_focal_points.*' => 'uuid|exists:employees,employee_id',
                'operational_support' => 'nullable|array',
                'portfolios.*' => 'exists:portfolios,portfolio_id',
                'maximum_capacity' => 'nullable|integer|min:0',
            ], [
                'focal_points.required' => 'Please select at least one data focal point.',
                'focal_points.min'      => 'Please select at least one data focal point.',
                'activity_title_ar.required' => 'The Arabic activity title is required.',
                ...self::SCHEDULE_MESSAGES,
            ], [
                'maximum_capacity' => 'estimated number of participants',
                ...self::SCHEDULE_ATTRIBUTES,
            ]);
            $validated = $this->withSchedule($validated);

            $rpActivities = $request->input('rp_activities', []);
            $projects = $request->input('projects', []);
            $focalPoints = $request->input('focal_points', []);
            $operationalSupport = $request->input('operational_support', []);
            $portfolios = $request->input('portfolios', []);

            // Super Admin/Admin employees already have full access and cannot be
            // assigned as a focal point (they'd otherwise bypass the focal-point scoping).
            if (!empty($focalPoints)) {
                $hasAdminFocalPoint = DB::table('employees')
                    ->join('roles', 'roles.role_id', '=', 'employees.role_id')
                    ->whereIn('employees.employee_id', $focalPoints)
                    ->where('roles.role_name', 'ilike', '%admin%')
                    ->exists();

                if ($hasAdminFocalPoint) {
                    DB::rollBack();
                    return back()
                        ->withInput()
                        ->withErrors(['focal_points' => 'Super Admin/Admin employees cannot be assigned as focal points.']);
                }
            }

            if (isset($validated['operational_support'])) {
                $validated['operational_support'] = json_encode($validated['operational_support']);
            }

            unset($validated['rp_activities'], $validated['projects'], $validated['focal_points'], $validated['portfolios']);

            if (empty($validated['activity_id'])) {
                $validated['activity_id'] = (string) Str::uuid();
            }

            // Record who created the activity (logged-in employee)
            $creator = Auth::guard('employee')->user();
            if ($creator) {
                $validated['created_by'] = $creator->employee_id;
            }

            unset($validated['implementation_focal_points'], $validated['reporting_focal_points']);
            $activity = Activity::create($validated);
            $this->syncRoleFocalPoints($activity, $request);

            // Handle Projects
            if (!empty($projects)) {
                $projects = array_unique(array_filter($projects));
                foreach ($projects as $projectId) {
                    ProjectActivity::create([
                        'project_activity_id' => (string) Str::uuid(),
                        'activity_id' => $activity->activity_id,
                        'project_id' => $projectId,
                    ]);
                }
            }

            // Handle Portfolios
            if (!empty($portfolios)) {
                PortfolioActivity::where('activity_id', $activity->activity_id)->delete();
                $portfolios = array_unique(array_filter($portfolios));
                foreach ($portfolios as $portfolioId) {
                    PortfolioActivity::create([
                        'activity_id' => $activity->activity_id,
                        'portfolio_id' => $portfolioId,
                    ]);
                }
            }

            // Handle RP Activities
            if (!empty($rpActivities)) {
                $rpActivities = array_unique(array_filter($rpActivities));
                foreach ($rpActivities as $rpActivityId) {
                    DB::table('rp_activity_mappings')->insert([
                        'rp_activity_mappings_id' => (string) Str::uuid(),
                        'rp_activities_id' => $rpActivityId,
                        'activity_id' => $activity->activity_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            // Handle Focal Points
            if (!empty($focalPoints)) {
                foreach ($focalPoints as $employeeId) {
                    $exists = DB::table('rp_focalpoints')
                        ->where('employee_id', $employeeId)
                        ->whereNull('deleted_at')
                        ->exists();
                    
                    if (!$exists) {
                        $employee = DB::table('employees')
                            ->where('employee_id', $employeeId)
                            ->first();
                        
                        if ($employee) {
                            DB::table('rp_focalpoints')->insert([
                                'rp_focalpoints_id' => (string) Str::uuid(),
                                'name' => trim($employee->first_name . ' ' . $employee->last_name),
                                'type' => 'employee',
                                'employee_id' => $employeeId,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
                
                $rpFocalpoints = DB::table('rp_focalpoints')
                    ->whereIn('employee_id', $focalPoints)
                    ->whereNull('deleted_at')
                    ->get();
                
                foreach ($rpFocalpoints as $rpFocalpoint) {
                    DB::table('activity_focal_points')->insert([
                        'activity_focal_point_id' => (string) Str::uuid(),
                        'activity_id' => $activity->activity_id,
                        'rp_focalpoints_id' => $rpFocalpoint->rp_focalpoints_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            DB::commit();

            $this->notifyFocalPoints($focalPoints, $activity);
            $this->notifyFixedRecipients($activity);
            $this->notifyDetailedSupport($this->selectedSupportKeys($operationalSupport), $operationalSupport, $activity);
            $this->notifyVenue($activity->venue, $activity);
            if (!empty($operationalSupport['president_involved'])) {
                $this->notifyPresidentInvolved($activity);
            }

            // Public/engagement events and courses also go on the organization's Outlook calendars
            $failedCalendar = app(ActivityCalendarService::class)->publish($activity);
            $message = 'Activity created successfully.';
            if ($failedCalendar) {
                $message .= " However, it could not be added to the {$failedCalendar}; please add it manually.";
            }

            return redirect()->route('activities.index')
                ->with('success', $message);

        } catch (\Illuminate\Validation\ValidationException $e) {
            // Let Laravel show the field errors under each input (e.g. missing Arabic title)
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating activity: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);

            return back()
                ->withInput()
                ->with('error', 'Error creating activity: ' . $e->getMessage());
        }
    }

    /**
     * Email the given employee IDs (focal points) to let them know they were
     * assigned to an activity. Failures are logged, never thrown, so a mail
     * outage can't block activity creation/updates.
     */
    private function notifyFocalPoints(array $employeeIds, Activity $activity): void
    {
        $employeeIds = array_values(array_unique(array_filter($employeeIds)));

        if (empty($employeeIds)) {
            return;
        }

        $emails = DB::table('employees')
            ->whereIn('employee_id', $employeeIds)
            ->whereNotNull('email')
            ->pluck('email')
            ->unique();

        $this->sendActivityEmails($emails, $activity);
    }

    /**
     * Email a fixed, always-on set of recipients (configured via the
     * ACTIVITY_ALWAYS_NOTIFY_EMAILS env var) whenever an activity is created,
     * regardless of which focal points were selected.
     */
    private function notifyFixedRecipients(Activity $activity): void
    {
        $this->sendActivityEmails(config('activities.always_notify_emails', []), $activity);
    }

    /**
     * Keys of the operational support checkboxes that are ticked.
     */
    private function selectedSupportKeys($operationalSupport): array
    {
        return array_keys(array_filter((array) $operationalSupport));
    }

    /**
     * Greeting name for an email address: the matching employee's name, otherwise
     * a readable name built from the address (e.g. jane.doe@x.org -> "Jane Doe").
     */
    private function recipientNameFromEmail(string $email): string
    {
        $employee = DB::table('employees')->whereRaw('lower(email) = ?', [strtolower($email)])->first();
        if ($employee) {
            $name = trim($employee->first_name . ' ' . $employee->last_name);
            if ($name !== '') {
                return $name;
            }
        }

        $local = Str::before($email, '@');
        return trim(ucwords(preg_replace('/[._\-]+/', ' ', $local))) ?: 'Team';
    }

    /**
     * Email the configured recipients when "President Involved" is ticked.
     */
    private function notifyPresidentInvolved(Activity $activity): void
    {
        $emails = array_filter(array_map('trim', explode(',', (string) config('activities.president_involved_emails', ''))));
        $this->sendActivityEmails(
            $emails,
            $activity,
            fn (string $submittedBy, string $email) => new ActivitySupportRequested($activity, $submittedBy, 'president', [], $this->recipientNameFromEmail($email))
        );
    }

    /**
     * Email the person responsible for the selected venue
     * (activities.venue_emails: first entry whose 'match' text is found in the venue name).
     */
    private function notifyVenue(?string $venue, Activity $activity): void
    {
        $venue = trim((string) $venue);
        if ($venue === '') {
            return;
        }

        foreach (config('activities.venue_emails', []) as $rule) {
            if (stripos($venue, $rule['match']) === false) {
                continue;
            }

            $emails = array_filter(array_map('trim', explode(',', (string) $rule['emails'])));
            $this->sendActivityEmails(
                $emails,
                $activity,
                fn (string $submittedBy) => new ActivitySupportRequested($activity, $submittedBy, 'venue', ['Venue: ' . $venue])
            );
            return;
        }
    }

    /**
     * Email the recipients of each detailed support group (config/support_options.php)
     * that has a ticked option, plus the dedicated recipient(s) for the special options.
     *
     * @param  array<int,string>  $keys  Keys to notify about (newly ticked ones)
     * @param  mixed  $operationalSupport  Full submitted operational_support input
     */
    private function notifyDetailedSupport(array $keys, $operationalSupport, Activity $activity): void
    {
        $groups = config('support_options', []);
        $groupEmails = config('activities.support_group_emails', []);
        $specialEmails = config('activities.support_special_emails', []);
        $other = trim((string) data_get($operationalSupport, 'comms__other_text', ''));

        $label = function (string $key) use ($groups, $other) {
            [$group, $option] = array_pad(explode('__', $key, 2), 2, null);
            $text = $groups[$group]['options'][$option] ?? null;
            if ($text === null) {
                return null;
            }
            $text = trim(preg_replace('/\s*\(select all that applies\)/i', '', $text));
            if ($key === 'comms__other') {
                $text = rtrim($text, ': ') . ($other !== '' ? ': ' . $other : '');
            }
            return $text;
        };

        $split = fn ($v) => array_filter(array_map('trim', explode(',', (string) $v)));

        foreach (array_keys($groups) as $groupKey) {
            $groupItems = array_values(array_filter($keys, fn ($k) => str_starts_with($k, $groupKey . '__')));
            if (!$groupItems) {
                continue;
            }

            $details = array_values(array_filter(array_map($label, $groupItems)));
            if (!$details) {
                continue;
            }
            $this->sendActivityEmails(
                $split($groupEmails[$groupKey] ?? ''),
                $activity,
                fn (string $submittedBy) => new ActivitySupportRequested($activity, $submittedBy, $groupKey, $details)
            );
        }

        $specialItems = array_values(array_filter($keys, fn ($k) => isset($specialEmails[$k])));
        if ($specialItems) {
            $recipients = [];
            foreach ($specialItems as $k) {
                $recipients = array_merge($recipients, $split($specialEmails[$k]));
            }
            $details = array_values(array_filter(array_map($label, $specialItems)));
            $this->sendActivityEmails(
                array_unique($recipients),
                $activity,
                fn (string $submittedBy) => new ActivitySupportRequested($activity, $submittedBy, 'technical', $details)
            );
        }
    }

    /**
     * Send the activity-submitted email to each address. Failures are
     * logged, never thrown, so a mail outage can't block activity
     * creation/updates.
     *
     * @param  iterable<string>  $emails
     */
    private function sendActivityEmails(iterable $emails, Activity $activity, ?\Closure $mailableFactory = null): void
    {
        $emails = collect($emails)->filter()->unique();

        if ($emails->isEmpty()) {
            return;
        }

        $submitter = Auth::guard('employee')->user();
        $submittedBy = $submitter
            ? trim($submitter->first_name . ' ' . $submitter->last_name)
            : '';

        foreach ($emails as $email) {
            try {
                Mail::to($email)->send(
                    $mailableFactory
                        ? $mailableFactory($submittedBy, $email)
                        : new ActivityFocalPointAssigned($activity, $submittedBy)
                );
            } catch (\Exception $e) {
                Log::error('Failed to send activity notification email: ' . $e->getMessage(), [
                    'activity_id' => $activity->activity_id,
                    'email' => $email,
                ]);
            }
        }
    }

    /**
     * Display the specified activity.
     */
    public function show(Activity $activity)
    {
        $this->authorize('view', $activity);

        return view('activities.show', compact('activity'));
    }

    /**
     * Show the form for editing the specified activity.
     */
    public function edit($id)
    {
        $activity = Activity::findOrFail($id);
        $this->authorize('update', $activity);

        $projects = ProjectActivity::where('project_activities.activity_id', $id)
            ->leftJoin('projects', 'projects.project_id', '=', 'project_activities.project_id')
            ->leftJoin('programs as p', 'p.program_id', '=', 'projects.program_id')
            ->leftJoin('programs as pp', 'pp.program_id', '=', 'p.parent_program_id')
            ->select([
                'project_activities.*',
                'projects.*',
                'p.program_id as program_id',
                'p.name as program_name',
                'pp.program_id as parent_program_id',
                'pp.name as parent_program_name',
            ])->get();

        $selected_portfolios = PortfolioActivity::where('activity_id', $id)
            ->get()->pluck('portfolio_id')->toArray();

        $rp_activities = RpActivityMapping::where('rp_activity_mappings.activity_id', $id)
            ->leftJoin('rp_activities', 'rp_activities.rp_activities_id', '=', 'rp_activity_mappings.rp_activities_id')
            ->leftJoin('rp_actions', 'rp_actions.rp_actions_id', '=', 'rp_activities.rp_actions_id')
            ->leftJoin('rp_units', 'rp_units.rp_units_id', '=', 'rp_actions.rp_units_id')
            ->leftJoin('rp_programs', 'rp_programs.rp_programs_id', '=', 'rp_units.rp_programs_id')
            ->leftJoin('rp_components', 'rp_components.rp_components_id', '=', 'rp_programs.rp_components_id')
            ->leftJoin('action_plans', 'action_plans.action_plan_id', '=', 'rp_components.action_plan_id')
            ->select([
                'rp_activities.name as activity_name',
                'rp_actions.name as action_name',
                'rp_units.name as unit_name',
                'rp_programs.name as program_name',
                'rp_components.name as component_name',
                'action_plans.title as action_plan_name',
                'rp_activities.rp_activities_id',
                'rp_components.rp_components_id',
                'action_plans.action_plan_id',
            ])->get();
        
        $programs = Program::whereIn('program_type', ['Center', 'Local Program', 'Flagship'])
            ->orderBy('name')
            ->get(['program_id', 'name', 'external_id']);

        $selected_program = $projects->pluck('parent_program_id')->unique()->toArray();
        $selected_subprograms = $projects->pluck('program_id')->filter()->unique()->values()->toArray();
        $selected_implementation = $activity->implementationFocalPoints()->pluck('employees.employee_id')->all();
        $selected_reporting = $activity->reportingFocalPoints()->pluck('employees.employee_id')->all();
        $selected_project_ids = $projects->pluck('project_id')->unique()->toArray();
        $portfolios = Portfolio::orderBy('created_at', 'desc')->get(['portfolio_id', 'name', 'description', 'type', 'external_id']);

        $actionPlans = ActionPlan::orderBy('title')->get(['action_plan_id', 'title', 'start_date', 'end_date']);

        $selected_action_plan_id = $rp_activities->pluck('action_plan_id')->first();
        $selected_component_id = $rp_activities->pluck('rp_components_id')->first();
        $selected_rp_activity_ids = $rp_activities->pluck('rp_activities_id')->unique()->toArray();
        
        $selectedActionPlanId = $activity->action_plan_id;
        $selectedActionPlanIdSingle = $activity->action_plan_id;

        $rpComponents = [];
        if ($selectedActionPlanId) {
            $rpComponents = RpComponent::where('action_plan_id', $selectedActionPlanId)
                ->whereNull('deleted_at')
                ->orderBy('code')
                ->get(['rp_components_id', 'code', 'name', 'action_plan_id']);
        } else {
            $rpComponents = RpComponent::whereNull('deleted_at')
                ->orderBy('code')
                ->get(['rp_components_id', 'code', 'name', 'action_plan_id']);
        }

        $selectedComponentIdSingle = $activity->rp_component_id;
        
        $selectedRpActivityIds = DB::table('rp_activity_mappings')
            ->where('activity_id', $activity->activity_id)
            ->pluck('rp_activities_id')
            ->map(function($id) {
                return (string) $id;
            })
            ->toArray();
        
        $selectedFocalPoints = DB::table('activity_focal_points')
            ->join('rp_focalpoints', 'rp_focalpoints.rp_focalpoints_id', '=', 'activity_focal_points.rp_focalpoints_id')
            ->where('activity_focal_points.activity_id', $activity->activity_id)
            ->whereNull('activity_focal_points.deleted_at')
            ->whereNotNull('rp_focalpoints.employee_id')
            ->pluck('rp_focalpoints.employee_id')
            ->toArray();

        if (old('focal_points')) {
            $selectedFocalPoints = old('focal_points', []);
        }

        return view('activities.edit', compact(
            'activity',
            'actionPlans',
            'programs',
            'selected_program',
            'selected_subprograms',
            'selected_implementation',
            'selected_reporting',
            'selected_project_ids',
            'projects',
            'selected_action_plan_id',
            'selected_component_id',
            'selected_rp_activity_ids',
            'portfolios',
            'selected_portfolios',
            'selectedFocalPoints'
        ));
    }
    
    /**
     * Update the specified activity in storage.
     */
    /**
     * Save the Implementation and Reporting focal points (multiple employees each).
     */
    private function syncRoleFocalPoints(Activity $activity, Request $request): void
    {
        $clean = fn ($ids) => array_values(array_unique(array_filter((array) $ids)));

        $activity->implementationFocalPoints()->sync($clean($request->input('implementation_focal_points', [])));
        $activity->reportingFocalPoints()->sync($clean($request->input('reporting_focal_points', [])));
    }

    public function update(Request $request, $id)
    {
        $activity = Activity::findOrFail($id);
        $this->authorize('update', $activity);

        $previousOperationalSupport = $activity->operational_support ?? [];
        $previousVenue = $activity->venue;

        $validated = $request->validate([
            'activity_title_en' => 'required|string|max:255',
            'activity_title_ar' => 'required|string|max:255',
            'activity_type' => 'required|string|max:100',
            'projects' => 'nullable|array',
            ...$this->scheduleRules($request),
            'venue' => 'nullable|string|max:255',
            'parent_venue' => ['nullable', Rule::in(Venues::parents())],
            'content_network' => 'nullable|string',
            'experts' => 'nullable|string',
            'action_plan_id' => 'nullable|exists:action_plans,action_plan_id',
            'rp_component_id' => 'nullable|exists:rp_components,rp_components_id',
            'rp_activities' => 'nullable|array',
            'focal_points' => 'required|array|min:1',
            'implementation_focal_points' => 'nullable|array',
            'implementation_focal_points.*' => 'uuid|exists:employees,employee_id',
            'reporting_focal_points' => 'nullable|array',
            'reporting_focal_points.*' => 'uuid|exists:employees,employee_id',
            'operational_support' => 'nullable|array',
            'maximum_capacity' => 'nullable|integer|min:0',
            'portfolios.*' => 'exists:portfolios,portfolio_id', 
        ], [
            'focal_points.required' => 'Please select at least one data focal point.',
            'focal_points.min'      => 'Please select at least one data focal point.',
            'activity_title_ar.required' => 'The Arabic activity title is required.',
            ...self::SCHEDULE_MESSAGES,
        ], [
            'maximum_capacity' => 'estimated number of participants',
            ...self::SCHEDULE_ATTRIBUTES,
        ]);
        $validated = $this->withSchedule($validated);
        
        $rpActivities = $request->input('rp_activities', []);
        $focalPoints = $request->input('focal_points', []);
        $projects = $request->input('projects', []);
        $portfolios = $request->input('portfolios', []);

        // Super Admin/Admin employees already have full access and cannot be
        // assigned as a focal point (they'd otherwise bypass the focal-point scoping).
        if (!empty($focalPoints)) {
            $hasAdminFocalPoint = DB::table('employees')
                ->join('roles', 'roles.role_id', '=', 'employees.role_id')
                ->whereIn('employees.employee_id', $focalPoints)
                ->where('roles.role_name', 'ilike', '%admin%')
                ->exists();

            if ($hasAdminFocalPoint) {
                return back()
                    ->withInput()
                    ->withErrors(['focal_points' => 'Super Admin/Admin employees cannot be assigned as focal points.']);
            }
        }

        unset($validated['rp_activities'], $validated['focal_points'], $validated['projects'], $validated['portfolios']);

        if (isset($validated['operational_support'])) {
            $validated['operational_support'] = json_encode($validated['operational_support']);
        } else {
            $validated['operational_support'] = null;
        }

        if (!empty($rpActivities)) {
            $validated['rp_activities'] = json_encode($rpActivities);
        } else {
            $validated['rp_activities'] = null;
        }

        unset($validated['implementation_focal_points'], $validated['reporting_focal_points']);
        $activity->update($validated);
        $this->syncRoleFocalPoints($activity, $request);

        // Update projects
        $projects = array_values(array_filter($projects));
        $projects = array_unique($projects);
        $existing = ProjectActivity::where('activity_id', $id)->pluck('project_id')->toArray();
        $toInsert = array_diff($projects, $existing);
        foreach ($toInsert as $projectId) {
            ProjectActivity::create([
                'project_activity_id' => (string) Str::uuid(),
                'activity_id' => $id,
                'project_id'  => $projectId,
            ]);
        }
        $toDelete = array_diff($existing, $projects);
        if (!empty($toDelete)) {
            ProjectActivity::where('activity_id', $id)->whereIn('project_id', $toDelete)->delete();
        }
        
        // Update portfolios
        if (!empty($portfolios)) {
            PortfolioActivity::where('activity_id', $id)->forceDelete();
            $portfolios = array_unique(array_filter($portfolios));
            foreach ($portfolios as $portfolioId) {
                PortfolioActivity::create([
                    'activity_id' => $id,
                    'portfolio_id' => $portfolioId,
                ]);
            }
        } else {
            PortfolioActivity::where('activity_id', $id)->forceDelete();
        }

        // Update RP activities
        DB::table('rp_activity_mappings')->where('activity_id', $activity->activity_id)->delete();
        if (!empty($rpActivities)) {
            foreach ($rpActivities as $rpActivityId) {
                DB::table('rp_activity_mappings')->insert([
                    'rp_activity_mappings_id' => (string) Str::uuid(),
                    'rp_activities_id' => $rpActivityId,
                    'activity_id' => $activity->activity_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // Update focal points
        $existingFocalPointEmployeeIds = DB::table('activity_focal_points')
            ->join('rp_focalpoints', 'rp_focalpoints.rp_focalpoints_id', '=', 'activity_focal_points.rp_focalpoints_id')
            ->where('activity_focal_points.activity_id', $activity->activity_id)
            ->whereNull('activity_focal_points.deleted_at')
            ->whereNotNull('rp_focalpoints.employee_id')
            ->pluck('rp_focalpoints.employee_id')
            ->toArray();

        DB::table('activity_focal_points')->where('activity_id', $activity->activity_id)->delete();
        if (!empty($focalPoints)) {
            foreach ($focalPoints as $employeeId) {
                $exists = DB::table('rp_focalpoints')
                    ->where('employee_id', $employeeId)
                    ->whereNull('deleted_at')
                    ->exists();
                
                if (!$exists) {
                    $employee = DB::table('employees')
                        ->where('employee_id', $employeeId)
                        ->first();
                    
                    if ($employee) {
                        DB::table('rp_focalpoints')->insert([
                            'rp_focalpoints_id' => (string) Str::uuid(),
                            'name' => trim($employee->first_name . ' ' . $employee->last_name),
                            'type' => 'employee',
                            'employee_id' => $employeeId,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
            
            $rpFocalpoints = DB::table('rp_focalpoints')
                ->whereIn('employee_id', $focalPoints)
                ->whereNull('deleted_at')
                ->get();
            
            foreach ($rpFocalpoints as $rpFocalpoint) {
                DB::table('activity_focal_points')->insert([
                    'activity_focal_point_id' => (string) Str::uuid(),
                    'activity_id' => $activity->activity_id,
                    'rp_focalpoints_id' => $rpFocalpoint->rp_focalpoints_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $newlyAddedFocalPoints = array_diff($focalPoints, $existingFocalPointEmployeeIds);
        $this->notifyFocalPoints($newlyAddedFocalPoints, $activity);

        $newSupport = array_diff(
            $this->selectedSupportKeys($request->input('operational_support', [])),
            $this->selectedSupportKeys($previousOperationalSupport)
        );
        $this->notifyDetailedSupport($newSupport, $request->input('operational_support', []), $activity);

        if (in_array('president_involved', $newSupport, true)) {
            $this->notifyPresidentInvolved($activity);
        }

        $currentVenue = $activity->fresh()->venue;
        if ($currentVenue !== $previousVenue) {
            $this->notifyVenue($currentVenue, $activity);
        }

        return redirect()->route('activities.index')
            ->with('success', 'Activity updated successfully.');
    }

    /**
     * Save the "Contains data" dropdown (Yes / No data / not set) of one row in the activities index (AJAX).
     */
    public function updateContainsData(Request $request, $id): JsonResponse
    {
        $activity = Activity::findOrFail($id);
        $this->authorize('update', $activity);

        $validated = $request->validate(['contains_data' => 'present|nullable|boolean']);
        $activity->update($validated);

        return response()->json(['success' => true, 'contains_data' => $activity->contains_data]);
    }

    /**
     * Remove the specified activity from storage using soft delete.
     */
    public function destroy($id)
    {
        $activity = Activity::findOrFail($id);
        $this->authorize('delete', $activity);
        $activity->delete();
        
        return redirect()->route('activities.index')
            ->with('success', 'Activity deleted successfully.');
    }

    /**
     * Get RP Components by Action Plan ID (AJAX endpoint)
     */
    public function getComponentsByActionPlan(Request $request)
    {
        try {
            $request->validate([
                'action_plan_id' => 'required|uuid'
            ]);

            $actionPlanId = $request->action_plan_id;

            $components = RpComponent::where('action_plan_id', $actionPlanId)
                ->whereNull('deleted_at')
                ->orderBy('code')
                ->get(['rp_components_id', 'code', 'name']);

            return response()->json([
                'success' => true,
                'action_plan_id' => $actionPlanId,
                'components' => $components,
                'count' => $components->count()
            ]);
        } catch (\Exception $e) {
            Log::error('Error in getComponentsByActionPlan', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all action plans (for dropdown)
     */
    public function getActionPlans(Request $request)
    {
        try {
            $actionPlans = ActionPlan::orderBy('title')
                ->get(['action_plan_id', 'title', 'start_date', 'end_date']);

            return response()->json([
                'success' => true,
                'action_plans' => $actionPlans
            ]);
        } catch (\Exception $e) {
            Log::error('Error loading action plans', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error loading action plans'
            ], 500);
        }
    }

    /**
     * Get RP Activities by Component ID (AJAX endpoint)
     */
    public function getRPActivities(Request $request)
    {
        $request->validate([
            'component_id' => 'required|string'
        ]);

        $componentId = $request->component_id;

        try {
            $activities = RpActivity::whereNull('deleted_at')
                ->orderBy('code')
                ->get(['rp_activities_id', 'code', 'name', 'rp_actions_id'])
                ->map(function ($activity) {
                    return [
                        'rp_activities_id' => $activity->rp_activities_id,
                        'name' => $activity->name,
                        'code' => $activity->code,
                        'rp_action_id' => $activity->rp_actions_id,
                        'action_name' => 'Action ' . $activity->rp_actions_id
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $activities,
                'debug' => [
                    'component_id' => $componentId,
                    'count' => $activities->count()
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error loading RP activities', [
                'component_id' => $componentId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error loading activities: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get Projects by Program ID (AJAX endpoint)
     */
    public function getProjectsByProgram(Request $request)
    {
        try {
            $request->validate([
                'program_id' => 'required|uuid',
                'subprogram_ids' => 'nullable|array',
                'subprogram_ids.*' => 'uuid',
            ]);

            $programId = $request->program_id;
            $subprogramIds = array_filter((array) $request->input('subprogram_ids', []));

            $projects = Project::with('program')
                ->whereHas('program', function ($query) use ($programId) {
                    $query->where('parent_program_id', $programId);
                })
                // Narrow to the chosen sub-programs when any are selected
                ->when(!empty($subprogramIds), fn ($q) => $q->whereIn('program_id', $subprogramIds))
                ->orderBy('name')
                ->get();

            return response()->json([
                'success' => true,
                'program_id' => $programId,
                'projects' => $projects,
                'count' => $projects->count()
            ]);
        } catch (\Exception $e) {
            Log::error('Error in getProjectsByProgram', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
                'debug' => $request->all()
            ], 500);
        }
    }

    /**
     * Sub-programs of a parent program (programs whose parent_program_id is
     * the given program) — used by the activity create/edit forms.
     */
    public function getSubprogramsByProgram(Request $request)
    {
        $request->validate(['program_id' => 'required|uuid']);

        $subprograms = Program::where('parent_program_id', $request->program_id)
            ->orderBy('name')
            ->get(['program_id', 'name', 'program_type']);

        return response()->json([
            'success' => true,
            'subprograms' => $subprograms,
        ]);
    }

    /**
     * Get RP Actions grouped by Component ID
     */
    public function getRPActionsWithActivities(Request $request)
    {
        $request->validate([
            'component_id' => 'required|string'
        ]);

        $componentId = $request->component_id;

        try {
            $component = RpComponent::with([
                'programs.units.actions.activities' => function ($query) {
                    $query->whereNull('deleted_at')
                        ->orderBy('code')
                        ->select(['rp_activities_id', 'rp_actions_id', 'name', 'code']);
                }
            ])
                ->where('rp_components_id', $componentId)
                ->whereNull('deleted_at')
                ->first();

            if (!$component) {
                Log::warning('Component not found', ['component_id' => $componentId]);
                return response()->json([
                    'success' => false,
                    'message' => 'Component not found',
                    'debug' => ['component_id' => $componentId]
                ], 404);
            }

            $actionsData = [];

            foreach ($component->programs as $program) {
                foreach ($program->units as $unit) {
                    foreach ($unit->actions as $action) {
                        if ($action->activities->isNotEmpty()) {
                            $actionsData[] = [
                                'action_id' => $action->rp_actions_id,
                                'action_name' => $action->name,
                                'action_code' => $action->code,
                                'activities' => $action->activities->map(function ($activity) {
                                    return [
                                        'rp_activities_id' => $activity->rp_activities_id,
                                        'name' => $activity->name,
                                        'code' => $activity->code,
                                        'rp_action_id' => $activity->rp_actions_id,
                                        'full_name' => $activity->code . ' - ' . $activity->name
                                    ];
                                })
                            ];
                        }
                    }
                }
            }

            return response()->json([
                'success' => true,
                'data' => $actionsData,
                'component' => [
                    'id' => $component->rp_components_id,
                    'name' => $component->name,
                    'code' => $component->code
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error loading RP actions with activities', [
                'component_id' => $componentId,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error loading data'
            ], 500);
        }
    }

    /**
     * Get all RP Components with basic info
     */
    public function getRPComponents(Request $request)
    {
        try {
            $actionPlanId = $request->query('action_plan_id');
            $components = RpComponent::where("action_plan_id", $actionPlanId)
                ->orderBy('code')
                ->get(['rp_components_id', 'code', 'name', 'description']);

            return response()->json([
                'success' => true,
                'data' => $components
            ]);
        } catch (\Exception $e) {
            Log::error('Error loading RP components', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error loading components'
            ], 500);
        }
    }

    /**
     * Get RP Component details with hierarchy counts
     */
    public function getRPComponentDetails(Request $request, $id)
    {
        try {
            $component = RpComponent::withCount([
                'programs',
                'programs as units_count' => function ($query) {
                    $query->select(DB::raw('count(distinct rp_units.rp_units_id)'))
                        ->join('rp_units', 'rp_programs.rp_programs_id', '=', 'rp_units.rp_programs_id')
                        ->whereNull('rp_units.deleted_at');
                },
                'programs as actions_count' => function ($query) {
                    $query->select(DB::raw('count(distinct rp_actions.rp_actions_id)'))
                        ->join('rp_units', 'rp_programs.rp_programs_id', '=', 'rp_units.rp_programs_id')
                        ->join('rp_actions', 'rp_units.rp_units_id', '=', 'rp_actions.rp_actions_id')
                        ->whereNull('rp_actions.deleted_at');
                },
                'programs as activities_count' => function ($query) {
                    $query->select(DB::raw('count(distinct rp_activities.rp_activities_id)'))
                        ->join('rp_units', 'rp_programs.rp_programs_id', '=', 'rp_units.rp_programs_id')
                        ->join('rp_actions', 'rp_units.rp_units_id', '=', 'rp_actions.rp_actions_id')
                        ->join('rp_activities', 'rp_actions.rp_actions_id', '=', 'rp_activities.rp_actions_id')
                        ->whereNull('rp_activities.deleted_at');
                }
            ])
                ->where('rp_components_id', $id)
                ->whereNull('deleted_at')
                ->first();

            if (!$component) {
                return response()->json([
                    'success' => false,
                    'message' => 'Component not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $component
            ]);
        } catch (\Exception $e) {
            Log::error('Error loading RP component details', [
                'component_id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error loading component details'
            ], 500);
        }
    }

    /**
     * Remove multiple activities in bulk using soft delete.
     */
    public function bulkDestroy(Request $request)
    {
        try {
            DB::beginTransaction();

            $request->validate([
                'activity_ids' => 'required|string',
            ]);

            $activityIds = json_decode($request->activity_ids, true);

            if (empty($activityIds) || !is_array($activityIds)) {
                return back()->with('error', 'No activities selected for deletion.');
            }

            $existingActivities = Activity::whereIn('activity_id', $activityIds)->count();

            if ($existingActivities !== count($activityIds)) {
                return back()->with('error', 'One or more activities not found.');
            }

            $employee = Auth::guard('employee')->user();
            $visibleCount = Activity::whereIn('activity_id', $activityIds)->visibleTo($employee)->count();

            if ($visibleCount !== count($activityIds)) {
                DB::rollBack();
                return back()->with('error', 'You are not authorized to delete one or more of the selected activities.');
            }

            Activity::whereIn('activity_id', $activityIds)->delete();
            ProjectActivity::whereIn('activity_id', $activityIds)->delete();
            PortfolioActivity::whereIn('activity_id', $activityIds)->delete();
            DB::table('rp_activity_mappings')->whereIn('activity_id', $activityIds)->delete();
            DB::table('activity_focal_points')->whereIn('activity_id', $activityIds)->delete();

            DB::commit();

            return redirect()->route('activities.index')
                ->with('success', count($activityIds) . ' activities deleted successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error in bulk delete: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'activity_ids' => $request->activity_ids ?? null
            ]);

            return back()->with('error', 'Error deleting activities: ' . $e->getMessage());
        }
    }

    /**
     * Export activities to Excel
     */
    public function export(Request $request)
    {
        $request->validate([
            'start_date_from' => 'nullable|date',
            'end_date_to' => 'nullable|date|after_or_equal:start_date_from',
            'contains_data' => 'nullable|in:0,1,unset',
        ]);

        try {
            $filters = [
                'title' => $request->title,
                'activity_type' => $request->activity_type,
                'venue' => $request->venue,
                'parent_venue' => $request->parent_venue,
                'status' => $request->status,
                'start_date_from' => $request->start_date_from,
                'end_date_to' => $request->end_date_to,
                'contains_data' => $request->contains_data,
            ];
            
            $fileName = 'activities_export_' . date('Y-m-d_His') . '.xlsx';
            
            return Excel::download(new ActivitiesExport($filters), $fileName);
            
        } catch (\Exception $e) {
            Log::error('Error exporting activities: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return back()->with('error', 'Error exporting activities: ' . $e->getMessage());
        }
    }

    /**
     * Show the bulk import form
     */
    public function showImportForm()
    {
        return view('activities.import');
    }

    /**
     * Import activities from Excel file
     */
    public function import(Request $request)
    {
        try {
            $request->validate([
                'excel_file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
            ]);

            DB::beginTransaction();

            $import = new \App\Imports\BulkImportActivities();
            Excel::import($import, $request->file('excel_file'));
            
            $importedCount = $import->getImportedCount();
            $failedRows = $import->getFailedRows();

            DB::commit();

            $message = "Successfully imported {$importedCount} activities.";
            
            if (!empty($failedRows)) {
                $message .= " Failed rows: " . count($failedRows);
                Log::warning('Import failed rows', ['failed_rows' => $failedRows]);
                session()->flash('import_failed_rows', $failedRows);
            }

            return redirect()->route('activities.index')
                ->with('success', $message);

        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            DB::rollBack();
            
            $failures = $e->failures();
            $errorMessages = [];
            
            foreach ($failures as $failure) {
                $errorMessages[] = "Row {$failure->row()}: " . implode(', ', $failure->errors());
            }
            
            return back()
                ->withInput()
                ->with('error', 'Validation errors in Excel file:<br>' . implode('<br>', $errorMessages));
                
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error importing activities: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'file' => $request->file('excel_file')?->getClientOriginalName()
            ]);

            return back()
                ->withInput()
                ->with('error', 'Error importing activities: ' . $e->getMessage());
        }
    }

    /**
     * Download Excel template for bulk import
     */
    public function downloadTemplate()
    {
        try {
            $headers = [
                'activity_title_en',
                'activity_title_ar',
                'activity_type',
                'start_date',
                'end_date',
                'venue',
                'content_network',
                'maximum_capacity',
                'operational_support',
                'projects',
                'portfolios',
                'rp_activities',
                'focal_points'
            ];
            
            $sampleData = [
                [
                    'Sample Activity EN',
                    'نشاط تجريبي AR',
                    'Workshop',
                    '2026-04-01',
                    '2026-04-02',
                    'Main Hall',
                    'Internal',
                    '50',
                    'IT,Finance',
                    'proj-1,proj-2',
                    'port-1,port-2',
                    'rp-act-1,rp-act-2',
                    'emp-1,emp-2'
                ]
            ];
            
            return Excel::download(new class($headers, $sampleData) implements \Maatwebsite\Excel\Concerns\FromArray {
                protected $headers;
                protected $data;
                
                public function __construct($headers, $data)
                {
                    $this->headers = $headers;
                    $this->data = $data;
                }
                
                public function array(): array
                {
                    return array_merge([$this->headers], $this->data);
                }
            }, 'activities_import_template.xlsx');
            
        } catch (\Exception $e) {
            Log::error('Error generating template: ' . $e->getMessage());
            return back()->with('error', 'Error generating template: ' . $e->getMessage());
        }
    }
}