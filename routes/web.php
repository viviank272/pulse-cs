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
    Route::get('/accounts', [\App\Http\Controllers\AccountController::class, 'index'])->name('accounts');
    Route::get('/tasks', [\App\Http\Controllers\TaskController::class, 'index'])->name('tasks');
    Route::post('/tasks', [\App\Http\Controllers\TaskController::class, 'store'])->name('tasks.store');
    Route::patch('/tasks/{task}/advance', [\App\Http\Controllers\TaskController::class, 'advance'])->name('tasks.advance');
    Route::get('/alerts', [\App\Http\Controllers\AlertController::class, 'index'])->name('alerts');
    Route::post('/alerts', [\App\Http\Controllers\AlertController::class, 'store'])->name('alerts.store');
    Route::patch('/alerts/{alert}/resolve', [\App\Http\Controllers\AlertController::class, 'resolve'])->name('alerts.resolve');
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
    Route::post('/roadmap/themes', [\App\Http\Controllers\RoadmapController::class, 'storeTheme'])->name('roadmap.themes.store');
    Route::post('/roadmap/releases', [\App\Http\Controllers\RoadmapController::class, 'storeRelease'])->name('roadmap.releases.store');
    Route::post('/roadmap/milestones', [\App\Http\Controllers\RoadmapController::class, 'storeMilestone'])->name('roadmap.milestones.store');
    Route::get('/metrics', [\App\Http\Controllers\MetricsController::class, 'index'])->name('metrics');
    Route::get('/reports', [\App\Http\Controllers\ReportController::class, 'index'])->name('reports');
    Route::get('/reports/export', [\App\Http\Controllers\ReportController::class, 'exportCsv'])->name('reports.export');
    Route::get('/reports/export-pdf', [\App\Http\Controllers\ReportController::class, 'exportPdf'])->name('reports.export.pdf');
    Route::get('/team', [\App\Http\Controllers\TeamController::class, 'index'])->name('team');
    Route::post('/team/{user}/roles', [\App\Http\Controllers\TeamController::class, 'addRole'])->name('team.roles.add');
    Route::delete('/team/{user}/roles/{role}', [\App\Http\Controllers\TeamController::class, 'removeRole'])->name('team.roles.remove');
    Route::patch('/team/{user}/account', [\App\Http\Controllers\TeamController::class, 'setAccount'])->name('team.account');
    Route::post('/logout', [\App\Http\Controllers\AuthController::class, 'logout'])->name('logout');
});