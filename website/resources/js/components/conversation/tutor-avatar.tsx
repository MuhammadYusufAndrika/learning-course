import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';
import type { Tutor } from '@/types';

export default function TutorAvatar({
    tutor,
    className,
}: {
    tutor: Tutor | null;
    className?: string;
}) {
    const initials = useInitials();

    return (
        <Avatar className={cn('size-12', className)}>
            <AvatarImage
                src={tutor?.avatar_url ?? undefined}
                alt=""
                className="object-cover"
            />
            <AvatarFallback className="bg-primary font-semibold text-primary-foreground">
                {initials(tutor?.name ?? 'AI')}
            </AvatarFallback>
        </Avatar>
    );
}
