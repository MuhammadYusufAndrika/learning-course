import { Head, usePage } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { useState } from 'react';
import PageBand from '@/components/page-band';
import WhatsAppButton from '@/components/whatsapp-button';
import { useFormatDay, useMoney, useNumber, useT } from '@/lib/i18n';
import { levelTone, optionClass } from '@/lib/tones';
import type { Tone } from '@/lib/tones';
import { cn } from '@/lib/utils';
import type { ClassGroup, ClassOffer } from '@/types';

type Props = { classes: ClassGroup[]; checkedOn: string };

/** Nama dan penjelasan tiap kelas. Kode yang berupa level memakai namanya sendiri. */
const texts: Record<string, { title: string; description: string }> = {
    A1: {
        title: 'Level A1',
        description:
            'From zero to simple everyday conversations. No earlier German needed.',
    },
    A2: {
        title: 'Level A2',
        description:
            'After A1. A good fit if you are preparing for an au pair year or voluntary service (FSJ or BFD).',
    },
    B1: {
        title: 'Level B1',
        description:
            'After A2. A good fit if you are preparing for an Ausbildung, FSJ, or Studienkolleg.',
    },
    B2: {
        title: 'Level B2',
        description:
            'After B1. Use German independently and prepare for the Goethe B2 exam.',
    },
    exam: {
        title: 'Goethe B1/B2 exam training',
        description:
            'For learners who have finished B1 or B2, or who still have to pass one part of the exam.',
    },
    grammar: {
        title: 'Grammar and pronunciation',
        description:
            'Grammar from A1 to B1+ and accent training, for learners who still get stuck on the rules.',
    },
};

const extraTones: Record<string, Tone> = {
    exam: 'tone-coral',
    grammar: 'tone-lilac',
};

const included = [
    'Reading, listening, speaking, and writing practice',
    'Vocabulary and grammar, with a vocabulary check every week',
    'Pronunciation coaching',
    'A course book and a workbook',
    'Tips and a mock exam for the Goethe certificate at your level',
    'A class certificate from BPI',
    'Advice on studying or working in Germany',
];

const formats = {
    group: { title: 'Group', detail: '2 to 10 people' },
    private: { title: 'Private', detail: 'Only you and the tutor' },
};

export default function Classes({ classes, checkedOn }: Props) {
    const t = useT();
    const day = useFormatDay();
    const { institute } = usePage().props;

    return (
        <>
            <Head title={t('Classes with a tutor')} />
            <PageBand
                title={t('Classes with a BPI tutor')}
                description={t(
                    'Learn online from anywhere, or in person in Makassar. Choose a class to see its price and schedule.',
                )}
                mood="happy"
            />
            <ClassPicker classes={classes} />

            <section className="mt-16">
                <h2 className="text-3xl font-extrabold tracking-tight">
                    {t('Compare all prices')}
                </h2>
                <PriceTable classes={classes} />
                <p className="mt-4 text-muted-foreground">
                    {t(
                        'Prices are per person, taken from bpi-kurs.com on :date. Ask BPI for the latest price before you pay.',
                        { date: day(checkedOn) },
                    )}
                </p>
            </section>

            <section className="mt-16 grid gap-x-16 gap-y-10 md:grid-cols-[1.2fr_1fr]">
                <div>
                    <h2 className="text-3xl font-extrabold tracking-tight">
                        {t('What you get in every level class')}
                    </h2>
                    <ul className="mt-5 grid gap-3 text-lg">
                        {included.map((item) => (
                            <li key={item} className="flex gap-3">
                                <Check
                                    className="mt-1 size-5 shrink-0 text-tone-strong"
                                    aria-hidden
                                />
                                {t(item)}
                            </li>
                        ))}
                    </ul>
                </div>
                <div className="self-start rounded-3xl bg-tone-soft p-6">
                    <h2 className="text-2xl font-extrabold tracking-tight">
                        {t('How to join')}
                    </h2>
                    <p className="mt-3 text-lg">
                        {t(
                            'Send BPI a message to ask when the next class starts. You and your tutor agree on the meeting times.',
                        )}
                    </p>
                    <p className="mt-4 text-lg">
                        {t('Already registered?')}{' '}
                        <a
                            href={institute.registration_status}
                            className="font-semibold underline underline-offset-4"
                        >
                            {t('Check your registration on bpi-kurs.com')}
                        </a>
                    </p>
                </div>
            </section>
        </>
    );
}

function ClassPicker({ classes }: { classes: ClassGroup[] }) {
    const t = useT();
    const money = useMoney();
    const number = useNumber();
    const [code, setCode] = useState(classes[0].code);
    const [format, setFormat] = useState<ClassOffer['format']>('group');
    const [sessions, setSessions] = useState(3);

    const group = classes.find((item) => item.code === code)!;
    const paces = group.offers.filter((offer) => offer.format === format);
    // Kelas tambahan hanya punya satu ritme, jadi pilihan lima kali jatuh ke yang ada.
    const offer =
        paces.find((item) => item.sessions_per_week === sessions) ?? paces[0];
    const title = t(texts[code].title);
    const perWeek = offer.sessions_per_week * group.session_hours;

    const facts = [
        [
            t('Schedule'),
            t(':count times a week, :hours hours each', {
                count: offer.sessions_per_week,
                hours: group.session_hours,
            }),
        ],
        [
            t('Duration'),
            group.hours
                ? t(':months months, :hours hours in total', {
                      months: number(offer.months),
                      hours: group.hours,
                  })
                : t(':months months', { months: number(offer.months) }),
        ],
        [t('Class size'), t(formats[format].detail)],
        [t('Place'), t('Online or in Makassar')],
    ];

    return (
        <div
            className={cn(
                extraTones[code] ?? levelTone(code),
                'mt-10 grid items-start gap-10 lg:grid-cols-[1fr_24rem] lg:gap-14',
            )}
        >
            <div className="grid gap-9">
                <fieldset>
                    <legend className="mb-4 text-2xl font-extrabold tracking-tight">
                        {t('What do you want to learn?')}
                    </legend>
                    <div className="grid grid-cols-4 gap-3">
                        {classes.map((item) => (
                            <label
                                key={item.code}
                                className={cn(
                                    extraTones[item.code] ??
                                        levelTone(item.code),
                                    optionClass,
                                    'flex items-center justify-center py-3 text-center font-display font-bold',
                                    item.hours
                                        ? 'text-2xl'
                                        : 'col-span-2 px-3 leading-snug sm:text-lg',
                                )}
                            >
                                <input
                                    type="radio"
                                    name="class"
                                    className="sr-only"
                                    checked={code === item.code}
                                    onChange={() => setCode(item.code)}
                                />
                                {item.hours
                                    ? item.code
                                    : t(texts[item.code].title)}
                            </label>
                        ))}
                    </div>
                </fieldset>

                <fieldset>
                    <legend className="mb-4 text-2xl font-extrabold tracking-tight">
                        {t('Together or one on one?')}
                    </legend>
                    <div className="grid grid-cols-2 gap-3">
                        {(['group', 'private'] as const).map((value) => (
                            <label
                                key={value}
                                className={cn(optionClass, 'px-5 py-4')}
                            >
                                <input
                                    type="radio"
                                    name="format"
                                    className="sr-only"
                                    checked={format === value}
                                    onChange={() => setFormat(value)}
                                />
                                <span className="block font-display text-xl font-bold">
                                    {t(formats[value].title)}
                                </span>
                                {t(formats[value].detail)}
                            </label>
                        ))}
                    </div>
                </fieldset>

                <fieldset>
                    <legend className="mb-4 text-2xl font-extrabold tracking-tight">
                        {t('How fast?')}
                    </legend>
                    <div className="grid grid-cols-2 gap-3">
                        {paces.map((item) => (
                            <label
                                key={item.sessions_per_week}
                                className={cn(optionClass, 'px-5 py-4')}
                            >
                                <input
                                    type="radio"
                                    name="pace"
                                    className="sr-only"
                                    checked={item === offer}
                                    onChange={() =>
                                        setSessions(item.sessions_per_week)
                                    }
                                />
                                <span className="block font-display text-xl font-bold">
                                    {t(':count times a week', {
                                        count: item.sessions_per_week,
                                    })}
                                </span>
                                {t('Done in :months months', {
                                    months: number(item.months),
                                })}
                            </label>
                        ))}
                    </div>
                </fieldset>
            </div>

            <section
                aria-live="polite"
                className="overflow-hidden rounded-3xl border-2 lg:sticky lg:top-6"
            >
                <div className="bg-tone p-6 text-ink">
                    <h2 className="text-2xl leading-tight font-extrabold tracking-tight">
                        {title}
                    </h2>
                    <p className="mt-2">{t(texts[code].description)}</p>
                    <p className="mt-5 font-display text-4xl leading-none font-extrabold tracking-tight tabular-nums">
                        {money(offer.price, 'IDR')}
                    </p>
                    <p className="mt-1.5">{t('per person')}</p>
                </div>
                <div className="p-6">
                    <div aria-hidden className="flex gap-1.5">
                        {Array.from(
                            { length: offer.sessions_per_week },
                            (_, i) => (
                                <span
                                    key={i}
                                    className="flex h-9 flex-1 items-center justify-center rounded-lg bg-tone-soft text-sm font-semibold text-tone-strong"
                                >
                                    {t(':count h', {
                                        count: group.session_hours,
                                    })}
                                </span>
                            ),
                        )}
                    </div>
                    <p className="mt-2 text-sm text-muted-foreground">
                        {t('One week: :hours hours with your tutor', {
                            hours: perWeek,
                        })}
                    </p>
                    <dl className="my-5 grid gap-3">
                        {facts.map(([label, value]) => (
                            <div key={label}>
                                <dt className="text-sm text-muted-foreground">
                                    {label}
                                </dt>
                                <dd className="font-medium">{value}</dd>
                            </div>
                        ))}
                    </dl>
                    <WhatsAppButton
                        className="w-full"
                        message={t(
                            'Hello BPI, I would like to know more about the class :class (:format, :count times a week).',
                            {
                                class: title,
                                format: t(formats[format].title).toLowerCase(),
                                count: offer.sessions_per_week,
                            },
                        )}
                    >
                        {t('Ask on WhatsApp')}
                    </WhatsAppButton>
                </div>
            </section>
        </div>
    );
}

const columns = [
    ['group', 3],
    ['group', 5],
    ['private', 3],
    ['private', 5],
] as const;

function PriceTable({ classes }: { classes: ClassGroup[] }) {
    const t = useT();
    const money = useMoney();

    return (
        <div
            // Bisa digulir dengan keyboard saat tabelnya lebih lebar dari layar.
            tabIndex={0}
            role="region"
            aria-label={t('Compare all prices')}
            className="mt-5 overflow-x-auto rounded-2xl border-2 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
            <table className="w-full min-w-3xl text-left tabular-nums">
                <thead className="bg-tone-soft">
                    <tr>
                        <th scope="col" className="px-5 py-3 font-semibold">
                            {t('Class')}
                        </th>
                        {columns.map(([format, sessions]) => (
                            <th
                                key={`${format}${sessions}`}
                                scope="col"
                                className="px-5 py-3 text-right font-semibold"
                            >
                                {t(formats[format].title)}
                                <span className="block text-sm font-normal">
                                    {t(':count times a week', {
                                        count: sessions,
                                    })}
                                </span>
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {classes.map((item) => (
                        <tr key={item.code} className="border-t">
                            <th scope="row" className="px-5 py-3 font-semibold">
                                {t(texts[item.code].title)}
                            </th>
                            {columns.map(([format, sessions]) => {
                                const offer = item.offers.find(
                                    (one) =>
                                        one.format === format &&
                                        one.sessions_per_week === sessions,
                                );

                                return (
                                    <td
                                        key={`${format}${sessions}`}
                                        className="px-5 py-3 text-right"
                                    >
                                        {offer
                                            ? money(offer.price, 'IDR')
                                            : '-'}
                                    </td>
                                );
                            })}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
