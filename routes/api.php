<?php

use Chatbot\RagLaravel\Http\Controllers\Internal\ChatAskStreamController;
use Chatbot\RagLaravel\Http\Controllers\Internal\ChatConversationDestroyController;
use Chatbot\RagLaravel\Http\Controllers\Internal\ChatConversationMessagesController;
use Chatbot\RagLaravel\Http\Controllers\Internal\ChatConversationsController;
use Chatbot\RagLaravel\Http\Controllers\Internal\RagRetrievalController;
use Illuminate\Support\Facades\Route;

$coreEnabled = (bool) config('rag.features.core.enabled', true);
$uiEnabled = (bool) config('rag.features.ui.enabled', true);

Route::middleware('api')
    ->prefix('api')
    ->group(function () use ($coreEnabled, $uiEnabled): void {
        if ($coreEnabled) {
            Route::post('/internal/rag/retrieve', RagRetrievalController::class)
                ->name('internal.rag.retrieve');
        }

        if ($uiEnabled) {
            Route::post('/internal/chat/ask', ChatAskStreamController::class)
                ->middleware('throttle:chat-stream')
                ->name('internal.chat.ask');

            Route::get('/internal/chat/conversations', ChatConversationsController::class)
                ->name('internal.chat.conversations');

            Route::get('/internal/chat/conversations/{conversation}/messages', ChatConversationMessagesController::class)
                ->name('internal.chat.conversation-messages');

            Route::delete('/internal/chat/conversations/{conversation}', ChatConversationDestroyController::class)
                ->name('internal.chat.conversation-destroy');
        }
    });
