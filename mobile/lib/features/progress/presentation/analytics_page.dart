import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/labels.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/mascot.dart';
import '../application/progress_state.dart';
import '../data/progress.dart';
import 'study_chart.dart';

class AnalyticsPage extends ConsumerWidget {
  const AnalyticsPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) => AsyncPage(
    title: context.t('Analytics'),
    value: ref.watch(analyticsProvider),
    onRetry: () => ref.invalidate(analyticsProvider),
    builder: (data) => PageScaffold(
      title: context.t('Analytics'),
      onRefresh: () => ref.refresh(analyticsProvider.future),
      band: Band(lead: context.t('See when you study and what to practise next.'), mood: Mood.think),
      spacing: 36,
      children: [
        if (data.ranges.length > 1)
          SegmentedButton<int>(
            showSelectedIcon: false,
            segments: [
              for (final days in data.ranges)
                ButtonSegment(value: days, label: Text(context.t(':count days', {'count': days}))),
            ],
            selected: {ref.watch(analyticsRangeProvider) ?? data.range},
            onSelectionChanged: (days) => ref.read(analyticsRangeProvider.notifier).choose(days.first),
          )
        else
          Muted(context.t('The last 7 days')),
        Section(
          title: context.t('Study time per day'),
          child: StudyChart(key: ValueKey(data.range), days: data.days, goalSeconds: data.goalSeconds),
        ),
        _Totals(data),
        if (data.details case final details?) ..._details(context, details) else const _Upgrade(),
      ],
    ),
  );

  List<Widget> _details(BuildContext context, AnalyticsDetails details) {
    String times(int count) => context.t('(:count times)', {'count': count});
    final mostWords = details.boxes.fold(1, (most, count) => count > most ? count : most);

    return [
      _ScoreSection(
        title: 'Grammar',
        note: 'Exercises with the lowest average come first. Open one to practice it again.',
        empty: 'Do a grammar exercise to see what you should practice.',
        rows: [
          for (final row in details.grammar)
            _ScoreRow(
              label: row.title,
              percent: row.percent,
              value: '${row.percent}% ${times(row.attempts)}',
              onTap: () => context.push('/exercises/${row.id}'),
            ),
        ],
      ),
      _ScoreSection(
        title: 'Average score by kind of exercise',
        empty: 'No exercises in this period.',
        rows: [
          for (final row in details.exerciseTypes)
            _ScoreRow(
              label: context.t(Labels.exerciseTypes[row.type] ?? row.type),
              percent: row.percent,
              value: '${row.percent}% ${times(row.attempts)}',
            ),
        ],
      ),
      _ScoreSection(
        title: 'Speaking with the AI tutor',
        note: 'Average scores out of 100.',
        empty: 'Talk with the AI tutor to get scores here.',
        rows: [
          for (final MapEntry(key: skill, value: score) in details.skills.entries)
            _ScoreRow(label: context.t(Labels.skills[skill] ?? skill), percent: score, value: '$score'),
        ],
      ),
      _ScoreSection(
        title: 'Vocabulary',
        note: 'Your review cards. A word moves down each time you know it on its review day.',
        empty: 'Finish a lesson with vocabulary to get review cards.',
        rows: [
          if (details.boxes.any((count) => count > 0))
            for (final (i, count) in details.boxes.indexed)
              _ScoreRow(
                label: context.t(Labels.vocabularyBoxes[i]),
                percent: count * 100 ~/ mostWords,
                value: context.t(':count words', {'count': count}),
              ),
        ],
      ),
      Section(
        title: context.t('Tests'),
        child: details.tests.isEmpty
            ? EmptyNote(context.t('No tests in this period.'))
            : LinkGroup(
                children: [
                  for (final row in details.tests)
                    ListTile(
                      title: Text(row.title),
                      subtitle: Text(context.day(row.at)),
                      trailing: Text('${row.percent}%', style: context.texts.titleMedium),
                      onTap: () => context.push('/assessment-attempts/${row.id}'),
                    ),
                ],
              ),
      ),
    ];
  }
}

class _Totals extends StatelessWidget {
  const _Totals(this.data);

  final Analytics data;

  @override
  Widget build(BuildContext context) {
    final totals = data.totals;
    final talked = totals['conversation_seconds'] ?? 0;

    return FactList([
      (context.t('Study time'), context.duration(totals['seconds'] ?? 0)),
      (
        context.t('Days with activity'),
        context.t(':count of :total', {'count': totals['active_days'] ?? 0, 'total': data.range}),
      ),
      (context.t('Lessons finished'), '${totals['lessons'] ?? 0}'),
      (context.t('Exercises finished'), '${totals['exercises'] ?? 0}'),
      (context.t('Tests taken'), '${totals['assessments'] ?? 0}'),
      (
        context.t('Conversations with the AI tutor'),
        ['${totals['conversations'] ?? 0}', if (talked > 0) '(${context.duration(talked)})'].join(' '),
      ),
    ]);
  }
}

class _ScoreSection extends StatelessWidget {
  const _ScoreSection({required this.title, this.note, required this.empty, required this.rows});

  final String title;
  final String? note;
  final String empty;
  final List<Widget> rows;

  @override
  Widget build(BuildContext context) => Section(
    title: context.t(title),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 8,
      children: [
        if (rows.isEmpty) EmptyNote(context.t(empty)) else if (note != null) Muted(context.t(note!)),
        ...rows,
      ],
    ),
  );
}

class _ScoreRow extends StatelessWidget {
  const _ScoreRow({required this.label, required this.percent, required this.value, this.onTap});

  final String label;
  final int percent;
  final String value;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) => MergeSemantics(
    child: InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(8),
      child: ConstrainedBox(
        constraints: const BoxConstraints(minHeight: 48),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          mainAxisAlignment: MainAxisAlignment.center,
          mainAxisSize: MainAxisSize.min,
          spacing: 6,
          children: [
            Row(
              spacing: 12,
              children: [
                Expanded(
                  child: Text(
                    label,
                    style: onTap == null
                        ? null
                        : TextStyle(color: context.colors.primary, fontWeight: FontWeight.w700),
                  ),
                ),
                Text(value, style: context.texts.titleMedium),
              ],
            ),
            ExcludeSemantics(
              child: PercentBar(percent: percent, label: label),
            ),
          ],
        ),
      ),
    ),
  );
}

class _Upgrade extends StatelessWidget {
  const _Upgrade();

  @override
  Widget build(BuildContext context) => Panel(
    tone: Tone.lilac,
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 12,
      children: [
        Text(context.t('See what to practice next'), style: context.texts.titleLarge),
        Text(
          context.t(
            'Full analytics shows up to 90 days, your weakest grammar topics, scores for each kind of exercise and speaking skill, and how well you know your vocabulary.',
          ),
        ),
        FilledButton(
          onPressed: () => context.push('/profile/subscription'),
          child: Text(context.t('See plans')),
        ),
      ],
    ),
  );
}
