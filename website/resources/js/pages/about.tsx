import { Head, Link, usePage } from '@inertiajs/react';
import PageBand from '@/components/page-band';
import { Button } from '@/components/ui/button';
import UmlautDemo from '@/components/umlaut-demo';
import WhatsAppButton from '@/components/whatsapp-button';
import { useT } from '@/lib/i18n';
import { classes } from '@/routes';

export default function About() {
    const t = useT();
    const { institute, name } = usePage().props;

    const facts = [
        [t('Founded'), t('14 October 2018, in Makassar')],
        [t('Foundation'), 'Yayasan Aktif Cendekia Celebes'],
        [t('Founder'), 'Novian Tiandini, S.Kom., M.Eng.'],
        [t('Director'), 'Nursalam, S.Pd., M.Pd.'],
        [t('Partner in Germany'), t('Acaluna GmbH, since 4 October 2023')],
        [t('Address'), institute.address],
    ];

    return (
        <>
            <Head title={t('About BPI')} />
            <PageBand
                title={t('About Blickpunkt Institute')}
                description={t(
                    'BPI is a German language school in Makassar. It teaches levels A1 to B2, online and in person, for learners in eastern Indonesia and beyond.',
                )}
                mood="happy"
            />
            <div className="mt-10 grid gap-x-16 gap-y-10 lg:grid-cols-[1.2fr_1fr]">
                <div className="grid max-w-prose content-start gap-5 text-lg leading-relaxed">
                    <p>
                        {t(
                            'The director is a lecturer in German language education at Universitas Negeri Makassar (UNM), and the tutors are students and graduates of that programme. New material only starts once you understand the last topic.',
                        )}
                    </p>
                    <p>
                        {t(
                            'Classes use books such as Netzwerk, Schritte plus Neu, Sicher, and Aspekte neu. They prepare you for the Goethe, ÖSD, and telc exams.',
                        )}
                    </p>
                    <div className="mt-2 flex flex-wrap gap-3">
                        <Button asChild>
                            <Link href={classes()}>
                                {t('See classes and prices')}
                            </Link>
                        </Button>
                        <WhatsAppButton
                            variant="outline"
                            message={t('Hello BPI, ')}
                        >
                            {t('Ask on WhatsApp')}
                        </WhatsAppButton>
                    </div>
                </div>
                <dl className="grid content-start gap-4 rounded-3xl bg-tone-soft p-6">
                    {facts.map(([label, value]) => (
                        <div key={label}>
                            <dt className="text-sm text-muted-foreground">
                                {label}
                            </dt>
                            <dd className="text-lg font-semibold">{value}</dd>
                        </div>
                    ))}
                </dl>
            </div>

            <section className="mt-16 grid max-w-prose gap-5 text-lg leading-relaxed">
                <h2 className="text-3xl font-extrabold tracking-tight">
                    {t('What :name is for', { name })}
                </h2>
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
            </section>
            <section className="mt-14">
                <h2 className="text-3xl font-extrabold tracking-tight">
                    {t('Two dots, a different word')}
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
