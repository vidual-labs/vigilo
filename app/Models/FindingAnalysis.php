<?php

namespace App\Models;

use App\Domain\Agent\Enums\Confidence;
use App\Domain\Findings\Enums\Severity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What an AI agent wrote about a finding: free text in the agent's language,
 * unlike finding titles (translation keys). Always shown as "written by an
 * AI agent", next to vigilo's own description, never instead of it.
 *
 * @property Confidence $confidence
 * @property Severity $severity
 * @property list<string>|null $steps
 */
class FindingAnalysis extends Model
{
    protected $fillable = [
        'finding_id', 'api_token_id', 'summary', 'likely_cause', 'steps', 'confidence',
        'model', 'language', 'severity', 'finding_opened_at',
    ];

    protected function casts(): array
    {
        return [
            'steps' => 'array',
            'confidence' => Confidence::class,
            'severity' => Severity::class,
            'finding_opened_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Finding, $this> */
    public function finding(): BelongsTo
    {
        return $this->belongsTo(Finding::class);
    }

    /** @return BelongsTo<ApiToken, $this> */
    public function apiToken(): BelongsTo
    {
        return $this->belongsTo(ApiToken::class);
    }

    /** Written for an earlier state: the finding came back or changed severity since. */
    public function isStaleFor(Finding $finding): bool
    {
        return $finding->severity !== $this->severity
            || $finding->opened_at->greaterThan($this->finding_opened_at);
    }
}
