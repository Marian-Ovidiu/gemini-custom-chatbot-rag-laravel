<?php

namespace Chatbot\RagLaravel\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

class StoreChatMessageRequest extends FormRequest
{
    public const MAX_IMAGES_COUNT = 5;

    public const MAX_IMAGE_SIZE_KB = 10240;

    public const MAX_TOTAL_IMAGES_SIZE_KB = 15360;

    public const MAX_AUDIO_SIZE_KB = 10240;

    /**
     * @var list<string>
     */
    public const ALLOWED_IMAGE_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    /**
     * @var list<string>
     */
    public const ALLOWED_AUDIO_MIME_TYPES = [
        'audio/mpeg',
        'audio/wav',
        'audio/x-wav',
        'audio/ogg',
        'audio/webm',
        'audio/mp4',
        'audio/x-m4a',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $message = $this->input('message');

        if (($message === null || $message === '') && $this->filled('question')) {
            $this->merge([
                'message' => $this->input('question'),
            ]);
        }
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $voiceFeatureEnabled = $this->voiceFeatureEnabled();
        $maxImagesPerMessage = (int) config('rag.chat.attachments.max_images_per_message', self::MAX_IMAGES_COUNT);
        $maxImageSizeKb = (int) config('rag.chat.attachments.max_image_size_kb', self::MAX_IMAGE_SIZE_KB);
        $allowedMimeTypes = config('rag.chat.attachments.allowed_mime_types', self::ALLOWED_IMAGE_MIME_TYPES);
        $allowedMimeTypes = is_array($allowedMimeTypes) ? $allowedMimeTypes : self::ALLOWED_IMAGE_MIME_TYPES;

        $audioRules = ['required_without:message', 'nullable', 'file'];

        if ($voiceFeatureEnabled) {
            $maxAudioSizeKb = (int) config('rag.chat.voice.max_audio_size_kb', self::MAX_AUDIO_SIZE_KB);
            $allowedAudioMimeTypes = config('rag.chat.voice.allowed_mime_types', self::ALLOWED_AUDIO_MIME_TYPES);
            $allowedAudioMimeTypes = is_array($allowedAudioMimeTypes) ? $allowedAudioMimeTypes : self::ALLOWED_AUDIO_MIME_TYPES;

            $audioRules[] = 'mimetypes:'.implode(',', $allowedAudioMimeTypes);
            $audioRules[] = 'max:'.$maxAudioSizeKb;
        }

        return [
            'message' => ['required_without:audio', 'nullable', 'string', 'min:2', 'max:4000'],
            'conversation_id' => ['nullable', 'integer', 'exists:conversations,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'top_k' => ['nullable', 'integer', 'min:1', 'max:20'],
            'include_public' => ['nullable', 'boolean'],
            'tenant_key' => ['nullable', 'string', 'max:100'],
            'tenant_value' => ['nullable'],
            'audio' => $audioRules,
            'images' => ['nullable', 'array', 'max:'.$maxImagesPerMessage],
            'images.*' => [
                'file',
                'mimetypes:'.implode(',', $allowedMimeTypes),
                'max:'.$maxImageSizeKb,
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $maxTotalSizeKb = (int) config('rag.chat.attachments.max_total_size_kb', self::MAX_TOTAL_IMAGES_SIZE_KB);
            $totalSize = collect($this->uploadedImages())
                ->sum(static fn (UploadedFile $image): int => (int) $image->getSize());

            if ($totalSize > ($maxTotalSizeKb * 1024)) {
                $validator->errors()->add('images', 'Total images size may not be greater than 15 MB.');
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function chatPayload(): array
    {
        return [
            'question' => (string) $this->string('message'),
            'conversation_id' => $this->filled('conversation_id') ? (int) $this->integer('conversation_id') : null,
            'user_id' => $this->filled('user_id') ? (int) $this->integer('user_id') : null,
            'top_k' => (int) ($this->integer('top_k') ?: config('rag.retrieval.top_k', 5)),
            'include_public' => $this->boolean('include_public', true),
            'tenant_key' => $this->filled('tenant_key') ? (string) $this->string('tenant_key') : null,
            'tenant_value' => $this->input('tenant_value'),
        ];
    }

    /**
     * @return array<int, UploadedFile>
     */
    public function uploadedImages(): array
    {
        $images = $this->file('images');

        if (! is_array($images)) {
            return [];
        }

        return array_values($images);
    }

    public function uploadedAudio(): ?UploadedFile
    {
        $audio = $this->file('audio');

        if (! $audio instanceof UploadedFile) {
            return null;
        }

        return $audio;
    }

    protected function voiceFeatureEnabled(): bool
    {
        return (bool) config('rag.features.voice.enabled', true);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'message.required_without' => 'Message or audio is required.',
            'message.string' => 'Message must be a valid string.',
            'message.min' => 'Message must be at least :min characters.',
            'message.max' => 'Message may not be greater than :max characters.',
            'conversation_id.integer' => 'Conversation id must be an integer.',
            'conversation_id.exists' => 'The selected conversation does not exist.',
            'user_id.integer' => 'User id must be an integer.',
            'user_id.exists' => 'The selected user does not exist.',
            'audio.required_without' => 'Message or audio is required.',
            'audio.file' => 'Audio must be a valid file.',
            'audio.mimetypes' => 'Audio must be an MP3, WAV, OGG, WEBM, or M4A file.',
            'audio.max' => 'Audio may not be larger than 10 MB.',
            'images.array' => 'Images must be sent as an array.',
            'images.max' => 'You can upload up to :max images.',
            'images.*.file' => 'Each image must be a valid file.',
            'images.*.mimetypes' => 'Each image must be a JPEG, PNG, or WEBP file.',
            'images.*.max' => 'Each image may not be larger than 10 MB.',
        ];
    }
}
