<?php

namespace App\Http\Controllers\Agent;

use App\Domain\Agent\AgentException;
use App\Domain\Agent\AgentToolbox;
use App\Http\Controllers\Controller;
use App\Http\Middleware\AuthenticateApiToken;
use App\Models\ApiToken;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * REST API v1 for agents that do not speak MCP (n8n, scripts). The same
 * operations as the MCP tools, through the same AgentToolbox.
 */
class AgentApiController extends Controller
{
    public function __construct(private readonly AgentToolbox $toolbox) {}

    public function clients(Request $request): JsonResponse
    {
        return $this->respond(fn (ApiToken $token) => $this->toolbox->listClients($token), $request);
    }

    public function findings(Request $request): JsonResponse
    {
        return $this->respond(fn (ApiToken $token) => $this->toolbox->listFindings($token, $request->query()), $request);
    }

    public function finding(Request $request, int $finding): JsonResponse
    {
        return $this->respond(fn (ApiToken $token) => $this->toolbox->getFinding($token, $finding), $request);
    }

    public function analysis(Request $request, int $finding): JsonResponse
    {
        return $this->respond(fn (ApiToken $token) => $this->toolbox->saveAnalysis($token, $finding, $request->json()->all()), $request);
    }

    public function status(Request $request, int $finding): JsonResponse
    {
        return $this->respond(fn (ApiToken $token) => $this->toolbox->setStatus($token, $finding, $request->json()->all()), $request);
    }

    public function briefing(Request $request, int $client): JsonResponse
    {
        return $this->respond(fn (ApiToken $token) => $this->toolbox->saveBriefing($token, $client, $request->json()->all()), $request);
    }

    /** @param Closure(ApiToken): array<string, mixed> $operation */
    private function respond(Closure $operation, Request $request): JsonResponse
    {
        try {
            return response()->json($operation($request->attributes->get(AuthenticateApiToken::ATTRIBUTE)), 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (AgentException $e) {
            return response()->json(['message' => $e->getMessage()], $e->status);
        }
    }
}
