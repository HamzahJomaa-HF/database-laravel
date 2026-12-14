@extends('layouts.app')

@section('title', 'Projects Management')

@section('styles')
    <!-- Kendo UI CSS (for similar styling) -->
    <link href="https://kendo.cdn.telerik.com/themes/6.7.0/default/default-main.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #2563eb;
            --secondary-color: #64748b;
            --border-color: #e5e7eb;
            --table-header-bg: #f9fafb;
            --table-row-alt-bg: #f8fafc;
        }
        
        .page-title {
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 1.5rem;
            font-size: 1.5rem;
        }
        
        .main-div {
            background-color: white;
            border-radius: 0.5rem;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        
        
        
        .filtering-bar-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
        }

        .search-input-container {
            flex: 1;
            max-width: 400px;
            position: relative;
        }

        .search-input {
            width: 100%;
            padding: 0.625rem 2.5rem 0.625rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 0.375rem;
            font-size: 0.875rem;
            transition: all 0.2s;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .filters-container {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .filter-select {
            padding: 0.625rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 0.375rem;
            font-size: 0.875rem;
            background-color: white;
            color: #374151;
            min-width: 150px;
        }
        
        .scrollable-grid {
            overflow-x: auto;
        }
        
        .table-container {
            min-width: 100px;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table thead th {
            background-color: var(--table-header-bg);
            padding: 0.75rem 1rem;
            text-align: left;
            font-weight: 600;
            color: #374151;
            border-bottom: 2px solid var(--border-color);
            font-size: 0.875rem;
            white-space: nowrap;
        }
        
        .table tbody tr {
            border-bottom: 1px solid var(--border-color);
        }
        
        .table tbody tr:nth-child(even) {
            background-color: var(--table-row-alt-bg);
        }
        
        .table tbody td {
            padding: 1rem;
            font-size: 0.875rem;
            color: #4b5563;
            vertical-align: middle;
        }
        
        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
        }
        
        .bg-primary {
            background-color: var(--primary-color);
            color: white;
        }
        
        .bg-secondary {
            background-color: var(--secondary-color);
            color: white;
        }
        
        .reset-button {
            padding: 0.5rem 1rem;
            background-color: #ef4444;
            color: white;
            border: none;
            border-radius: 0.375rem;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        
        .reset-button:hover {
            background-color: #dc2626;
        }
        
        .pagination-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1.5rem;
            padding-top: 1rem;
            border-top: 1px solid var(--border-color);
        }
        
        .pagination-numbers {
            display: flex;
            gap: 0.5rem;
        }
        
        .pagination-button {
            padding: 0.5rem 0.75rem;
            border: 1px solid var(--border-color);
            background-color: white;
            color: #374151;
            border-radius: 0.375rem;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .pagination-button:hover {
            background-color: #f3f4f6;
        }
        
        .pagination-button.active {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        
        .pagination-nav-button {
            padding: 0.5rem;
            border: 1px solid var(--border-color);
            background-color: white;
            color: #374151;
            border-radius: 0.375rem;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .pagination-nav-button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .pagination-nav-button:hover:not(:disabled) {
            background-color: #f3f4f6;
        }
        
        .pagination-info {
            font-size: 0.875rem;
            color: var(--secondary-color);
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #6b7280;
        }
        
        .empty-state-icon {
            width: 4rem;
            height: 4rem;
            color: #d1d5db;
            margin-bottom: 1rem;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 0.625rem 1.25rem;
            border-radius: 0.375rem;
            font-weight: 500;
            font-size: 0.875rem;
            cursor: pointer;
            transition: background-color 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }
        
        .btn-primary:hover {
            background-color: #1d4ed8;
            color: white;
            text-decoration: none;
        }
        
        .btn-outline {
            background-color: white;
            color: var(--primary-color);
            border: 1px solid var(--primary-color);
            padding: 0.625rem 1.25rem;
            border-radius: 0.375rem;
            font-weight: 500;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }
        
        .btn-outline:hover {
            background-color: #eff6ff;
            color: var(--primary-color);
            text-decoration: none;
        }
        
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
        }
        
        .btn-outline-primary {
            background-color: white;
            color: var(--primary-color);
            border: 1px solid var(--primary-color);
            border-radius: 0.375rem;
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
        }
        
        .btn-outline-primary:hover {
            background-color: #eff6ff;
            color: var(--primary-color);
            text-decoration: none;
        }
        
        .btn-outline-secondary {
            background-color: white;
            color: var(--secondary-color);
            border: 1px solid var(--secondary-color);
            border-radius: 0.375rem;
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
        }
        
        .btn-outline-secondary:hover {
            background-color: #f3f4f6;
            color: var(--secondary-color);
            text-decoration: none;
        }
        
        .btn-outline-danger {
            background-color: white;
            color: #ef4444;
            border: 1px solid #ef4444;
            border-radius: 0.375rem;
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .btn-outline-danger:hover {
            background-color: #fee2e2;
            color: #dc2626;
        }
        
        .d-flex {
            display: flex;
        }
        
        .align-items-center {
            align-items: center;
        }
        
        .gap-2 {
            gap: 0.5rem;
        }
        
        .gap-3 {
            gap: 1rem;
        }
        
        .me-3 {
            margin-right: 1rem;
        }
        
        .mb-2 {
            margin-bottom: 0.5rem;
        }
        
        .mb-3 {
            margin-bottom: 0.75rem;
        }
        
        .mb-4 {
            margin-bottom: 1rem;
        }
        
        .mt-3 {
            margin-top: 0.75rem;
        }
        
        .mt-4 {
            margin-top: 1rem;
        }
        
        .fw-medium {
            font-weight: 500;
        }
        
        .text-muted {
            color: #6b7280;
        }
        
        .small {
            font-size: 0.75rem;
        }
        
        .project-type-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 0.375rem;
            font-size: 0.75rem;
            font-weight: 600;
            text-align: center;
            white-space: nowrap;
            background-color: #dbeafe;
            color: #1e40af;
        }
        
        .project-group-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 0.375rem;
            font-size: 0.75rem;
            font-weight: 600;
            text-align: center;
            white-space: nowrap;
            background-color: #dcfce7;
            color: #166534;
        }
        
        .hierarchy-indent {
            padding-left: 2rem;
        }
        
        .hierarchy-icon {
            color: #9ca3af;
            margin-right: 0.5rem;
        }
        
        .external-id {
            font-size: 0.875rem;
            color: #4b5563;
            font-weight: 500;
        }
        
        .status-active {
            color: #10b981;
            font-weight: 500;
        }
        
        .status-inactive {
            color: #ef4444;
            font-weight: 500;
        }
        
        .date-info {
            font-size: 0.75rem;
            color: #6b7280;
        }
        
        .program-badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            border-radius: 0.375rem;
            font-size: 0.75rem;
            font-weight: 500;
            background-color: #f3f4f6;
            color: #4b5563;
        }
        
        @media (max-width: 768px) {
            .filtering-bar-container {
                flex-direction: column;
                align-items: stretch;
            }
            
            .search-input-container {
                max-width: 100%;
            }
            
            .filters-container {
                flex-wrap: wrap;
            }
            
            .table-container {
                min-width: auto;
            }
            
            .scrollable-grid {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
        }
    </style>
@endsection

@section('content')
<div class="dashboard-content">
    <div class="main-div">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="page-title">Projects Management</h4>
            <div class="action-buttons">
                @canDo('Projects', 'create')
                <a href="{{ route('projects.create') }}" class="btn-primary">
                    <i class="fas fa-plus"></i> Create Project
                </a>
                @endcanDo
            </div>
        </div>

        <!-- Filtering Bar -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="filtering-bar-container" style="flex-direction: column; align-items: stretch;">
                    <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                        <div class="search-input-container" style="flex: 1; min-width: 200px;">
                            <input type="text"
                                   class="search-input"
                                   placeholder="Search by project name, external ID, or folder name..."
                                   value="{{ request('search') }}"
                                   id="searchInput">
                        </div>
                    </div>
                    <div class="filters-container" style="margin-top: 0.5rem;">
                        <select class="filter-select" id="programFilter">
                            <option value="">All Programs</option>
                            @foreach($programs as $program)
                                <option value="{{ $program->program_id }}" {{ request('program_id') == $program->program_id ? 'selected' : '' }}>
                                    {{ $program->name }}
                                </option>
                            @endforeach
                        </select>

                        <select class="filter-select" id="parentProjectFilter">
                            <option value="">All Parent Projects</option>
                            @foreach($parentProjects as $parent)
                                <option value="{{ $parent->project_id }}" {{ request('parent_project_id') == $parent->project_id ? 'selected' : '' }}>
                                    {{ $parent->name }}
                                </option>
                            @endforeach
                        </select>

                        <div style="display: flex; gap: 0.5rem; align-items: center;">
                            <input type="date" class="filter-select" id="startDateFilter" value="{{ request('start_date') }}" title="Projects starting on or after" style="min-width: 140px;">
                            <span>to</span>
                            <input type="date" class="filter-select" id="endDateFilter" value="{{ request('end_date') }}" title="Projects ending on or before" style="min-width: 140px;">
                        </div>

                        <button class="btn-outline" onclick="resetFilters()">
                            <i class="fas fa-redo"></i> Reset
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Projects Count -->
        <div class="mb-3">
            <span class="text-muted">Total Projects: {{ $projects->total() }}</span>
        </div>

        <!-- Table -->
        <div class="scrollable-grid">
            <div class="table-container">
                @if($projects->count() > 0)
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Project Name</th>
                                <th>Program</th>
                                <th>External ID</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($projects as $project)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        @if($project->parent)
                                            <i class="fas fa-level-up-alt hierarchy-icon"></i>
                                        @endif
                                        <div>
                                            <div class="fw-medium">{{ $project->name }}</div>
                                            @if($project->folder_name)
                                                <div class="small text-muted">
                                                    <i class="fas fa-folder"></i> {{ $project->folder_name }}
                                                </div>
                                            @endif
                                            @if($project->children->count() > 0)
                                                <div class="small text-muted">
                                                    <i class="fas fa-sitemap"></i> {{ $project->children->count() }} child project(s)
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                
                                <td>
                                    @if($project->program)
                                        <span class="program-badge">{{ $project->program->name }}</span>
                                    @else
                                        <span class="text-muted">No program</span>
                                    @endif
                                </td>
                              
                                <td>
                                    <span class="external-id">{{ $project->external_id ?? '-' }}</span>
                                </td>
                                
                                
                                
                                <td>
                                    <div class="d-flex gap-2">
                                        @canDo('Projects', 'edit')
                                        <a href="{{ route('projects.edit', $project->project_id) }}"
                                           class="btn-outline-secondary btn-sm"
                                           title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        @endcanDo

                                        @canDo('Projects', 'delete')
                                        <form action="{{ route('projects.destroy', $project->project_id) }}"
                                              method="POST"
                                              class="d-inline"
                                              onsubmit="return confirm('Are you sure you want to delete this project? This action cannot be undone.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-outline-danger btn-sm" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                        @endcanDo
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="empty-state">
                        <i class="fas fa-tasks empty-state-icon"></i>
                        <h5 class="mb-2">No projects found</h5>
                        <p class="text-muted">Create your first project to get started</p>
                        <div class="d-flex gap-2 justify-content-center mt-3">
                            @canDo('Projects', 'create')
                            <a href="{{ route('projects.create') }}" class="btn-primary">
                                <i class="fas fa-plus"></i> Create Project
                            </a>
                            @endcanDo
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Pagination -->
        @if($projects->hasPages())
        <div class="pagination-container">
            <div class="pagination-info">
                Showing {{ $projects->firstItem() }} to {{ $projects->lastItem() }} of {{ $projects->total() }} entries
            </div>

            <div class="pagination-numbers">
                {{-- First Page --}}
                @if($projects->onFirstPage())
                    <button class="pagination-nav-button" disabled title="First Page">
                        <i class="fas fa-angle-double-left"></i>
                    </button>
                @else
                    <a href="{{ $projects->appends(request()->query())->url(1) }}" class="pagination-nav-button" title="First Page">
                        <i class="fas fa-angle-double-left"></i>
                    </a>
                @endif

                {{-- Previous Page --}}
                @if($projects->onFirstPage())
                    <button class="pagination-nav-button" disabled title="Previous Page">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                @else
                    <a href="{{ $projects->appends(request()->query())->previousPageUrl() }}" class="pagination-nav-button" title="Previous Page">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                @endif

                {{-- Page Numbers with dynamic range --}}
                @php
                    $currentPage = $projects->currentPage();
                    $lastPage = $projects->lastPage();
                    $start = max(1, $currentPage - 2);
                    $end = min($lastPage, $currentPage + 2);

                    if ($start > 1) {
                        echo '<a href="' . $projects->appends(request()->query())->url(1) . '" class="pagination-button">1</a>';
                        if ($start > 2) {
                            echo '<span class="pagination-ellipsis">...</span>';
                        }
                    }

                    for ($i = $start; $i <= $end; $i++) {
                        if ($i == $currentPage) {
                            echo '<span class="pagination-button active">' . $i . '</span>';
                        } else {
                            echo '<a href="' . $projects->appends(request()->query())->url($i) . '" class="pagination-button">' . $i . '</a>';
                        }
                    }

                    if ($end < $lastPage) {
                        if ($end < $lastPage - 1) {
                            echo '<span class="pagination-ellipsis">...</span>';
                        }
                        echo '<a href="' . $projects->appends(request()->query())->url($lastPage) . '" class="pagination-button">' . $lastPage . '</a>';
                    }
                @endphp

                {{-- Next Page --}}
                @if($projects->hasMorePages())
                    <a href="{{ $projects->appends(request()->query())->nextPageUrl() }}" class="pagination-nav-button" title="Next Page">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                @else
                    <button class="pagination-nav-button" disabled title="Next Page">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                @endif

                {{-- Last Page --}}
                @if($projects->hasMorePages())
                    <a href="{{ $projects->appends(request()->query())->url($projects->lastPage()) }}" class="pagination-nav-button" title="Last Page">
                        <i class="fas fa-angle-double-right"></i>
                    </a>
                @else
                    <button class="pagination-nav-button" disabled title="Last Page">
                        <i class="fas fa-angle-double-right"></i>
                    </button>
                @endif
            </div>

            <div class="pagination-perpage">
                <label class="text-muted small me-2">Rows per page:</label>
                <select class="filter-select" onchange="changePerPage(this.value)">
                    <option value="10" {{ $projects->perPage() == 10 ? 'selected' : '' }}>10</option>
                    <option value="25" {{ $projects->perPage() == 25 ? 'selected' : '' }}>25</option>
                    <option value="50" {{ $projects->perPage() == 50 ? 'selected' : '' }}>50</option>
                    <option value="100" {{ $projects->perPage() == 100 ? 'selected' : '' }}>100</option>
                </select>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection

@section('scripts')
    <script>
        // Search functionality
        const searchInput = document.getElementById('searchInput');
        // REMOVE THIS: const projectTypeFilter = document.getElementById('projectTypeFilter');
        const programFilter = document.getElementById('programFilter');
        const parentProjectFilter = document.getElementById('parentProjectFilter');
        
        let searchTimeout;
        
        searchInput.addEventListener('keyup', function(e) {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                applyFilters();
            }, 500);
        });
        
        // REMOVE THIS: projectTypeFilter.addEventListener('change', applyFilters);
        programFilter.addEventListener('change', applyFilters);
        parentProjectFilter.addEventListener('change', applyFilters);
        const startDateFilter = document.getElementById('startDateFilter');
        const endDateFilter = document.getElementById('endDateFilter');
        startDateFilter.addEventListener('change', applyFilters);
        endDateFilter.addEventListener('change', applyFilters);
        
        function applyFilters() {
            const params = new URLSearchParams();
            
            if (searchInput.value) {
                params.set('search', searchInput.value);
            }
            
            // REMOVE THIS: if (projectTypeFilter.value) {
            //     params.set('project_type', projectTypeFilter.value);
            // }
            
            if (programFilter.value) {
                params.set('program_id', programFilter.value);
            }
            
            if (parentProjectFilter.value) {
                params.set('parent_project_id', parentProjectFilter.value);
            }

            if (startDateFilter.value) {
                params.set('start_date', startDateFilter.value);
            }

            if (endDateFilter.value) {
                params.set('end_date', endDateFilter.value);
            }
            
            // Keep per_page if exists
            const currentPerPage = new URLSearchParams(window.location.search).get('per_page');
            if (currentPerPage) {
                params.set('per_page', currentPerPage);
            }
            
            window.location.href = '{{ route("projects.index") }}?' + params.toString();
        }
        
        function resetFilters() {
            window.location.href = '{{ route("projects.index") }}';
        }

        function removeFilter(key) {
            const params = new URLSearchParams(window.location.search);
            params.delete(key);
            window.location.href = '{{ route("projects.index") }}?' + params.toString();
        }
        
        function changePerPage(value) {
            const params = new URLSearchParams(window.location.search);
            params.set('per_page', value);
            window.location.href = '{{ route("projects.index") }}?' + params.toString();
        }
        
        // Initialize page with current filters
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            
            if (urlParams.get('search')) {
                searchInput.value = urlParams.get('search');
            }
        });
    </script>
@endsection