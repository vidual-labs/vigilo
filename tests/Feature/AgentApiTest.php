<?php

use App\Domain\Agent\Enums\ApiTokenScope;
use App\Domain\Findings\Enums\FindingStatus;
use App\Domain\Findings\Services\FindingActions;
use App\Domain\Notifications\DigestBuilder;
use App\Livewire\Agents\AgentSettings;
use App\Livewire\Findings\FindingShow;
use App\Mail\DailyDigestMail;
use App\Models\ApiToken;
use App\Models\Client;
use App\Models\Finding;
use App\Models\FindingEvent;
use Livewire\Livewire;

/** @param list<ApiTokenScope>|null $scopes */
function agentToken(?array $scopes = null): string
{
    return ApiToken::issue('test agent', $scopes ?? ApiTokenScope::cases())[1];
}

function mcp(string $token, string $method, array $params = [])
{
    return test()->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params], ['Authorization' => 'Bearer '.$token]);
}

function tool(string $token, string $name, array $arguments = [])
{
    return mcp($token, 'tools/call', ['name' => $name, 'arguments' => $arguments]);
}

const ANALYSIS = ['summary' => 'The page is slow because of a heavy script.', 'confidence' => 'medium', 'recommended_steps' => ['Ask the web agency to defer the script.']];

it('rejects requests without a valid token', function () {
    $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'])->assertUnauthorized();
    $this->getJson('/api/v1/findings', ['Authorization' => 'Bearer vgl_nope'])->assertUnauthorized();

    [$token, $plain] = ApiToken::issue('gone', ApiTokenScope::cases());
    $token->update(['revoked_at' => now()]);
    mcp($plain, 'ping')->assertUnauthorized();
});

it('answers 404 while the agent API is switched off', function () {
    config(['vigilo.agent.enabled' => false]);
    mcp(agentToken(), 'ping')->assertNotFound();
});

it('stores only a hash of the token', function () {
    $plain = agentToken();
    expect(ApiToken::query()->first()->token_hash)->toBe(hash('sha256', $plain))
        ->and(json_encode(ApiToken::query()->first()->getAttributes()))->not->toContain($plain);
});

it('speaks the MCP handshake', function () {
    $token = agentToken();

    mcp($token, 'initialize', ['protocolVersion' => '2025-03-26'])
        ->assertOk()
        ->assertJsonPath('result.protocolVersion', '2025-03-26')
        ->assertJsonPath('result.serverInfo.name', 'vigilo')
        ->assertJsonStructure(['result' => ['capabilities' => ['tools'], 'instructions']]);

    // An unknown version is answered with the newest one the server speaks.
    mcp($token, 'initialize', ['protocolVersion' => '1999-01-01'])->assertJsonPath('result.protocolVersion', '2025-06-18');

    // Notifications get no body.
    $this->postJson('/mcp', ['jsonrpc' => '2.0', 'method' => 'notifications/initialized'], ['Authorization' => 'Bearer '.$token])->assertStatus(202);

    mcp($token, 'nope/nope')->assertJsonPath('error.code', -32601);
    mcp($token, 'prompts/get', ['name' => 'work_through_findings'])->assertJsonPath('result.messages.0.role', 'user');
    $this->getJson('/mcp', ['Authorization' => 'Bearer '.$token])->assertStatus(405);
});

it('offers only the tools the token\'s scopes allow', function () {
    $names = fn (string $token) => array_column(mcp($token, 'tools/list')->json('result.tools'), 'name');

    expect($names(agentToken([ApiTokenScope::FindingsRead])))->toBe(['list_clients', 'list_findings', 'get_finding'])
        ->and($names(agentToken()))->toContain('save_finding_analysis', 'save_client_briefing', 'set_finding_status');

    $finding = Finding::factory()->create();
    tool(agentToken([ApiTokenScope::FindingsRead]), 'save_finding_analysis', ['id' => $finding->id] + ANALYSIS)
        ->assertJsonPath('error.code', -32602);
    expect($finding->analysis()->exists())->toBeFalse();
});

it('gives no tool that could write to an ad platform or resolve a finding', function () {
    $tools = mcp(agentToken(), 'tools/list')->json('result.tools');

    expect(array_column($tools, 'name'))->toBe(['list_clients', 'list_findings', 'get_finding', 'save_finding_analysis', 'save_client_briefing', 'set_finding_status']);
    $status = collect($tools)->firstWhere('name', 'set_finding_status');
    expect($status['inputSchema']['properties']['action']['enum'])->toBe(['acknowledge', 'snooze', 'reopen']);
});

it('lists and reads findings in English with labelled evidence', function () {
    $finding = Finding::factory()->create();
    $token = agentToken();

    $list = tool($token, 'list_findings')->assertOk()->json('result.structuredContent');
    expect($list['findings'])->toHaveCount(1)
        ->and($list['findings'][0]['needs_analysis'])->toBeTrue()
        ->and($list['findings'][0]['title'])->toContain('is slow');

    $one = tool($token, 'get_finding', ['id' => $finding->id])->json('result.structuredContent');
    expect($one['evidence'])->toHaveKey('URL')
        ->and($one['check_advice'])->not->toBeEmpty()
        ->and($one['status_change_blocked'])->toBeNull();

    tool($token, 'get_finding', ['id' => 999])->assertJsonPath('result.isError', true);
});

it('pages findings by id', function () {
    Finding::factory()->count(3)->create();
    $token = agentToken();

    $first = tool($token, 'list_findings', ['limit' => 2])->json('result.structuredContent');
    expect($first['findings'])->toHaveCount(2)->and($first['next_after_id'])->not->toBeNull();

    $second = tool($token, 'list_findings', ['limit' => 2, 'after_id' => $first['next_after_id']])->json('result.structuredContent');
    expect($second['findings'])->toHaveCount(1)->and($second['next_after_id'])->toBeNull();
});

it('saves an analysis, records it in the history, and marks it stale when the finding comes back', function () {
    $finding = Finding::factory()->create(['opened_at' => now()->subDay()]);
    $token = agentToken();

    tool($token, 'save_finding_analysis', ['id' => $finding->id, 'model' => 'test-model'] + ANALYSIS)
        ->assertJsonPath('result.structuredContent.saved', true);

    $analysis = $finding->analysis()->firstOrFail();
    expect($analysis->summary)->toBe(ANALYSIS['summary'])
        ->and($analysis->steps)->toBe(ANALYSIS['recommended_steps'])
        ->and($analysis->isStaleFor($finding))->toBeFalse()
        ->and(FindingEvent::query()->where('type', 'analyzed')->whereNotNull('api_token_id')->count())->toBe(1);

    // A second save replaces the first.
    tool($token, 'save_finding_analysis', ['id' => $finding->id, 'summary' => 'A different explanation entirely.', 'confidence' => 'low']);
    expect($finding->analysis()->count())->toBe(1);
    expect(tool($token, 'list_findings', ['needs_analysis' => true])->json('result.structuredContent.findings'))->toBe([]);

    // Reopened later: the old text no longer describes it.
    $finding->update(['opened_at' => now()->addMinute()]);
    expect($finding->analysis->isStaleFor($finding->refresh()))->toBeTrue()
        ->and(tool($token, 'list_findings', ['needs_analysis' => true])->json('result.structuredContent.findings'))->toHaveCount(1);
});

it('refuses an invalid analysis with a readable message', function () {
    $finding = Finding::factory()->create();

    tool(agentToken(), 'save_finding_analysis', ['id' => $finding->id, 'summary' => 'short', 'confidence' => 'certain'])
        ->assertJsonPath('result.isError', true);
    expect($finding->analysis()->exists())->toBeFalse();
});

it('saves a client briefing and refuses another client\'s findings in it', function () {
    $finding = Finding::factory()->create();
    $foreign = Finding::factory()->create();
    $token = agentToken();
    $briefing = fn (int $id) => ['client_id' => $finding->client_id, 'headline' => 'One slow page, nothing urgent.',
        'priorities' => [['title' => 'Speed up the landing page', 'finding_ids' => [$id], 'steps' => ['Defer the script.']]]];

    tool($token, 'save_client_briefing', $briefing($foreign->id))->assertJsonPath('result.isError', true);
    expect($finding->client->briefing()->exists())->toBeFalse();

    tool($token, 'save_client_briefing', $briefing($finding->id))->assertJsonPath('result.structuredContent.saved', true);
    expect($finding->client->briefing->priorities[0]['finding_ids'])->toBe([$finding->id])
        ->and(collect(tool($token, 'list_clients')->json('result.structuredContent.clients'))->firstWhere('id', $finding->client_id)['briefing']['headline'])
        ->toBe('One slow page, nothing urgent.');
});

it('lets an agent acknowledge, snooze and undo its own decision, with the reason in the history', function () {
    $finding = Finding::factory()->create();
    $token = agentToken();
    $reason = 'Known since last week, the web agency is on it.';

    tool($token, 'set_finding_status', ['id' => $finding->id, 'action' => 'acknowledge', 'reason' => $reason])
        ->assertJsonPath('result.structuredContent.status', 'acknowledged');

    $event = $finding->refresh()->statusEvent;
    expect($finding->statusSetByAgent())->toBeTrue()
        ->and($finding->acknowledged_by)->toBeNull()
        ->and($event->data['reason'])->toBe($reason);

    tool($token, 'set_finding_status', ['id' => $finding->id, 'action' => 'reopen', 'reason' => $reason])
        ->assertJsonPath('result.structuredContent.status', 'open');
    tool($token, 'set_finding_status', ['id' => $finding->id, 'action' => 'snooze', 'days' => 3, 'reason' => $reason])
        ->assertJsonPath('result.structuredContent.status', 'snoozed');
});

it('never lets an agent override an operator, resolve, or hide a critical finding', function () {
    $token = agentToken();
    $reason = 'A reason that is long enough.';
    $status = fn (Finding $f, array $args) => tool($token, 'set_finding_status', ['id' => $f->id, 'reason' => $reason] + $args);

    // An operator decided: hands off, in both directions.
    $acknowledged = Finding::factory()->create();
    app(FindingActions::class)->acknowledge($acknowledged, $this->operator());
    $status($acknowledged, ['action' => 'snooze'])->assertJsonPath('result.isError', true);
    $status($acknowledged, ['action' => 'reopen'])->assertJsonPath('result.isError', true);
    expect($acknowledged->refresh()->status)->toBe(FindingStatus::Acknowledged);

    // An operator reopened what the agent snoozed: the agent may not snooze it again.
    $reopened = Finding::factory()->create();
    $status($reopened, ['action' => 'snooze'])->assertJsonPath('result.structuredContent.status', 'snoozed');
    app(FindingActions::class)->reopen($reopened->refresh(), $this->operator());
    $status($reopened, ['action' => 'snooze'])->assertJsonPath('result.isError', true);
    expect($reopened->refresh()->status)->toBe(FindingStatus::Open);

    // No resolve, no long snooze, no snoozed critical, no missing reason.
    $open = Finding::factory()->create();
    $status($open, ['action' => 'resolve'])->assertJsonPath('result.isError', true);
    $status($open, ['action' => 'snooze', 'days' => 30])->assertJsonPath('result.isError', true);
    tool($token, 'set_finding_status', ['id' => $open->id, 'action' => 'acknowledge', 'reason' => 'no'])->assertJsonPath('result.isError', true);
    $critical = Finding::factory()->critical()->create();
    $status($critical, ['action' => 'snooze'])->assertJsonPath('result.isError', true);
    $status($critical, ['action' => 'acknowledge'])->assertJsonPath('result.structuredContent.status', 'acknowledged');
    expect($open->refresh()->status)->toBe(FindingStatus::Open);

    // Without the triage scope the tool does not exist at all.
    tool(agentToken([ApiTokenScope::FindingsRead, ApiTokenScope::FindingsAnalyze]), 'set_finding_status', ['id' => $open->id, 'action' => 'acknowledge', 'reason' => $reason])
        ->assertJsonPath('error.code', -32602);
});

it('offers the same operations over REST', function () {
    $finding = Finding::factory()->create();
    $auth = ['Authorization' => 'Bearer '.agentToken()];

    $this->getJson('/api/v1/clients', $auth)->assertOk()->assertJsonPath('clients.0.active_findings.warning', 1);
    $this->getJson('/api/v1/findings?needs_analysis=1', $auth)->assertOk()->assertJsonCount(1, 'findings');
    $this->getJson('/api/v1/findings/'.$finding->id, $auth)->assertOk()->assertJsonPath('id', $finding->id);
    $this->getJson('/api/v1/findings/999', $auth)->assertNotFound();
    $this->putJson('/api/v1/findings/'.$finding->id.'/analysis', ['summary' => 'x'], $auth)->assertStatus(422);
    $this->putJson('/api/v1/findings/'.$finding->id.'/analysis', ANALYSIS, $auth)->assertOk();
    $this->postJson('/api/v1/findings/'.$finding->id.'/status', ['action' => 'acknowledge', 'reason' => 'Known and being handled.'], $auth)->assertOk();
    $this->putJson('/api/v1/clients/'.$finding->client_id.'/briefing', ['headline' => 'All quiet today.'], $auth)->assertOk();

    $readOnly = ['Authorization' => 'Bearer '.agentToken([ApiTokenScope::FindingsRead])];
    $this->putJson('/api/v1/findings/'.$finding->id.'/analysis', ANALYSIS, $readOnly)->assertForbidden();
});

it('shows the analysis and the briefing to people, marked as written by an AI agent', function () {
    $finding = Finding::factory()->create();
    $token = agentToken();
    tool($token, 'save_finding_analysis', ['id' => $finding->id] + ANALYSIS);
    tool($token, 'save_client_briefing', ['client_id' => $finding->client_id, 'headline' => 'One slow page, nothing urgent.']);

    $user = $this->operator();
    $this->actingAs($user)->get('/findings/'.$finding->id)->assertOk()->assertSee(ANALYSIS['summary'])->assertSee('AI agent');
    $this->actingAs($user)->get('/findings')->assertOk()->assertSee(ANALYSIS['summary']);
    $this->actingAs($user)->get('/clients/'.$finding->client_id)->assertOk()->assertSee('One slow page, nothing urgent.');
    $this->actingAs($user)->get('/findings?client='.$finding->client_id)->assertOk()->assertSee('One slow page, nothing urgent.');
});

it('lets operators, not viewers, discard an analysis and manage tokens', function () {
    $finding = Finding::factory()->create();
    tool(agentToken(), 'save_finding_analysis', ['id' => $finding->id] + ANALYSIS);

    Livewire::actingAs($this->viewer())->test(FindingShow::class, ['finding' => $finding])->call('discardAnalysis')->assertForbidden();
    expect($finding->analysis()->exists())->toBeTrue();
    Livewire::actingAs($this->operator())->test(FindingShow::class, ['finding' => $finding])->call('discardAnalysis');
    expect($finding->analysis()->exists())->toBeFalse();

    $this->actingAs($this->viewer())->get('/agents')->assertForbidden();
    $this->actingAs($this->operator())->get('/agents')->assertOk()->assertSee('/mcp');

    $page = Livewire::actingAs($this->operator())->test(AgentSettings::class)
        ->set('name', 'Claude')->set('scopes', ['findings:triage'])->call('create')->assertHasNoErrors();
    $created = ApiToken::query()->latest('id')->first();
    expect($page->get('revealedToken'))->toStartWith('vgl_')
        ->and($created->scopes)->toBe(['findings:read', 'findings:triage']);

    $page->call('revoke', $created->id);
    expect($created->refresh()->isRevoked())->toBeTrue();
});

it('puts a fresh briefing and current analyses into the digest', function () {
    $finding = Finding::factory()->create();
    $token = agentToken();
    tool($token, 'save_finding_analysis', ['id' => $finding->id] + ANALYSIS);
    tool($token, 'save_client_briefing', ['client_id' => $finding->client_id, 'headline' => 'One slow page, nothing urgent.']);

    $user = $this->operator();
    $digest = app(DigestBuilder::class)->build($user);
    $html = (new DailyDigestMail($user, $digest))->render();
    expect($html)->toContain('One slow page, nothing urgent.')->toContain(ANALYSIS['summary']);

    Client::query()->first()->briefing->forceFill(['updated_at' => now()->subDays(3)])->saveQuietly();
    expect(app(DigestBuilder::class)->build($user)['briefings'])->toBe([]);
});
