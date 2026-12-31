import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../../learning/presentation/learn_page.dart';
import '../application/progress_state.dart';
import '../data/progress.dart';
import 'activity_list.dart';

class ProgressPage extends ConsumerWidget {
  const ProgressPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) => AsyncPage(
    title: context.t('Progress'),
    value: ref.watch(progressProvider),
    onRetry: () => ref.invalidate(progressProvider),
    builder: (data) => PageScaffold(
      title: context.t('Progress'),
      onRefresh: () => ref.refresh(progressProvider.future),
      spacing: 32,
      children: [
        _XpLevel(data.rewards),
        LinkGroup(
          children: [
            ListTile(
              leading: const Icon(Icons.bar_chart),
              title: Text(context.t('Analytics')),
              subtitle: Text(context.t('Study time per day and your scores')),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => context.push('/analytics'),
            ),
          ],
        ),
        Section(
          title: context.t('Achievements'),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            spacing: 20,
            children: [for (final item in data.achievements) _AchievementRow(item)],
          ),
        ),
        FactList([
          (context.t('Total study time'), context.duration(data.summary.secondsTotal)),
          (context.t('Days in a row'), '${data.summary.streakDays}'),
          (context.t('Longest streak'), '${data.rewards.longestStreakDays}'),
          (context.t('Lessons finished'), '${data.summary.lessonsCompleted}'),
          (context.t('Exercises finished'), '${data.exercisesCompleted}'),
          (
            context.t('Average exercise score'),
            data.averagePercent == null ? '-' : '${data.averagePercent}%',
          ),
          (context.t('Tests passed'), '${data.testsPassed}'),
          (context.t('Words learned'), '${data.words.learned}'),
          (context.t('Words you know well'), '${data.words.mastered}'),
        ]),
        Section(
          title: context.t('Courses'),
          child: data.courses.isEmpty
              ? Muted(context.t('You have not started a course yet.'))
              : LinkGroup(children: [for (final course in data.courses) CourseTile(course)]),
        ),
        Section(title: context.t('Recent activity'), child: ActivityList(data.activities)),
      ],
    ),
  );
}

class _XpLevel extends StatelessWidget {
  const _XpLevel(this.rewards);

  final Rewards rewards;

  @override
  Widget build(BuildContext context) {
    final title = context.t('XP level :level', {'level': rewards.level});

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 8,
      children: [
        Wrap(
          alignment: WrapAlignment.spaceBetween,
          crossAxisAlignment: WrapCrossAlignment.end,
          spacing: 16,
          children: [
            Text(title, style: context.texts.titleLarge?.copyWith(fontWeight: FontWeight.w600)),
            Text(
              [
                context.t(':count XP', {'count': context.number(rewards.xp)}),
                if (rewards.xpToday > 0)
                  context.t('(:count today)', {'count': '+${context.number(rewards.xpToday)}'}),
              ].join(' '),
            ),
          ],
        ),
        PercentBar(percent: rewards.percent, label: title),
        Muted(
          context.t(':count XP to level :level', {
            'count': context.number(rewards.nextLevelAt - rewards.xp),
            'level': rewards.level + 1,
          }),
          style: context.texts.bodySmall,
        ),
      ],
    );
  }
}

class _AchievementRow extends StatelessWidget {
  const _AchievementRow(this.item);

  final Achievement item;

  /// Nama gambar dari server.
  static const _icons = {
    'book': Icons.menu_book,
    'speech': Icons.chat_bubble_outline,
    'flame': Icons.local_fire_department,
    'words': Icons.spellcheck,
    'grammar': Icons.translate,
    'pencil': Icons.edit_outlined,
    'check': Icons.check_circle_outline,
    'graduation': Icons.school_outlined,
    'trophy': Icons.emoji_events_outlined,
  };

  @override
  Widget build(BuildContext context) {
    final isEarned = item.earnedAt != null;

    return MergeSemantics(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        spacing: 16,
        children: [
          CircleAvatar(
            radius: 24,
            backgroundColor: isEarned ? context.colors.primary : context.colors.surfaceContainerHighest,
            foregroundColor: isEarned ? context.colors.onPrimary : context.words.muted,
            child: Icon(_icons[item.icon] ?? Icons.emoji_events_outlined),
          ),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 4,
              children: [
                Row(
                  spacing: 12,
                  children: [
                    Expanded(child: Text(item.name, style: context.texts.titleSmall)),
                    if (item.xp > 0) Muted('+${context.number(item.xp)} XP', style: context.texts.bodySmall),
                  ],
                ),
                Muted(item.description),
                if (isEarned)
                  Text(
                    context.t('Earned on :date', {'date': context.day(item.earnedAt)}),
                    style: context.texts.bodySmall,
                  )
                else
                  Row(
                    spacing: 12,
                    children: [
                      Expanded(
                        child: PercentBar(percent: item.percent, label: item.name),
                      ),
                      Text(
                        '${context.number(item.current)}/${context.number(item.target)}',
                        style: context.texts.bodySmall,
                      ),
                    ],
                  ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
