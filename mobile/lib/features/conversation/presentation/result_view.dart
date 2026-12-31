import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/labels.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../../learning/application/learning_state.dart';
import '../../learning/presentation/course_page.dart';
import '../data/conversation.dart';
import '../data/conversation_repository.dart';
import 'conversation_widgets.dart';

class ResultView extends ConsumerWidget {
  const ResultView({super.key, required this.conversation, required this.onChanged});

  final Conversation conversation;
  final Future<void> Function() onChanged;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final reason = switch (conversation.endReason) {
      'time_limit' => context.t('The time was up.'),
      'connection_lost' || 'connection_failed' => context.t('The connection was lost.'),
      _ => null,
    };

    return PageScaffold(
      title: conversationTitle(context, conversation),
      onRefresh: onChanged,
      spacing: 32,
      children: [
        Panel(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            spacing: 16,
            children: [
              Row(
                spacing: 16,
                children: [
                  TutorAvatar(conversation.tutor, radius: 28),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          [
                            ?conversation.tutor?.name,
                            ?conversation.level,
                            context.dateTime(conversation.createdAt),
                          ].join(' · '),
                        ),
                        Text(
                          [
                            context.t('You talked for :time.', {'time': clock(conversation.billedSeconds)}),
                            ?reason,
                          ].join(' '),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              FilledButton(onPressed: () => context.go('/tutor'), child: Text(context.t('Talk again'))),
            ],
          ),
        ),
        if (conversation.isLocked) ...[
          Text(
            context.t(
              'Your plan only opens your latest conversations. This one is kept and opens again with a paid plan.',
            ),
          ),
          OutlinedButton(
            onPressed: () => context.push('/profile/subscription'),
            child: Text(context.t('See plans')),
          ),
        ] else ...[
          if (conversation.evaluation != null) _feedback(context, ref, conversation.evaluation!),
          Section(
            title: context.t('Conversation'),
            child: conversation.lines.isEmpty
                ? Muted(
                    conversation.isTranscriptDeleted
                        ? context.t(
                            'The text of this conversation was deleted, as you chose or after 12 months.',
                          )
                        : context.t('Nothing was said in this conversation.'),
                  )
                : TranscriptView(
                    lines: conversation.lines,
                    tutorName: conversation.tutor?.name ?? context.t('Tutor'),
                  ),
          ),
        ],
        ActionButton(
          label: context.t('Delete conversation'),
          style: ActionStyle.outlined,
          onPressed: () => _delete(context, ref),
        ),
      ],
    );
  }

  Widget _feedback(BuildContext context, WidgetRef ref, Evaluation evaluation) => switch (evaluation.status) {
    'completed' => EvaluationView(evaluation),
    'pending' => Semantics(
      liveRegion: true,
      child: Row(
        spacing: 12,
        children: [
          const SizedBox.square(dimension: 20, child: CircularProgressIndicator(strokeWidth: 2)),
          Expanded(child: Text(context.t('Your feedback is being written. This takes about a minute.'))),
        ],
      ),
    ),
    'not_enough_speech' => Text(
      context.t(
        'You spoke less than 30 seconds, so there is no score this time. Try to answer in longer sentences next time.',
      ),
    ),
    _ => Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      spacing: 12,
      children: [
        Text(context.t('The feedback could not be made this time.')),
        if (!conversation.isTranscriptDeleted)
          ActionButton(
            label: context.t('Try again'),
            style: ActionStyle.outlined,
            onPressed: () async {
              await ref.read(conversationRepositoryProvider).retryEvaluation(conversation.id);
              await onChanged();
            },
          ),
      ],
    ),
  };

  Future<void> _delete(BuildContext context, WidgetRef ref) async {
    if (!await confirm(
      context,
      title: context.t('Delete this conversation?'),
      text: context.t(
        'The text and the feedback will be gone for good. The minutes you used are not returned.',
      ),
      action: context.t('Delete'),
    )) {
      return;
    }

    await ref.read(conversationRepositoryProvider).delete(conversation.id);
    ref.read(studyVersionProvider.notifier).bump();

    if (context.mounted) {
      context.canPop() ? context.pop() : context.go('/tutor');
    }
  }
}

class EvaluationView extends StatelessWidget {
  const EvaluationView(this.evaluation, {super.key});

  final Evaluation evaluation;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    spacing: 28,
    children: [
      Text(evaluation.summary, style: context.texts.bodyLarge),
      for (final (:skill, :score, :note) in evaluation.scores)
        Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 6,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(context.t(Labels.skills[skill] ?? skill), style: context.texts.titleSmall),
                ),
                Text('${score ?? '-'}/100', style: context.texts.titleSmall),
              ],
            ),
            PercentBar(percent: score ?? 0, label: context.t(Labels.skills[skill] ?? skill)),
            if (note.isNotEmpty) Muted(note),
          ],
        ),
      if (!evaluation.isPronunciationAvailable)
        Muted(
          '${context.t('Pronunciation')}: ${context.t('Not available yet. These scores come from the text, not from your accent.')}',
        ),
      if (evaluation.stats case (:final words, :final turns, :final pace))
        Muted(
          context.t('You said :words words in :turns turns, about :pace words per minute.', {
            'words': words,
            'turns': turns,
            'pace': pace,
          }),
        ),
      if (evaluation.mistakes.isNotEmpty)
        Section(
          title: context.t('Say it better'),
          child: LinkGroup(
            children: [
              for (final (:quote, :correction, :explanation) in evaluation.mistakes)
                Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    spacing: 4,
                    children: [
                      Semantics(label: context.t('You said'), child: Muted(quote)),
                      Semantics(
                        label: context.t('Better'),
                        child: Text(
                          correction,
                          locale: const Locale('de'),
                          style: TextStyle(color: context.words.success, fontWeight: FontWeight.w600),
                        ),
                      ),
                      Text(explanation),
                    ],
                  ),
                ),
            ],
          ),
        ),
      if (!evaluation.isDetailed)
        Panel(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            spacing: 8,
            children: [
              Text(
                evaluation.hiddenMistakes > 0
                    ? context.t(
                        'This is the short feedback. The detailed one has :count more corrections, notes for each score, words to learn, and next steps.',
                        {'count': evaluation.hiddenMistakes},
                      )
                    : context.t(
                        'This is the short feedback. The detailed one has notes for each score, words to learn, and next steps.',
                      ),
              ),
              TextButton(
                onPressed: () => context.push('/profile/subscription'),
                child: Text(context.t('See plans')),
              ),
            ],
          ),
        ),
      if (evaluation.words.isNotEmpty) _notes(context, 'Words worth learning', evaluation.words),
      if (evaluation.grammar.isNotEmpty) _notes(context, 'Grammar to look at', evaluation.grammar),
      if (evaluation.suggestions.isNotEmpty)
        Section(title: context.t('What to do next'), child: Bullets(evaluation.suggestions)),
    ],
  );

  Widget _notes(BuildContext context, String title, List<({String title, String detail})> notes) => Section(
    title: context.t(title),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 10,
      children: [
        for (final (:title, :detail) in notes)
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(title, style: const TextStyle(fontWeight: FontWeight.w600)),
              Muted(detail),
            ],
          ),
      ],
    ),
  );
}
