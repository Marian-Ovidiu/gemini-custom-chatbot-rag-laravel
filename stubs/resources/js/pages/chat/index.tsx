import { Head } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { startTransition, useEffect, useRef, useState } from 'react';
import {
    ask,
    conversationDestroy,
    conversationMessages,
    conversations as chatConversations,
} from '../../routes/internal/chat';
import ChatAudioRecorder from './components/chat-audio-recorder';
import ChatImagePicker from './components/chat-image-picker';
import type { ComposerImageDraft } from './components/chat-image-picker';
import ChatMessageAttachments from './components/chat-message-attachments';
import type { ChatMessageAttachment } from './components/chat-message-attachments';

type ConversationItem = {
    id: number;
    title: string;
    status: string | null;
    last_message_at: string | null;
    updated_at: string | null;
};

type Citation = {
    source?: string;
    chunk_index?: number;
    open_url?: string | null;
};

type MessageItem = {
    id: number;
    role: 'user' | 'assistant' | string;
    content: string | null;
    created_at?: string | null;
    metadata?: {
        citations?: Citation[];
    };
    attachments?: ChatMessageAttachment[];
};

type Props = {
    conversations: ConversationItem[];
    selectedConversationId?: number | null;
    messages: MessageItem[];
};

type SseEventPayload =
    | { token: string }
    | {
          conversation_id: number;
          answer: string;
          citations?: Citation[];
      }
    | { message?: string };

function createDraftId(): string {
    return `${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
}

function createImageDraft(file: File): ComposerImageDraft {
    return {
        id: createDraftId(),
        file,
        previewUrl: null,
        error: null,
    };
}

function parseSseFromText(
    text: string,
): Array<{ event: string; data: SseEventPayload }> {
    const matches = Array.from(
        text.matchAll(/event:\s*(.+)\n(?:data:\s*(.+)\n)+/g),
    );

    return matches.flatMap((match) => {
        const event = match[1]?.trim() ?? 'message';
        const rawData = match[2]?.trim();

        if (!rawData) {
            return [];
        }

        try {
            return [
                {
                    event,
                    data: JSON.parse(rawData) as SseEventPayload,
                },
            ];
        } catch {
            return [];
        }
    });
}

export default function ChatPage({
    conversations: initialConversations,
    selectedConversationId: initialSelectedConversationId,
    messages: initialMessages,
}: Props) {
    const [conversations, setConversations] =
        useState<ConversationItem[]>(initialConversations);
    const [selectedConversationId, setSelectedConversationId] = useState<
        number | null
    >(initialSelectedConversationId ?? null);
    const [messages, setMessages] = useState<MessageItem[]>(initialMessages);
    const [question, setQuestion] = useState('');
    const [isStreaming, setIsStreaming] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [imageDrafts, setImageDrafts] = useState<ComposerImageDraft[]>([]);
    const [audioFile, setAudioFile] = useState<File | null>(null);
    const messagesContainerRef = useRef<HTMLDivElement | null>(null);

    useEffect(() => {
        if (messagesContainerRef.current) {
            messagesContainerRef.current.scrollTop =
                messagesContainerRef.current.scrollHeight;
        }
    }, [messages]);

    const fetchConversations = async () => {
        const route = chatConversations();
        const response = await fetch(route.url, { method: route.method });

        if (!response.ok) {
            return;
        }

        const payload = (await response.json()) as {
            conversations: ConversationItem[];
        };

        startTransition(() => {
            setConversations(payload.conversations);
        });
    };

    const fetchMessages = async (conversationId: number) => {
        const route = conversationMessages({ conversation: conversationId });
        const response = await fetch(route.url, { method: route.method });

        if (!response.ok) {
            return;
        }

        const payload = (await response.json()) as {
            messages: MessageItem[];
        };

        startTransition(() => {
            setMessages(payload.messages);
        });
    };

    const handleDeleteConversation = async (conversationId: number) => {
        const route = conversationDestroy({ conversation: conversationId });
        const response = await fetch(route.url, { method: route.method });

        if (!response.ok) {
            setError('Unable to delete conversation.');

            return;
        }

        await fetchConversations();

        if (selectedConversationId === conversationId) {
            setSelectedConversationId(null);
            setMessages([]);
        }
    };

    const handleSend = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (isStreaming) {
            return;
        }

        const trimmedQuestion = question.trim();

        if (trimmedQuestion === '' && audioFile === null) {
            return;
        }

        setIsStreaming(true);
        setError(null);

        const route = ask();
        const formData = new FormData();

        if (trimmedQuestion !== '') {
            formData.append('message', trimmedQuestion);
        }

        if (selectedConversationId !== null) {
            formData.append('conversation_id', String(selectedConversationId));
        }

        imageDrafts.forEach((draft) => {
            formData.append('images[]', draft.file);
        });

        if (audioFile !== null) {
            formData.append('audio', audioFile);
        }

        try {
            const response = await fetch(route.url, {
                method: route.method,
                body: formData,
                headers: {
                    Accept: 'text/event-stream',
                },
            });

            if (!response.ok) {
                throw new Error(`Request failed with status ${response.status}`);
            }

            const text = await response.text();
            const events = parseSseFromText(text);
            let streamedAnswer = '';
            let donePayload: SseEventPayload | null = null;

            events.forEach((item) => {
                if (item.event === 'token' && 'token' in item.data) {
                    streamedAnswer += item.data.token;
                }

                if (item.event === 'done') {
                    donePayload = item.data;
                }

                if (item.event === 'error' && 'message' in item.data) {
                    setError(item.data.message ?? 'Stream failed.');
                }
            });

            if (donePayload && 'conversation_id' in donePayload) {
                const nextConversationId = donePayload.conversation_id;
                setSelectedConversationId(nextConversationId);
                await fetchConversations();
                await fetchMessages(nextConversationId);
            } else if (streamedAnswer !== '') {
                setMessages((currentMessages) => [
                    ...currentMessages,
                    {
                        id: Date.now(),
                        role: 'assistant',
                        content: streamedAnswer,
                        created_at: new Date().toISOString(),
                    },
                ]);
            }

            setQuestion('');
            setAudioFile(null);
            setImageDrafts([]);
        } catch (submitError) {
            setError(
                submitError instanceof Error
                    ? submitError.message
                    : 'Unable to send message.',
            );
        } finally {
            setIsStreaming(false);
        }
    };

    return (
        <>
            <Head title="Chat" />
            <div className="flex min-h-screen bg-neutral-950 text-neutral-100">
                <aside className="hidden w-80 border-r border-neutral-800 bg-neutral-900/70 p-4 md:block">
                    <h1 className="text-sm font-semibold uppercase tracking-wide text-neutral-300">
                        Conversations
                    </h1>
                    <div className="mt-3 space-y-2">
                        {conversations.map((conversation) => (
                            <div
                                key={conversation.id}
                                className={`rounded-lg border p-2 ${
                                    selectedConversationId === conversation.id
                                        ? 'border-neutral-500 bg-neutral-800'
                                        : 'border-neutral-700 bg-neutral-900'
                                }`}
                            >
                                <button
                                    type="button"
                                    onClick={() => {
                                        setSelectedConversationId(
                                            conversation.id,
                                        );
                                        void fetchMessages(conversation.id);
                                    }}
                                    className="w-full text-left"
                                >
                                    <p className="truncate text-sm">
                                        {conversation.title}
                                    </p>
                                </button>
                                <button
                                    type="button"
                                    onClick={() =>
                                        void handleDeleteConversation(
                                            conversation.id,
                                        )
                                    }
                                    className="mt-2 rounded border border-neutral-600 px-2 py-1 text-[11px] text-neutral-300"
                                >
                                    Delete
                                </button>
                            </div>
                        ))}
                    </div>
                </aside>

                <main className="flex flex-1 flex-col">
                    <div
                        ref={messagesContainerRef}
                        className="flex-1 space-y-3 overflow-y-auto px-4 py-6 sm:px-8"
                    >
                        {messages.length === 0 ? (
                            <div className="mx-auto max-w-2xl rounded-xl border border-neutral-700 bg-neutral-900 p-4 text-sm text-neutral-300">
                                Start a new chat with your document knowledge
                                base.
                            </div>
                        ) : (
                            messages.map((message) => (
                                <article
                                    key={message.id}
                                    className="mx-auto max-w-3xl rounded-xl border border-neutral-700 bg-neutral-900 p-4"
                                >
                                    <p className="text-xs uppercase tracking-wide text-neutral-400">
                                        {message.role}
                                    </p>
                                    <p className="mt-2 whitespace-pre-wrap">
                                        {message.content}
                                    </p>
                                    {(message.attachments?.length ?? 0) > 0 ? (
                                        <ChatMessageAttachments
                                            attachments={
                                                message.attachments ?? []
                                            }
                                        />
                                    ) : null}
                                </article>
                            ))
                        )}
                    </div>

                    <div className="border-t border-neutral-800 bg-neutral-900 px-4 py-4 sm:px-8">
                        {error ? (
                            <p className="mb-3 text-sm text-red-400">{error}</p>
                        ) : null}
                        <form
                            onSubmit={handleSend}
                            className="mx-auto flex max-w-3xl flex-col gap-3"
                        >
                            <ChatImagePicker
                                images={imageDrafts}
                                disabled={isStreaming}
                                onAddFiles={(files) =>
                                    setImageDrafts((currentDrafts) => [
                                        ...currentDrafts,
                                        ...files.map(createImageDraft),
                                    ])
                                }
                                onRemoveFile={(id) =>
                                    setImageDrafts((currentDrafts) =>
                                        currentDrafts.filter(
                                            (draft) => draft.id !== id,
                                        ),
                                    )
                                }
                            />
                            <ChatAudioRecorder
                                audioFile={audioFile}
                                disabled={isStreaming}
                                onAudioRecorded={(file) => setAudioFile(file)}
                                onClearAudio={() => setAudioFile(null)}
                            />
                            <div className="flex gap-3">
                                <textarea
                                    value={question}
                                    onChange={(event) =>
                                        setQuestion(event.target.value)
                                    }
                                    placeholder="Ask about your documents..."
                                    rows={2}
                                    className="min-h-12 flex-1 rounded-xl border border-neutral-700 bg-neutral-950 px-3 py-2 text-sm outline-none"
                                />
                                <button
                                    type="submit"
                                    disabled={isStreaming}
                                    className="rounded-xl border border-neutral-600 bg-neutral-100 px-4 py-2 text-sm font-medium text-neutral-900 disabled:opacity-60"
                                >
                                    {isStreaming ? 'Sending...' : 'Send'}
                                </button>
                            </div>
                        </form>
                    </div>
                </main>
            </div>
        </>
    );
}
