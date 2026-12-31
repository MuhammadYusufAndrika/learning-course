import { Head } from '@inertiajs/react';
import CourseCard from '@/components/learn/course-card';
import { useT } from '@/lib/i18n';
import { show } from '@/routes/courses';
import type { Level } from '@/types';

export default function Levels({ levels }: { levels: Level[] }) {
    const t = useT();

    return (
        <>
            <Head title={t('Levels and courses')} />
            <h1 className="text-3xl font-semibold tracking-tight">
                {t('Levels and courses')}
            </h1>
            <p className="mt-3 max-w-prose text-muted-foreground">
                {t(
                    'The levels follow the CEFR, the scale used across Europe to describe language ability.',
                )}
            </p>
            <div className="mt-10 grid gap-12">
                {levels.map((level) => (
                    <section key={level.code} id={level.code}>
                        <h2 className="text-xl font-semibold">
                            {level.code} · {level.name}
                        </h2>
                        <p className="text-muted-foreground">{level.focus}</p>
                        {level.courses.length === 0 ? (
                            <p className="mt-3 text-sm text-muted-foreground">
                                {t(
                                    'Courses for this level are being prepared.',
                                )}
                            </p>
                        ) : (
                            <div className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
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
