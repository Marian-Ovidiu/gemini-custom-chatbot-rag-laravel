import { useId } from 'react';

export type ComposerImageDraft = {
    id: string;
    file: File;
    previewUrl: string | null;
    error: string | null;
};

type Props = {
    images: ComposerImageDraft[];
    disabled: boolean;
    onAddFiles: (files: File[]) => void;
    onRemoveFile: (id: string) => void;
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

export default function ChatImagePicker({
    images,
    disabled,
    onAddFiles,
    onRemoveFile,
}: Props) {
    const inputId = useId();

    return (
        <div className="space-y-2 rounded-lg border border-neutral-700 bg-neutral-950 p-3">
            <div className="flex items-center justify-between gap-3">
                <p className="text-xs text-neutral-400">
                    JPEG/PNG/WEBP, max 5 immagini
                </p>
                <label
                    htmlFor={inputId}
                    className={`cursor-pointer rounded-md border px-2 py-1 text-xs transition ${
                        disabled
                            ? 'cursor-not-allowed border-neutral-700 text-neutral-600'
                            : 'border-neutral-500 text-neutral-200 hover:border-neutral-300'
                    }`}
                >
                    Aggiungi immagini
                </label>
                <input
                    id={inputId}
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    multiple
                    disabled={disabled}
                    onChange={(event) => {
                        const files = Array.from(event.currentTarget.files ?? []);

                        if (files.length > 0) {
                            onAddFiles(files);
                        }

                        event.currentTarget.value = '';
                    }}
                    className="hidden"
                />
            </div>

            {images.length > 0 ? (
                <div className="grid gap-2 sm:grid-cols-2">
                    {images.map((image) => (
                        <article
                            key={image.id}
                            className="rounded-md border border-neutral-700 bg-neutral-900 p-2"
                        >
                            <div className="flex items-start justify-between gap-2">
                                <div className="min-w-0">
                                    <p className="truncate text-xs text-neutral-100">
                                        {image.file.name}
                                    </p>
                                    <p className="text-[11px] text-neutral-400">
                                        {formatSize(image.file.size)}
                                    </p>
                                    {image.error ? (
                                        <p className="text-[11px] text-red-400">
                                            {image.error}
                                        </p>
                                    ) : null}
                                </div>
                                <button
                                    type="button"
                                    onClick={() => onRemoveFile(image.id)}
                                    disabled={disabled}
                                    className="rounded border border-neutral-600 px-2 py-1 text-[11px] text-neutral-200 disabled:opacity-50"
                                >
                                    Rimuovi
                                </button>
                            </div>
                        </article>
                    ))}
                </div>
            ) : null}
        </div>
    );
}
