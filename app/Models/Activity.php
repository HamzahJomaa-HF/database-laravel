<?php

namespace App\Models;

use App\Support\Venues;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\SoftDeletes; 


/**
 * @OA\Schema(
 *   schema="Activity",
 *   type="object",
 *   required={"activity_id", "activity_title_en", "activity_type"},
 *
 *   @OA\Property(property="activity_id", type="string", format="uuid", example="123e4567-e89b-12d3-a456-426614174000"),
 *   @OA\Property(property="external_id", type="string", example="EXT-12345"),
 *   @OA\Property(property="folder_name", type="string", example="Workshop_Folder"),
 *   @OA\Property(property="activity_title_en", type="string", example="English Workshop Title"),
 *   @OA\Property(property="activity_title_ar", type="string", example="عنوان الورشة"),
 *   @OA\Property(property="activity_type", type="string", example="Workshop"),
 *   @OA\Property(property="content_network", type="string", example="Online"),
 *   @OA\Property(property="start_date", type="string", format="date", example="2025-10-01"),
 *   @OA\Property(property="end_date", type="string", format="date", example="2025-10-05"),
 *   @OA\Property(
 *      property="operational_support",
 *      type="object",
 *      @OA\Property(property="logistics", type="boolean", example=false),
 *      @OA\Property(property="public_relations", type="boolean", example=false),
 *      @OA\Property(property="media", type="boolean", example=false),
 *      @OA\Property(property="data", type="boolean", example=false)
 *   ),
 *   @OA\Property(property="venue", type="string", example="Conference Hall A")
 * )
 */

class Activity extends Model
{
     use SoftDeletes;
    use HasFactory;

    protected $primaryKey = 'activity_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $table = 'activities';

    protected $fillable = [
        'external_id',
        'folder_name',
        'activity_title_en',
        'activity_title_ar',
        'activity_type',
        'content_network',
        'experts',
        'start_date',
        'end_date',
        'parent_activity',
        'target_cop',
        'operational_support',
        'venue',
        'parent_venue',
       'maximum_capacity',
        'created_by',
        'contains_data',
        'schedule_type',
        'start_time',
        'end_time',
        'schedule_days',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
        'contains_data' => 'boolean',
        'schedule_days' => 'array',
        // operational_support: see the accessor/mutator below (handles legacy double-encoded JSON)
         'projects' => 'array',
        'rp_activities' => 'array', 
        'focal_points' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();

        // A listed venue always gets its parent from config/venues.php; a custom one keeps the chosen parent
        static::saving(function ($activity) {
            if (blank($activity->venue)) {
                $activity->parent_venue = null;
            } elseif ($activity->isDirty('venue') || $activity->isDirty('parent_venue')) {
                $activity->parent_venue = Venues::parentOf($activity->venue) ?? $activity->parent_venue;
            }
        });

        static::creating(function ($activity) {
            if (empty($activity->activity_id)) {
                $activity->activity_id = (string) \Illuminate\Support\Str::uuid();
            }

            // auto-generate external_id if not provided
            if (empty($activity->external_id)) {
                $year = now()->format('Y');
                $month = now()->format('m');

                $lastActivity = self::where('external_id', 'like', "ACT_{$year}_{$month}_%")
                    ->orderByRaw("CAST(SUBSTRING(external_id FROM '[0-9]+$') AS INTEGER) DESC")
                    ->first();

                $lastNumber = 0;
                if ($lastActivity && $lastActivity->external_id && preg_match('/_(\d+)$/', $lastActivity->external_id, $m)) {
                    $lastNumber = (int) $m[1];
                }

                $activity->external_id = sprintf("ACT_%s_%s_%03d", $year, $month, $lastNumber + 1);
            }
        });
    }

    /**
     * Turn a stored/submitted operational_support value into an array.
     * Older records were saved JSON-encoded twice (the controller encoded,
     * then the 'array' cast encoded again), so decode until it's an array.
     */
    public static function normalizeOperationalSupport($value): array
    {
        for ($i = 0; $i < 3 && is_string($value); $i++) {
            $decoded = json_decode($value, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return [];
            }
            $value = $decoded;
        }

        return is_array($value) ? $value : [];
    }

    /** Always read operational_support as an array of checkbox key => value. */
    public function getOperationalSupportAttribute($value): array
    {
        return self::normalizeOperationalSupport($value);
    }

    /** Always store operational_support as single-encoded JSON (or null when empty). */
    public function setOperationalSupportAttribute($value): void
    {
        $array = self::normalizeOperationalSupport($value);
        $this->attributes['operational_support'] = $array ? json_encode($array) : null;
    }

    /**
     * Implementation Focal Points: responsible for implementing / executing the activity in the field.
     * Employees, names only (no access / emails). Pivot: activity_role_focal_points (role = implementation).
     */
    public function implementationFocalPoints()
    {
        return $this->roleFocalPoints('implementation');
    }

    /**
     * Reporting Focal Points: responsible for documenting and submitting the activity report.
     * Employees, names only (no access / emails). Pivot: activity_role_focal_points (role = reporting).
     */
    public function reportingFocalPoints()
    {
        return $this->roleFocalPoints('reporting');
    }

    private function roleFocalPoints(string $role)
    {
        return $this->belongsToMany(Employee::class, 'activity_role_focal_points', 'activity_id', 'employee_id', 'activity_id', 'employee_id')
            ->withPivotValue('role', $role)
            ->withTimestamps()
            ->orderBy('employees.first_name');
    }

    /**
     * Employee who created this activity
     */
    public function creator()
    {
        return $this->belongsTo(Employee::class, 'created_by', 'employee_id');
    }

    /**
     * Self relation
     */
    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_activity', 'activity_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_activity', 'activity_id');
    }

    /**
     * Many-to-many portfolios
     */
    public function portfolios()
    {
        return $this->belongsToMany(
            Portfolio::class,
            'portfolio_activities',
            'activity_id',
            'portfolio_id'
        );
    }
     /**
     * ============================================
     * NEW RELATIONSHIPS FOR PIVOT TABLES
     * ============================================
     */

    /**
     * Relationship with RpActivityMappings (for reporting activities)
     */
    public function rpActivityMappings()
    {
        return $this->hasMany(RpActivityMapping::class, 'activity_id', 'activity_id');
    }

    /**
     * Relationship with ProjectActivities (for project assignments)
     */
    public function projectActivities()
    {
        return $this->hasMany(ProjectActivity::class, 'activity_id', 'activity_id');
    }

    /**
     * Many-to-Many relationship with RpActivities through RpActivityMappings
     */
    public function reportingActivities()
    {
        return $this->belongsToMany(
            RpActivity::class,
            'rp_activity_mappings',
            'activity_id',
            'rp_activities_id',
            'activity_id',
            'rp_activities_id'
        )->withTimestamps();
    }

    /**
     * Many-to-Many relationship with Projects through ProjectActivities
     */
    public function assignedProjects()
    {
        return $this->belongsToMany(
            Project::class,
            'project_activities',
            'activity_id',
            'project_id',
            'activity_id',
            'project_id'
        )->withTimestamps();
    }

    /**
     * Relationship with ActivityFocalPoints (for focal points)
     * Note: You need to create the ActivityFocalPoint model if it doesn't exist
     */
    public function activityFocalPoints()
    {
        return $this->hasMany(ActivityFocalPoint::class, 'activity_id', 'activity_id');
    }

    /**
     * Many-to-Many relationship with focal points through ActivityFocalPoints
     */
    public function focalPoints()
    {
        return $this->belongsToMany(
            RpFocalpoint::class,
            'activity_focal_points',
            'activity_id',
            'rp_focalpoints_id',
            'activity_id',
            'rp_focalpoints_id'
        )->withTimestamps();
    }

    /**
     * Times of the activity, ready to display. Empty when it only has dates.
     *
     * @return string[] e.g. ["9:00 AM – 1:00 PM every day"] or ["Day 1: 21 Dec 2026, 9:00 AM – 1:00 PM", ...]
     */
    public function scheduleLines(): array
    {
        $hours = fn ($start, $end) => $start && $end
            ? date('g:i A', strtotime($start)) . ' – ' . date('g:i A', strtotime($end))
            : null;

        if ($this->schedule_type === 'datetime') {
            $severalDays = $this->end_date && $this->end_date->gt($this->start_date);

            return [$hours($this->start_time, $this->end_time) . ($severalDays ? ' every day' : '')];
        }

        if ($this->schedule_type === 'multi_day') {
            return collect($this->schedule_days)->values()->map(fn ($day, $i) => implode(', ', array_filter([
                'Day ' . ($i + 1) . ': ' . date('d M Y', strtotime($day['date'])),
                $hours($day['start_time'] ?? null, $day['end_time'] ?? null),
            ])))->all();
        }

        return [];
    }

    /** Filter on one exact venue, or on a whole parent venue with "parent:<name>". */
    public function scopeAtVenue($query, string $value)
    {
        return str_starts_with($value, 'parent:')
            ? $query->where('parent_venue', substr($value, 7))
            : $query->whereRaw('LOWER(TRIM(venue)) = ?', [mb_strtolower(trim($value))]);
    }

    /** Filter on the "Contains Data" dropdown: '1' = yes, '0' = no data, 'unset' = not set. */
    public function scopeContainsData($query, ?string $value)
    {
        return match ($value) {
            '1', '0' => $query->where('contains_data', $value === '1'),
            'unset'  => $query->whereNull('contains_data'),
            default  => $query,
        };
    }

    /**
     * Scopes the query to the activities visible (read-only) to the given
     * employee: everything for an employee who can view all Activities
     * records (super admin, a role granted 'full' access to Activities, or
     * a role granted the 'view_all' read-only override), otherwise only
     * activities they're a focal point on.
     */
    public function scopeVisibleTo($query, ?Employee $employee)
    {
        if ($employee && !$employee->canViewAllFor('Activities')) {
            $query->whereHas('focalPoints', function ($q) use ($employee) {
                $q->where('employee_id', $employee->employee_id);
            });
        }

        return $query;
    }

    /**
     * Whether the given employee may view this specific activity (used for
     * the show action). Includes the 'view_all' read-only override.
     */
    public function isVisibleTo(Employee $employee): bool
    {
        if ($employee->canViewAllFor('Activities')) {
            return true;
        }

        return $this->focalPoints()->where('employee_id', $employee->employee_id)->exists();
    }

    /**
     * Whether the given employee may modify (edit/delete) this specific
     * activity. Deliberately narrower than isVisibleTo() — holding the
     * read-only 'view_all' override does NOT grant write access outside an
     * employee's own focal-point assignments; only 'full' (or super admin)
     * does.
     */
    public function isEditableBy(Employee $employee): bool
    {
        if ($employee->canSeeAllFor('Activities')) {
            return true;
        }

        return $this->focalPoints()->where('employee_id', $employee->employee_id)->exists();
    }
}

