<?php

namespace Chatbot\RagLaravel\Contracts\Services;

interface RagRetrievalService
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function retrieve(array $payload): array;
}
