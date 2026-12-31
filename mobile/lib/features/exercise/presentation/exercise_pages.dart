import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/labels.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/letter_rain.dart';
import '../../../core/widgets/mascot.dart';
import '../../learning/application/learning_state.dart';
import '../data/exercise.dart';
import '../data/question.dart';
import 'question_stepper.dart';
import 'question_view.dart';

final _exerciseProvider = FutureProvider.autoDispose
    .family<({Exercise exercise, List<ExerciseResult> results}), String>((ref, id) async {
      ref.watch(studyVersionProvider);
      final repository = ref.watch(exerciseRepositoryProvider);
      final (exercise, results) = await (repository.exercise(id), repository.results(id)).wait;

      return (exercise: exercise, results: results);
    });

/// Keterangan latihan dan hasil sebelumnya.
class ExercisePage extends ConsumerWidget {
  const ExercisePage({super.key, required this.id});

  final String id;

  @override
  Widget build(BuildContext context, WidgetRef ref) => AsyncPage(
    value: ref.watch(_exerciseProvider(id)),
    onRetry: () => ref.invalidate(_exerciseProvider(id)),
    builder: (data) {
      final (:exercise, :results) = data;
      final done = results.where((item) => !item.isOpen).toList();
      final isOpen = results.length > done.length;
      final left = exercise.maxAttempts == null
          ? null
          : (exercise.maxAttempts! - done.length).clamp(0, exercise.maxAttempts!);

      return PageScaffold(
        band: Band(
          overline: [
            context.t(Labels.exerciseTypes[exercise.type] ?? ''),
            context.t(':count questions', {'count': exercise.questionCount}),
          ].where((text) => text.isNotEmpty).join(' · '),
          heading: exercise.title,
          lead: exercise.instruction,
          mood: Mood.idle,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            spacing: 8,
            children: [
              ActionButton(
                style: ActionStyle.onTone,
                label: context.t(
                  isOpen
                      ? 'Continue exercise'
                      : done.isEmpty
                      ? 'Start exercise'
                      : 'Try again',
                ),
                onPressed: left == 0
                    ? null
                    : () async {
                        final attempt = await ref.read(exerciseRepositoryProvider).start(id);

                        if (context.mounted) {
                          await context.push('/exercise-attempts/${attempt.id}');
                        }
                      },
              ),
              if (left != null) Text(context.t(':count attempts left', {'count': left})),
            ],
          ),
        ),
        children: [
          if (done.isNotEmpty)
            Section(
              title: context.t('Earlier results'),
              child: LinkGroup(
                children: [
                  for (final item in done)
                    ListTile(
                      title: Text(context.t('Attempt :number', {'number': item.number})),
                      subtitle: Text(context.dateTime(item.submittedAt)),
                      trailing: item.percent == null
                          ? Text(context.t('Waiting to be checked'))
                          : Text('${item.percent}%', style: context.texts.titleLarge),
                      onTap: () => context.push('/exercise-attempts/${item.id}'),
                    ),
                ],
              ),
            ),
        ],
      );
    },
  );
}

/// Mengerjakan latihan, lalu melihat hasil dan pembahasannya di halaman yang sama.
class ExerciseAttemptPage extends ConsumerStatefulWidget {
  const ExerciseAttemptPage({super.key, required this.id});

  final String id;

  @override
  ConsumerState<ExerciseAttemptPage> createState() => _ExerciseAttemptPageState();
}

/// Jawaban latihan tidak disimpan di server sebelum diserahkan, jadi drafnya bertahan selama aplikasi terbuka.
final _drafts = <String, Answers>{};

class _ExerciseAttemptPageState extends ConsumerState<ExerciseAttemptPage> {
  AsyncValue<ExerciseAttempt> _attempt = const AsyncLoading();
  late Answers _answers = _drafts[widget.id] ?? {};

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _attempt = const AsyncLoading());
    final attempt = await AsyncValue.guard(() => ref.read(exerciseRepositoryProvider).attempt(widget.id));

    if (mounted) {
      setState(() => _attempt = attempt);
    }
  }

  Future<void> _submit() async {
    final result = await ref.read(exerciseRepositoryProvider).submit(widget.id, _answers);
    _drafts.remove(widget.id);
    ref.read(studyVersionProvider.notifier).bump();

    if (mounted) {
      setState(() => _attempt = AsyncData(result));
    }
  }

  @override
  Widget build(BuildContext context) => AsyncPage(
    value: _attempt,
    onRetry: _load,
    builder: (attempt) => attempt.isOpen
        ? QuestionStepper(
            title: attempt.title,
            intro: attempt.instruction,
            questions: attempt.questions,
            answers: _answers,
            submitLabel: context.t('Check answers'),
            onAnswer: (id, answer) => setState(() {
              _answers = {..._answers, id: answer};
              _drafts[widget.id] = _answers;
            }),
            onSubmit: _submit,
          )
        : _ExerciseResultPage(attempt),
  );
}

class _ExerciseResultPage extends StatelessWidget {
  const _ExerciseResultPage(this.attempt);

  final ExerciseAttempt attempt;

  @override
  Widget build(BuildContext context) {
    final percent = attempt.percent;
    final isGood = percent != null && percent >= 80;

    return ToneScope(
      tone: isGood ? Tone.mint : Tone.sun,
      child: LetterRain(
        isOn: isGood,
        child: PageScaffold(
          title: attempt.title,
          band: Band(
            overline: context.t('Your score'),
            heading: percent == null ? '-' : '$percent%',
            lead: context.t(switch (percent) {
              null => 'Your answers are in',
              100 => 'Everything correct!',
              >= 80 => 'Well done!',
              _ => 'Good try. Look at the notes below.',
            }),
            mood: isGood ? Mood.happy : Mood.idle,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 10,
              children: [
                if (attempt.xpEarned > 0)
                  Text(
                    context.t('You earned :count XP.', {'count': attempt.xpEarned}),
                    style: context.texts.titleMedium?.copyWith(color: ink),
                  ),
                if (attempt.pendingCount > 0)
                  Text(
                    context.t(':count answers are waiting to be checked', {'count': attempt.pendingCount}),
                  ),
                FilledButton(
                  style: AppTheme.onTone,
                  // Menutup hasil ini dan halaman latihannya.
                  onPressed: () => GoRouter.of(context)
                    ..pop()
                    ..pop(),
                  child: Text(context.t(attempt.lessonId == null ? 'Done' : 'Back to the lesson')),
                ),
                FilledButton(
                  style: AppTheme.paper,
                  onPressed: () => context.pop(),
                  child: Text(context.t('Try again')),
                ),
              ],
            ),
          ),
          spacing: 40,
          children: [
            for (final (i, question) in attempt.questions.indexed)
              QuestionView(question: question, number: i + 1, answer: question.answer),
          ],
        ),
      ),
    );
  }
}
