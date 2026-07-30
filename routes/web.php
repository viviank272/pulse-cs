<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/dashboard');
});

Route::view('/auth', 'auth')->name('auth');
Route::post('/login', [\App\Http\Controllers\AuthController::class, 'login'])->name('login');
Route::post('/register', [\App\Http\Controllers\AuthController::class, 'register'])->name('register');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [\App\Http\Controllers\AuthController::class, 'logout'])->name('logout');

    Route::middleware('role:admin,csm')->group(function () {
        Route::get('/accounts', [\App\Http\Controllers\AccountController::class, 'index'])->name('accounts');
        Route::get('/tasks', [\App\Http\Controllers\TaskController::class, 'index'])->name('tasks');
        Route::post('/tasks', [\App\Http\Controllers\TaskController::class, 'store'])->name('tasks.store');
        Route::patch('/tasks/{task}/advance', [\App\Http\Controllers\TaskController::class, 'advance'])->name('tasks.advance');
        Route::get('/alerts', [\App\Http\Controllers\AlertController::class, 'index'])->name('alerts');
        Route::post('/alerts', [\App\Http\Controllers\AlertController::class, 'store'])->name('alerts.store');
        Route::patch('/alerts/{alert}/resolve', [\App\Http\Controllers\AlertController::class, 'resolve'])->name('alerts.resolve');
        Route::post('/alerts/resolve-all', [\App\Http\Controllers\AlertController::class, 'resolveAll'])->name('alerts.resolveAll');
        Route::get('/playbooks', [\App\Http\Controllers\PlaybookController::class, 'index'])->name('playbooks');
        Route::post('/playbooks', [\App\Http\Controllers\PlaybookController::class, 'store'])->name('playbooks.store');
        Route::delete('/playbooks/{playbook}', [\App\Http\Controllers\PlaybookController::class, 'destroy'])->name('playbooks.destroy');
        Route::get('/backlog', [\App\Http\Controllers\BacklogController::class, 'index'])->name('backlog');
        Route::post('/backlog', [\App\Http\Controllers\BacklogController::class, 'store'])->name('backlog.store');
        Route::get('/sprints', [\App\Http\Controllers\SprintController::class, 'index'])->name('sprints');
        Route::post('/sprints', [\App\Http\Controllers\SprintController::class, 'store'])->name('sprints.store');
        Route::patch('/sprints/{sprint}', [\App\Http\Controllers\SprintController::class, 'update'])->name('sprints.update');
        Route::delete('/sprints/{sprint}', [\App\Http\Controllers\SprintController::class, 'destroy'])->name('sprints.destroy');
        Route::get('/roadmap', [\App\Http\Controllers\RoadmapController::class, 'index'])->name('roadmap');
        Route::post('/roadmap/objectives', [\App\Http\Controllers\RoadmapController::class, 'storeObjective'])->name('roadmap.objectives.store');
        Route::patch('/roadmap/objectives/{objective}', [\App\Http\Controllers\RoadmapController::class, 'updateObjective'])->name('roadmap.objectives.update');
        Route::delete('/roadmap/objectives/{objective}', [\App\Http\Controllers\RoadmapController::class, 'destroyObjective'])->name('roadmap.objectives.destroy');
        Route::post('/roadmap/themes', [\App\Http\Controllers\RoadmapController::class, 'storeTheme'])->name('roadmap.themes.store');
        Route::patch('/roadmap/themes/{theme}', [\App\Http\Controllers\RoadmapController::class, 'updateTheme'])->name('roadmap.themes.update');
        Route::delete('/roadmap/themes/{theme}', [\App\Http\Controllers\RoadmapController::class, 'destroyTheme'])->name('roadmap.themes.destroy');
        Route::post('/roadmap/releases', [\App\Http\Controllers\RoadmapController::class, 'storeRelease'])->name('roadmap.releases.store');
        Route::patch('/roadmap/releases/{release}', [\App\Http\Controllers\RoadmapController::class, 'updateRelease'])->name('roadmap.releases.update');
        Route::delete('/roadmap/releases/{release}', [\App\Http\Controllers\RoadmapController::class, 'destroyRelease'])->name('roadmap.releases.destroy');
        Route::post('/roadmap/milestones', [\App\Http\Controllers\RoadmapController::class, 'storeMilestone'])->name('roadmap.milestones.store');
        Route::patch('/roadmap/milestones/{milestone}', [\App\Http\Controllers\RoadmapController::class, 'updateMilestone'])->name('roadmap.milestones.update');
        Route::delete('/roadmap/milestones/{milestone}', [\App\Http\Controllers\RoadmapController::class, 'destroyMilestone'])->name('roadmap.milestones.destroy');
        Route::get('/metrics', [\App\Http\Controllers\MetricsController::class, 'index'])->name('metrics');
        Route::get('/reports', [\App\Http\Controllers\ReportController::class, 'index'])->name('reports');
        Route::get('/reports/export', [\App\Http\Controllers\ReportController::class, 'exportCsv'])->name('reports.export');
        Route::get('/reports/export-pdf', [\App\Http\Controllers\ReportController::class, 'exportPdf'])->name('reports.export.pdf');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/team', [\App\Http\Controllers\TeamController::class, 'index'])->name('team');
        Route::post('/team/{user}/roles', [\App\Http\Controllers\TeamController::class, 'addRole'])->name('team.roles.add');
        Route::delete('/team/{user}/roles/{role}', [\App\Http\Controllers\TeamController::class, 'removeRole'])->name('team.roles.remove');
        Route::patch('/team/{user}/account', [\App\Http\Controllers\TeamController::class, 'setAccount'])->name('team.account');
    });
});