import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { dashboard } from '@/routes';
import { edit as editSecurity } from '@/routes/security';

const steps = [
    'Install an authenticator app on your phone, such as Google Authenticator.',
    'Confirm your password, then press "Enable 2FA".',
    'Scan the QR code and enter the 6-digit code from the app.',
];

/** Dibuka saat admin masuk tanpa autentikasi dua langkah, supaya alasannya jelas. */
export default function AdminAccess() {
    const t = useT();

    return (
        <>
            <Head title={t('Admin area')} />
            <div>
                <Heading
                    title={t('One more step to open the admin area')}
                    description={t(
                        'The admin area holds student data, so your account needs two-factor authentication.',
                    )}
                />
                <ol className="grid gap-4">
                    {steps.map((step, index) => (
                        <li key={step} className="flex items-start gap-4">
                            <span
                                aria-hidden
                                className="grid size-9 shrink-0 place-items-center rounded-full bg-tone font-display text-lg font-bold text-ink"
                            >
                                {index + 1}
                            </span>
                            <span className="pt-1">{t(step)}</span>
                        </li>
                    ))}
                </ol>
                <div className="mt-8 flex flex-wrap gap-3">
                    <Button size="lg" asChild>
                        <Link href={editSecurity()}>
                            {t('Set up two-factor authentication')}
                        </Link>
                    </Button>
                    <Button variant="outline" size="lg" asChild>
                        <Link href={dashboard()}>
                            {t('Go to the student area')}
                        </Link>
                    </Button>
                </div>
            </div>
        </>
    );
}
