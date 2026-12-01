<?php

use App\Http\Controllers\Agent\AgentApiController;
use App\Http\Controllers\Agent\McpController;
use Illuminate\Support\Facades\Route;

/*
| Endpoints for AI agents and other tools. Stateless (no session, no CSRF),
| authenticated with an API token from Settings → AI agents & API. Both doors
| lead to App\Domain\Agent\AgentToolbox; see docs/AGENTS.md.
*/

Route::middleware(['api.token', 'throttle:agent'])->group(function () {
    Route::post('/mcp', McpController::class)->name('mcp');
    Route::match(['get', 'delete'], '/mcp', [McpController::class, 'unsupported']);

    Route::prefix('api/v1')->name('api.v1.')->group(function () {
        Route::get('/clients', [AgentApiController::class, 'clients'])->name('clients');
        Route::put('/clients/{client}/briefing', [AgentApiController::class, 'briefing'])->whereNumber('client')->name('clients.briefing');
        Route::get('/findings', [AgentApiController::class, 'findings'])->name('findings');
        Route::get('/findings/{finding}', [AgentApiController::class, 'finding'])->whereNumber('finding')->name('findings.show');
        Route::put('/findings/{finding}/analysis', [AgentApiController::class, 'analysis'])->whereNumber('finding')->name('findings.analysis');
        Route::post('/findings/{finding}/status', [AgentApiController::class, 'status'])->whereNumber('finding')->name('findings.status');
    });
});
