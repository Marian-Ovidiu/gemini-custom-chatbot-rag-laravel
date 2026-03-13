<?php

namespace Chatbot\RagLaravel\Contracts\Services;

use Illuminate\Http\UploadedFile;

interface AudioTranscriptionService
{
    public function transcribe(UploadedFile $audio): string;
}
