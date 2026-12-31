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
    answered,
    total,
    processing,
    label,
    onSubmit,
}: {
    answered: number;
    total: number;
    processing: boolean;
    label: string;
    onSubmit: () => void;
}) {
    const t = useT();
    const missing = total - answered;
    const button = (
        <Button
            size="lg"
            disabled={processing}
            onClick={missing === 0 ? onSubmit : undefined}
        >
            {label}
        </Button>
    );

    return (
        <div className="flex flex-wrap items-center gap-4 border-t pt-6">
            {missing === 0 ? (
                button
            ) : (
                <Dialog>
                    <DialogTrigger asChild>{button}</DialogTrigger>
                    <DialogContent>
                        <DialogTitle>
                            {t(':count questions are not finished', {
                                count: missing,
                            })}
                        </DialogTitle>
                        <DialogDescription>
                            {t('Empty parts count as wrong.')}
                        </DialogDescription>
                        <DialogFooter>
                            <DialogClose asChild>
                                <Button variant="secondary">
                                    {t('Continue answering')}
                                </Button>
                            </DialogClose>
                            <Button disabled={processing} onClick={onSubmit}>
                                {label}
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
            )}
            <p className="text-sm text-muted-foreground tabular-nums">
                {t(':answered of :total answered', { answered, total })}
            </p>
        </div>
    );
}
