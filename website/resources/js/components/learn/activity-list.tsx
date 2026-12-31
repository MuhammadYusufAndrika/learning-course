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
        <p className="text-sm text-muted-foreground">
            {t('Your learning activity will appear here.')}
        </p>
    ) : (
        <ul className="divide-y rounded-lg border">
            {activities.map((activity, i) => (
                <li
                    key={i}
                    className="flex flex-wrap items-baseline justify-between gap-x-4 px-4 py-2.5 text-sm"
                >
                    <span>
                        {t(activityTypes[activity.type] ?? '')}
                        {activity.title && (
                            <span className="font-medium">
                                {' '}
                                {activity.title}
                            </span>
                        )}
                    </span>
                    <time
                        dateTime={activity.occurred_at}
                        className="text-muted-foreground"
                    >
                        {formatDate(activity.occurred_at)}
                    </time>
                </li>
            ))}
        </ul>
    );
}
