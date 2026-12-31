import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { useT } from '@/lib/i18n';

/** Tombol serahkan. Meminta kepastian hanya jika masih ada soal kosong. */
export default function SubmitBar({
    missing,
    processing,
    label,
    onSubmit,
    onReview,
}: {
    missing: number;
    processing: boolean;
    label: string;
    onSubmit: () => void;
    /** Menuju soal pertama yang masih kosong. */
    onReview: () => void;
}) {
    const t = useT();
    const button = (
        <Button
            size="lg"
            className="ml-auto"
            disabled={processing}
            onClick={missing === 0 ? onSubmit : undefined}
        >
            {label}
        </Button>
    );

    if (missing === 0) {
        return button;
    }

    return (
        <Dialog>
            <DialogTrigger asChild>{button}</DialogTrigger>
            <DialogContent>
                <DialogTitle>
                    {t(':count questions are not finished', { count: missing })}
                </DialogTitle>
                <DialogDescription>
                    {t('Empty parts count as wrong.')}
                </DialogDescription>
                <DialogFooter>
                    <Button
                        variant="secondary"
                        disabled={processing}
                        onClick={onSubmit}
                    >
                        {label}
                    </Button>
                    <DialogClose asChild>
                        <Button onClick={onReview}>
                            {t('Continue answering')}
                        </Button>
                    </DialogClose>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
