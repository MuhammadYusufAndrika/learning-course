import { Head, usePage } from '@inertiajs/react';
import { useT } from '@/lib/i18n';

export default function About() {
    const t = useT();
    const { name } = usePage().props;

    return (
        <>
            <Head title={t('About')} />
            <h1 className="text-3xl font-semibold tracking-tight">
                {t('About :name', { name })}
            </h1>
            <div className="mt-6 grid max-w-prose gap-5 text-lg leading-relaxed">
                <p>
                    {t(
                        ':name helps Indonesian speakers learn German on their own, from the first greeting to fluent use.',
                        { name },
                    )}
                </p>
                <p>
                    {t(
                        'Every lesson explains one thing, shows it in real sentences, and lets you practise it straight away. You always see why an answer is right or wrong.',
                    )}
                </p>
                <p>
                    {t(
                        'The levels follow the CEFR. Test results here are an estimate for your own learning. They are not an official certificate.',
                    )}
                </p>
            </div>
        </>
    );
}
