<?php

namespace Chatbot\RagLaravel\Http\Controllers\Internal;

use Chatbot\RagLaravel\Contracts\Services\RagRetrievalService;
use Chatbot\RagLaravel\Http\Requests\RetrieveRagContextRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class RagRetrievalController extends Controller
{
    public function __invoke(
        RetrieveRagContextRequest $request,
        RagRetrievalService $retrievalService,
    ): JsonResponse {
        abort_if(! config('rag.features.core.enabled', true), 404);

        $result = $retrievalService->retrieve($request->retrievalPayload());

        return response()->json($result);
    }
}
