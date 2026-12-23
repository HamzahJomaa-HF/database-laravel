<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Reporting\ReportingImportController;
use App\Http\Controllers\UserController as UserController;
use App\Http\Controllers\ActionPlanController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\CredentialsEmployeeController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ModuleAccessController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\CopController;
use App\Http\Controllers\ActivityUserController;
use App\Http\Controllers\FinancialController;

use Illuminate\Support\Facades\DB;

use App\Http\Controllers\FinancialImportController;
use App\Http\Controllers\AnalyticsController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// ============================================================================
// PUBLIC ROUTES - Accessible WITHOUT authentication
// ============================================================================

Route::get('/', function () {
    return view('welcome');
})->middleware('auth')->name('home');

// ============================================================================
// AUTHENTICATION ROUTES
// ============================================================================
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// ============================================================================
// PROTECTED ROUTES - Authentication Required
// ============================================================================
Route::middleware(['auth:employee'])->group(function () {
    
    // ------------------------------------------------------------------------
    // DASHBOARD
    // ------------------------------------------------------------------------
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ------------------------------------------------------------------------
    // ANALYTICS DASHBOARD
    // ------------------------------------------------------------------------
    Route::middleware(['hasPermission:Analytics.view,Analytics.full'])
        ->get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

    // ============================================================================
    // PROGRAMS/CENTERS MANAGEMENT ROUTES WITH PERMISSIONS
    // ============================================================================

    // CREATE ROUTES - Require create or manage or full permissions
    Route::middleware(['hasPermission:programs.create,programs.manage,programs.full'])
        ->group(function () {
            Route::get('/center/create', [ProgramController::class, 'createCenter'])->name('createCenter');
            Route::get('/program/create', [ProgramController::class, 'createFlagshipLocal'])->name('create.flagshiplocal');
            Route::get('/subprogram/create', [ProgramController::class, 'createSubprogram'])->name('create.subprogram');
        });

    // STORE ROUTES (POST) - Require create or manage or full permissions
    Route::middleware(['hasPermission:programs.create,programs.manage,programs.full'])
        ->group(function () {
            Route::post('/center/create', [ProgramController::class, 'storeCenter'])->name('storeCenter');
            Route::post('/program/create', [ProgramController::class, 'storeFlagshipLocal'])->name('storeFlagshipLocal');
            Route::post('/subprogram/create', [ProgramController::class, 'storeSubprogram'])->name('storeSubprogram');
        });

    // EDIT ROUTES - Require edit or manage or full permissions
    Route::middleware(['hasPermission:programs.edit,programs.manage,programs.full'])
        ->group(function () {
            Route::get('/center/{id}/edit', [ProgramController::class, 'editCenter'])->name('editCenter');
            Route::put('/center/{id}/update', [ProgramController::class, 'updateCenter'])->name('updateCenter');
            Route::get('/program/{id}/edit', [ProgramController::class, 'editFlagshipLocal'])->name('edit.flagshiplocal');
            Route::put('/program/{id}/update', [ProgramController::class, 'updateFlagshipLocal'])->name('update.flagshiplocal');
            Route::get('/subprogram/{id}/edit', [ProgramController::class, 'editSubprogram'])->name('edit.subprogram');
            Route::put('/subprogram/{id}/update', [ProgramController::class, 'updateSubprogram'])->name('update.subprogram');
        });

    // Programs/Centers Management Routes
    Route::prefix('programs')->name('programs.')->group(function () {
        // View all programs - Requires view, manage, or full
        Route::middleware(['hasPermission:programs.view,programs.manage,programs.full'])
            ->get('/', [ProgramController::class, 'index'])->name('index');
        
        // Delete program - Requires delete, manage, or full
        Route::middleware(['hasPermission:programs.delete,programs.manage,programs.full'])
            ->delete('/{id}', [ProgramController::class, 'destroy'])->name('destroy');
    });

    // Centers specific routes
    Route::prefix('centers')->name('centers.')->group(function () {
        // View centers - Requires view, manage, or full
        Route::middleware(['hasPermission:programs.view,programs.manage,programs.full'])
            ->get('/', [ProgramController::class, 'index'])->name('index')
            ->defaults('type', 'Center');
        
        // Create center - Requires create, manage, or full
        Route::middleware(['hasPermission:programs.create,programs.manage,programs.full'])
            ->get('/create', [ProgramController::class, 'create'])->name('create')
            ->defaults('type', 'Center');
    });

    // Sub-programs specific routes
    Route::prefix('sub-programs')->name('sub-programs.')->group(function () {
        // View sub-programs - Requires view, manage, or full
        Route::middleware(['hasPermission:programs.view,programs.manage,programs.full'])
            ->get('/', [ProgramController::class, 'index'])->name('index')
            ->defaults('program_type', 'Sub-Program');
    });

    // ------------------------------------------------------------------------
    // EMPLOYEES MANAGEMENT
    // ------------------------------------------------------------------------
    // NOTE: each route below carries its OWN required permission level directly —
    // they are intentionally NOT nested inside a single outer ->middleware() group.
    // Nesting a specific action (e.g. "create") inside a group gated by a different
    // level (e.g. "view") makes both apply (AND), so a role granted ONLY "create"
    // would be rejected by the outer "view" gate before ever reaching the route.
    Route::prefix('employees')->name('employees.')->group(function () {
            Route::middleware(['hasPermission:Employees.view,Employees.manage,Employees.full'])
                ->get('/', [EmployeeController::class, 'index'])->name('index');
            Route::middleware(['hasPermission:Employees.create,Employees.manage,Employees.full'])
                ->get('/create', [EmployeeController::class, 'create'])->name('create');
            Route::middleware(['hasPermission:Employees.create,Employees.manage,Employees.full'])
                ->post('/', [EmployeeController::class, 'store'])->name('store');
            Route::middleware(['hasPermission:Employees.view,Employees.manage,Employees.full'])
                ->get('/{employee}', [EmployeeController::class, 'show'])->name('show');
            Route::middleware(['hasPermission:Employees.edit,Employees.manage,Employees.full'])
                ->get('/{employee}/edit', [EmployeeController::class, 'edit'])->name('edit');
            Route::middleware(['hasPermission:Employees.edit,Employees.manage,Employees.full'])
                ->put('/{employee}', [EmployeeController::class, 'update'])->name('update');
            Route::middleware(['hasPermission:Employees.delete,Employees.manage,Employees.full'])
                ->delete('/{employee}', [EmployeeController::class, 'destroy'])->name('destroy');
            Route::middleware(['hasPermission:Employees.activate,Employees.manage,Employees.full'])
                ->put('/{employee}/activate', [EmployeeController::class, 'activate'])->name('activate');
            Route::middleware(['hasPermission:Employees.deactivate,Employees.manage,Employees.full'])
                ->put('/{employee}/deactivate', [EmployeeController::class, 'deactivate'])->name('deactivate');
            Route::middleware(['hasPermission:Employees.restore,Employees.manage,Employees.full'])
                ->put('/{employee}/restore', [EmployeeController::class, 'restore'])->name('restore');
            Route::middleware(['hasPermission:Employees.force_delete,Employees.manage,Employees.full'])
                ->delete('/{employee}/force-delete', [EmployeeController::class, 'forceDelete'])->name('force-delete');
            Route::middleware(['hasPermission:Employees.toggle_status,Employees.manage,Employees.full'])
                ->put('/{employee}/toggle-status', [EmployeeController::class, 'toggleStatus'])->name('toggle-status');
            Route::middleware(['hasPermission:Employees.view_trashed,Employees.view,Employees.manage,Employees.full'])
                ->get('/trashed', [EmployeeController::class, 'trashed'])->name('trashed');

            // Utility routes
            Route::middleware(['hasPermission:Employees.view,Employees.manage,Employees.full'])
                ->get('/search', [EmployeeController::class, 'search'])->name('search');

            // Export route - FIXED: Using export permission
            Route::middleware(['hasPermission:Employees.export,Employees.full'])
                ->get('/export', [EmployeeController::class, 'export'])->name('export');

            Route::middleware(['hasPermission:Employees.import,Employees.manage,Employees.full'])
                ->post('/import', [EmployeeController::class, 'import'])->name('import');
        });

    // ------------------------------------------------------------------------
    // ROLES MANAGEMENT
    // ------------------------------------------------------------------------
    // Each action maps to its own seeded level (view/create/edit/delete), with
    // manage/full always able to do everything — not nested under one shared gate.
    Route::prefix('roles')->name('roles.')->group(function () {
            Route::middleware(['hasPermission:Roles.view,Roles.manage,Roles.full'])
                ->get('/', [RoleController::class, 'index'])->name('index');
            Route::middleware(['hasPermission:Roles.create,Roles.manage,Roles.full'])
                ->get('/create', [RoleController::class, 'create'])->name('create');
            Route::middleware(['hasPermission:Roles.create,Roles.manage,Roles.full'])
                ->post('/', [RoleController::class, 'store'])->name('store');
            Route::middleware(['hasPermission:Roles.view,Roles.manage,Roles.full'])
                ->get('/{role}', [RoleController::class, 'show'])->name('show');
            Route::middleware(['hasPermission:Roles.edit,Roles.manage,Roles.full'])
                ->get('/{role}/edit', [RoleController::class, 'edit'])->name('edit');
            Route::middleware(['hasPermission:Roles.edit,Roles.manage,Roles.full'])
                ->put('/{role}', [RoleController::class, 'update'])->name('update');
            Route::middleware(['hasPermission:Roles.delete,Roles.manage,Roles.full'])
                ->delete('/{role}', [RoleController::class, 'destroy'])->name('destroy');
            Route::middleware(['hasPermission:Roles.edit,Roles.manage,Roles.full'])
                ->get('/{role}/permissions', [RoleController::class, 'permissions'])->name('permissions');
            Route::middleware(['hasPermission:Roles.edit,Roles.manage,Roles.full'])
                ->post('/{role}/permissions', [RoleController::class, 'updatePermissions'])->name('permissions.update');
        });
    
    // ------------------------------------------------------------------------
    // FOCAL POINTS & PARTICIPANTS REPORT (Super Admins only — checked in controller)
    // ------------------------------------------------------------------------
    Route::get('/reports/focal-points', [\App\Http\Controllers\FocalPointReportController::class, 'index'])
        ->name('reports.focal-points');
    Route::post('/reports/focal-points/email', [\App\Http\Controllers\FocalPointReportController::class, 'email'])
        ->name('reports.focal-points.email');

    // ------------------------------------------------------------------------
    // MODULE ACCESS MANAGEMENT
    // ------------------------------------------------------------------------
    Route::prefix('module-access')->name('module-access.')->group(function () {
            Route::middleware(['hasPermission:module_access.view,module_access.manage,module_access.full'])
                ->get('/', [ModuleAccessController::class, 'index'])->name('index');
            Route::middleware(['hasPermission:module_access.create,module_access.manage,module_access.full'])
                ->post('/', [ModuleAccessController::class, 'store'])->name('store');
            Route::middleware(['hasPermission:module_access.edit,module_access.manage,module_access.full'])
                ->get('/{moduleAccess}/edit', [ModuleAccessController::class, 'edit'])->name('edit');
            Route::middleware(['hasPermission:module_access.edit,module_access.manage,module_access.full'])
                ->put('/{moduleAccess}', [ModuleAccessController::class, 'update'])->name('update');
            Route::middleware(['hasPermission:module_access.delete,module_access.manage,module_access.full'])
                ->delete('/{moduleAccess}', [ModuleAccessController::class, 'destroy'])->name('destroy');
        });
    
    // ------------------------------------------------------------------------
    // CREDENTIALS MANAGEMENT
    // ------------------------------------------------------------------------
    Route::middleware(['hasPermission:employees.manage,employees.full'])
        ->prefix('credentials')->name('credentials.')->group(function () {
            Route::get('/{employee}/edit', [CredentialsEmployeeController::class, 'edit'])->name('edit');
            Route::put('/{employee}', [CredentialsEmployeeController::class, 'update'])->name('update');
            Route::put('/{employee}/reset-password', [CredentialsEmployeeController::class, 'resetPassword'])->name('reset-password');
            Route::put('/{employee}/toggle-status', [CredentialsEmployeeController::class, 'toggleStatus'])->name('toggle-status');
        });
   
    // ------------------------------------------------------------------------
// USERS MODULE
// ------------------------------------------------------------------------
Route::prefix('users')->name('users.')->group(function () {

    // EXPORT ROUTE - separated from manage/edit/delete
    Route::middleware(['hasPermission:Users.export,Users.manage,Users.full'])
        ->get('/export', [UserController::class, 'exportExcel'])
        ->name('export.excel');

    // Each action carries its own required level directly (not nested under a
    // shared outer gate) — see the note above the Employees routes for why.
    Route::middleware(['hasPermission:Users.view,Users.manage,Users.full'])
        ->get('/', [UserController::class, 'index'])->name('index');

    Route::middleware(['hasPermission:Users.create,Users.manage,Users.full'])
        ->get('/create', [UserController::class, 'create'])->name('create');

    Route::middleware(['hasPermission:Users.create,Users.manage,Users.full'])
        ->post('/', [UserController::class, 'store'])->name('store');

    Route::middleware(['hasPermission:Users.import,Users.manage,Users.full'])
        ->get('/import', [UserController::class, 'importForm'])->name('import.form');

    Route::middleware(['hasPermission:Users.import,Users.manage,Users.full'])
        ->post('/import', [UserController::class, 'import'])->name('import');

    Route::middleware(['hasPermission:Users.download_template,Users.import,Users.manage,Users.full'])
        ->get('/import/template', [UserController::class, 'downloadTemplate'])->name('import.template');

    Route::middleware(['hasPermission:Users.view,Users.manage,Users.full'])
        ->get('/statistics', [UserController::class, 'statistics'])->name('statistics');

    Route::middleware(['hasPermission:Users.bulk_delete,Users.manage,Users.full'])
        ->post('/bulk-delete', [UserController::class, 'bulkDestroy'])->name('bulk.destroy');

    Route::middleware(['hasPermission:Users.view,Users.manage,Users.full'])
        ->get('/{user_id}', [UserController::class, 'show'])->name('show');

    Route::middleware(['hasPermission:Users.edit,Users.manage,Users.full'])
        ->get('/{user_id}/edit', [UserController::class, 'edit'])->name('edit');

    Route::middleware(['hasPermission:Users.edit,Users.manage,Users.full'])
        ->put('/{user_id}', [UserController::class, 'update'])->name('update');

    Route::middleware(['hasPermission:Users.delete,Users.manage,Users.full'])
        ->delete('/{user_id}', [UserController::class, 'destroy'])->name('destroy');
});

    
    // ------------------------------------------------------------------------
    // PORTFOLIOS MANAGEMENT
    // ------------------------------------------------------------------------
    Route::prefix('portfolios')->name('portfolios.')->group(function () {
            Route::middleware(['hasPermission:Portfolios.view,Portfolios.manage,Portfolios.full'])
                ->get('/', [PortfolioController::class, 'index'])->name('index');
            Route::middleware(['hasPermission:Portfolios.create,Portfolios.manage,Portfolios.full'])
                ->get('/create', [PortfolioController::class, 'create'])->name('create');
            Route::middleware(['hasPermission:Portfolios.create,Portfolios.manage,Portfolios.full'])
                ->post('/', [PortfolioController::class, 'store'])->name('store');
            Route::middleware(['hasPermission:Portfolios.view,Portfolios.manage,Portfolios.full'])
                ->get('/{portfolio}', [PortfolioController::class, 'show'])->name('show');
            Route::middleware(['hasPermission:Portfolios.edit,Portfolios.manage,Portfolios.full'])
                ->get('/{portfolio}/edit', [PortfolioController::class, 'edit'])->name('edit');
            Route::middleware(['hasPermission:Portfolios.edit,Portfolios.manage,Portfolios.full'])
                ->put('/{portfolio}', [PortfolioController::class, 'update'])->name('update');
            Route::middleware(['hasPermission:Portfolios.delete,Portfolios.manage,Portfolios.full'])
                ->delete('/{portfolio}', [PortfolioController::class, 'destroy'])->name('destroy');
        });
    
    // ------------------------------------------------------------------------
    // COPS MANAGEMENT
    // ------------------------------------------------------------------------
    Route::prefix('cops')->name('cops.')->group(function () {
            Route::middleware(['hasPermission:COPs.view,COPs.manage,COPs.full'])
                ->get('/', [CopController::class, 'index'])->name('index');
            Route::middleware(['hasPermission:COPs.create,COPs.manage,COPs.full'])
                ->get('/create', [CopController::class, 'create'])->name('create');
            Route::middleware(['hasPermission:COPs.create,COPs.manage,COPs.full'])
                ->post('/', [CopController::class, 'store'])->name('store');
            Route::middleware(['hasPermission:COPs.view,COPs.manage,COPs.full'])
                ->get('/{cop}', [CopController::class, 'show'])->name('show');
            Route::middleware(['hasPermission:COPs.edit,COPs.manage,COPs.full'])
                ->get('/{cop}/edit', [CopController::class, 'edit'])->name('edit');
            Route::middleware(['hasPermission:COPs.edit,COPs.manage,COPs.full'])
                ->put('/{cop}', [CopController::class, 'update'])->name('update');
            Route::middleware(['hasPermission:COPs.delete,COPs.manage,COPs.full'])
                ->delete('/{cop}', [CopController::class, 'destroy'])->name('destroy');
        });

  // ------------------------------------------------------------------------
// ACTIVITIES MODULE
// ------------------------------------------------------------------------
Route::prefix('activities')->name('activities.')->group(function () {

    // EXPORT ROUTE - separated from manage/edit/delete
    Route::middleware(['hasPermission:Activities.export,Activities.manage,Activities.full'])
        ->get('/export', [ActivityController::class, 'export'])
        ->name('export');

    // Each action carries its own required level directly (not nested under a
    // shared outer gate) — see the note above the Employees routes for why.
    Route::middleware(['hasPermission:Activities.import,Activities.manage,Activities.full'])
        ->get('/import', [ActivityController::class, 'showImportForm'])->name('import');

    Route::middleware(['hasPermission:Activities.import,Activities.manage,Activities.full'])
        ->post('/import', [ActivityController::class, 'import'])->name('import.store');

    Route::middleware(['hasPermission:Activities.download_template,Activities.import,Activities.manage,Activities.full'])
        ->get('/import/template', [ActivityController::class, 'downloadTemplate'])->name('import.template');

    Route::middleware(['hasPermission:Activities.view,Activities.manage,Activities.full'])
        ->get('/', [ActivityController::class, 'index'])->name('index');

    Route::middleware(['hasPermission:Activities.create,Activities.manage,Activities.full'])
        ->get('/create', [ActivityController::class, 'create'])->name('create');

    Route::middleware(['hasPermission:Activities.create,Activities.manage,Activities.full'])
        ->post('/', [ActivityController::class, 'store'])->name('store');

    Route::middleware(['hasPermission:Activities.view,Activities.manage,Activities.full'])
        ->get('/{activity}', [ActivityController::class, 'show'])->name('show');

    Route::middleware(['hasPermission:Activities.edit,Activities.manage,Activities.full'])
        ->get('/{activity}/edit', [ActivityController::class, 'edit'])->name('edit');

    Route::middleware(['hasPermission:Activities.edit,Activities.manage,Activities.full'])
        ->put('/{activity}', [ActivityController::class, 'update'])->name('update');

    Route::middleware(['hasPermission:Activities.edit,Activities.manage,Activities.full'])
        ->patch('/{activity}/contains-data', [ActivityController::class, 'updateContainsData'])->name('contains-data.update');

    Route::middleware(['hasPermission:Activities.bulk_delete,Activities.delete,Activities.manage,Activities.full'])
        ->delete('/bulk/destroy', [ActivityController::class, 'bulkDestroy'])->name('bulk.destroy');

    Route::middleware(['hasPermission:Activities.delete,Activities.manage,Activities.full'])
        ->delete('/{activity}', [ActivityController::class, 'destroy'])->name('destroy');

    Route::prefix('{parentActivity}/children')->name('children.')->group(function () {
        Route::middleware(['hasPermission:Activities.view,Activities.manage,Activities.full'])
            ->get('/', [ActivityController::class, 'indexChildren'])->name('index');

        Route::middleware(['hasPermission:Activities.create_child,Activities.create,Activities.manage,Activities.full'])
            ->get('/create', [ActivityController::class, 'createChild'])->name('create');

        Route::middleware(['hasPermission:Activities.create_child,Activities.create,Activities.manage,Activities.full'])
            ->post('/', [ActivityController::class, 'storeChild'])->name('store');
    });

    // Read-only lookups that back the create/edit forms' dropdowns — any level
    // of Activities access (even create-only) is enough to use these.
    Route::prefix('ajax')->middleware(['hasPermission:Activities.*'])->group(function () {
        Route::get('/get-rp-activities', [ActivityController::class, 'getRPActivities'])->name('get-rp-activities');
        Route::get('/rp-actions', [ActivityController::class, 'getRPActionsWithActivities'])->name('get-rp-actions-with-activities');
        Route::get('/get-projects-by-program', [ActivityController::class, 'getProjectsByProgram'])->name('get-projects-by-program');
        Route::get('/get-subprograms-by-program', [ActivityController::class, 'getSubprogramsByProgram'])->name('get-subprograms-by-program');
        Route::get('/get-action-plans', [ActivityController::class, 'getActionPlans'])->name('get-action-plans');
        Route::get('/get-components-by-action-plan', [ActivityController::class, 'getComponentsByActionPlan'])->name('get-components-by-action-plan');
        Route::get('/get-rp-components', [ActivityController::class, 'getRPComponents'])->name('get-rp-components');
    });
});
    
    // ------------------------------------------------------------------------
    // ACTION PLANS MODULE
    // ------------------------------------------------------------------------
    Route::middleware(['hasPermission:ActionPlans.view,ActionPlans.manage,ActionPlans.full,Reports.view,Reports.create,Reports.full'])
        ->prefix('action-plans')->name('action-plans.')->group(function () {
            Route::get('/', [ActionPlanController::class, 'index'])->name('index');
            Route::middleware(['hasPermission:ActionPlans.bulk_delete,ActionPlans.manage,ActionPlans.full,Reports.full'])
                ->delete('/bulk-destroy', [ActionPlanController::class, 'bulkDestroy'])->name('bulk.destroy');
            Route::middleware(['hasPermission:ActionPlans.delete,ActionPlans.manage,ActionPlans.full,Reports.full'])
                ->delete('/{id}', [ActionPlanController::class, 'destroy'])->name('destroy');
            Route::middleware(['hasPermission:ActionPlans.download,ActionPlans.view,ActionPlans.manage,ActionPlans.full,Reports.view,Reports.create,Reports.full'])
                ->get('/{actionPlan}/download', [ActionPlanController::class, 'download'])->name('download');
        });
    
    // ------------------------------------------------------------------------
    // REPORTING MODULE
    // ------------------------------------------------------------------------
    Route::middleware(['hasPermission:reports.view,reports.manage,reports.full'])
        ->prefix('reporting')->name('reporting.')->group(function () {
            Route::get('/import', [ReportingImportController::class, 'index'])->name('import.import');
            Route::middleware(['hasPermission:reports.create,reports.manage,reports.full'])
                ->post('/import', [ReportingImportController::class, 'import'])->name('import.process');
            Route::middleware(['hasPermission:reports.preview,reports.view,reports.manage,reports.full'])
                ->post('/import/preview', [ReportingImportController::class, 'preview'])->name('import.preview');
            Route::middleware(['hasPermission:reports.download_template,reports.view,reports.manage,reports.full'])
                ->get('/import/template', [ReportingImportController::class, 'downloadTemplate'])->name('import.download-template');
            Route::middleware(['hasPermission:reports.create,reports.manage,reports.full'])
                ->post('/reporting/import/process', [ReportingImportController::class, 'process'])->name('reporting.import.process');
        });
    
    // ------------------------------------------------------------------------
    // PROGRAMS MODULE
    // ------------------------------------------------------------------------
    Route::prefix('programs')->name('programs.')->group(function () {
            Route::middleware(['hasPermission:programs.view,programs.manage,programs.full'])
                ->get('/', [ProgramController::class, 'index'])->name('index');
            Route::middleware(['hasPermission:programs.create,programs.manage,programs.full'])
                ->get('/create', [ProgramController::class, 'create'])->name('create');
            Route::middleware(['hasPermission:programs.create,programs.manage,programs.full'])
                ->post('/', [ProgramController::class, 'store'])->name('store');
            Route::middleware(['hasPermission:programs.view,programs.manage,programs.full'])
                ->get('/{program}', [ProgramController::class, 'show'])->name('show');
            Route::middleware(['hasPermission:programs.edit,programs.manage,programs.full'])
                ->get('/{program}/edit', [ProgramController::class, 'edit'])->name('edit');
            Route::middleware(['hasPermission:programs.edit,programs.manage,programs.full'])
                ->put('/{program}', [ProgramController::class, 'update'])->name('update');
            Route::middleware(['hasPermission:programs.delete,programs.manage,programs.full'])
                ->delete('/{program}', [ProgramController::class, 'destroy'])->name('destroy');
        });
    
    // ------------------------------------------------------------------------
    // PROJECTS MODULE
    // ------------------------------------------------------------------------
    Route::prefix('projects')->name('projects.')->group(function () {
            Route::middleware(['hasPermission:projects.view,projects.manage,projects.full'])
                ->get('/', [ProjectController::class, 'index'])->name('index');
            Route::middleware(['hasPermission:projects.create,projects.manage,projects.full'])
                ->get('/create', [ProjectController::class, 'create'])->name('create');
            Route::middleware(['hasPermission:projects.create,projects.manage,projects.full'])
                ->post('/', [ProjectController::class, 'store'])->name('store');
            Route::middleware(['hasPermission:projects.view,projects.manage,projects.full'])
                ->get('/{project}', [ProjectController::class, 'show'])->name('show');
            Route::middleware(['hasPermission:projects.edit,projects.manage,projects.full'])
                ->get('/{project}/edit', [ProjectController::class, 'edit'])->name('edit');
            Route::middleware(['hasPermission:projects.edit,projects.manage,projects.full'])
                ->put('/{project}', [ProjectController::class, 'update'])->name('update');
            Route::middleware(['hasPermission:projects.delete,projects.manage,projects.full'])
                ->delete('/{project}', [ProjectController::class, 'destroy'])->name('destroy');

            // Additional project-specific routes
            Route::middleware(['hasPermission:projects.view,projects.manage,projects.full'])
                ->get('/{project}/activities', [ProjectController::class, 'activities'])->name('activities');
            Route::middleware(['hasPermission:projects.view,projects.manage,projects.full'])
                ->get('/{project}/reports', [ProjectController::class, 'reports'])->name('reports');
            Route::middleware(['hasPermission:projects.view,projects.manage,projects.full'])
                ->get('/{project}/budget', [ProjectController::class, 'budget'])->name('budget');
        });

    // ------------------------------------------------------------------------
// ACTIVITY USERS MODULE
// ------------------------------------------------------------------------
Route::prefix('activity-users')->name('activity-users.')->group(function () {

    // EXPORT ROUTE - separated from manage/edit/delete
    Route::middleware(['hasPermission:ActivityUsers.export,ActivityUsers.manage,ActivityUsers.full'])
        ->get('/export/csv', [ActivityUserController::class, 'export'])
        ->name('export');

    // Each action carries its own required level directly (not nested under a
    // shared outer gate) — see the note above the Employees routes for why.
    Route::middleware(['hasPermission:ActivityUsers.import,ActivityUsers.manage,ActivityUsers.full'])
        ->get('/import', [ActivityUserController::class, 'importForm'])->name('import.form');

    Route::middleware(['hasPermission:ActivityUsers.import,ActivityUsers.manage,ActivityUsers.full'])
        ->post('/import', [ActivityUserController::class, 'import'])->name('import.process');

    Route::middleware(['hasPermission:ActivityUsers.download_template,ActivityUsers.import,ActivityUsers.manage,ActivityUsers.full'])
        ->get('/download-template', [ActivityUserController::class, 'downloadTemplate'])->name('download-template');

    Route::middleware(['hasPermission:ActivityUsers.view,ActivityUsers.manage,ActivityUsers.full'])
        ->get('/', [ActivityUserController::class, 'index'])->name('index');

    Route::middleware(['hasPermission:ActivityUsers.create,ActivityUsers.manage,ActivityUsers.full'])
        ->get('/create', [ActivityUserController::class, 'create'])->name('create');

    Route::middleware(['hasPermission:ActivityUsers.create,ActivityUsers.manage,ActivityUsers.full'])
        ->post('/', [ActivityUserController::class, 'store'])->name('store');

    Route::middleware(['hasPermission:ActivityUsers.edit,ActivityUsers.manage,ActivityUsers.full'])
        ->get('/{id}/edit', [ActivityUserController::class, 'edit'])->name('edit');

    Route::middleware(['hasPermission:ActivityUsers.edit,ActivityUsers.manage,ActivityUsers.full'])
        ->put('/{id}', [ActivityUserController::class, 'update'])->name('update');

    Route::middleware(['hasPermission:ActivityUsers.delete,ActivityUsers.manage,ActivityUsers.full'])
        ->delete('/{id}', [ActivityUserController::class, 'destroy'])->name('destroy');

    Route::middleware(['hasPermission:ActivityUsers.bulk_delete,ActivityUsers.delete,ActivityUsers.manage,ActivityUsers.full'])
        ->delete('/bulk/destroy', [ActivityUserController::class, 'bulkDestroy'])->name('bulk.destroy');

    Route::middleware(['hasPermission:ActivityUsers.view_trash,ActivityUsers.manage,ActivityUsers.full'])
        ->get('/trash/list', [ActivityUserController::class, 'trash'])->name('trash');

    Route::middleware(['hasPermission:ActivityUsers.restore,ActivityUsers.manage,ActivityUsers.full'])
        ->post('/{id}/restore', [ActivityUserController::class, 'restore'])->name('restore');

    Route::middleware(['hasPermission:ActivityUsers.force_delete,ActivityUsers.manage,ActivityUsers.full'])
        ->delete('/{id}/force-delete', [ActivityUserController::class, 'forceDelete'])->name('force-delete');
});
    // ------------------------------------------------------------------------
    // FINANCIALS MODULE
    // Specific paths MUST be registered before /{financial} wildcard.
    // ------------------------------------------------------------------------
    Route::prefix('financials')->name('financials.')->group(function () {

        // index
        Route::middleware(['hasPermission:Financials.view,Financials.manage,Financials.full'])
            ->get('/', [FinancialController::class, 'index'])->name('index');

        // visualization
        Route::middleware(['hasPermission:Financials.visualization,Financials.view,Financials.manage,Financials.full'])
            ->get('/visualization', [FinancialController::class, 'visualization'])->name('visualization');

        // medical sub-pages
        Route::middleware(['hasPermission:Financials.view,Financials.manage,Financials.full'])
            ->get('/medical/medicine', [FinancialController::class, 'medicineIndex'])->name('medical.medicine');
        Route::middleware(['hasPermission:Financials.view,Financials.manage,Financials.full'])
            ->get('/medical/hospital', [FinancialController::class, 'hospitalIndex'])->name('medical.hospital');

        // create form + store
        Route::middleware(['hasPermission:Financials.create,Financials.manage,Financials.full'])
            ->get('/create', [FinancialController::class, 'create'])->name('create');
        Route::middleware(['hasPermission:Financials.create,Financials.manage,Financials.full'])
            ->post('/', [FinancialController::class, 'store'])->name('store');

        // import (GET form, POST process, GET template)
        Route::middleware(['hasPermission:Financials.import,Financials.create,Financials.manage,Financials.full'])
            ->get('/import', [FinancialImportController::class, 'showImportForm'])->name('import.form');
        Route::middleware(['hasPermission:Financials.import,Financials.create,Financials.manage,Financials.full'])
            ->post('/import', [FinancialImportController::class, 'import'])->name('import');
        Route::middleware(['hasPermission:Financials.download_template,Financials.import,Financials.create,Financials.manage,Financials.full'])
            ->get('/import/template/{type}', [FinancialImportController::class, 'downloadTemplate'])->name('import.template');

        // bulk delete (before {financial} wildcard)
        Route::middleware(['hasPermission:Financials.bulk_delete,Financials.delete,Financials.manage,Financials.full'])
            ->delete('/bulk', [FinancialController::class, 'bulkDestroy'])->name('bulk.destroy');

        // edit + update + update-details (/{financial}/edit before /{financial})
        Route::middleware(['hasPermission:Financials.edit,Financials.manage,Financials.full'])
            ->get('/{financial}/edit', [FinancialController::class, 'edit'])->name('edit');
        Route::middleware(['hasPermission:Financials.edit,Financials.manage,Financials.full'])
            ->put('/{financial}', [FinancialController::class, 'update'])->name('update');
        Route::middleware(['hasPermission:Financials.edit,Financials.manage,Financials.full'])
            ->put('/{id}/update-details', [FinancialController::class, 'updateDetails'])->name('update.details');

        // single delete
        Route::middleware(['hasPermission:Financials.delete,Financials.manage,Financials.full'])
            ->delete('/{financial}', [FinancialController::class, 'destroy'])->name('destroy');

        // show — LAST: wildcard /{financial} must come after all specific GET paths
        Route::middleware(['hasPermission:Financials.view,Financials.manage,Financials.full'])
            ->get('/{financial}', [FinancialController::class, 'show'])->name('show');
    });

    // Token management
    // Route::prefix('settings')->name('settings.')->group(function () {
    //     Route::get('/api-tokens', [App\Http\Controllers\TokenManagementController::class, 'index'])->name('tokens.index');
    //     Route::post('/api-tokens/generate', [App\Http\Controllers\TokenManagementController::class, 'generate'])->name('tokens.generate');
    //     Route::delete('/api-tokens/{tokenId}', [App\Http\Controllers\TokenManagementController::class, 'revoke'])->name('tokens.revoke');
    // });
    
    // Simple token endpoint for console
    Route::post('/get-api-token', function () {
        $token = auth()->user()->createToken('console-token')->plainTextToken;
        return response()->json(['token' => $token]);
});
});