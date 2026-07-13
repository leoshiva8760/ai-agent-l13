<?php

namespace App\Http\Controllers;

use App\Ai\Agents\SalesAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Laravel\Ai\Exceptions\AiException;
use Laravel\Ai\Exceptions\InsufficientCreditsException;
use Laravel\Ai\Exceptions\RateLimitedException;
use Throwable;

class AgentController extends Controller
{
    public function show(): View
    {
        return view('agent.chat');
    }

    public function invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        try {
            $response = SalesAssistant::make()->prompt($validated['message']);

            return response()->json([
                'text' => $response->text,
                'tool_calls' => $response->toolCalls,
                'tool_results' => $response->toolResults,
            ]);
        } catch (RateLimitedException $e) {
            return response()->json([
                'message' => 'Rate limit reached on all configured AI providers. Wait a minute and try again, or check your OpenAI usage dashboard.',
            ], 429);
        } catch (InsufficientCreditsException $e) {
            return response()->json([
                'message' => 'AI provider has insufficient credits. Top up DeepSeek or check OpenAI billing.',
            ], 402);
        } catch (AiException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 503);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'Something went wrong while contacting the AI provider.',
            ], 500);
        }
    }
}
