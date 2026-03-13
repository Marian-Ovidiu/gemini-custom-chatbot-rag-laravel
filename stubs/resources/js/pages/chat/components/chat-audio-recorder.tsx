import { useId } from 'react';

type Props = {
    audioFile: File | null;
    disabled: boolean;
    onAudioRecorded: (file: File) => void;
    onClearAudio: () => void;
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

export default function ChatAudioRecorder({
    audioFile,
    disabled,
    onAudioRecorded,
    onClearAudio,
}: Props) {
    const inputId = useId();

    return (
        <div className="space-y-2 rounded-lg border border-neutral-700 bg-neutral-950 p-3">
            <div className="flex items-center justify-between gap-3">
                <p className="text-xs text-neutral-400">
                    Input vocale (upload audio)
                </p>
                <label
                    htmlFor={inputId}
                    className={`cursor-pointer rounded-md border px-2 py-1 text-xs transition ${
                        disabled
                            ? 'cursor-not-allowed border-neutral-700 text-neutral-600'
                            : 'border-neutral-500 text-neutral-200 hover:border-neutral-300'
                    }`}
                >
                    Seleziona audio
                </label>
                <input
                    id={inputId}
                    type="file"
                    accept="audio/mpeg,audio/wav,audio/x-wav,audio/ogg,audio/webm,audio/mp4,audio/x-m4a"
                    disabled={disabled}
                    onChange={(event) => {
                        const file = event.currentTarget.files?.[0];

                        if (file) {
                            onAudioRecorded(file);
                        }

                        event.currentTarget.value = '';
                    }}
                    className="hidden"
                />
            </div>

            {audioFile ? (
                <div className="flex items-center justify-between gap-2 rounded-md border border-neutral-700 bg-neutral-900 p-2">
                    <div className="min-w-0">
                        <p className="truncate text-xs text-neutral-100">
                            {audioFile.name}
                        </p>
                        <p className="text-[11px] text-neutral-400">
                            {formatSize(audioFile.size)}
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={onClearAudio}
                        disabled={disabled}
                        className="rounded border border-neutral-600 px-2 py-1 text-[11px] text-neutral-200 disabled:opacity-50"
                    >
                        Rimuovi
                    </button>
                </div>
            ) : null}
        </div>
    );
}
