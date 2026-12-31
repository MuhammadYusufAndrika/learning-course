import { Head, Link, router } from '@inertiajs/react';
import CourseCard from '@/components/learn/course-card';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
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

    return (
        <div className="grid gap-10">
            <Head title={t('Learn')} />
            <div className="flex flex-wrap items-center justify-between gap-4">
                <h1 className="text-2xl font-semibold tracking-tight">
                    {t('Learn')}
                </h1>
                <Button variant="outline" asChild>
                    <Link href={grammar()}>{t('All grammar topics')}</Link>
                </Button>
            </div>
            {levels.map((level) => (
                <section key={level.code}>
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 className="text-lg font-semibold">
                                {level.code} · {level.name}
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                {level.focus}
                            </p>
                        </div>
                        {level.code === currentLevel ? (
                            <span className="rounded-md bg-accent px-3 py-1.5 text-sm font-medium text-accent-foreground">
                                {t('Your level')}
                            </span>
                        ) : (
                            <Button
                                size="sm"
                                variant="ghost"
                                onClick={() =>
                                    router.put(
                                        levelRoute(),
                                        { level: level.code },
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                {t('Set as my level')}
                            </Button>
                        )}
                    </div>
                    {level.courses.length === 0 ? (
                        <p className="mt-3 text-sm text-muted-foreground">
                            {t('Courses for this level are being prepared.')}
                        </p>
                    ) : (
                        <div className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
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
            ))}
        </div>
    );
}
