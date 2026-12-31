import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/labels.dart';
import '../data/exercise.dart';

class ExerciseTile extends StatelessWidget {
  const ExerciseTile(this.exercise, {super.key});

  final ExerciseLinkData exercise;

  @override
  Widget build(BuildContext context) => ListTile(
    title: Text(exercise.title),
    subtitle: Text(
      [
        context.t(Labels.exerciseTypes[exercise.type] ?? ''),
        context.t(':count questions', {'count': exercise.questionCount}),
        if (exercise.bestPercent != null) context.t('Best: :percent%', {'percent': exercise.bestPercent!}),
      ].where((text) => text.isNotEmpty).join(' · '),
    ),
    trailing: exercise.isLocked
        ? Icon(Icons.lock_outline, semanticLabel: context.t('Paid plan'))
        : const Icon(Icons.chevron_right),
    onTap: () => context.push(exercise.isLocked ? '/profile/subscription' : '/exercises/${exercise.id}'),
  );
}
