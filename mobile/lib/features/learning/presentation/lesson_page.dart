import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/api/failure.dart';
import '../../../core/widgets/common.dart';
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
    builder: (lesson) => PageScaffold(
      title: lesson.courseTitle,
      spacing: 32,
      children: [
        Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 8,
          children: [
            Muted(lesson.moduleTitle),
            Text(lesson.title, style: context.texts.headlineSmall?.copyWith(fontWeight: FontWeight.w600)),
            if (lesson.description != null) Muted(lesson.description!, style: context.texts.bodyLarge),
            if (lesson.objectives.isNotEmpty) Bullets(lesson.objectives),
          ],
        ),
        for (final content in lesson.contents) LessonContentView(content),
        if (lesson.exercises.isNotEmpty)
          Section(
            title: context.t('Practice'),
            child: LinkGroup(children: [for (final item in lesson.exercises) ExerciseTile(item)]),
          ),
        _Ending(lesson),
      ],
    ),
  );
}

class _Ending extends ConsumerWidget {
  const _Ending(this.lesson);

  final Lesson lesson;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isWaiting = ref.watch(waitingLessonsProvider).contains(lesson.id);
    final isDone = lesson.isCompleted || isWaiting;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 12,
      children: [
        const Divider(),
        if (isDone)
          Row(
            spacing: 8,
            children: [
              Icon(Icons.check_circle, color: context.words.success),
              Expanded(
                child: Text(
                  isWaiting
                      ? context.t('Finished. This is saved as soon as you are online.')
                      : context.t('Finished'),
                ),
              ),
            ],
          )
        else if (lesson.needsExercise)
          Muted(
            context.t('Finish every exercise with at least :percent% to complete this lesson.', {
              'percent': lesson.minimumPercent,
            }),
          )
        else
          ActionButton(
            label: context.t('Mark as finished'),
            icon: Icons.check,
            onPressed: () async {
              final xp = await ref.read(waitingLessonsProvider.notifier).complete(lesson.id);

              if (xp > 0 && context.mounted) {
                showMessage(context, context.t('Lesson finished. You earned :count XP.', {'count': xp}));
              }
            },
          ),
        if (lesson.nextId != null) _go(context, lesson.nextId!, context.t('Next lesson'), isMain: isDone),
        if (lesson.previousId != null)
          TextButton(
            onPressed: () => context.pushReplacement('/lessons/${lesson.previousId}'),
            child: Text(context.t('Previous lesson')),
          ),
      ],
    );
  }

  Widget _go(BuildContext context, String id, String label, {required bool isMain}) {
    void open() => context.pushReplacement('/lessons/$id');

    return isMain
        ? FilledButton(onPressed: open, child: Text(label))
        : OutlinedButton(onPressed: open, child: Text(label));
  }
}
