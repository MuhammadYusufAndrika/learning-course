import { Head, Link, router } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { useState } from 'react';
import CourseCard from '@/components/learn/course-card';
import Mascot from '@/components/mascot';
import PageBand from '@/components/page-band';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { levelTone } from '@/lib/tones';
import { cn } from '@/lib/utils';
import { course as courseRoute, level as levelRoute } from '@/routes/learn';
import { index as grammar } from '@/routes/learn/grammar';
import type { Level } from '@/types';

export default function LearnIndex({
    levels,
    currentLevel,
}: {
    levels: Level[];
    currentLevel: string | null;
}) {
    const t = useT();
    const [code, setCode] = useState(currentLevel ?? levels[0]?.code);
    const level = levels.find((item) => item.code === code);
    const open = levels.find((item) => item.courses.length > 0);

    return (
        <div className="grid gap-8">
            <Head title={t('Learn')} />
            <PageBand
                title={t('What do you want to learn today?')}
                description={t(
                    'Pick a level, then open a course. You can move between levels at any time.',
                )}
                actions={
                    <Button variant="paper" asChild>
                        <Link href={grammar()}>{t('All grammar topics')}</Link>
                    </Button>
                }
                mood="idle"
            />
            <div
                role="group"
                aria-label={t('Level')}
                className="grid grid-cols-3 gap-3 sm:grid-cols-6"
            >
                {levels.map((item) => (
                    <button
                        key={item.code}
                        type="button"
                        aria-pressed={item.code === code}
                        onClick={() => setCode(item.code)}
                        className={cn(
                            levelTone(item.code),
                            'relative press rounded-2xl border-2 border-transparent bg-tone-soft px-3 py-4 text-left [--edge:var(--tone)] hover:border-tone focus-visible:ring-3 focus-visible:ring-ring focus-visible:outline-none aria-pressed:border-tone-strong aria-pressed:bg-tone aria-pressed:text-ink aria-pressed:[--edge:var(--tone-strong)]',
                        )}
                    >
                        <span className="block font-display text-3xl font-extrabold">
                            {item.code}
                        </span>
                        <span className="block truncate text-sm">
                            {item.name}
                        </span>
                        {item.code === currentLevel && (
                            <span
                                title={t('Your level')}
                                className="absolute top-3 right-3 grid size-6 place-items-center rounded-full bg-ink text-white"
                            >
                                <Check
                                    className="size-4"
                                    strokeWidth={3}
                                    aria-label={t('Your level')}
                                />
                            </span>
                        )}
                    </button>
                ))}
            </div>
            {level && (
                <section
                    key={level.code}
                    className={cn(
                        levelTone(level.code),
                        'animate-in duration-300 fade-in slide-in-from-bottom-3',
                    )}
                >
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-2xl font-extrabold tracking-tight">
                                {level.code} · {level.name}
                            </h2>
                            <p className="text-muted-foreground">
                                {level.focus}
                            </p>
                        </div>
                        {level.code === currentLevel ? (
                            <span className="rounded-lg bg-tone-soft px-3 py-1.5 font-display font-semibold text-tone-strong">
                                {t('Your level')}
                            </span>
                        ) : (
                            <Button
                                variant="outline"
                                onClick={() =>
                                    router.put(
                                        levelRoute(),
                                        { level: level.code },
                                        {
                                            preserveScroll: true,
                                            preserveState: true,
                                        },
                                    )
                                }
                            >
                                {t('Set as my level')}
                            </Button>
                        )}
                    </div>
                    {level.courses.length === 0 ? (
                        <div className="mt-6 flex flex-wrap items-center gap-6 rounded-3xl bg-tone-soft p-6 sm:p-8">
                            <Mascot mood="think" />
                            <div className="grid justify-items-start gap-4">
                                <p className="text-lg">
                                    {t('There is no :level course yet.', {
                                        level: level.code,
                                    })}
                                </p>
                                {open && (
                                    <Button onClick={() => setCode(open.code)}>
                                        {t('Open level :level', {
                                            level: open.code,
                                        })}
                                    </Button>
                                )}
                            </div>
                        </div>
                    ) : (
                        <div className="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            {level.courses.map((course) => (
                                <CourseCard
                                    key={course.id}
                                    course={course}
                                    href={courseRoute.url(course.id)}
                                />
                            ))}
                        </div>
                    )}
                </section>
            )}
        </div>
    );
}
