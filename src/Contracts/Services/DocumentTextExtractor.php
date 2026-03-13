<?php

namespace Chatbot\RagLaravel\Contracts\Services;

interface DocumentTextExtractor
{
    public function extract(object $document): string;

    public function normalize(string $text): string;
}
