import { useFormatDate, useT } from '@/lib/i18n';
import { activityTypes } from '@/lib/labels';
import type { Activity } from '@/types';

export default function ActivityList({
    activities,
}: {
    activities: Activity[];
}) {
    const t = useT();
    const formatDate = useFormatDate();

    return activities.length === 0 ? (
        <p className="text-muted-foreground">
            {t('Finish something today and it shows up here.')}
        </p>
    ) : (
        <ol className="grid gap-4 border-l-3 border-tone pl-5">
            {activities.map((activity, i) => (
                <li key={i} className="relative">
                    <span
                        aria-hidden
                        className="absolute top-1 -left-[1.8rem] size-4 rounded-full border-3 border-background bg-tone-strong"
                    />
                    <p>
                        {t(activityTypes[activity.type] ?? '')}
                        {activity.title && (
                            <span className="font-semibold">
                                {' '}
                                {activity.title}
                            </span>
                        )}
                    </p>
                    <time
                        dateTime={activity.occurred_at}
                        className="text-sm text-muted-foreground"
                    >
                        {formatDate(activity.occurred_at)}
                    </time>
                </li>
            ))}
        </ol>
    );
}
