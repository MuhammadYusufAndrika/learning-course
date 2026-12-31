import 'package:flutter/material.dart';

import '../../../app/l10n.dart';
import '../../../app/labels.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../../learning/data/course.dart';

class ActivityList extends StatelessWidget {
  const ActivityList(this.activities, {super.key});

  final List<Activity> activities;

  static const _icons = {
    'lesson': Icons.menu_book,
    'exercise': Icons.edit,
    'assessment': Icons.fact_check,
    'vocabulary': Icons.style,
    'conversation': Icons.forum,
  };

  @override
  Widget build(BuildContext context) => activities.isEmpty
      ? EmptyNote(context.t('What you study appears here.'))
      : Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 14,
          children: [
            for (final (i, activity) in activities.indexed)
              Row(
                spacing: 14,
                children: [
                  ToneBadge(
                    icon: _icons[activity.type.split('_').first] ?? Icons.star,
                    tone: Tone.at(i),
                    isSoft: true,
                    size: 40,
                  ),
                  Expanded(
                    child: Column(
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
                  ),
                ],
              ),
          ],
        );
}
