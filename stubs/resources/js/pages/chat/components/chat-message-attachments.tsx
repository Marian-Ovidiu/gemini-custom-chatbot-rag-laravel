export type ChatMessageAttachment = {
    url: string;
    mime: string;
    size: number;
    name: string;
    order: number;
};

type Props = {
    attachments: ChatMessageAttachment[];
};

function formatSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(1)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

export default function ChatMessageAttachments({ attachments }: Props) {
    return (
        <div className="mt-3 grid gap-2 sm:grid-cols-2">
            {attachments.map((attachment, index) => (
                <a
                    key={`${attachment.order}-${attachment.url}-${index}`}
                    href={attachment.url}
                    target="_blank"
                    rel="noreferrer"
                    className="rounded-lg border border-neutral-700 bg-neutral-900 p-2 transition hover:border-neutral-500"
                >
                    <p className="truncate text-xs text-neutral-200">
                        {attachment.name}
                    </p>
                    <p className="text-[11px] text-neutral-400">
                        {attachment.mime} | {formatSize(attachment.size)}
                    </p>
                </a>
            ))}
        </div>
    );
}
