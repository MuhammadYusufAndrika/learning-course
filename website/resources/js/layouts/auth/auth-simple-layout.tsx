import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import LanguageToggle from '@/components/language-toggle';
import Mascot from '@/components/mascot';
import type { Tone } from '@/lib/tones';
import { cn } from '@/lib/utils';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

/** Sapaan maskot: satu frasa Jerman yang cocok dengan halamannya, beserta artinya. */
const greetings: Record<string, [Tone, string, string]> = {
    'auth/login': [
        'tone-sun',
        'Schön, dass du wieder da bist!',
        'Senang Anda kembali!',
    ],
    'auth/register': ['tone-mint', 'Herzlich willkommen!', 'Selamat datang!'],
    'auth/verify-email': ['tone-sky', 'Fast geschafft!', 'Hampir selesai!'],
};
const fallback: [Tone, string, string] = [
    'tone-lilac',
    'Kein Problem!',
    'Tidak masalah!',
];

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { component, props } = usePage();
    const [tone, german, meaning] = greetings[component] ?? fallback;
    // Maskot menutup mata selama kata sandi diketik.
    const [isTypingPassword, setIsTypingPassword] = useState(false);
    const hasErrors = Object.keys(props.errors ?? {}).length > 0;

    return (
        <div
            className={cn(
                tone,
                'grid min-h-svh grid-rows-[auto_1fr] lg:grid-cols-[1fr_1.1fr] lg:grid-rows-1',
            )}
            onFocus={(event) =>
                setIsTypingPassword(
                    event.target instanceof HTMLInputElement &&
                        event.target.type === 'password',
                )
            }
            onBlur={() => setIsTypingPassword(false)}
        >
            <div className="relative flex flex-col overflow-hidden bg-tone px-6 pt-5 text-ink lg:p-10">
                <Link
                    href={home()}
                    className="flex items-center gap-2 self-start rounded-lg font-display text-xl font-extrabold tracking-tight focus-visible:ring-2 focus-visible:ring-ink focus-visible:outline-none"
                >
                    <AppLogoIcon className="size-8 fill-ink" />
                    {props.name}
                </Link>
                <div className="flex items-end justify-between gap-4 lg:my-auto lg:flex-col lg:items-start lg:gap-10">
                    <div className="py-5 lg:order-2 lg:py-0">
                        <p
                            lang="de"
                            className="font-display text-2xl leading-tight font-extrabold tracking-tight text-balance lg:text-5xl"
                        >
                            {german}
                        </p>
                        <p className="mt-1 text-base lg:mt-3 lg:text-xl">
                            {meaning}
                        </p>
                    </div>
                    <div className="h-20 shrink-0 overflow-hidden lg:h-auto lg:overflow-visible">
                        <Mascot
                            key={hasErrors ? 'oops' : 'ok'}
                            mood={
                                isTypingPassword
                                    ? 'shy'
                                    : hasErrors
                                      ? 'oops'
                                      : 'idle'
                            }
                            className="size-24 lg:size-56"
                        />
                    </div>
                </div>
            </div>
            <main className="flex flex-col items-center justify-center gap-8 px-6 py-10">
                <div className="grid w-full max-w-md gap-7">
                    <div>
                        <h1 className="text-3xl font-extrabold tracking-tight">
                            {title}
                        </h1>
                        <p className="mt-1.5 text-lg text-muted-foreground">
                            {description}
                        </p>
                    </div>
                    {children}
                </div>
                <LanguageToggle />
            </main>
        </div>
    );
}
