import { Link, usePage } from '@inertiajs/react';
import InstituteLogo from '@/components/institute-logo';
import LanguageToggle from '@/components/language-toggle';
import { useT } from '@/lib/i18n';
import { whatsappUrl } from '@/lib/whatsapp';
import { about, classes, germany, levels, pricing } from '@/routes';

const linkClass =
    'rounded underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none';

export default function PublicFooter() {
    const t = useT();
    const { institute, name } = usePage().props;

    return (
        <footer className="border-t-2">
            <div className="mx-auto grid w-full max-w-6xl gap-x-12 gap-y-8 px-4 py-10 sm:grid-cols-2 sm:px-6 lg:grid-cols-[1.4fr_1fr_1.2fr]">
                <div>
                    <InstituteLogo className="h-12" />
                    <p className="mt-4 max-w-xs text-muted-foreground">
                        {t(
                            ':name is the online learning site of Blickpunkt Institute, a German language school in Makassar.',
                            { name },
                        )}
                    </p>
                </div>
                <nav aria-label={t('More pages')}>
                    <ul className="grid gap-2">
                        {[
                            ['Levels', levels.url()],
                            ['Classes with a tutor', classes.url()],
                            ['Work or study in Germany', germany.url()],
                            ['App plans', pricing.url()],
                            ['About BPI', about.url()],
                        ].map(([title, href]) => (
                            <li key={title}>
                                <Link href={href} className={linkClass}>
                                    {t(title)}
                                </Link>
                            </li>
                        ))}
                        <li>
                            <a
                                href={institute.registration_status}
                                className={linkClass}
                            >
                                {t('Check a class registration')}
                            </a>
                        </li>
                    </ul>
                </nav>
                <address className="grid content-start gap-2 not-italic">
                    <a
                        href={whatsappUrl(institute.phone, t('Hello BPI, '))}
                        target="_blank"
                        rel="noopener"
                        className={linkClass}
                    >
                        WhatsApp {institute.phone}
                    </a>
                    <a href={`mailto:${institute.email}`} className={linkClass}>
                        {institute.email}
                    </a>
                    <span>{institute.address}</span>
                    <span className="flex flex-wrap gap-x-4">
                        <a href={institute.instagram} className={linkClass}>
                            Instagram
                        </a>
                        <a href={institute.facebook} className={linkClass}>
                            Facebook
                        </a>
                        <a href={institute.website} className={linkClass}>
                            bpi-kurs.com
                        </a>
                    </span>
                </address>
            </div>
            <div className="mx-auto flex w-full max-w-6xl items-center justify-between border-t px-4 py-4 text-muted-foreground sm:px-6">
                © {new Date().getFullYear()} Blickpunkt Institute
                <LanguageToggle />
            </div>
        </footer>
    );
}
