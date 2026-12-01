<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tokens for AI agents and other tools (MCP endpoint + REST API).
        // Only the SHA-256 hash is stored; see App\Models\ApiToken.
        Schema::create('api_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->char('token_hash', 64)->unique();
            $table->string('token_prefix', 12);
            $table->json('scopes');
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        // What an agent wrote about one finding. One row per finding; a new
        // analysis replaces the old one.
        Schema::create('finding_analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('finding_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('api_token_id')->nullable()->constrained()->nullOnDelete();
            $table->text('summary');
            $table->text('likely_cause')->nullable();
            $table->json('steps')->nullable();
            $table->string('confidence', 10);
            // Self-reported by the agent; shown as-is, never trusted.
            $table->string('model', 80)->nullable();
            $table->string('language', 5)->nullable();
            // The finding as the agent saw it: a later reopen or a changed
            // severity makes the analysis stale.
            $table->string('severity', 20);
            $table->timestamp('finding_opened_at');
            $table->timestamps();
        });

        // The agent's per-client briefing: what belongs together, what first.
        Schema::create('client_briefings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('api_token_id')->nullable()->constrained()->nullOnDelete();
            $table->string('headline', 200);
            $table->text('summary')->nullable();
            $table->json('priorities')->nullable();
            $table->string('model', 80)->nullable();
            $table->string('language', 5)->nullable();
            $table->timestamps();
        });

        // Who did it: a user (user_id) or an agent (api_token_id).
        Schema::table('finding_events', function (Blueprint $table) {
            $table->foreignId('api_token_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('finding_events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('api_token_id');
        });
        Schema::dropIfExists('client_briefings');
        Schema::dropIfExists('finding_analyses');
        Schema::dropIfExists('api_tokens');
    }
};
