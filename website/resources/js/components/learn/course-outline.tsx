import LessonRow from '@/components/learn/lesson-row';
import { useT } from '@/lib/i18n';
import { toneAt } from '@/lib/tones';
import type { Course } from '@/types';

/** Susunan modul dan lesson. Di halaman publik judulnya tampil tanpa tautan. */
export default function CourseOutline({
    course,
    linked,
    nextId,
}: {
    course: Course;
    linked: boolean;
    nextId?: string;
}) {
    const t = useT();
    let number = 0;

    return (
        <div className="grid gap-12">
            {course.modules?.map((module, i) => (
                <section key={module.id} className={toneAt(i)}>
                    <p className="w-fit rounded-lg bg-tone px-2.5 py-0.5 font-display font-bold text-ink">
                        {t('Module :number', { number: i + 1 })}
                    </p>
                    <h2 className="mt-2 text-2xl font-extrabold tracking-tight">
                        {module.title}
                    </h2>
                    {module.description && (
                        <p className="mt-1 max-w-prose text-muted-foreground">
                            {module.description}
                        </p>
                    )}
                    <ol className="mt-4 grid gap-x-3 gap-y-4 sm:grid-cols-2 xl:grid-cols-4">
                        {module.lessons.map((lesson) => (
                            <li key={lesson.id}>
                                <LessonRow
                                    lesson={lesson}
                                    number={++number}
                                    linked={linked}
                                    isNext={lesson.id === nextId}
                                />
                            </li>
                        ))}
                    </ol>
                </section>
            ))}
        </div>
    );
}
