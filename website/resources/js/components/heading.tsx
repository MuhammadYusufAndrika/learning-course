export default function Heading({
    title,
    description,
    variant = 'default',
}: {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
}) {
    return (
        <header className={variant === 'small' ? '' : 'mb-8'}>
            <h2
                className={
                    variant === 'small'
                        ? 'text-xl font-bold'
                        : 'text-2xl font-extrabold tracking-tight'
                }
            >
                {title}
            </h2>
            {description && (
                <p className="mt-0.5 text-muted-foreground">{description}</p>
            )}
        </header>
    );
}
