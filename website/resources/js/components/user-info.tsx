import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/hooks/use-initials';
import type { User } from '@/types';

export function UserAvatar({ user }: { user: User }) {
    const initials = useInitials();

    return (
        <Avatar className="size-9">
            <AvatarImage src={user.avatar} alt="" />
            <AvatarFallback className="bg-primary font-display font-bold text-primary-foreground">
                {initials(user.name)}
            </AvatarFallback>
        </Avatar>
    );
}

export function UserInfo({
    user,
    showEmail = false,
}: {
    user: User;
    showEmail?: boolean;
}) {
    return (
        <>
            <UserAvatar user={user} />
            <div className="grid flex-1 text-left text-sm leading-tight">
                <span className="truncate font-semibold">{user.name}</span>
                {showEmail && (
                    <span className="truncate text-xs text-muted-foreground">
                        {user.email}
                    </span>
                )}
            </div>
        </>
    );
}
