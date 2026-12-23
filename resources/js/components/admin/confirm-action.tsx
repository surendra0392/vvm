import { useRef } from 'react';
import { Button } from '@/components/ui/button';

export default function ConfirmAction({
    label,
    message,
    onConfirm,
}: {
    label: string;
    message: string;
    onConfirm: () => void;
}) {
    const dialog = useRef<HTMLDialogElement>(null);

    return (
        <>
            <Button
                type="button"
                variant="outline"
                onClick={() => dialog.current?.showModal()}
            >
                {label}
            </Button>
            <dialog
                ref={dialog}
                aria-label={label}
                className="m-auto w-[calc(100%-2rem)] max-w-sm rounded-xl border border-border bg-card p-6 text-foreground shadow-xl backdrop:bg-obsidian/60"
            >
                <p className="text-lg font-semibold">{label}</p>
                <p className="mt-2 text-sm text-muted-foreground">{message}</p>
                <form
                    method="dialog"
                    className="mt-6 flex flex-wrap justify-end gap-3"
                >
                    <Button variant="outline" value="cancel" autoFocus>
                        Cancel
                    </Button>
                    <Button value="confirm" onClick={onConfirm}>
                        Confirm
                    </Button>
                </form>
            </dialog>
        </>
    );
}
