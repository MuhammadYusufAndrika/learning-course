import LessonRow from '@/components/learn/lesson-row';
import { useT } from '@/lib/i18n';
import type { Course } from '@/types';

/** Susunan modul dan lesson. Di halaman publik judulnya tampil tanpa tautan. */
export default function CourseOutline({
    course,
    linked,
}: {
    course: Course;
    linked: boolean;
}) {
    const t = useT();
    let number = 0;

    return (
        <div className="grid gap-8">
            {course.modules?.map((module, i) => (
                <section key={module.id}>
                    <h2 className="text-lg font-semibold">
                        {t('Module :number: :title', {
                            number: i + 1,
                            title: module.title,
                        })}
                    </h2>
                    {module.description && (
                        <p className="mt-1 max-w-prose text-muted-foreground">
                            {module.description}
                        </p>
                    )}
                    <ol className="mt-3 divide-y overflow-hidden rounded-lg border">
                        {module.lessons.map((lesson) => (
                            <li key={lesson.id}>
                                <LessonRow
                                    lesson={lesson}
                                    number={++number}
                                    linked={linked}
                                />
                            </li>
                        ))}
                    </ol>
                </section>
            ))}
        </div>
    );
}
