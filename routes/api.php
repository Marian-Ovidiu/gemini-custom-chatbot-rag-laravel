<?php

use Chatbot\RagLaravel\Http\Controllers\Internal\ChatAskStreamController;
use Chatbot\RagLaravel\Http\Controllers\Internal\ChatConversationDestroyController;
use Chatbot\RagLaravel\Http\Controllers\Internal\ChatConversationMessagesController;
use Chatbot\RagLaravel\Http\Controllers\Internal\ChatConversationsController;
use Chatbot\RagLaravel\Http\Controllers\Internal\RagRetrievalController;
use Illuminate\Support\Facades\Route;

Route::middleware('api')
    ->prefix('api')
    ->group(function (): void {
        Route::post('/internal/rag/retrieve', RagRetrievalController::class)
            ->name('internal.rag.retrieve');

        Route::post('/internal/chat/ask', ChatAskStreamController::class)
            ->middleware('throttle:chat-stream')
            ->name('internal.chat.ask');

        Route::get('/internal/chat/conversations', ChatConversationsController::class)
            ->name('internal.chat.conversations');

        Route::get('/internal/chat/conversations/{conversation}/messages', ChatConversationMessagesController::class)
            ->name('internal.chat.conversation-messages');

        Route::delete('/internal/chat/conversations/{conversation}', ChatConversationDestroyController::class)
            ->name('internal.chat.conversation-destroy');
    });
