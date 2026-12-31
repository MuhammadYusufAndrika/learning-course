import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/labels.dart';
import '../../../app/theme.dart';
import '../../../core/api/failure.dart';
import '../../../core/countdown.dart';
import '../../../core/widgets/common.dart';
import '../../exercise/presentation/question_stepper.dart';
import '../../exercise/presentation/question_view.dart';
import '../../learning/application/learning_state.dart';
import '../../learning/data/learning_repository.dart';
import '../../learning/presentation/course_page.dart';
import '../application/answer_saver.dart';
import '../data/assessment.dart';

final assessmentsProvider = FutureProvider.autoDispose<List<Assessment>>((ref) {
  ref.watch(studyVersionProvider);

  return ref.watch(assessmentRepositoryProvider).all();
});

class AssessmentListPage extends ConsumerWidget {
  const AssessmentListPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) => AsyncPage(
    title: context.t('Tests'),
    value: ref.watch(assessmentsProvider),
    onRetry: () => ref.invalidate(assessmentsProvider),
    builder: (all) => PageScaffold(
      title: context.t('Tests'),
      onRefresh: () => ref.refresh(assessmentsProvider.future),
      children: [
        if (all.isEmpty) Muted(context.t('No tests are available yet.')),
        for (final (title, text, items) in [
          (
            'Find your level',
            'Not sure where to begin? This test suggests a starting level.',
            all.where((item) => item.isPlacement).toList(),
          ),
          (
            'Check what you learned',
            'Take these after finishing a module or course.',
            all.where((item) => !item.isPlacement).toList(),
          ),
        ])
          if (items.isNotEmpty)
            Section(
              title: context.t(title),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                spacing: 12,
                children: [
                  Muted(context.t(text)),
                  LinkGroup(children: [for (final item in items) _AssessmentTile(item)]),
                ],
              ),
            ),
      ],
    ),
  );
}

class _AssessmentTile extends StatelessWidget {
  const _AssessmentTile(this.assessment);

  final Assessment assessment;

  @override
  Widget build(BuildContext context) => ListTile(
    title: Text(assessment.title),
    subtitle: Text(
      [
        context.t(Labels.assessmentTypes[assessment.type] ?? ''),
        ?assessment.level,
        if (!assessment.isPlacement && assessment.bestPercent != null)
          context.t('Best: :percent%', {'percent': assessment.bestPercent!}),
      ].join(' · '),
    ),
    trailing: assessment.isLocked
        ? Icon(Icons.lock_outline, semanticLabel: context.t('Paid plan'))
        : assessment.isPassed
        ? Icon(Icons.check_circle, color: context.words.success, semanticLabel: context.t('Passed'))
        : const Icon(Icons.chevron_right),
    onTap: () => context.push('/assessments/${assessment.id}'),
  );
}

/// Aturan tes sebelum dimulai.
class AssessmentPage extends ConsumerWidget {
  const AssessmentPage({super.key, required this.id});

  final String id;

  @override
  Widget build(BuildContext context, WidgetRef ref) => AsyncPage(
    value: ref.watch(assessmentsProvider),
    onRetry: () => ref.invalidate(assessmentsProvider),
    builder: (all) {
      final assessment = all.where((item) => item.id == id).firstOrNull;

      if (assessment == null) {
        return PageScaffold(children: [Text(context.t('This test is no longer available.'))]);
      }

      final left = assessment.maxAttempts == null
          ? null
          : (assessment.maxAttempts! - assessment.attemptsUsed).clamp(0, assessment.maxAttempts!);

      return PageScaffold(
        children: [
          Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            spacing: 6,
            children: [
              Text(
                assessment.title,
                style: context.texts.headlineSmall?.copyWith(fontWeight: FontWeight.w600),
              ),
              Muted(
                [context.t(Labels.assessmentTypes[assessment.type] ?? ''), ?assessment.level].join(' · '),
              ),
            ],
          ),
          if (assessment.description != null) Text(assessment.description!),
          Bullets([
            context.t(':count questions', {'count': assessment.questionCount}),
            context.t('You have :time. The timer keeps running if you leave the page.', {
              'time': context.duration(assessment.timeLimitSeconds),
            }),
            assessment.isPlacement
                ? context.t('The questions get harder. Leave out what you do not know.')
                : context.t('You pass with :percent%.', {'percent': assessment.passingScore}),
            if (left != null) context.t(':count attempts left', {'count': left}),
          ]),
          if (assessment.isLocked) ...[
            Text(context.t('This test is part of a paid plan.')),
            FilledButton(
              onPressed: () => context.push('/profile/subscription'),
              child: Text(context.t('See plans')),
            ),
          ] else
            // Server yang memutuskan apakah masih boleh; tes yang belum selesai selalu bisa dilanjutkan.
            ActionButton(
              label: context.t(assessment.hasOpenAttempt ? 'Continue test' : 'Start test'),
              onPressed: () async {
                final attempt = await ref.read(assessmentRepositoryProvider).start(id);

                if (context.mounted) {
                  await context.push('/assessment-attempts/${attempt.id}');
                }

                if (context.mounted) {
                  ref.invalidate(assessmentsProvider);
                }
              },
            ),
        ],
      );
    },
  );
}

class AssessmentAttemptPage extends ConsumerStatefulWidget {
  const AssessmentAttemptPage({super.key, required this.id});

  final String id;

  @override
  ConsumerState<AssessmentAttemptPage> createState() => _AssessmentAttemptPageState();
}

class _AssessmentAttemptPageState extends ConsumerState<AssessmentAttemptPage> {
  AsyncValue<AssessmentAttempt> _attempt = const AsyncLoading();
  AnswerSaver? _saver;
  Countdown? _timeLeft;
  bool _isSubmitting = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _saver?.dispose();
    _timeLeft?.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() => _attempt = const AsyncLoading());
    final attempt = await AsyncValue.guard(() => ref.read(assessmentRepositoryProvider).attempt(widget.id));

    if (mounted) {
      _show(attempt);
    }
  }

  void _show(AsyncValue<AssessmentAttempt> attempt) {
    final value = attempt.value;

    _timeLeft?.dispose();
    _timeLeft = null;

    if (value != null && value.isOpen) {
      _timeLeft = Countdown(value.remainingSeconds, onEnd: _timeUp);
      _saver ??= AnswerSaver(
        initial: {for (final question in value.questions) question.id: question.answer},
        save: (changes) => ref.read(assessmentRepositoryProvider).save(widget.id, changes),
      );
    }

    setState(() => _attempt = attempt);
  }

  Future<void> _submit() async {
    if (_isSubmitting) {
      return;
    }

    _isSubmitting = true;

    try {
      final result = await ref.read(assessmentRepositoryProvider).submit(widget.id, _saver!.answers);
      _saver!.close();
      ref.read(studyVersionProvider.notifier).bump();

      if (mounted) {
        _show(AsyncData(result));
      }
    } finally {
      _isSubmitting = false;
    }
  }

  /// Waktunya habis. Yang dinilai jawaban yang sudah tersimpan, jadi hasilnya cukup diminta ulang.
  Future<void> _timeUp() async {
    try {
      await _submit();
    } on Failure {
      if (mounted) {
        await _load();
      }
    }
  }

  @override
  Widget build(BuildContext context) => AsyncPage(
    value: _attempt,
    onRetry: _load,
    builder: (attempt) => attempt.isOpen
        ? ListenableBuilder(
            listenable: _saver!,
            builder: (context, _) => QuestionStepper(
              title: attempt.title,
              status: Row(
                children: [
                  ValueListenableBuilder(
                    valueListenable: _timeLeft!,
                    builder: (context, left, _) => Semantics(
                      label: context.t('Time left'),
                      child: Text(
                        clock(left),
                        style: context.texts.titleLarge?.copyWith(
                          fontWeight: FontWeight.w600,
                          fontFeatures: const [FontFeature.tabularFigures()],
                          color: left <= 60 ? context.colors.error : null,
                        ),
                      ),
                    ),
                  ),
                  const Spacer(),
                  Muted(
                    context.t(switch (_saver!.state) {
                      SaveState.saved => 'Answers saved',
                      SaveState.saving => 'Saving',
                      SaveState.failed => 'Not saved yet. Trying again.',
                    }),
                    style: context.texts.bodySmall,
                  ),
                ],
              ),
              questions: attempt.questions,
              answers: _saver!.answers,
              submitLabel: context.t('Finish test'),
              onAnswer: _saver!.set,
              onSubmit: _submit,
            ),
          )
        : _AssessmentResultPage(attempt),
  );
}

class _AssessmentResultPage extends ConsumerWidget {
  const _AssessmentResultPage(this.attempt);

  final AssessmentAttempt attempt;

  @override
  Widget build(BuildContext context, WidgetRef ref) => PageScaffold(
    title: attempt.title,
    spacing: 36,
    children: [
      if (attempt.isExpired)
        Text(context.t('The time ran out. Only the answers saved before that were counted.')),
      Panel(child: attempt.isPlacement ? _placement(context, ref) : _score(context)),
      Text(context.t('Your answers'), style: context.texts.titleMedium),
      for (final (i, question) in attempt.questions.indexed)
        QuestionView(question: question, number: i + 1, answer: question.answer),
    ],
  );

  TextStyle? _big(BuildContext context) => context.texts.displaySmall?.copyWith(
    fontWeight: FontWeight.w600,
    color: context.colors.onPrimaryContainer,
  );

  Widget _score(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.start,
    children: [
      Text(
        attempt.isPassed == true
            ? context.t('Passed')
            : context.t('Not passed yet. You need :percent%.', {'percent': attempt.passingScore}),
      ),
      Text('${attempt.percent ?? 0}%', style: _big(context)),
      if (attempt.xpEarned > 0) Text(context.t('You earned :count XP.', {'count': attempt.xpEarned})),
    ],
  );

  Widget _placement(BuildContext context, WidgetRef ref) {
    final level = attempt.recommendedLevel ?? 'A1';

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 12,
      children: [
        Text(context.t('Suggested level')),
        Text(level, style: _big(context)),
        if (attempt.xpEarned > 0) Text(context.t('You earned :count XP.', {'count': attempt.xpEarned})),
        Text(
          context.t(
            'This is an estimate to help you begin, not an official certificate. It does not test speaking or listening.',
          ),
        ),
        for (final MapEntry(key: code, value: percent) in attempt.levelScores.entries)
          Row(
            children: [
              SizedBox(width: 40, child: Text(code)),
              Expanded(
                child: PercentBar(percent: percent, label: code),
              ),
              SizedBox(width: 52, child: Text('$percent%', textAlign: TextAlign.end)),
            ],
          ),
        const SizedBox(height: 4),
        ActionButton(
          label: context.t('Learn at level :level', {'level': level}),
          onPressed: () async {
            await ref.read(learningRepositoryProvider).chooseLevel(level);
            ref.read(studyVersionProvider.notifier).bump();

            if (context.mounted) {
              context.go('/learn');
            }
          },
        ),
      ],
    );
  }
}
