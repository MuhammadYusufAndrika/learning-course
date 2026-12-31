import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/api/failure.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/letter_rain.dart';
import '../../../core/widgets/mascot.dart';
import '../../exercise/presentation/exercise_tile.dart';
import '../application/learning_state.dart';
import '../data/course.dart';
import '../data/learning_repository.dart';
import 'content_view.dart';
import 'course_page.dart';

class LessonPage extends ConsumerStatefulWidget {
  const LessonPage({super.key, required this.id});

  final String id;

  @override
  ConsumerState<LessonPage> createState() => _LessonPageState();
}

class _LessonPageState extends ConsumerState<LessonPage> {
  static const _interval = Duration(seconds: 30);

  late final Timer _timer;
  bool _hasJustFinished = false;

  @override
  void initState() {
    super.initState();
    _timer = Timer.periodic(_interval, (_) => _report());
  }

  @override
  void dispose() {
    _timer.cancel();
    super.dispose();
  }

  /// Melaporkan waktu belajar selama lesson terlihat. Server membatasinya dengan waktu sebenarnya.
  Future<void> _report() async {
    final isVisible =
        WidgetsBinding.instance.lifecycleState == AppLifecycleState.resumed &&
        ModalRoute.of(context)?.isCurrent == true;

    if (!isVisible || !ref.read(lessonProvider(widget.id)).hasValue) {
      return;
    }

    try {
      await ref.read(learningRepositoryProvider).reportStudyTime(widget.id, _interval.inSeconds);
    } on Failure {
      // Laporan yang gagal tidak perlu mengganggu belajar.
    }
  }

  @override
  Widget build(BuildContext context) => AsyncPage(
    value: ref.watch(lessonProvider(widget.id)),
    onRetry: () => ref.invalidate(lessonProvider(widget.id)),
    builder: (lesson) => LetterRain(
      isOn: _hasJustFinished,
      child: PageScaffold(
        title: lesson.courseTitle,
        band: Band(overline: lesson.moduleTitle, heading: lesson.title, lead: lesson.description),
        spacing: 36,
        children: [
          if (lesson.objectives.isNotEmpty)
            Section(title: context.t('After this lesson you can'), child: Bullets(lesson.objectives)),
          for (final content in lesson.contents) LessonContentView(content),
          if (lesson.exercises.isNotEmpty)
            Section(
              title: context.t('Practice'),
              child: Column(spacing: 12, children: [for (final item in lesson.exercises) ExerciseTile(item)]),
            ),
          _Ending(lesson, onFinished: () => setState(() => _hasJustFinished = true)),
        ],
      ),
    ),
  );
}

/// Penutup lesson: tandai selesai, lalu lanjut ke lesson berikutnya.
class _Ending extends ConsumerWidget {
  const _Ending(this.lesson, {required this.onFinished});

  final Lesson lesson;
  final VoidCallback onFinished;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isWaiting = ref.watch(waitingLessonsProvider).contains(lesson.id);
    final isDone = lesson.isCompleted || isWaiting;

    return ToneScope(
      tone: isDone ? Tone.mint : Tone.sky,
      child: Panel(
        isBright: isDone,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 14,
          children: [
            Row(
              spacing: 16,
              children: [
                Expanded(
                  child: isDone
                      ? Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          spacing: 2,
                          children: [
                            Text(
                              context.t('Finished'),
                              style: context.texts.headlineSmall?.copyWith(color: ink),
                            ),
                            if (isWaiting) Text(context.t('This is saved as soon as you are online.')),
                          ],
                        )
                      : Text(
                          lesson.needsExercise
                              ? context.t(
                                  'Finish every exercise with at least :percent% to complete this lesson.',
                                  {'percent': lesson.minimumPercent},
                                )
                              : context.t('Done reading? Mark this lesson as finished.'),
                        ),
                ),
                Mascot(size: 84, mood: isDone ? Mood.happy : Mood.idle),
              ],
            ),
            if (!isDone && !lesson.needsExercise)
              ActionButton(
                label: context.t('Mark as finished'),
                icon: Icons.check_rounded,
                onPressed: () async {
                  final xp = await ref.read(waitingLessonsProvider.notifier).complete(lesson.id);
                  onFinished();

                  if (xp > 0 && context.mounted) {
                    showMessage(context, context.t('Lesson finished. You earned :count XP.', {'count': xp}));
                  }
                },
              ),
            if (lesson.nextId case final next?)
              isDone
                  ? FilledButton.icon(
                      style: AppTheme.onTone,
                      onPressed: () => context.pushReplacement('/lessons/$next'),
                      icon: const Icon(Icons.arrow_forward),
                      iconAlignment: IconAlignment.end,
                      label: Text(context.t('Next lesson')),
                    )
                  : OutlinedButton(
                      onPressed: () => context.pushReplacement('/lessons/$next'),
                      child: Text(context.t('Next lesson')),
                    ),
            if (lesson.previousId case final previous?)
              TextButton(
                style: isDone ? TextButton.styleFrom(foregroundColor: ink) : null,
                onPressed: () => context.pushReplacement('/lessons/$previous'),
                child: Text(context.t('Previous lesson')),
              ),
          ],
        ),
      ),
    );
  }
}
