import 'package:flutter/material.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/json.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/media.dart';
import '../data/question.dart';
import 'question_input.dart';

/// Satu soal: bisa dijawab, atau dengan hasil dan pembahasannya setelah diserahkan.
class QuestionView extends StatelessWidget {
  const QuestionView({
    super.key,
    required this.question,
    required this.number,
    required this.answer,
    this.onChanged,
  });

  final Question question;
  final int number;
  final Json answer;
  final ValueChanged<Json>? onChanged;

  @override
  Widget build(BuildContext context) {
    final Question(:media, :result) = question;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 16,
      children: [
        Text('$number. ${question.prompt}', style: context.texts.titleMedium),
        if (media != null && media.isImage) NetworkPicture(url: media.url, alt: media.alt),
        if (media != null && media.isAudio) AudioBar(url: media.url),
        QuestionInput(question: question, answer: answer, onChanged: onChanged),
        if (result != null) _Result(question: question, result: result),
      ],
    );
  }
}

class _Result extends StatelessWidget {
  const _Result({required this.question, required this.result});

  final Question question;
  final QuestionResult result;

  @override
  Widget build(BuildContext context) {
    final (icon, label, color) = switch (result.isCorrect) {
      null => (Icons.hourglass_empty, 'Waiting to be checked', context.colors.onSurface),
      true => (Icons.check, 'Correct', context.words.success),
      false when (result.score ?? 0) > 0 => (Icons.close, 'Partly correct', context.colors.error),
      false => (Icons.close, 'Not correct yet', context.colors.error),
    };
    final showsSolution = result.solution.isNotEmpty && (result.isCorrect != true || result.notes.isNotEmpty);
    final solution = question.type == 'matching' ? result.solution : result.solution.take(3);

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: context.colors.surfaceContainer,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: 8,
        children: [
          Row(
            spacing: 8,
            children: [
              Icon(icon, size: 20, color: color),
              Expanded(
                child: Text(
                  context.t(label),
                  style: TextStyle(color: color, fontWeight: FontWeight.w600),
                ),
              ),
            ],
          ),
          for (final note in result.notes) Text(note),
          if (result.isCheckedByAi)
            Muted(context.t('Checked by AI, which can make mistakes.'), style: context.texts.bodySmall),
          if (showsSolution)
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Muted(
                  result.isCorrect == null ? context.t('Example answer') : context.t('Correct answer'),
                  style: context.texts.bodySmall,
                ),
                for (final line in solution)
                  Text(
                    line,
                    locale: const Locale('de'),
                    style: const TextStyle(fontWeight: FontWeight.w600),
                  ),
              ],
            ),
          if (result.explanation != null) Text(result.explanation!),
        ],
      ),
    );
  }
}
