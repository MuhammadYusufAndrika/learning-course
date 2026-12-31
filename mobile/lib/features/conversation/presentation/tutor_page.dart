import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/labels.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../../home/application/dashboard.dart';
import '../../home/presentation/quota_note.dart';
import '../application/conversation_state.dart';
import '../data/conversation_repository.dart';
import 'consent_form.dart';
import 'conversation_widgets.dart';

const _levels = ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'];

class TutorPage extends ConsumerStatefulWidget {
  const TutorPage({super.key});

  @override
  ConsumerState<TutorPage> createState() => _TutorPageState();
}

class _TutorPageState extends ConsumerState<TutorPage> {
  bool _isEditingConsent = false;

  @override
  Widget build(BuildContext context) => AsyncPage(
    title: context.t('AI Tutor'),
    value: ref.watch(tutorDeskProvider),
    onRetry: () => ref.invalidate(tutorDeskProvider),
    builder: (desk) {
      final recent = ref.watch(conversationHistoryProvider).value?.items.take(3) ?? const [];
      final needsConsent = !desk.consent.voice || _isEditingConsent;

      return PageScaffold(
        title: context.t('AI Tutor'),
        onRefresh: () {
          ref.invalidate(conversationHistoryProvider);

          return ref.refresh(tutorDeskProvider.future);
        },
        spacing: 28,
        children: [
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            spacing: 4,
            children: [
              Text(context.t('Talk out loud, make mistakes, and get feedback at the end.')),
              QuotaNote(desk.quota),
              Muted(
                context.t('One conversation lasts up to :duration.', {
                  'duration': context.duration(desk.quota.maxSessionSeconds),
                }),
                style: context.texts.bodySmall,
              ),
            ],
          ),
          if (desk.runningId != null)
            Panel(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                spacing: 12,
                children: [
                  Text(context.t('A conversation is still open.')),
                  FilledButton(
                    onPressed: () => context.push('/conversations/${desk.runningId}'),
                    child: Text(context.t('Go there')),
                  ),
                ],
              ),
            ),
          if (desk.quota.availability != 'open')
            Panel(
              child: Text(
                desk.quota.availability == 'paused'
                    ? context.t('AI conversations are paused for now. Please try again later.')
                    : context.t('AI conversations are not set up yet.'),
              ),
            ),
          if (needsConsent)
            ConsentForm(consent: desk.consent, onSaved: () => setState(() => _isEditingConsent = false))
          else if (desk.tutors.isEmpty)
            Muted(context.t('No tutors are available yet.'))
          else
            _Choices(desk),
          if (recent.isNotEmpty)
            Section(
              title: context.t('Your last conversations'),
              trailing: TextButton(
                onPressed: () => context.push('/conversations'),
                child: Text(context.t('See all')),
              ),
              child: LinkGroup(children: [for (final item in recent) ConversationTile(item)]),
            ),
          if (!needsConsent)
            Row(
              children: [
                Expanded(
                  child: Muted(
                    desk.consent.transcript
                        ? context.t('The text of your conversations is kept.')
                        : context.t('The text of your conversations is deleted after the feedback.'),
                    style: context.texts.bodySmall,
                  ),
                ),
                TextButton(
                  onPressed: () => setState(() => _isEditingConsent = true),
                  child: Text(context.t('Change')),
                ),
              ],
            ),
        ],
      );
    },
  );
}

class _Choices extends ConsumerStatefulWidget {
  const _Choices(this.desk);

  final TutorDesk desk;

  @override
  ConsumerState<_Choices> createState() => _ChoicesState();
}

class _ChoicesState extends ConsumerState<_Choices> {
  String? _level;
  String? _tutorId;
  String _mode = 'guided';
  String? _scenarioId;

  @override
  Widget build(BuildContext context) {
    final desk = widget.desk;
    final level = _level ?? ref.watch(dashboardProvider).value?.summary.currentLevel ?? _levels.first;
    final tutor =
        desk.tutors.where((item) => item.id == _tutorId).firstOrNull ??
        desk.tutors.where((item) => item.recommendedLevels.contains(level)).firstOrNull ??
        desk.tutors.first;
    final fitting = desk.scenarios
        .where((item) => item.mode == _mode && item.levels.contains(level))
        .toList();
    final scenario = fitting.where((item) => item.id == _scenarioId).firstOrNull;
    final needsScenario = _mode != 'free' && scenario == null;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 24,
      children: [
        Section(
          title: context.t('Your level'),
          child: Wrap(
            spacing: 8,
            children: [
              for (final code in _levels)
                ChoiceChip(
                  label: Text(code),
                  selected: code == level,
                  onSelected: (_) => setState(() => _level = code),
                ),
            ],
          ),
        ),
        Section(
          title: context.t('Your tutor'),
          child: Column(
            spacing: 8,
            children: [
              for (final item in desk.tutors)
                _Option(
                  isSelected: item.id == tutor.id,
                  leading: TutorAvatar(item),
                  title: item.name,
                  text: item.description,
                  onTap: () => setState(() => _tutorId = item.id),
                ),
            ],
          ),
        ),
        Section(
          title: context.t('What do you want to practise?'),
          child: Column(
            spacing: 8,
            children: [
              for (final MapEntry(:key, value: (label, description)) in Labels.conversationModes.entries)
                _Option(
                  isSelected: key == _mode,
                  title: context.t(label),
                  text: context.t(description),
                  onTap: () => setState(() => _mode = key),
                ),
            ],
          ),
        ),
        if (_mode != 'free')
          Section(
            title: context.t(_mode == 'guided' ? 'Topic' : 'Scene'),
            child: fitting.isEmpty
                ? Muted(context.t('Nothing here for this level yet. Try another level or free talk.'))
                : Column(
                    spacing: 8,
                    children: [
                      for (final item in fitting)
                        _Option(
                          isSelected: item.id == scenario?.id,
                          title: item.title,
                          text: item.description,
                          onTap: () => setState(() => _scenarioId = item.id),
                        ),
                    ],
                  ),
          ),
        Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 8,
          children: [
            ActionButton(
              label: context.t('Continue'),
              onPressed: !desk.canStart || needsScenario
                  ? null
                  : () async {
                      final conversation = await ref
                          .read(conversationRepositoryProvider)
                          .create(tutorId: tutor.id, level: level, mode: _mode, scenarioId: scenario?.id);

                      if (context.mounted) {
                        await context.push('/conversations/${conversation.id}');
                      }
                    },
            ),
            Muted(
              context.t(
                !desk.quota.needsVerification && !desk.hasEnoughTime
                    ? 'Your AI minutes are not enough to start a conversation.'
                    : desk.canStart && needsScenario
                    ? (_mode == 'guided' ? 'Choose a topic first.' : 'Choose a scene first.')
                    : 'Time counts per second while you are connected. A failed connection is not counted.',
              ),
              style: context.texts.bodySmall,
            ),
          ],
        ),
      ],
    );
  }
}

class _Option extends StatelessWidget {
  const _Option({
    required this.isSelected,
    required this.title,
    required this.text,
    required this.onTap,
    this.leading,
  });

  final bool isSelected;
  final String title;
  final String text;
  final VoidCallback onTap;
  final Widget? leading;

  @override
  Widget build(BuildContext context) => Semantics(
    inMutuallyExclusiveGroup: true,
    selected: isSelected,
    child: Material(
      color: isSelected ? context.colors.primaryContainer : Colors.transparent,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: BorderSide(color: isSelected ? context.colors.primary : context.colors.outlineVariant),
      ),
      clipBehavior: Clip.antiAlias,
      child: ListTile(
        leading: leading,
        title: Text(title, style: const TextStyle(fontWeight: FontWeight.w600)),
        subtitle: Text(text),
        trailing: isSelected ? Icon(Icons.check, color: context.colors.primary) : null,
        onTap: onTap,
      ),
    ),
  );
}
