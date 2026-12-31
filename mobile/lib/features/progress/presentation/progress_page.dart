import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/mascot.dart';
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
      band: _xpLevel(context, data.rewards),
      spacing: 36,
      children: [
        LinkCard(
          leading: const ToneBadge(icon: Icons.bar_chart),
          title: context.t('Analytics'),
          detail: context.t('Study time per day and your scores'),
          onTap: () => context.push('/analytics'),
        ),
        Section(
          title: context.t('Achievements'),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            spacing: 24,
            children: [
              for (final (i, item) in data.achievements.indexed)
                ToneScope(tone: Tone.at(i), child: _AchievementRow(item)),
            ],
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
              ? EmptyNote(
                  context.t('You have not started a course yet.'),
                  action: context.t('Choose a course'),
                  onAction: () => context.go('/learn'),
                )
              : Column(spacing: 14, children: [for (final course in data.courses) CourseTile(course)]),
        ),
        Section(title: context.t('Recent activity'), child: ActivityList(data.activities)),
      ],
    ),
  );

  Band _xpLevel(BuildContext context, Rewards rewards) {
    final title = context.t('XP level :level', {'level': rewards.level});

    return Band(
      heading: title,
      lead: [
        context.t(':count XP', {'count': context.number(rewards.xp)}),
        if (rewards.xpToday > 0)
          context.t('(:count today)', {'count': '+${context.number(rewards.xpToday)}'}),
      ].join(' '),
      mood: rewards.xpToday > 0 ? Mood.happy : Mood.idle,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: 8,
        children: [
          PercentBar(percent: rewards.percent, label: title, isOnBand: true),
          Text(
            context.t(':count XP to level :level', {
              'count': context.number(rewards.nextLevelAt - rewards.xp),
              'level': rewards.level + 1,
            }),
          ),
        ],
      ),
    );
  }
}

class _AchievementRow extends StatelessWidget {
  const _AchievementRow(this.item);

  final Achievement item;

  /// Nama gambar dari server.
  static const _icons = {
    'book': Icons.menu_book,
    'speech': Icons.chat_bubble,
    'flame': Icons.local_fire_department,
    'words': Icons.spellcheck,
    'grammar': Icons.translate,
    'pencil': Icons.edit,
    'check': Icons.check_circle,
    'graduation': Icons.school,
    'trophy': Icons.emoji_events,
  };

  @override
  Widget build(BuildContext context) {
    final isEarned = item.earnedAt != null;

    return MergeSemantics(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        spacing: 16,
        children: [
          SizedBox.square(
            dimension: 64,
            child: DecoratedBox(
              decoration: ShapeDecoration(
                color: isEarned ? context.tone().bright : context.colors.surfaceContainerHighest,
                // Lencana bergerigi, seperti stempel guru.
                shape: const StarBorder(
                  points: 12,
                  innerRadiusRatio: 0.86,
                  pointRounding: 0.35,
                  valleyRounding: 0.2,
                ),
              ),
              child: Icon(
                _icons[item.icon] ?? Icons.emoji_events,
                size: 28,
                color: isEarned ? ink : context.muted,
              ),
            ),
          ),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 4,
              children: [
                Row(
                  spacing: 12,
                  children: [
                    Expanded(child: Text(item.name, style: context.texts.titleMedium)),
                    if (item.xp > 0)
                      Text(
                        '+${context.number(item.xp)} XP',
                        style: context.texts.titleSmall?.copyWith(color: context.tone().strong),
                      ),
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
