<?php

namespace Chatbot\RagLaravel\DataTransferObjects\Rag;

class StreamEvent
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public readonly string $event,
        public readonly array $data,
    ) {}

    public static function start(): self
    {
        return new self(
            event: 'start',
            data: ['status' => 'started'],
        );
    }

    public static function token(string $token): self
    {
        return new self(
            event: 'token',
            data: ['token' => $token],
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function done(array $payload): self
    {
        return new self(
            event: 'done',
            data: $payload,
        );
    }

    public static function error(string $message): self
    {
        return new self(
            event: 'error',
            data: [
                'message' => $message,
                'timed_out' => str_contains(strtolower($message), 'timeout'),
            ],
        );
    }

    public function toSse(): string
    {
        return "event: {$this->event}\n".'data: '.json_encode($this->data)."\n\n";
    }
}
