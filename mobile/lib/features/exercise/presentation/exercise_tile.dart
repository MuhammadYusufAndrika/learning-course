import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/labels.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../data/exercise.dart';

class ExerciseTile extends StatelessWidget {
  const ExerciseTile(this.exercise, {super.key});

  final ExerciseLinkData exercise;

  static const _icons = {
    'multiple_choice': Icons.checklist,
    'fill_blank': Icons.edit,
    'matching': Icons.compare_arrows,
    'sentence_arrangement': Icons.reorder,
    'translation': Icons.translate,
    'true_false': Icons.rule,
    'listening': Icons.headphones,
  };

  @override
  Widget build(BuildContext context) {
    final best = exercise.bestPercent;

    return LinkCard(
      leading: best == null
          ? ToneBadge(icon: _icons[exercise.type] ?? Icons.edit, isSoft: exercise.isLocked)
          : ToneBadge(text: '$best%', tone: best >= 80 ? Tone.mint : Tone.sun),
      title: exercise.title,
      detail: [
        context.t(Labels.exerciseTypes[exercise.type] ?? ''),
        context.t(':count questions', {'count': exercise.questionCount}),
      ].where((text) => text.isNotEmpty).join(' · '),
      trailing: exercise.isLocked
          ? Icon(Icons.lock, color: context.muted, semanticLabel: context.t('Paid plan'))
          : null,
      onTap: () => context.push(exercise.isLocked ? '/profile/subscription' : '/exercises/${exercise.id}'),
    );
  }
}
