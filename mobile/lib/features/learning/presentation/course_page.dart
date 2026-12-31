import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../application/learning_state.dart';
import '../data/course.dart';
import 'lesson_tile.dart';

class CoursePage extends ConsumerWidget {
  const CoursePage({super.key, required this.id});

  final String id;

  @override
  Widget build(BuildContext context, WidgetRef ref) => AsyncPage(
    value: ref.watch(courseProvider(id)),
    onRetry: () => ref.invalidate(courseProvider(id)),
    builder: (course) => ToneScope(
      tone: Tone.ofLevel(course.level),
      child: PageScaffold(
        band: Band(
          overline: course.level == null ? null : context.t('Level :level', {'level': course.level!}),
          heading: course.title,
          lead: course.description,
          child: _Start(course),
        ),
        onRefresh: () => ref.refresh(courseProvider(id).future),
        spacing: 32,
        children: [
          if (course.objectives.isNotEmpty)
            Section(title: context.t('What you will be able to do'), child: Bullets(course.objectives)),
          for (final (i, module) in course.modules.indexed)
            ToneScope(
              tone: Tone.at(i),
              child: Section(
                title: module.title,
                lead: module.description,
                child: LessonList(module.lessons),
              ),
            ),
        ],
      ),
    ),
  );
}

/// Kemajuan dan tombol menuju lesson berikutnya.
class _Start extends StatelessWidget {
  const _Start(this.course);

  final Course course;

  @override
  Widget build(BuildContext context) {
    final Course(:progress, nextLesson: next) = course;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 10,
      children: [
        if (progress != null) ...[
          PercentBar(percent: progress.percent, label: context.t('Progress'), isOnBand: true),
          Text(
            context.t(':completed of :total lessons', {
              'completed': progress.completed,
              'total': progress.total,
            }),
            style: context.texts.titleSmall?.copyWith(color: ink),
          ),
        ],
        if (next != null)
          FilledButton(
            style: AppTheme.onTone,
            onPressed: () => context.push('/lessons/${next.id}'),
            child: Text(
              context.t((progress?.completed ?? 0) > 0 ? 'Continue: :title' : 'Start with: :title', {
                'title': next.title,
              }),
              textAlign: TextAlign.center,
            ),
          ),
      ],
    );
  }
}

/// Daftar hal yang bisa dilakukan, masing-masing dengan tanda centang.
class Bullets extends StatelessWidget {
  const Bullets(this.lines, {super.key, this.icon = Icons.check_rounded});

  final List<String> lines;
  final IconData icon;

  @override
  Widget build(BuildContext context) => Column(
    spacing: 10,
    children: [
      for (final line in lines)
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          spacing: 12,
          children: [
            ToneBadge(icon: icon, size: 26, isSoft: true),
            Expanded(
              child: Padding(padding: const EdgeInsets.only(top: 1), child: Text(line)),
            ),
          ],
        ),
    ],
  );
}
