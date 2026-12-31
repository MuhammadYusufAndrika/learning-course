import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/press.dart';
import '../../home/application/dashboard.dart';
import '../application/learning_state.dart';
import '../data/course.dart';
import '../data/learning_repository.dart';
import 'level_stairs.dart';

/// Tangga level CEFR, dengan course dari level yang dipilih.
class LearnPage extends ConsumerStatefulWidget {
  const LearnPage({super.key});

  @override
  ConsumerState<LearnPage> createState() => _LearnPageState();
}

class _LearnPageState extends ConsumerState<LearnPage> {
  String? _chosen;

  @override
  Widget build(BuildContext context) {
    final current = ref.watch(dashboardProvider).value?.summary.currentLevel;

    return AsyncPage(
      title: context.t('Learn'),
      value: ref.watch(levelsProvider),
      onRetry: () => ref.invalidate(levelsProvider),
      builder: (levels) {
        final level =
            levels.where((item) => item.code == (_chosen ?? current)).firstOrNull ?? levels.firstOrNull;

        return PageScaffold(
          title: context.t('Learn'),
          band: Band(
            lead: context.t('Tap a step to see its courses.'),
            child: level == null
                ? null
                : LevelStairs(
                    levels: levels,
                    selected: level.code,
                    onSelected: (code) => setState(() => _chosen = code),
                  ),
          ),
          onRefresh: () => ref.refresh(levelsProvider.future),
          spacing: 32,
          children: [
            if (level != null)
              AnimatedSwitcher(
                duration: Duration(milliseconds: context.hasMotion ? 220 : 0),
                layoutBuilder: (current, _) => current!,
                child: _LevelCourses(level, key: ValueKey(level.code), isCurrent: level.code == current),
              ),
            Section(
              title: context.t('More ways to practise'),
              child: Column(
                spacing: 12,
                children: [
                  LinkCard(
                    leading: const ToneBadge(icon: Icons.fact_check, tone: Tone.lilac),
                    title: context.t('Tests'),
                    detail: context.t('Find your level or check what you learned'),
                    onTap: () => context.push('/assessments'),
                  ),
                  LinkCard(
                    leading: const ToneBadge(icon: Icons.spellcheck, tone: Tone.peach),
                    title: context.t('All grammar topics'),
                    detail: context.t('One short page per topic, with examples to hear.'),
                    onTap: () => context.push('/grammar'),
                  ),
                ],
              ),
            ),
          ],
        );
      },
    );
  }
}

class _LevelCourses extends ConsumerWidget {
  const _LevelCourses(this.level, {super.key, required this.isCurrent});

  final Level level;
  final bool isCurrent;

  @override
  Widget build(BuildContext context, WidgetRef ref) => ToneScope(
    tone: Tone.ofLevel(level.code),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 14,
      children: [
        Wrap(
          alignment: WrapAlignment.spaceBetween,
          crossAxisAlignment: WrapCrossAlignment.center,
          spacing: 12,
          children: [
            Semantics(
              header: true,
              child: Text('${level.code} · ${level.name}', style: context.texts.headlineSmall),
            ),
            if (isCurrent)
              Builder(
                builder: (context) => Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                  decoration: BoxDecoration(
                    color: context.tone().bright,
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Text(
                    context.t('Your level'),
                    style: context.texts.labelMedium?.copyWith(color: ink),
                  ),
                ),
              )
            else
              ActionButton(
                label: context.t('Set as my level'),
                style: ActionStyle.text,
                onPressed: () async {
                  await ref.read(learningRepositoryProvider).chooseLevel(level.code);
                  ref.read(studyVersionProvider.notifier).bump();
                },
              ),
          ],
        ),
        Muted(level.focus),
        if (level.courses.isEmpty)
          EmptyNote(context.t('There is no :level course yet.', {'level': level.code}))
        else
          for (final course in level.courses) CourseTile(course),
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

    return ToneScope(
      tone: Tone.ofLevel(course.level),
      child: Builder(
        builder: (context) => PressCard(
          color: context.tone().bright,
          radius: 28,
          padding: const EdgeInsets.fromLTRB(20, 18, 20, 18),
          onTap: () => context.push('/courses/${course.id}'),
          child: DefaultTextStyle.merge(
            style: const TextStyle(color: ink),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 8,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  spacing: 12,
                  children: [
                    Expanded(
                      child: Text(course.title, style: context.texts.headlineSmall?.copyWith(color: ink)),
                    ),
                    if (course.isPremium)
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: Text(
                          context.t('Paid plan'),
                          style: context.texts.labelMedium?.copyWith(color: ink),
                        ),
                      ),
                  ],
                ),
                if (course.description != null) Text(course.description!),
                if (progress != null) ...[
                  const SizedBox(height: 2),
                  PercentBar(percent: progress.percent, label: context.t('Progress'), isOnBand: true),
                ],
                Text(
                  progress == null
                      ? context.t(':count lessons', {'count': course.lessonCount})
                      : context.t(':completed of :total lessons', {
                          'completed': progress.completed,
                          'total': progress.total,
                        }),
                  style: context.texts.titleSmall?.copyWith(color: ink),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
