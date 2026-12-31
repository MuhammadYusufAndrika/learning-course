import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../data/course.dart';

class LessonList extends StatelessWidget {
  const LessonList(this.lessons, {super.key, this.showsCourse = false});

  final List<LessonSummary> lessons;
  final bool showsCourse;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    spacing: 12,
    children: [
      for (final (i, lesson) in lessons.indexed) _LessonTile(lesson, number: i + 1, showsCourse: showsCourse),
    ],
  );
}

class _LessonTile extends StatelessWidget {
  const _LessonTile(this.lesson, {required this.number, required this.showsCourse});

  final LessonSummary lesson;
  final int number;
  final bool showsCourse;

  @override
  Widget build(BuildContext context) => LinkCard(
    leading: lesson.isCompleted
        ? ToneBadge(icon: Icons.check_rounded, tone: Tone.mint, label: context.t('Finished'))
        : ToneBadge(text: '$number', isSoft: lesson.isLocked),
    title: lesson.title,
    detail: [
      if (showsCourse) ?lesson.courseTitle,
      if (lesson.minutes != null) context.t(':count min', {'count': lesson.minutes!}),
    ].join(' · '),
    trailing: lesson.isLocked
        ? Icon(Icons.lock, color: context.muted, semanticLabel: context.t('Paid plan'))
        : null,
    onTap: () => context.push(lesson.isLocked ? '/profile/subscription' : '/lessons/${lesson.id}'),
  );
}
