/** Lingkaran yang terisi, dengan isi bebas di tengahnya. */
export default function ProgressRing({
    percent,
    label,
    children,
}: {
    percent: number;
    label: string;
    children: React.ReactNode;
}) {
    return (
        <div
            role="progressbar"
            aria-label={label}
            aria-valuenow={percent}
            aria-valuemin={0}
            aria-valuemax={100}
            className="relative grid size-28 shrink-0 place-items-center"
        >
            <svg
                viewBox="0 0 100 100"
                aria-hidden
                className="absolute inset-0 -rotate-90 fill-none"
                strokeWidth="11"
                strokeLinecap="round"
            >
                <circle cx="50" cy="50" r="43" className="stroke-tone-soft" />
                {percent > 0 && (
                    <circle
                        cx="50"
                        cy="50"
                        r="43"
                        pathLength="100"
                        strokeDasharray={`${percent} 100`}
                        className="stroke-[color-mix(in_oklab,var(--tone)_85%,var(--tone-strong))] transition-[stroke-dasharray] duration-700"
                    />
                )}
            </svg>
            <div className="text-center">{children}</div>
        </div>
    );
}
