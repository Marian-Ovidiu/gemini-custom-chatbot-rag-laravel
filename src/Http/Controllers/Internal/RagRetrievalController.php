<?php

namespace Chatbot\RagLaravel\Http\Controllers\Internal;

use App\DataTransferObjects\Rag\RetrieveInput;
use App\Http\Controllers\Controller;
use App\Http\Requests\RetrieveRagContextRequest;
use App\Services\RagRetrievalService;
use Illuminate\Http\JsonResponse;

class RagRetrievalController extends Controller
{
    public function __invoke(
        RetrieveRagContextRequest $request,
        RagRetrievalService $retrievalService,
    ): JsonResponse {
        $input = RetrieveInput::fromArray([
            'query' => (string) $request->string('query'),
            'top_k' => (int) ($request->integer('top_k') ?: config('rag.retrieval.top_k', 5)),
            'user_id' => $request->filled('user_id') ? (int) $request->integer('user_id') : null,
            'include_public' => $request->boolean('include_public', true),
            'tenant_key' => $request->filled('tenant_key') ? (string) $request->string('tenant_key') : null,
            'tenant_value' => $request->input('tenant_value'),
        ]);
        $result = $retrievalService->retrieve($input);

        return response()->json($result->toArray());
    }
}
