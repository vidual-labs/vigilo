<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An AI agent's briefing for one client: which findings belong together and
 * what to do first. Free text in the agent's language.
 *
 * @property list<array{title: string, why: string|null, finding_ids: list<int>, steps: list<string>}>|null $priorities
 */
class ClientBriefing extends Model
{
    /** A briefing older than this is no longer put into the digest. */
    public const FRESH_HOURS = 30;

    protected $fillable = ['client_id', 'api_token_id', 'headline', 'summary', 'priorities', 'model', 'language'];

    protected function casts(): array
    {
        return ['priorities' => 'array'];
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** @return BelongsTo<ApiToken, $this> */
    public function apiToken(): BelongsTo
    {
        return $this->belongsTo(ApiToken::class);
    }

    public function isFresh(): bool
    {
        return $this->updated_at !== null && $this->updated_at->greaterThan(now()->subHours(self::FRESH_HOURS));
    }
}
