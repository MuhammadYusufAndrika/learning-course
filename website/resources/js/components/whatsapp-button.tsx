import { usePage } from '@inertiajs/react';
import { MessageCircle } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { whatsappUrl } from '@/lib/whatsapp';

export default function WhatsAppButton({
    message,
    children,
    ...props
}: Omit<React.ComponentProps<typeof Button>, 'asChild'> & {
    message: string;
}) {
    const { institute } = usePage().props;

    return (
        <Button {...props} asChild>
            <a
                href={whatsappUrl(institute.phone, message)}
                target="_blank"
                rel="noopener"
            >
                <MessageCircle aria-hidden />
                {children}
            </a>
        </Button>
    );
}
