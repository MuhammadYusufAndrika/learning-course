import { Head } from '@inertiajs/react';
import CourseCard from '@/components/learn/course-card';
import PageBand from '@/components/page-band';
import { useT } from '@/lib/i18n';
import { levelTone } from '@/lib/tones';
import { cn } from '@/lib/utils';
import { show } from '@/routes/courses';
import type { Level } from '@/types';

export default function Levels({ levels }: { levels: Level[] }) {
    const t = useT();

    return (
        <>
            <Head title={t('Levels and courses')} />
            <PageBand
                title={t('Levels and courses')}
                description={t(
                    'The levels follow the CEFR, the scale used across Europe to describe language ability.',
                )}
                mood="idle"
                actions={
                    <nav
                        aria-label={t('Levels')}
                        className="flex flex-wrap gap-2"
                    >
                        {levels.map((level) => (
                            <a
                                key={level.code}
                                href={`#${level.code}`}
                                className={cn(
                                    levelTone(level.code),
                                    'press rounded-xl border-2 border-white bg-tone px-3.5 py-1.5 font-display text-lg font-bold [--depth:3px] [--edge:rgb(0_0_0/0.15)] hover:bg-white focus-visible:ring-2 focus-visible:ring-ink focus-visible:outline-none',
                                )}
                            >
                                {level.code}
                            </a>
                        ))}
                    </nav>
                }
            />
            <div className="mt-12 grid gap-14">
                {levels.map((level) => (
                    <section
                        key={level.code}
                        id={level.code}
                        className={cn(levelTone(level.code), 'scroll-mt-6')}
                    >
                        <div className="flex items-center gap-4">
                            <span className="grid size-16 shrink-0 place-items-center rounded-2xl bg-tone font-display text-3xl font-extrabold text-ink">
                                {level.code}
                            </span>
                            <div>
                                <h2 className="text-2xl leading-tight font-extrabold tracking-tight">
                                    <span className="sr-only">
                                        {level.code}:{' '}
                                    </span>
                                    {level.name}
                                </h2>
                                <p className="text-lg text-muted-foreground">
                                    {level.focus}
                                </p>
                            </div>
                        </div>
                        {level.courses.length === 0 ? (
                            <p className="mt-4 rounded-2xl bg-tone-soft px-5 py-4">
                                {t('There is no :level course yet.', {
                                    level: level.code,
                                })}
                            </p>
                        ) : (
                            <div className="mt-5 grid gap-x-4 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
                                {level.courses.map((course) => (
                                    <CourseCard
                                        key={course.id}
                                        course={course}
                                        href={show.url(course.id)}
                                    />
                                ))}
                            </div>
                        )}
                    </section>
                ))}
            </div>
        </>
    );
}
