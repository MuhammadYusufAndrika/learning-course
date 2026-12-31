import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/labels.dart';
import '../../../app/theme.dart';
import '../../../core/api/failure.dart';
import '../../../core/countdown.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/letter_rain.dart';
import '../../../core/widgets/mascot.dart';
import '../../exercise/presentation/question_stepper.dart';
import '../../exercise/presentation/question_view.dart';
import '../../learning/application/learning_state.dart';
import '../../learning/data/learning_repository.dart';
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
      spacing: 32,
      children: [
        if (all.isEmpty) EmptyNote(context.t('No tests are available yet.')),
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
              lead: context.t(text),
              child: Column(spacing: 12, children: [for (final item in items) _AssessmentTile(item)]),
            ),
      ],
    ),
  );
}

class _AssessmentTile extends StatelessWidget {
  const _AssessmentTile(this.assessment);

  final Assessment assessment;

  @override
  Widget build(BuildContext context) => LinkCard(
    leading: assessment.isPassed
        ? ToneBadge(icon: Icons.check_rounded, tone: Tone.mint, label: context.t('Passed'))
        : ToneBadge(
            icon: assessment.isPlacement ? Icons.explore : Icons.fact_check,
            isSoft: assessment.isLocked,
          ),
    title: assessment.title,
    detail: [
      context.t(Labels.assessmentTypes[assessment.type] ?? ''),
      ?assessment.level,
      if (!assessment.isPlacement && assessment.bestPercent != null)
        context.t('Best: :percent%', {'percent': assessment.bestPercent!}),
    ].join(' · '),
    trailing: assessment.isLocked
        ? Icon(Icons.lock, color: context.muted, semanticLabel: context.t('Paid plan'))
        : null,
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
        return PageScaffold(children: [EmptyNote(context.t('This test is no longer available.'))]);
      }

      final left = assessment.maxAttempts == null
          ? null
          : (assessment.maxAttempts! - assessment.attemptsUsed).clamp(0, assessment.maxAttempts!);

      return PageScaffold(
        band: Band(
          overline: [context.t(Labels.assessmentTypes[assessment.type] ?? ''), ?assessment.level].join(' · '),
          heading: assessment.title,
          lead: assessment.description,
          mood: Mood.think,
          child: assessment.isLocked
              ? Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  spacing: 10,
                  children: [
                    Text(context.t('This test is part of a paid plan.')),
                    FilledButton(
                      style: AppTheme.onTone,
                      onPressed: () => context.push('/profile/subscription'),
                      child: Text(context.t('See plans')),
                    ),
                  ],
                )
              // Server yang memutuskan apakah masih boleh; tes yang belum selesai selalu bisa dilanjutkan.
              : ActionButton(
                  style: ActionStyle.onTone,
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
        ),
        children: [
          Section(
            title: context.t('Before you start'),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 14,
              children: [
                for (final (icon, text) in [
                  (Icons.quiz, context.t(':count questions', {'count': assessment.questionCount})),
                  (
                    Icons.timer,
                    context.t('You have :time. The timer keeps running if you leave the page.', {
                      'time': context.duration(assessment.timeLimitSeconds),
                    }),
                  ),
                  (
                    Icons.flag,
                    assessment.isPlacement
                        ? context.t('The questions get harder. Leave out what you do not know.')
                        : context.t('You pass with :percent%.', {'percent': assessment.passingScore}),
                  ),
                  if (left != null) (Icons.replay, context.t(':count attempts left', {'count': left})),
                ])
                  Row(
                    spacing: 14,
                    children: [
                      ToneBadge(icon: icon, isSoft: true, size: 40),
                      Expanded(child: Text(text)),
                    ],
                  ),
              ],
            ),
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
                        style: context.texts.headlineSmall?.copyWith(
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
  Widget build(BuildContext context, WidgetRef ref) {
    final isPassed = attempt.isPassed == true;

    return ToneScope(
      tone: attempt.isPlacement
          ? Tone.ofLevel(attempt.recommendedLevel)
          : isPassed
          ? Tone.mint
          : Tone.sun,
      child: LetterRain(
        isOn: isPassed || attempt.isPlacement,
        child: PageScaffold(
          title: attempt.title,
          band: attempt.isPlacement ? _placement(context, ref) : _score(context, isPassed: isPassed),
          spacing: 40,
          children: [
            if (attempt.isExpired)
              EmptyNote(context.t('The time ran out. Only the answers saved before that were counted.')),
            if (attempt.isPlacement && attempt.levelScores.isNotEmpty) _LevelScores(attempt.levelScores),
            Text(context.t('Your answers'), style: context.texts.headlineSmall),
            for (final (i, question) in attempt.questions.indexed)
              QuestionView(question: question, number: i + 1, answer: question.answer),
          ],
        ),
      ),
    );
  }

  Widget? _xp(BuildContext context) => attempt.xpEarned > 0
      ? Text(
          context.t('You earned :count XP.', {'count': attempt.xpEarned}),
          style: context.texts.titleMedium?.copyWith(color: ink),
        )
      : null;

  Band _score(BuildContext context, {required bool isPassed}) => Band(
    overline: context.t('Your score'),
    heading: '${attempt.percent ?? 0}%',
    lead: isPassed
        ? context.t('You passed!')
        : context.t('Not passed yet. You need :percent%.', {'percent': attempt.passingScore}),
    mood: isPassed ? Mood.happy : Mood.idle,
    child: _xp(context),
  );

  Band _placement(BuildContext context, WidgetRef ref) {
    final level = attempt.recommendedLevel ?? 'A1';

    return Band(
      overline: context.t('Suggested level'),
      heading: level,
      lead: context.t(
        'This is an estimate to help you begin, not an official certificate. It does not test speaking or listening.',
      ),
      mood: Mood.happy,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: 12,
        children: [
          ?_xp(context),
          ActionButton(
            style: ActionStyle.onTone,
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
      ),
    );
  }
}

/// Nilai per level dari Placement Test.
class _LevelScores extends StatelessWidget {
  const _LevelScores(this.scores);

  final Map<String, int> scores;

  @override
  Widget build(BuildContext context) => Section(
    title: context.t('Score per level'),
    child: Column(
      spacing: 12,
      children: [
        for (final MapEntry(key: code, value: percent) in scores.entries)
          Row(
            spacing: 12,
            children: [
              ToneBadge(text: code, tone: Tone.ofLevel(code), size: 38),
              Expanded(
                child: PercentBar(percent: percent, label: code, tone: Tone.ofLevel(code)),
              ),
              SizedBox(
                width: 52,
                child: Text('$percent%', textAlign: TextAlign.end, style: context.texts.titleMedium),
              ),
            ],
          ),
      ],
    ),
  );
}
