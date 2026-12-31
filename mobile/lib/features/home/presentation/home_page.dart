import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/mascot.dart';
import '../../../core/widgets/progress_ring.dart';
import '../../auth/application/auth_state.dart';
import '../../learning/data/course.dart';
import '../../learning/presentation/lesson_tile.dart';
import '../../notification/application/inbox.dart';
import '../../progress/presentation/activity_list.dart';
import '../application/dashboard.dart';
import 'article_game.dart';
import 'quota_note.dart';

class HomePage extends ConsumerWidget {
  const HomePage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) => AsyncPage(
    title: context.t('Home'),
    value: ref.watch(dashboardProvider),
    onRetry: () => ref.invalidate(dashboardProvider),
    builder: (data) {
      final next = data.nextLesson;
      final hasGoal = data.summary.secondsToday >= data.summary.dailyGoalMinutes * 60;

      return PageScaffold(
        title: context.t('Hallo, :name', {'name': ref.watch(userProvider)?.name ?? ''}),
        actions: const [_InboxButton()],
        band: Band(
          overline: next == null ? null : (next.courseTitle ?? context.t('Up next')),
          heading: next?.title ?? context.t('What do you want to learn today?'),
          mood: hasGoal ? Mood.happy : Mood.idle,
          child: FilledButton(
            style: AppTheme.onTone,
            onPressed: () => next == null ? context.go('/learn') : context.push('/lessons/${next.id}'),
            child: Text(context.t(next == null ? 'See courses' : 'Continue learning')),
          ),
        ),
        onRefresh: () async {
          await ref.read(authProvider.notifier).reload();
          ref.invalidate(unreadCountProvider);

          return ref.refresh(dashboardProvider.future);
        },
        spacing: 28,
        children: [
          if (ref.watch(userProvider)?.isEmailVerified == false)
            Panel(
              tone: Tone.sky,
              padding: const EdgeInsets.fromLTRB(20, 16, 20, 8),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(context.t('Please confirm your email address, so you can recover your account.')),
                  const ResendButton(),
                ],
              ),
            ),
          _Today(data.summary),
          const ArticleGame(),
          Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            spacing: 12,
            children: [
              _Shortcut(
                tone: Tone.coral,
                icon: Icons.graphic_eq,
                title: context.t('Talk with an AI tutor'),
                action: context.t('Start talking'),
                onTap: () => context.go('/tutor'),
                child: QuotaNote(data.quota, showsAction: false, isOnTone: true),
              ),
              if (data.words.due > 0)
                _Shortcut(
                  tone: Tone.mint,
                  icon: Icons.style,
                  title: context.t(':count words are ready for review', {'count': data.words.due}),
                  action: context.t('Review now'),
                  onTap: () => context.push('/cards/review'),
                  child: Text(context.t('A few cards a day keep the words with you.')),
                ),
              if (data.rewards case final rewards?)
                LinkCard(
                  leading: const ToneBadge(icon: Icons.emoji_events, tone: Tone.peach),
                  title: context.t('XP level :level', {'level': rewards.level}),
                  detail: [
                    context.t(':count XP', {'count': context.number(rewards.xp)}),
                    context.t(':count achievements', {'count': rewards.achievementsEarned}),
                  ].join(' · '),
                  onTap: () => context.push('/progress'),
                ),
            ],
          ),
          if (data.recommended.isNotEmpty)
            ToneScope(
              tone: Tone.sky,
              child: Section(
                title: context.t(next == null ? 'Good lessons to start with' : 'After that'),
                child: LessonList(data.recommended, showsCourse: true),
              ),
            ),
          Section(
            title: context.t('Recent activity'),
            trailing: TextButton(
              onPressed: () => context.push('/progress'),
              child: Text(context.t('Progress')),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 12,
              children: [
                ActivityList(data.activities),
                if (data.latestTest case (:final id, :final title, :final percent))
                  LinkCard(
                    leading: const ToneBadge(icon: Icons.fact_check, tone: Tone.lilac),
                    title: title,
                    detail: context.t('Latest test'),
                    trailing: Text('${percent ?? 0}%', style: context.texts.titleLarge),
                    onTap: () => context.push('/assessment-attempts/$id'),
                  ),
              ],
            ),
          ),
        ],
      );
    },
  );
}

class _InboxButton extends ConsumerWidget {
  const _InboxButton();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final unread = ref.watch(unreadCountProvider).value ?? 0;

    return IconButton(
      tooltip: context.t('Notifications'),
      onPressed: () => context.push('/notifications'),
      icon: Semantics(
        label: unread > 0 ? context.t(':count unread', {'count': unread}) : null,
        child: ExcludeSemantics(
          child: Badge.count(
            count: unread,
            isLabelVisible: unread > 0,
            backgroundColor: AppTheme.of(Brightness.light).colorScheme.error,
            textColor: Colors.white,
            child: const Icon(Icons.notifications),
          ),
        ),
      ),
    );
  }
}

/// Target hari ini dan hari belajar yang beruntun.
class _Today extends StatelessWidget {
  const _Today(this.summary);

  final StudySummary summary;

  @override
  Widget build(BuildContext context) {
    final percent = (summary.secondsToday * 100 ~/ (summary.dailyGoalMinutes * 60)).clamp(0, 100);
    final hasStreak = summary.streakDays > 0;

    return Row(
      spacing: 20,
      children: [
        ProgressRing(percent: percent, label: context.t('Daily goal')),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            spacing: 4,
            children: [
              Text(
                context.t(percent >= 100 ? 'Today’s goal reached' : 'Studied today'),
                style: context.texts.titleLarge,
              ),
              Muted(
                context.t(':time of :count min', {
                  'time': context.duration(summary.secondsToday),
                  'count': summary.dailyGoalMinutes,
                }),
              ),
              const SizedBox(height: 4),
              Container(
                padding: const EdgeInsets.fromLTRB(8, 5, 12, 5),
                decoration: BoxDecoration(
                  color: hasStreak ? context.tone(Tone.peach).bright : context.colors.surfaceContainer,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  spacing: 6,
                  children: [
                    Icon(Icons.local_fire_department, size: 20, color: hasStreak ? ink : context.muted),
                    Flexible(
                      child: Text(
                        hasStreak
                            ? context.t(':count-day streak', {'count': summary.streakDays})
                            : context.t('Study today to start a streak'),
                        style: context.texts.titleSmall?.copyWith(color: hasStreak ? ink : context.muted),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}

/// Bidang berwarna menuju satu kegiatan.
class _Shortcut extends StatelessWidget {
  const _Shortcut({
    required this.tone,
    required this.icon,
    required this.title,
    required this.action,
    required this.onTap,
    required this.child,
  });

  final Tone tone;
  final IconData icon;
  final String title;
  final String action;
  final VoidCallback onTap;
  final Widget child;

  @override
  Widget build(BuildContext context) => Panel(
    tone: tone,
    isBright: true,
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 14,
      children: [
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          spacing: 14,
          children: [
            Icon(icon, size: 34, color: ink),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                spacing: 2,
                children: [
                  Text(title, style: context.texts.titleLarge?.copyWith(color: ink)),
                  child,
                ],
              ),
            ),
          ],
        ),
        FilledButton(style: AppTheme.paper, onPressed: onTap, child: Text(action)),
      ],
    ),
  );
}
