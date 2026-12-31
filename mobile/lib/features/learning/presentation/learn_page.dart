import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../../home/application/dashboard.dart';
import '../application/learning_state.dart';
import '../data/course.dart';
import '../data/learning_repository.dart';

/// Semua level CEFR dengan course-nya.
class LearnPage extends ConsumerWidget {
  const LearnPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final current = ref.watch(dashboardProvider).value?.summary.currentLevel;

    return AsyncPage(
      title: context.t('Learn'),
      value: ref.watch(levelsProvider),
      onRetry: () => ref.invalidate(levelsProvider),
      builder: (levels) => PageScaffold(
        title: context.t('Learn'),
        onRefresh: () => ref.refresh(levelsProvider.future),
        spacing: 32,
        children: [
          LinkGroup(
            children: [
              ListTile(
                leading: const Icon(Icons.fact_check_outlined),
                title: Text(context.t('Tests')),
                trailing: const Icon(Icons.chevron_right),
                onTap: () => context.push('/assessments'),
              ),
              ListTile(
                leading: const Icon(Icons.rule),
                title: Text(context.t('All grammar topics')),
                trailing: const Icon(Icons.chevron_right),
                onTap: () => context.push('/grammar'),
              ),
            ],
          ),
          for (final level in levels) _LevelSection(level, isCurrent: level.code == current),
        ],
      ),
    );
  }
}

class _LevelSection extends ConsumerWidget {
  const _LevelSection(this.level, {required this.isCurrent});

  final Level level;
  final bool isCurrent;

  @override
  Widget build(BuildContext context, WidgetRef ref) => Section(
    title: '${level.code} · ${level.name}',
    trailing: isCurrent
        ? Panel(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
            child: Text(context.t('Your level'), style: context.texts.labelMedium),
          )
        : ActionButton(
            label: context.t('Set as my level'),
            style: ActionStyle.text,
            onPressed: () async {
              await ref.read(learningRepositoryProvider).chooseLevel(level.code);
              ref.read(studyVersionProvider.notifier).bump();
            },
          ),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 12,
      children: [
        Muted(level.focus),
        if (level.courses.isEmpty)
          Muted(context.t('Courses for this level are being prepared.'), style: context.texts.bodySmall)
        else
          LinkGroup(children: [for (final course in level.courses) CourseTile(course)]),
      ],
    ),
  );
}

class CourseTile extends StatelessWidget {
  const CourseTile(this.course, {super.key});

  final Course course;

  @override
  Widget build(BuildContext context) {
    final progress = course.progress;

    return InkWell(
      onTap: () => context.push('/courses/${course.id}'),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 6,
          children: [
            Row(
              children: [
                Expanded(child: Text(course.title, style: context.texts.titleMedium)),
                if (course.isPremium) Muted(context.t('Paid plan'), style: context.texts.labelMedium),
              ],
            ),
            if (course.description != null) Muted(course.description!),
            if (progress != null) ...[
              const SizedBox(height: 2),
              PercentBar(percent: progress.percent, label: context.t('Progress')),
            ],
            Muted(
              progress == null
                  ? context.t(':count lessons', {'count': course.lessonCount})
                  : context.t(':completed of :total lessons', {
                      'completed': progress.completed,
                      'total': progress.total,
                    }),
              style: context.texts.bodySmall,
            ),
          ],
        ),
      ),
    );
  }
}
