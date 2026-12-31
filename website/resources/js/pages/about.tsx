import { Head, usePage } from '@inertiajs/react';
import PageBand from '@/components/page-band';
import UmlautDemo from '@/components/umlaut-demo';
import { useT } from '@/lib/i18n';

export default function About() {
    const t = useT();
    const { name } = usePage().props;

    return (
        <>
            <Head title={t('About')} />
            <PageBand
                title={t('About :name', { name })}
                description={t(
                    ':name helps Indonesian speakers learn German on their own, from the first greeting to fluent use.',
                    { name },
                )}
                mood="happy"
            />
            <div className="mt-10 grid max-w-prose gap-5 text-lg leading-relaxed">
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
            <section className="mt-14">
                <h2 className="text-3xl font-extrabold tracking-tight">
                    {t('Why our logo has two dots')}
                </h2>
                <p className="mt-2 mb-6 max-w-prose text-lg text-muted-foreground">
                    {t(
                        'In German, two dots can turn a word into a different one. Tap a card to see it happen.',
                    )}
                </p>
                <UmlautDemo />
            </section>
        </>
    );
}
