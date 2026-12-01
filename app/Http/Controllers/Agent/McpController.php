<?php

namespace App\Http\Controllers\Agent;

use App\Domain\Agent\Mcp\McpServer;
use App\Http\Controllers\Controller;
use App\Http\Middleware\AuthenticateApiToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** POST /mcp — the Model Context Protocol endpoint (Streamable HTTP, JSON responses only). */
class McpController extends Controller
{
    public function __invoke(Request $request, McpServer $server): JsonResponse|Response
    {
        $message = json_decode($request->getContent(), true);

        if (! is_array($message)) {
            return response()->json(['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32700, 'message' => 'Parse error.']], 400);
        }
        // JSON-RPC batches were dropped from MCP in 2025-06-18; one message per request.
        if (array_is_list($message)) {
            return response()->json(['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32600, 'message' => 'Send one JSON-RPC message per request.']], 400);
        }

        $response = $server->handle($message, $request->attributes->get(AuthenticateApiToken::ATTRIBUTE));

        // Notifications and responses from the client are accepted without a body.
        return $response === null
            ? response()->noContent(202)
            : response()->json($response, 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** No server-initiated stream and no sessions: GET and DELETE are not offered. */
    public function unsupported(): JsonResponse
    {
        return response()->json(['message' => 'vigilo\'s MCP endpoint answers POST only.'], 405, ['Allow' => 'POST']);
    }
}
