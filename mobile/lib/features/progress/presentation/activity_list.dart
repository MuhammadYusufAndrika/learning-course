import 'package:flutter/material.dart';

import '../../../app/l10n.dart';
import '../../../app/labels.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../../learning/data/course.dart';

class ActivityList extends StatelessWidget {
  const ActivityList(this.activities, {super.key});

  final List<Activity> activities;

  @override
  Widget build(BuildContext context) => activities.isEmpty
      ? Muted(context.t('What you study appears here.'))
      : Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 10,
          children: [
            for (final activity in activities)
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    [
                      context.t(Labels.activityTypes[activity.type] ?? activity.type),
                      ?activity.title,
                    ].join(': '),
                  ),
                  Muted(context.dateTime(activity.at), style: context.texts.bodySmall),
                ],
              ),
          ],
        );
}
