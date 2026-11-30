<?php

namespace App\Livewire\Agents;

use App\Domain\Agent\Enums\ApiTokenScope;
use App\Domain\Agent\Mcp\McpServer;
use App\Domain\Findings\Enums\FindingStatus;
use App\Livewire\Concerns\ChecksOperator;
use App\Models\ApiToken;
use App\Models\ClientBriefing;
use App\Models\Finding;
use App\Models\FindingAnalysis;
use App\Models\FindingEvent;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** Settings → AI agents & API: tokens, how to connect an agent, and what agents did. Operators only. */
class AgentSettings extends Component
{
    use ChecksOperator;

    public string $name = '';

    /** @var list<string> */
    public array $scopes = ['findings:read', 'findings:analyze'];

    /** Plaintext of the token just created; lives for this page view only. */
    public ?string $revealedToken = null;

    public function mount(): void
    {
        $this->authorizeOperator();
    }

    public function create(): void
    {
        $user = $this->authorizeOperator();

        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'scopes' => ['required', 'array', 'min:1'],
            'scopes.*' => [Rule::enum(ApiTokenScope::class)],
        ]);

        // Writing or triaging without reading makes no sense; read always comes along.
        $scopes = array_values(array_unique([ApiTokenScope::FindingsRead->value, ...$data['scopes']]));

        [, $plaintext] = ApiToken::issue(
            trim($data['name']),
            array_map(ApiTokenScope::from(...), $scopes),
            $user->id,
        );

        $this->revealedToken = $plaintext;
        $this->reset('name');
        $this->scopes = ['findings:read', 'findings:analyze'];
    }

    public function revoke(int $id): void
    {
        $this->authorizeOperator();
        ApiToken::query()->active()->whereKey($id)->update(['revoked_at' => now()]);
        $this->revealedToken = null;
    }

    public function render(): View
    {
        $user = $this->authorizeOperator();

        $active = Finding::query()->visibleTo($user)->whereIn('status', [FindingStatus::Open->value, FindingStatus::Acknowledged->value]);

        return view('livewire.agents.settings', [
            'tokens' => ApiToken::query()->with('user')->orderByRaw('revoked_at is not null')->latest('id')->get(),
            'allScopes' => ApiTokenScope::cases(),
            'enabled' => (bool) config('vigilo.agent.enabled'),
            'mcpUrl' => route('mcp'),
            'apiUrl' => url('/api/v1'),
            'workflow' => McpServer::workflow(),
            'stats' => [
                'active' => (clone $active)->count(),
                'analysed' => (clone $active)->whereHas('analysis')->count(),
                'briefings' => ClientBriefing::query()->whereHas('client', fn (Builder $c) => $c->visibleTo($user))->count(),
                'last' => FindingAnalysis::query()->max('updated_at'),
            ],
            'activity' => FindingEvent::query()
                ->whereNotNull('api_token_id')
                ->whereHas('finding', fn (Builder $f) => $f->visibleTo($user))
                ->with(['finding.client', 'apiToken'])
                ->latest('id')->limit(12)->get(),
        ])->title(__('AI agents & API'));
    }
}
