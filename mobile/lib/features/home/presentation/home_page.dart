import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../../auth/application/auth_state.dart';
import '../../learning/data/course.dart';
import '../../learning/presentation/lesson_tile.dart';
import '../../notification/application/inbox.dart';
import '../../progress/presentation/activity_list.dart';
import '../application/dashboard.dart';
import 'quota_note.dart';

class HomePage extends ConsumerWidget {
  const HomePage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) => AsyncPage(
    title: context.t('Home'),
    value: ref.watch(dashboardProvider),
    onRetry: () => ref.invalidate(dashboardProvider),
    builder: (data) => PageScaffold(
      title: context.t('Hallo, :name', {'name': ref.watch(userProvider)?.name ?? ''}),
      actions: const [_InboxButton()],
      onRefresh: () async {
        await ref.read(authProvider.notifier).reload();
        ref.invalidate(unreadCountProvider);

        return ref.refresh(dashboardProvider.future);
      },
      children: [
        if (ref.watch(userProvider)?.isEmailVerified == false)
          Panel(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(context.t('Please confirm your email address, so you can recover your account.')),
                const ResendButton(),
              ],
            ),
          ),
        _NextLesson(data.nextLesson),
        _Today(data.summary),
        LinkGroup(
          children: [
            ListTile(
              leading: const Icon(Icons.mic_none),
              title: Text(context.t('Talk with an AI tutor')),
              subtitle: QuotaNote(data.quota, showsAction: false),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => context.go('/tutor'),
            ),
            if (data.rewards case final rewards?)
              ListTile(
                leading: const Icon(Icons.emoji_events_outlined),
                title: Text(context.t('XP level :level', {'level': rewards.level})),
                subtitle: Text(
                  [
                    context.t(':count XP', {'count': context.number(rewards.xp)}),
                    context.t(':count achievements', {'count': rewards.achievementsEarned}),
                  ].join(' · '),
                ),
                trailing: const Icon(Icons.chevron_right),
                onTap: () => context.push('/progress'),
              ),
            if (data.words.due > 0)
              ListTile(
                leading: const Icon(Icons.style_outlined),
                title: Text(context.t(':count words are ready for review', {'count': data.words.due})),
                trailing: const Icon(Icons.chevron_right),
                onTap: () => context.push('/cards/review'),
              ),
          ],
        ),
        if (data.recommended.isNotEmpty)
          Section(
            title: context.t(data.nextLesson == null ? 'Good lessons to start with' : 'After that'),
            child: LinkGroup(
              children: [
                for (final (i, lesson) in data.recommended.indexed)
                  LessonTile(lesson, number: i + 1, showCourse: true),
              ],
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
                ListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text('${context.t('Latest test')}: $title'),
                  trailing: Text('${percent ?? 0}%'),
                  onTap: () => context.push('/assessment-attempts/$id'),
                ),
            ],
          ),
        ),
      ],
    ),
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
            child: const Icon(Icons.notifications_none),
          ),
        ),
      ),
    );
  }
}

class _NextLesson extends StatelessWidget {
  const _NextLesson(this.lesson);

  final LessonSummary? lesson;

  @override
  Widget build(BuildContext context) {
    final onColor = context.colors.onPrimary;

    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(color: context.colors.primary, borderRadius: BorderRadius.circular(16)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: 4,
        children: [
          Text(lesson?.courseTitle ?? context.t('No lesson in progress'), style: TextStyle(color: onColor)),
          Text(
            lesson?.title ?? context.t('Choose a course to begin'),
            style: context.texts.titleLarge?.copyWith(color: onColor, fontWeight: FontWeight.w600),
          ),
          const SizedBox(height: 12),
          FilledButton(
            style: FilledButton.styleFrom(
              backgroundColor: context.colors.surface,
              foregroundColor: context.colors.onSurface,
            ),
            onPressed: () => lesson == null ? context.go('/learn') : context.push('/lessons/${lesson!.id}'),
            child: Text(context.t(lesson == null ? 'See courses' : 'Continue learning')),
          ),
        ],
      ),
    );
  }
}

class _Today extends StatelessWidget {
  const _Today(this.summary);

  final StudySummary summary;

  @override
  Widget build(BuildContext context) {
    final goal = summary.dailyGoalMinutes * 60;
    final strong = context.texts.titleLarge?.copyWith(fontWeight: FontWeight.w600);

    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      spacing: 20,
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            spacing: 4,
            children: [
              Muted(context.t('Studied today')),
              Text(context.duration(summary.secondsToday), style: strong),
              PercentBar(
                percent: (summary.secondsToday * 100 ~/ goal).clamp(0, 100),
                label: context.t('Daily goal'),
              ),
              Muted(
                context.t('Goal: :count min', {'count': summary.dailyGoalMinutes}),
                style: context.texts.bodySmall,
              ),
            ],
          ),
        ),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            spacing: 4,
            children: [
              Muted(context.t('Days in a row')),
              Row(
                spacing: 4,
                children: [
                  Text('${summary.streakDays}', style: strong),
                  if (summary.streakDays > 0) Icon(Icons.local_fire_department, color: context.words.die),
                ],
              ),
              Muted(
                summary.currentLevel == null
                    ? context.t('No level chosen yet')
                    : context.t('Level :level', {'level': summary.currentLevel!}),
                style: context.texts.bodySmall,
              ),
            ],
          ),
        ),
      ],
    );
  }
}
