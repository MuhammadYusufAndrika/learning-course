import QuestionCard from '@/components/practice/question-card';
import { useT } from '@/lib/i18n';
import type { Question } from '@/types';

/** Semua soal beserta jawaban siswa dan pembahasannya. */
export default function AnswerList({ questions }: { questions: Question[] }) {
    const t = useT();

    return (
        <section className="mx-auto w-full max-w-2xl">
            <h2 className="mb-8 text-2xl font-extrabold tracking-tight">
                {t('Your answers')}
            </h2>
            <ol className="grid gap-14">
                {questions.map((question, i) => (
                    <li key={question.id}>
                        <QuestionCard
                            question={question}
                            number={i + 1}
                            answer={question.answer}
                        />
                    </li>
                ))}
            </ol>
        </section>
    );
}
