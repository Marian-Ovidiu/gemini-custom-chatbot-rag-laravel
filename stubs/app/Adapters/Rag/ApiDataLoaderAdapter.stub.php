<?php

namespace App\Adapters\Rag;

class ApiDataLoaderAdapter
{
    /**
     * @return array<int, array{id:string, text:string, metadata:array<string, mixed>}>
     */
    public function load(string $query): array
    {
        return [];
    }
}
