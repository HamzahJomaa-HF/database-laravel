<?php

namespace App\Exports;

use App\Models\Activity;
use App\Models\ActivityUser;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class ActivitiesExport implements FromQuery, WithHeadings, WithMapping, WithStyles, ShouldAutoSize, WithEvents
{
    protected $filters;
    protected $rowNumber = 0;

    public function __construct($filters = [])
    {
        $this->filters = $filters;
    }

    public function query()
    {
        $query = Activity::query()
            ->select('activities.*')
            ->selectSub(
                ActivityUser::selectRaw('count(*) > 0')->whereColumn('activity_users.activity_id', 'activities.activity_id'),
                'data_imported'
            )
            ->with(['creator', 'implementationFocalPoints', 'reportingFocalPoints']);

        // Scope activities to the logged-in employee's own focal-point assignments,
        // unless they can see all Activities records — matches the scoping applied
        // in ActivityController::index() so the export total matches what the
        // employee sees on screen.
        $employee = Auth::guard('employee')->user();
        $query->visibleTo($employee);

        // Apply filters
        if (isset($this->filters['title']) && !empty($this->filters['title'])) {
            $query->where(function ($q) {
                $q->where('activity_title_en', 'ilike', '%' . $this->filters['title'] . '%')
                    ->orWhere('activity_title_ar', 'ilike', '%' . $this->filters['title'] . '%');
            });
        }

        if (isset($this->filters['activity_type']) && !empty($this->filters['activity_type'])) {
            $query->where('activity_type', $this->filters['activity_type']);
        }

        if (isset($this->filters['venue']) && !empty($this->filters['venue'])) {
            $query->where('venue', 'ilike', '%' . $this->filters['venue'] . '%');
        }

        if (!empty($this->filters['parent_venue'])) {
            $query->where('parent_venue', $this->filters['parent_venue']);
        }

        // Same status rules as ActivityController::index() (day-based; no end_date = one-day activity)
        if (isset($this->filters['status']) && !empty($this->filters['status'])) {
            $today = now()->toDateString();
            if ($this->filters['status'] == 'upcoming') {
                $query->whereDate('start_date', '>', $today);
            } elseif ($this->filters['status'] == 'ongoing') {
                $query->whereDate('start_date', '<=', $today)
                    ->whereRaw('COALESCE(end_date, start_date)::date >= ?', [$today]);
            } elseif ($this->filters['status'] == 'completed') {
                $query->whereRaw('COALESCE(end_date, start_date)::date < ?', [$today]);
            }
        }

        if (isset($this->filters['start_date_from']) && !empty($this->filters['start_date_from'])) {
            $query->whereDate('start_date', '>=', $this->filters['start_date_from']);
        }

        if (isset($this->filters['end_date_to']) && !empty($this->filters['end_date_to'])) {
            $query->whereRaw('COALESCE(end_date, start_date)::date <= ?', [$this->filters['end_date_to']]);
        }

        $query->containsData($this->filters['contains_data'] ?? null);

        return $query->orderBy('start_date', 'desc');
    }

    /**
     * Define the column headers
     */
    public function headings(): array
    {
        return [
            '#',                      // Serial number
            'Activity Name EN',       // Activity Name in English
            'Activity Name AR',       // Activity Name in Arabic
            'Start Date',             // Start date
            'End Date',               // End date
            'Venue',                  // Venue/location
            'Parent Venue',           // Consolidated group (config/venues.php)
            'Activity Type',          // Type of activity
            'Activity Scope',         // Scope (Local/Regional/International)
            'Activity Portfolio',     // Portfolio category
            'Project Name',           // Associated Project Name
            'Content / Network',      // Content and network description
            'Experts',                // Experts involved
            'Status',                 // Status (planned/upcoming/ongoing/completed/cancelled)
            'Implementation Focal Points', // Implements / executes the activity
            'Data Focal Points',      // Participant data (existing focal points)
            'Reporting Focal Points',  // Documents & submits the activity report
            'Created By',             // Employee who created the activity
            'Created At',             // When the activity was created
            'Contains Data',          // Yes / No data / Not set, chosen from the activities index
            'Data Imported',          // Yes when the activity has at least one activity user
            'Schedule',               // Times / days, when the activity has them
        ];
    }

    /**
     * Map each activity to the Excel row
     */
    public function map($activity): array
    {
        $this->rowNumber++;
        
        // Get portfolios (Activity Portfolio)
        $portfolios = DB::table('portfolio_activities')
            ->join('portfolios', 'portfolio_activities.portfolio_id', '=', 'portfolios.portfolio_id')
            ->where('portfolio_activities.activity_id', $activity->activity_id)
            ->pluck('portfolios.name')
            ->implode(', ');
        
        // GET PROJECT NAME FROM project_activities and projects tables
        $projectNames = DB::table('project_activities')
            ->join('projects', 'project_activities.project_id', '=', 'projects.project_id')
            ->where('project_activities.activity_id', $activity->activity_id)
            ->pluck('projects.name')
            ->implode(', ');
        
        // FOCAL POINTS - USING PIVOT TABLE
        $focalPoints = DB::table('activity_focal_points')
            ->join('rp_focalpoints', 'rp_focalpoints.rp_focalpoints_id', '=', 'activity_focal_points.rp_focalpoints_id')
            ->leftJoin('employees', 'employees.employee_id', '=', 'rp_focalpoints.employee_id')
            ->where('activity_focal_points.activity_id', $activity->activity_id)
            ->whereNull('activity_focal_points.deleted_at')
            ->selectRaw("CONCAT(employees.first_name, ' ', employees.last_name) as full_name")
            ->pluck('full_name')
            ->implode(', ');
        
        // If no employees found, use the focal point name
        if (empty($focalPoints)) {
            $focalPoints = DB::table('activity_focal_points')
                ->join('rp_focalpoints', 'rp_focalpoints.rp_focalpoints_id', '=', 'activity_focal_points.rp_focalpoints_id')
                ->where('activity_focal_points.activity_id', $activity->activity_id)
                ->whereNull('activity_focal_points.deleted_at')
                ->pluck('rp_focalpoints.name')
                ->implode(', ');
        }
        
        // DETERMINE STATUS - exactly as displayed in the application
        $status = $this->determineStatus($activity);
        
        // Format dates (26-Feb-26 format)
        $startDate = $activity->start_date ? date('d-M-y', strtotime($activity->start_date)) : '';
        $endDate = $activity->end_date ? date('d-M-y', strtotime($activity->end_date)) : '';
        
        // Determine activity scope
        $activityScope = $activity->activity_scope ?? 'Local';
        
        return [
            $this->rowNumber,                      // # column
            $activity->activity_title_en ?? '',    // Activity Name EN
            $activity->activity_title_ar ?? '',    // Activity Name AR
            $startDate,                            // Start Date
            $endDate,                              // End Date
            $activity->venue ?? '',                // Venue
            $activity->parent_venue ?? '',         // Parent Venue
            $activity->activity_type ?? '',        // Activity Type
            $activityScope,                        // Activity Scope
            $portfolios ?: '',                     // Activity Portfolio
            $projectNames ?: '',                   // Project Name
            $activity->content_network ?? '',      // Content / Network
            $activity->experts ?? '',              // Experts
            $status,                               // Status
            $this->employeeNames($activity->implementationFocalPoints), // Implementation Focal Points
            $focalPoints ?: '',                    // Data Focal Point
            $this->employeeNames($activity->reportingFocalPoints),      // Reporting Focal Points
            $activity->creator
                ? trim($activity->creator->first_name . ' ' . $activity->creator->last_name)
                : '',                              // Created By
            $activity->created_at
                ? $activity->created_at->format('d-M-y H:i')
                : '',                              // Created At
            match ($activity->contains_data) { true => 'Yes', false => 'No data', default => 'Not set' }, // Contains Data
            $activity->data_imported ? 'Yes' : 'No', // Data Imported
            implode("\n", $activity->scheduleLines()), // Schedule
        ];
    }
    
    private function employeeNames($employees): string
    {
        return $employees->map(fn ($e) => trim($e->first_name . ' ' . $e->last_name))->filter()->implode(', ');
    }

    public function styles(Worksheet $sheet)
    {
        return [
            // Style the first row as bold
            1 => ['font' => ['bold' => true, 'size' => 12]],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                // Auto-size columns
                $columns = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N'];
                foreach ($columns as $column) {
                    $event->sheet->getDelegate()->getColumnDimension($column)->setAutoSize(true);
                }
                
                // Freeze the header row
                $event->sheet->getDelegate()->freezePane('A2');
                
                // Add filter to the header
                $event->sheet->getDelegate()->setAutoFilter('A1:V1');
                
                // Set header background color
                $event->sheet->getDelegate()->getStyle('A1:V1')->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFE0E0E0');
            },
        ];
    }
    
    /**
     * Determine status based on dates - exactly as displayed in the application
     * Returns: 'planned', 'upcoming', 'ongoing', 'completed', or 'cancelled'
     */
   /**
 * Determine status based on dates - exactly as displayed in the application
 * Returns: 'planned', 'upcoming', 'ongoing', 'completed', 'cancelled', or 'unknown'
 */
private function determineStatus($activity)
{
    $now = now();
    
    // Check if activity is cancelled (if you have this field)
    if (isset($activity->is_cancelled) && $activity->is_cancelled) {
        return 'cancelled';
    }
    
    // If no start date, status is unknown
    if (empty($activity->start_date)) {
        return 'unknown';
    }
    
    // Check if completed (end date exists and is in the past)
    if (!empty($activity->end_date) && $activity->end_date < $now) {
        return 'completed';
    }
    
    // Check if ongoing (start date is now or in the past, and activity is not completed)
    if ($activity->start_date <= $now) {
        // If no end date, it's unknown (as per your requirement)
        if (empty($activity->end_date)) {
            return 'unknown';
        }
        // If end date exists and is now or in the future
        if ($activity->end_date >= $now) {
            return 'ongoing';
        }
    }
    
    // Check if upcoming (start date is in the future)
    if ($activity->start_date > $now) {
        // If no end date, it's upcoming
        if (empty($activity->end_date)) {
            return 'upcoming';
        }
        return 'upcoming';
    }
    
    // Default fallback
    return 'unknown';
}
}