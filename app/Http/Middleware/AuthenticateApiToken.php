<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bearer-token auth for the agent endpoints (MCP and REST).
 *
 * 404 while the agent API is switched off, 401 for a missing, unknown or
 * revoked token. Scopes are checked per operation in AgentToolbox. The token
 * is put on the request as the `api_token` attribute. This guard is separate
 * from the session guard on purpose — an API token never logs anyone in.
 */
class AuthenticateApiToken
{
    public const ATTRIBUTE = 'api_token';

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) config('vigilo.agent.enabled'), 404);

        $token = ApiToken::findActive((string) $request->bearerToken());

        if ($token === null) {
            return response()->json(['message' => 'Unauthenticated. Send an API token as "Authorization: Bearer vgl_…".'], 401)
                ->header('WWW-Authenticate', 'Bearer realm="vigilo"');
        }

        // One write per minute at most; the timestamp is for the settings page.
        if ($token->last_used_at === null || $token->last_used_at->lt(now()->subMinute())) {
            $token->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        $request->attributes->set(self::ATTRIBUTE, $token);

        return $next($request);
    }
}
