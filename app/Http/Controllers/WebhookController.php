<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ProcessWebhookRequest;
use App\Jobs\ProcessPaymentWebhookJob;
use Illuminate\Http\JsonResponse;

final class WebhookController extends Controller
{
    /**
     * Handle incoming webhook requests.
     */
    public function handle(ProcessWebhookRequest $request): JsonResponse
    {
        ProcessPaymentWebhookJob::dispatch($request->safe()->all());

        return response()->json([
            'message' => 'Webhook received and will be processed.',
        ], 202);
    }
}
