import { Head } from '@inertiajs/react';
import { ChevronDown } from 'lucide-react';
import { useState } from 'react';
import PageBand from '@/components/page-band';
import WhatsAppButton from '@/components/whatsapp-button';
import { useNumber, useT } from '@/lib/i18n';
import { levelTone, optionClass } from '@/lib/tones';
import { cn } from '@/lib/utils';
import type { NursingProgram } from '@/types';

const levels = ['A1', 'A2', 'B1', 'B2'];

/** Level terendah yang disebut BPI untuk tiap jalur. */
const paths = [
    {
        level: 'A1',
        german: 'Au-pair',
        description:
            'Live with a family in Germany and help look after the children.',
    },
    {
        level: 'A2',
        german: 'FSJ / BFD',
        description:
            'Voluntary service, for example in a hospital or a care home.',
    },
    {
        level: 'B1',
        german: 'Ausbildung',
        description:
            'Learn a job while working in a company. BPI is an agent for hospitality, nursing, and technical jobs.',
    },
    {
        level: 'B1',
        german: 'Krankenpflege',
        description:
            'Work as a nurse or midwife. The whole path is explained below.',
    },
    {
        level: 'B1',
        german: 'Studienkolleg',
        description: 'A preparation year before you start at a university.',
    },
    {
        level: 'B1',
        german: 'Studium',
        description: "Advice on a bachelor's, master's, or doctoral degree.",
    },
];

const requirements = [
    'At least 18 years old, with an Indonesian ID card. There is no upper age limit.',
    'A D3, D4, or S1 degree in nursing or midwifery from a school accredited by BAN-PT',
    'A Goethe B1 certificate',
    'Willing to take the B2 course in Germany',
];

const documents = [
    'Diploma and transcript',
    'CV in the IWO format and the IWO form',
    'Photo 4 x 6 in colour, with a red or blue background',
    'Scan of your ID card',
    'Legalised copy of the BAN-PT accreditation of your study programme and school',
    'Police record certificate (SKCK)',
    'Health certificate from a Puskesmas or hospital',
];

export default function Germany({ nursing }: { nursing: NursingProgram }) {
    const t = useT();
    const number = useNumber();

    const steps = [
        {
            title: t('Learn German up to B1'),
            text: t(
                'Take the A1 to B1 classes and pass the Goethe B1 exam. You pay first. The employer refunds the course, exam, health check, and translations after you arrive, up to the IWO limit and with receipts.',
            ),
        },
        {
            title: t('Sign the work contract'),
            text: t(
                'From here the employer pays directly: visa, legalised documents, travel insurance, the flight from Jakarta, and the ride from the airport.',
            ),
        },
        {
            title: t('Start as an assistant'),
            text: t(
                'You work and take a B2 course paid for by the employer. Health insurance and uniforms are provided, with :days days of leave a year.',
                { days: nursing.leave_days },
            ),
            salary: nursing.assistant_salary,
        },
        {
            title: t('Become a nurse or midwife'),
            text: t(
                'With a B2 certificate, the employer arranges the recognition of your diploma (Anerkennung) and your salary goes up.',
            ),
            salary: nursing.nurse_salary,
        },
    ];

    return (
        <>
            <Head title={t('Work or study in Germany')} />
            <PageBand
                title={t('Learn German, then go to Germany')}
                description={t(
                    'BPI prepares you for the language and advises you on the way there. There is no agency fee for the nursing and Ausbildung programmes.',
                )}
                mood="happy"
            />
            <PathFinder />

            <section className="mt-20">
                <h2 className="text-3xl font-extrabold tracking-tight sm:text-4xl">
                    {t('From nurse in Indonesia to nurse in Germany')}
                </h2>
                <p className="mt-3 max-w-prose text-lg text-muted-foreground">
                    {t(
                        'The Registered Nurse programme by BPI and IWO Academy is for nurses and midwives. These are the steps.',
                    )}
                </p>
                <ol className="mt-8 grid gap-4 lg:grid-cols-4 lg:items-end">
                    {steps.map(({ title, text, salary }, i) => (
                        <li
                            key={title}
                            className={cn(
                                levelTone(levels[i]),
                                'flex flex-col rounded-3xl border-t-8 border-tone bg-tone-soft p-5 lg:min-h-(--step)',
                            )}
                            style={
                                {
                                    '--step': `${20 + i * 2.5}rem`,
                                } as React.CSSProperties
                            }
                        >
                            <h3 className="text-xl leading-snug font-bold">
                                {i + 1}. {title}
                            </h3>
                            <p className="mt-2">{text}</p>
                            {salary && (
                                <p className="mt-auto pt-5">
                                    <span className="block font-display text-3xl font-extrabold tracking-tight">
                                        {t(':amount euros', {
                                            amount: number(salary),
                                        })}
                                    </span>
                                    {t('minimum per month')}
                                </p>
                            )}
                        </li>
                    ))}
                </ol>
            </section>

            <section className="mt-16 max-w-3xl">
                <h2 className="text-3xl font-extrabold tracking-tight">
                    {t('Who can join')}
                </h2>
                <ul className="mt-5 grid list-disc gap-2 pl-5 text-lg marker:text-tone-strong">
                    {requirements.map((item) => (
                        <li key={item}>{t(item)}</li>
                    ))}
                </ul>
                <details className="group mt-6 rounded-2xl border-2 open:border-tone open:bg-tone-soft">
                    <summary className="flex cursor-pointer list-none items-center justify-between gap-4 rounded-2xl px-5 py-4 font-display text-lg font-semibold hover:text-tone-strong focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none [&::-webkit-details-marker]:hidden">
                        {t('Documents to prepare')}
                        <ChevronDown
                            className="size-5 shrink-0 transition-transform group-open:rotate-180"
                            aria-hidden
                        />
                    </summary>
                    <ul className="grid list-disc gap-1.5 px-5 pb-5 pl-10 text-lg">
                        {documents.map((item) => (
                            <li key={item}>{t(item)}</li>
                        ))}
                    </ul>
                </details>
                <p className="mt-6 text-lg">
                    {t(
                        'Terms, salaries, and refunds are set by IWO and the employer, and they can change. Ask BPI for the current terms before you sign up.',
                    )}
                </p>
                <WhatsAppButton
                    size="lg"
                    className="mt-6"
                    message={t(
                        'Hello BPI, I would like to know more about the nursing programme in Germany.',
                    )}
                >
                    {t('Ask about this programme')}
                </WhatsAppButton>
            </section>
        </>
    );
}

/** Memilih level menyalakan jalur yang sudah bisa mulai dibicarakan dengan BPI. */
function PathFinder() {
    const t = useT();
    const [level, setLevel] = useState('A1');
    const isOpen = (needed: string) => needed <= level;

    return (
        <section className="mt-10">
            <fieldset>
                <legend className="text-3xl font-extrabold tracking-tight">
                    {t('Which level do you have, or want to reach?')}
                </legend>
                <div className="mt-5 grid max-w-xl grid-cols-4 gap-3">
                    {levels.map((code) => (
                        <label
                            key={code}
                            className={cn(
                                levelTone(code),
                                optionClass,
                                'py-3 text-center font-display text-2xl font-bold',
                            )}
                        >
                            <input
                                type="radio"
                                name="level"
                                className="sr-only"
                                checked={level === code}
                                onChange={() => setLevel(code)}
                            />
                            {code}
                        </label>
                    ))}
                </div>
            </fieldset>
            <p aria-live="polite" className="mt-6 text-lg">
                {t('With :level you can prepare for :count of :total paths.', {
                    level,
                    count: paths.filter((path) => isOpen(path.level)).length,
                    total: paths.length,
                })}
            </p>
            <ul className="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                {paths.map((path) => (
                    <li
                        key={path.german}
                        className={cn(
                            levelTone(path.level),
                            'rounded-2xl border-2 p-5 transition-colors duration-300',
                            isOpen(path.level)
                                ? 'border-tone bg-tone-soft'
                                : 'border-dashed text-muted-foreground',
                        )}
                    >
                        <div className="flex items-center justify-between gap-3">
                            <h3 lang="de" className="text-xl font-bold">
                                {path.german}
                            </h3>
                            <span
                                className={cn(
                                    'rounded-lg px-2.5 py-0.5 font-display font-bold whitespace-nowrap',
                                    isOpen(path.level)
                                        ? 'bg-tone text-ink'
                                        : 'bg-muted',
                                )}
                            >
                                {t('from :level', { level: path.level })}
                            </span>
                        </div>
                        <p className="mt-2">{t(path.description)}</p>
                    </li>
                ))}
            </ul>
            <div className="mt-6 flex flex-wrap items-center gap-x-5 gap-y-3">
                <WhatsAppButton
                    message={t(
                        'Hello BPI, my German level is :level. Which programmes in Germany can I prepare for?',
                        { level },
                    )}
                >
                    {t('Ask BPI for advice')}
                </WhatsAppButton>
                <p className="text-muted-foreground">
                    {t(
                        'Each programme has its own rules besides the language.',
                    )}
                </p>
            </div>
        </section>
    );
}
