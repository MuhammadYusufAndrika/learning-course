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
    builder: (course) => PageScaffold(
      onRefresh: () => ref.refresh(courseProvider(id).future),
      spacing: 28,
      children: [
        _header(context, course),
        if (course.objectives.isNotEmpty)
          Section(title: context.t('What you will be able to do'), child: Bullets(course.objectives)),
        for (final module in course.modules)
          Section(
            title: module.title,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 12,
              children: [
                if (module.description != null) Muted(module.description!),
                LinkGroup(
                  children: [
                    for (final (i, lesson) in module.lessons.indexed) LessonTile(lesson, number: i + 1),
                  ],
                ),
              ],
            ),
          ),
      ],
    ),
  );

  Widget _header(BuildContext context, Course course) {
    final Course(:progress, nextLesson: next) = course;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 8,
      children: [
        if (course.level != null)
          Text(course.level!, style: context.texts.titleSmall?.copyWith(color: context.colors.primary)),
        Text(course.title, style: context.texts.headlineSmall?.copyWith(fontWeight: FontWeight.w600)),
        if (course.description != null) Muted(course.description!),
        if (progress != null) ...[
          const SizedBox(height: 4),
          PercentBar(percent: progress.percent, label: context.t('Progress')),
          Text(
            context.t(':completed of :total lessons', {
              'completed': progress.completed,
              'total': progress.total,
            }),
            style: context.texts.bodySmall,
          ),
        ],
        if (next != null) ...[
          const SizedBox(height: 8),
          FilledButton(
            onPressed: () => context.push('/lessons/${next.id}'),
            child: Text(
              context.t((progress?.completed ?? 0) > 0 ? 'Continue: :title' : 'Start with: :title', {
                'title': next.title,
              }),
              textAlign: TextAlign.center,
            ),
          ),
        ],
      ],
    );
  }
}

class Bullets extends StatelessWidget {
  const Bullets(this.lines, {super.key});

  final List<String> lines;

  @override
  Widget build(BuildContext context) => Column(
    spacing: 4,
    children: [
      for (final line in lines)
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const SizedBox(width: 20, child: Text('•')),
            Expanded(child: Text(line)),
          ],
        ),
    ],
  );
}
