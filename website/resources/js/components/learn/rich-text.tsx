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

export default function RichText({ blocks }: { blocks: TextBlock[] }) {
    return (
        <div className="grid max-w-prose gap-4 leading-relaxed">
            {blocks.map((block, i) => {
                switch (block.type) {
                    case 'heading':
                        return (
                            <h3 key={i} className="mt-2 text-lg font-semibold">
                                <Spans spans={block.spans} />
                            </h3>
                        );
                    case 'note':
                        return (
                            <p
                                key={i}
                                className="rounded-md bg-accent px-4 py-3"
                            >
                                <Spans spans={block.spans} />
                            </p>
                        );
                    case 'list': {
                        const List = block.ordered ? 'ol' : 'ul';

                        return (
                            <List
                                key={i}
                                className={`grid gap-1 pl-5 ${block.ordered ? 'list-decimal' : 'list-disc'}`}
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
                                        <tr className="border-b">
                                            {head?.map((cell, j) => (
                                                <th
                                                    key={j}
                                                    scope="col"
                                                    className="py-2 pr-6 font-semibold"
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
                                                        className="py-2 pr-6"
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
