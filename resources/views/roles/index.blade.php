@extends('layouts.app')

@section('title', 'Roles Management')

@section('styles')
<style>
    :root {
        --primary-color: #2563eb;
        --secondary-color: #64748b;
        --border-color: #e5e7eb;
        --card-bg: #ffffff;
        --success-color: #10b981;
        --warning-color: #f59e0b;
        --danger-color: #dc2626;
    }
    
    .page-title {
        font-weight: bold;
        color: var(--primary-color);
        margin: 0;
        font-size: 1.5rem;
    }
    
    .buttons-wrapper {
        display: flex;
        gap: 0.75rem;
    }
    
    .btn {
        padding: 0.625rem 1.25rem;
        border-radius: 0.375rem;
        font-weight: 500;
        font-size: 0.875rem;
        cursor: pointer;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        border: 1px solid transparent;
    }
    
    .btn-primary {
        background-color: var(--primary-color);
        color: white;
        border-color: var(--primary-color);
    }
    
    .btn-primary:hover {
        background-color: #1d4ed8;
        border-color: #1d4ed8;
    }
    
    .btn-outline-primary {
        background-color: white;
        color: var(--primary-color);
        border-color: var(--primary-color);
    }
    
    .btn-outline-primary:hover {
        background-color: #eff6ff;
    }
    
    .card {
        background-color: var(--card-bg);
        border: 1px solid var(--border-color);
        border-radius: 0.5rem;
        margin-bottom: 1.5rem;
    }
    
    .card-body {
        padding: 1.5rem;
    }
    
    .filter-row {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1rem;
        background-color: white;
        border-radius: 0.5rem;
        border: 1px solid var(--border-color);
        margin-bottom: 1.5rem;
    }
    
    .search-input-container {
        flex: 1;
        position: relative;
    }
    
    .search-input {
        width: 100%;
        padding: 0.625rem 0.875rem 0.625rem 2.5rem;
        border: 1px solid var(--border-color);
        border-radius: 0.375rem;
        font-size: 0.875rem;
    }
    
    .search-icon {
        position: absolute;
        left: 0.875rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--secondary-color);
    }
    
    .nav-tabs {
        border-bottom: 1px solid var(--border-color);
        margin-bottom: 1.5rem;
    }
    
    .nav-tabs .nav-link {
        border: none;
        color: var(--secondary-color);
        font-weight: 500;
        padding: 0.75rem 1.5rem;
    }
    
    .nav-tabs .nav-link.active {
        color: var(--primary-color);
        border-bottom: 2px solid var(--primary-color);
        background-color: transparent;
    }
    
    .table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }
    
    .table th {
        background-color: #f9fafb;
        padding: 1rem;
        font-weight: 600;
        color: #4b5563;
        border-bottom: 1px solid var(--border-color);
        text-align: left;
    }
    
    .table td {
        padding: 1rem;
        border-bottom: 1px solid var(--border-color);
        vertical-align: middle;
    }
    
    .table tbody tr:hover {
        background-color: #f9fafb;
    }
    
    .badge {
        display: inline-flex;
        align-items: center;
        padding: 0.25rem 0.625rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 500;
    }
    
    .badge-success {
        background-color: #d1fae5;
        color: #065f46;
    }
    
    .badge-warning {
        background-color: #fef3c7;
        color: #92400e;
    }
    
    .badge-danger {
        background-color: #fee2e2;
        color: #991b1b;
    }
    
    .badge-info {
        background-color: #dbeafe;
        color: #1e40af;
    }
    
    .toggle-container {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    
    .toggle {
        width: 3.5rem;
        height: 2rem;
        background-color: #d1d5db;
        border-radius: 1rem;
        position: relative;
        cursor: pointer;
        transition: background-color 0.3s;
    }
    
    .toggle-on {
        background-color: var(--success-color);
    }
    
    .toggle-knob {
        position: absolute;
        top: 0.25rem;
        left: 0.25rem;
        width: 1.5rem;
        height: 1.5rem;
        background-color: white;
        border-radius: 50%;
        transition: transform 0.3s;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }
    
    .toggle-on .toggle-knob {
        transform: translateX(1.5rem);
    }
    
    .pagination {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 0.5rem;
        margin-top: 2rem;
    }
    
    .page-link {
        padding: 0.5rem 0.875rem;
        border: 1px solid var(--border-color);
        background-color: white;
        color: var(--secondary-color);
        border-radius: 0.375rem;
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .page-link:hover {
        background-color: #f9fafb;
    }
    
    .page-link.active {
        background-color: var(--primary-color);
        color: white;
        border-color: var(--primary-color);
    }
    
    .empty-state {
        text-align: center;
        padding: 3rem;
        color: var(--secondary-color);
    }
    
    .empty-state-icon {
        font-size: 3rem;
        color: var(--border-color);
        margin-bottom: 1rem;
    }
    
    .action-buttons {
        display: flex;
        gap: 0.5rem;
    }
    
    .action-btn {
        padding: 0.375rem;
        border: none;
        background: none;
        color: var(--secondary-color);
        cursor: pointer;
        border-radius: 0.25rem;
        transition: all 0.2s;
    }
    
    .action-btn:hover {
        background-color: #f9fafb;
        color: var(--primary-color);
    }
    
    @media (max-width: 768px) {
        .filter-row {
            flex-direction: column;
            align-items: stretch;
        }
        
        .buttons-wrapper {
            flex-direction: column;
        }
        
        .action-buttons {
            flex-direction: column;
        }
        
        .table {
            display: block;
            overflow-x: auto;
        }
    }

    /* Pagination (matches Activity Users) */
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

    .filter-select {
        padding: 0.625rem 1rem;
        border: 1px solid var(--border-color);
        border-radius: 0.375rem;
        font-size: 0.875rem;
        background-color: white;
        color: #374151;
        min-width: 150px;
    }
</style>
@endsection

@section('content')
<div class="container-fluid p-4">
    <!-- Page Header -->
    <div class="d-flex flex-row w-100 justify-content-between mb-4">
        <h1 class="page-title">Roles Management</h1>
        <div class="buttons-wrapper">
            @canDo('Roles', 'create')
                <a href="{{ route('roles.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Create Role
                </a>
            @endcanDo
        </div>
    </div>

    <!-- Filter Row -->
    <div class="filter-row">
        <div class="search-input-container">
            <i class="fas fa-search search-icon"></i>
            <input type="text" 
                   class="search-input" 
                   placeholder="Search roles..." 
                   value="{{ request('search') }}"
                   id="searchInput">
        </div>
        
        <select class="filter-select" id="usageFilter" title="Filter by whether employees are assigned to the role">
            <option value="">All Roles</option>
            <option value="in_use" {{ request('usage') === 'in_use' ? 'selected' : '' }}>In use (has employees)</option>
            <option value="unused" {{ request('usage') === 'unused' ? 'selected' : '' }}>Not in use (no employees)</option>
        </select>
        
        <button class="btn btn-none" type="button" onclick="resetRoleFilters()" title="Reset filters">
            <i class="fas fa-sync-alt"></i>
        </button>
    </div>

    <!-- Tabs -->
    <ul class="nav nav-tabs" id="rolesTab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="roles-tab" data-bs-toggle="tab" data-bs-target="#roles" type="button">
                Roles
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="permissions-tab" data-bs-toggle="tab" data-bs-target="#permissions" type="button">
                Permissions
            </button>
        </li>
    </ul>

    <!-- Tab Content -->
    <div class="tab-content" id="rolesTabContent">
        <!-- Roles Tab -->
        <div class="tab-pane fade show active" id="roles" role="tabpanel">
            @if($roles->count() > 0)
                <div class="card">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Role Name</th>
                                        <th>Description</th>
                                        <th>Permissions</th>
                                        <th>Assigned Users</th>
                                        <th>Status</th>
                                        <th>Created At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($roles as $role)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <i class="fas fa-user-tag text-primary me-2"></i>
                                                    <strong>{{ $role->role_name }}</strong>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="text-muted">
                                                    {{ $role->description ?: 'No description' }}
                                                </span>
                                            </td>
                                            <td>
                                                @if($role->moduleAccesses && $role->moduleAccesses->count() > 0)
                                                    <div class="d-flex flex-wrap gap-1">
                                                        @foreach($role->moduleAccesses->take(3) as $access)
                                                            <span class="badge badge-info">
                                                                {{ $access->module }}
                                                            </span>
                                                        @endforeach
                                                        @if($role->moduleAccesses->count() > 3)
                                                            <span class="badge">
                                                                +{{ $role->moduleAccesses->count() - 3 }} more
                                                            </span>
                                                        @endif
                                                    </div>
                                                @else
                                                    <span class="text-muted">No permissions</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge badge-success">
                                                    {{ $role->employees_count }} users
                                                </span>
                                            </td>
                                            <td>
                                                <div class="toggle-container">
                                                    <span class="text-success">
                                                        <i class="fas fa-circle"></i> Active
                                                    </span>
                                                </div>
                                            </td>
                                            <td>
                                                {{ $role->created_at->format('d/m/Y') }}
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    @canDo('Roles', 'view')
                                                        <a href="{{ route('roles.show', $role) }}"
                                                           class="action-btn"
                                                           title="View">

                                                        </a>
                                                    @endcanDo
                                                    @canDo('Roles', 'edit')
                                                        <a href="{{ route('roles.edit', $role) }}"
                                                           class="action-btn"
                                                           title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                    @endcanDo

                                                    @canDo('Roles', 'delete')
                                                        <form action="{{ route('roles.destroy', $role) }}"
                                                              method="POST"
                                                              class="d-inline"
                                                              onsubmit="return confirm('Are you sure you want to delete this role?')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit"
                                                                    class="action-btn text-danger"
                                                                    title="Delete">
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
                        </div>
                    </div>
                </div>

                <!-- Pagination -->
                @if($roles->hasPages())
                <div class="pagination-container">
                    <div class="pagination-info">
                        Showing {{ $roles->firstItem() }} to {{ $roles->lastItem() }} of {{ $roles->total() }} entries
                    </div>

                    <div class="pagination-numbers">
                        {{-- First Page --}}
                        @if($roles->onFirstPage())
                            <button class="pagination-nav-button" disabled title="First Page">
                                <i class="fas fa-angle-double-left"></i>
                            </button>
                        @else
                            <a href="{{ $roles->appends(request()->query())->url(1) }}" class="pagination-nav-button" title="First Page">
                                <i class="fas fa-angle-double-left"></i>
                            </a>
                        @endif

                        {{-- Previous Page --}}
                        @if($roles->onFirstPage())
                            <button class="pagination-nav-button" disabled title="Previous Page">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                        @else
                            <a href="{{ $roles->appends(request()->query())->previousPageUrl() }}" class="pagination-nav-button" title="Previous Page">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        @endif

                        {{-- Page Numbers with dynamic range --}}
                        @php
                            $currentPage = $roles->currentPage();
                            $lastPage = $roles->lastPage();
                            $start = max(1, $currentPage - 2);
                            $end = min($lastPage, $currentPage + 2);

                            if ($start > 1) {
                                echo '<a href="' . $roles->appends(request()->query())->url(1) . '" class="pagination-button">1</a>';
                                if ($start > 2) {
                                    echo '<span class="pagination-ellipsis">...</span>';
                                }
                            }

                            for ($i = $start; $i <= $end; $i++) {
                                if ($i == $currentPage) {
                                    echo '<span class="pagination-button active">' . $i . '</span>';
                                } else {
                                    echo '<a href="' . $roles->appends(request()->query())->url($i) . '" class="pagination-button">' . $i . '</a>';
                                }
                            }

                            if ($end < $lastPage) {
                                if ($end < $lastPage - 1) {
                                    echo '<span class="pagination-ellipsis">...</span>';
                                }
                                echo '<a href="' . $roles->appends(request()->query())->url($lastPage) . '" class="pagination-button">' . $lastPage . '</a>';
                            }
                        @endphp

                        {{-- Next Page --}}
                        @if($roles->hasMorePages())
                            <a href="{{ $roles->appends(request()->query())->nextPageUrl() }}" class="pagination-nav-button" title="Next Page">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        @else
                            <button class="pagination-nav-button" disabled title="Next Page">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        @endif

                        {{-- Last Page --}}
                        @if($roles->hasMorePages())
                            <a href="{{ $roles->appends(request()->query())->url($roles->lastPage()) }}" class="pagination-nav-button" title="Last Page">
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
                            <option value="10" {{ $roles->perPage() == 10 ? 'selected' : '' }}>10</option>
                            <option value="25" {{ $roles->perPage() == 25 ? 'selected' : '' }}>25</option>
                            <option value="50" {{ $roles->perPage() == 50 ? 'selected' : '' }}>50</option>
                            <option value="100" {{ $roles->perPage() == 100 ? 'selected' : '' }}>100</option>
                        </select>
                    </div>
                </div>
                @endif
            @else
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-user-tag"></i>
                    </div>
                    <h4>No roles found</h4>
                    <p>Create your first role to get started</p>
                    @canDo('Roles', 'create')
                        <a href="{{ route('roles.create') }}" class="btn btn-primary mt-3">
                            <i class="fas fa-plus"></i> Create Role
                        </a>
                    @endcanDo
                </div>
            @endif
        </div>

        <!-- Permissions Tab -->
        <div class="tab-pane fade" id="permissions" role="tabpanel">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Module Permissions</h5>
                    <p class="text-muted">Manage module access permissions for different roles</p>
                    <!-- Add permissions management content here -->
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    function changePerPage(value) {
        const params = new URLSearchParams(window.location.search);
        params.set('per_page', value);
        window.location.href = '{{ route("roles.index") }}?' + params.toString();
    }

    // Filters are applied server-side so they cover every page, not just the visible one
    function applyRoleFilters() {
        const params = new URLSearchParams();
        const search = document.getElementById('searchInput').value.trim();
        const usage  = document.getElementById('usageFilter').value;
        if (search) params.set('search', search);
        if (usage)  params.set('usage', usage);
        const perPage = new URLSearchParams(window.location.search).get('per_page');
        if (perPage) params.set('per_page', perPage);
        window.location.href = '{{ route("roles.index") }}?' + params.toString();
    }

    function resetRoleFilters() {
        window.location.href = '{{ route("roles.index") }}';
    }

    let roleSearchTimeout;
    document.getElementById('searchInput').addEventListener('keyup', function () {
        clearTimeout(roleSearchTimeout);
        roleSearchTimeout = setTimeout(applyRoleFilters, 500);
    });
    document.getElementById('usageFilter').addEventListener('change', applyRoleFilters);

    // Toggle functionality
    document.querySelectorAll('.toggle').forEach(toggle => {
        toggle.addEventListener('click', function() {
            this.classList.toggle('toggle-on');
        });
    });

    // Tab switching
    const triggerTabList = document.querySelectorAll('#rolesTab button')
    triggerTabList.forEach(triggerEl => {
        const tabTrigger = new bootstrap.Tab(triggerEl)
        
        triggerEl.addEventListener('click', event => {
            event.preventDefault()
            tabTrigger.show()
        })
    });

    // Delete confirmation
    function confirmDelete(event) {
        if (!confirm('Are you sure you want to delete this role?')) {
            event.preventDefault();
            return false;
        }
        return true;
    }
</script>
@endsection