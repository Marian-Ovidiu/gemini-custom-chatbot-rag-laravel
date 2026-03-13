<?php

namespace Chatbot\RagLaravel\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RetrieveRagContextRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'query' => ['required', 'string', 'min:2', 'max:4000'],
            'top_k' => ['nullable', 'integer', 'min:1', 'max:20'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'include_public' => ['nullable', 'boolean'],
            'tenant_key' => ['nullable', 'string', 'max:100'],
            'tenant_value' => ['nullable'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function retrievalPayload(): array
    {
        return [
            'query' => (string) $this->string('query'),
            'top_k' => (int) ($this->integer('top_k') ?: config('rag.retrieval.top_k', 5)),
            'user_id' => $this->filled('user_id') ? (int) $this->integer('user_id') : null,
            'include_public' => $this->boolean('include_public', true),
            'tenant_key' => $this->filled('tenant_key') ? (string) $this->string('tenant_key') : null,
            'tenant_value' => $this->input('tenant_value'),
        ];
    }
}
