// Components
import { useT } from '@/lib/i18n';
import { Form, Head } from '@inertiajs/react';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

export default function VerifyEmail({ status }: { status?: string }) {
    const t = useT();
    return (
        <>
            <Head title={t('Email verification')} />

            {status === 'verification-link-sent' && (
                <div className="rounded-xl bg-mint-soft px-4 py-3 font-medium">
                    {t(
                        'A new verification link has been sent to the email address you provided during registration.',
                    )}
                </div>
            )}

            <Form
                {...send.form()}
                className="flex flex-wrap items-center gap-6"
            >
                {({ processing }) => (
                    <>
                        <Button disabled={processing}>
                            {processing && <Spinner />}
                            {t('Resend verification email')}
                        </Button>

                        <TextLink href={logout()} className="">
                            {t('Log out')}
                        </TextLink>
                    </>
                )}
            </Form>
        </>
    );
}

VerifyEmail.layout = {
    title: 'Email verification',
    description:
        'Please verify your email address by clicking on the link we just emailed to you.',
};
