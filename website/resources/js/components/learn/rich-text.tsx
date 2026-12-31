import { Lightbulb } from 'lucide-react';
import type { Span, TextBlock } from '@/types';

function Spans({ spans = [] }: { spans?: Span[] }) {
    return spans.map((span, i) => {
        const text = span.italic ? <em>{span.text}</em> : span.text;

        return span.bold ? (
            <strong key={i} className="font-semibold text-foreground">
                {text}
            </strong>
        ) : (
            <span key={i}>{text}</span>
        );
    });
}

/** Hal yang perlu diingat. */
export function Note({ children }: { children: React.ReactNode }) {
    return (
        <div className="flex max-w-prose gap-3 rounded-2xl bg-sun-soft px-4 py-3.5 text-lg whitespace-pre-line">
            <Lightbulb
                className="mt-0.5 size-6 shrink-0 text-sun-strong"
                aria-hidden
            />
            <p>{children}</p>
        </div>
    );
}

export default function RichText({ blocks }: { blocks: TextBlock[] }) {
    return (
        <div className="grid max-w-prose gap-4 text-lg leading-relaxed">
            {blocks.map((block, i) => {
                switch (block.type) {
                    case 'heading':
                        return (
                            <h3 key={i} className="mt-2 text-xl font-bold">
                                <Spans spans={block.spans} />
                            </h3>
                        );
                    case 'note':
                        return (
                            <Note key={i}>
                                <Spans spans={block.spans} />
                            </Note>
                        );
                    case 'list': {
                        const List = block.ordered ? 'ol' : 'ul';

                        return (
                            <List
                                key={i}
                                className={`grid gap-1.5 pl-6 marker:font-bold marker:text-tone-strong ${block.ordered ? 'list-decimal' : 'list-disc'}`}
                            >
                                {block.items?.map((item, j) => (
                                    <li key={j}>
                                        <Spans spans={item} />
                                    </li>
                                ))}
                            </List>
                        );
                    }
                    case 'table': {
                        const [head, ...rows] = block.rows ?? [];

                        return (
                            <div key={i} className="overflow-x-auto">
                                <table className="w-full text-left">
                                    <thead>
                                        <tr className="bg-tone-soft [&>th]:px-4 [&>th:first-child]:rounded-l-xl [&>th:last-child]:rounded-r-xl">
                                            {head?.map((cell, j) => (
                                                <th
                                                    key={j}
                                                    scope="col"
                                                    className="py-2.5 font-display font-bold"
                                                >
                                                    <Spans spans={cell} />
                                                </th>
                                            ))}
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y">
                                        {rows.map((row, j) => (
                                            <tr key={j}>
                                                {row.map((cell, k) => (
                                                    <td
                                                        key={k}
                                                        className="px-4 py-2.5"
                                                    >
                                                        <Spans spans={cell} />
                                                    </td>
                                                ))}
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        );
                    }
                    default:
                        return (
                            <p key={i}>
                                <Spans spans={block.spans} />
                            </p>
                        );
                }
            })}
        </div>
    );
}
