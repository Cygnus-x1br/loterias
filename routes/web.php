<?php

use App\Livewire\Dashboard;
use App\Livewire\LotofacilAnalysis;
use App\Livewire\LotofacilContestComparison;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', Dashboard::class)
        ->name('dashboard');

    Route::get('/dashboard/analises-lotofacil', LotofacilAnalysis::class)
        ->name('lotofacil.analysis');

    Route::get('/dashboard/analises-lotofacil/comparativo', LotofacilContestComparison::class)
        ->name('lotofacil.contest_comparison');

    Route::get('/analises_lotofacil', LotofacilAnalysis::class)
        ->name('lotofacil.analises_lotofacil');
});

Route::middleware('auth')
    ->prefix('apostas')
    ->name('bets.')
    ->group(function () {
        Volt::route('/', 'pages.bets.index')
            ->name('index');

        Volt::route('/nova', 'pages.bets.create')
            ->name('create');
    });

Route::middleware('auth')
    ->prefix('fechamentos')
    ->name('closings.')
    ->group(function () {
        Volt::route('/otimizacao', 'pages.closings.optimize-index')
            ->name('optimize.index');
        Volt::route('/cobertura-combinatoria', 'pages.closings.educational')
            ->name('educational');
        Volt::route('/comparar', 'pages.closings.compare')
            ->name('compare');
        Volt::route('/auditoria-consolidada', 'pages.closings.consolidated-audit')
            ->name('consolidated_audit');
        Volt::route('/grupos-apostados', 'pages.closings.placed-groups')
            ->name('placed_groups');
        Volt::route('/', 'pages.closings.index')
            ->name('index');
        Volt::route('/novo', 'pages.closings.create')
            ->name('create');
        Volt::route('/{closing}', 'pages.closings.show')
            ->name('show');
        Volt::route('/{closing}/otimizar', 'pages.closings.optimize')
            ->name('optimize');
        Volt::route('/{closing}/imprimir', 'pages.closings.print')
            ->name('print');
        Volt::route('/{closing}/editar', 'pages.closings.edit')
            ->name('edit');
    });

Route::middleware('auth')
    ->prefix('sorteios')
    ->name('results.')
    ->group(function () {
        Volt::route('/', 'pages.results.index')
            ->name('index');
        Volt::route('/novo', 'pages.results.create')
            ->name('create');
        Volt::route('/{result}/editar', 'pages.results.edit')
            ->name('edit');
    });

Route::middleware('auth')
    ->prefix('configuracoes')
    ->name('settings.')
    ->group(function () {
        Volt::route('/', 'pages.settings.index')
            ->name('index');
    });

Route::middleware('auth')
    ->prefix('simulacoes')
    ->name('simulations.')
    ->group(function () {
        Volt::route('/', 'pages.simulations.index')
            ->name('index');
    });

Route::middleware('auth')
    ->prefix('financeiro')
    ->name('financial.')
    ->group(function () {
        Volt::route('/', 'pages.financial.index')
            ->name('index');
    });

require __DIR__.'/auth.php';
