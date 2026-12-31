import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../data/course.dart';

class LessonTile extends StatelessWidget {
  const LessonTile(this.lesson, {super.key, required this.number, this.showCourse = false});

  final LessonSummary lesson;
  final int number;
  final bool showCourse;

  @override
  Widget build(BuildContext context) {
    final details = [
      if (showCourse) ?lesson.courseTitle,
      if (lesson.minutes != null) context.t(':count min', {'count': lesson.minutes!}),
    ];

    return ListTile(
      leading: lesson.isCompleted
          ? Icon(Icons.check_circle, color: context.words.success, semanticLabel: context.t('Finished'))
          : SizedBox(width: 24, child: Text('$number', textAlign: TextAlign.center)),
      title: Text(lesson.title),
      subtitle: details.isEmpty ? null : Text(details.join(' · ')),
      trailing: lesson.isLocked
          ? Icon(Icons.lock_outline, semanticLabel: context.t('Paid plan'))
          : const Icon(Icons.chevron_right),
      onTap: () => context.push(lesson.isLocked ? '/profile/subscription' : '/lessons/${lesson.id}'),
    );
  }
}
