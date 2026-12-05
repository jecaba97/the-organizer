<?php

use App\Http\Controllers\MatchController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TournamentController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/tournaments', [TournamentController::class, 'index'])->name('tournaments.index');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('teams', TeamController::class);
    Route::post('/teams/{team}/members', [TeamController::class, 'addMember'])->name('teams.members.add');
    Route::delete('/teams/{team}/members/{user}', [TeamController::class, 'removeMember'])->name('teams.members.remove');
    Route::delete('/teams/{team}/leave', [TeamController::class, 'leave'])->name('teams.leave');

    Route::get('/tournaments/create', [TournamentController::class, 'create'])->name('tournaments.create');
    Route::post('/tournaments', [TournamentController::class, 'store'])->name('tournaments.store');
    Route::delete('/tournaments/{tournament}', [TournamentController::class, 'destroy'])->name('tournaments.destroy');
    Route::post('/tournaments/{tournament}/enroll', [TournamentController::class, 'enrollTeam'])->name('tournaments.enroll');
    Route::delete('/tournaments/{tournament}/teams/{team}', [TournamentController::class, 'withdrawTeam'])->name('tournaments.withdraw');
    Route::post('/tournaments/{tournament}/fixtures', [TournamentController::class, 'generateFixtures'])->name('tournaments.fixtures');
    Route::post('/tournaments/{tournament}/matches', [TournamentController::class, 'storeManualMatch'])->name('tournaments.matches.store');

    Route::patch('/matches/{match}/score', [MatchController::class, 'reportScore'])->name('matches.score');
    Route::patch('/matches/{match}/confirm', [MatchController::class, 'confirmScore'])->name('matches.confirm');
});

Route::get('/tournaments/invite/{code}', [TournamentController::class, 'joinByInvite'])->name('tournaments.invite');
Route::get('/tournaments/{tournament}', [TournamentController::class, 'show'])->name('tournaments.show');

require __DIR__.'/auth.php';
