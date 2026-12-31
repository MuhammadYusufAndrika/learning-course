import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../../home/application/dashboard.dart';
import '../application/word_list.dart';
import 'word_tile.dart';

const _levels = ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'];

class VocabularyPage extends ConsumerStatefulWidget {
  const VocabularyPage({super.key});

  @override
  ConsumerState<VocabularyPage> createState() => _VocabularyPageState();
}

class _VocabularyPageState extends ConsumerState<VocabularyPage> {
  Timer? _typing;

  @override
  void dispose() {
    _typing?.cancel();
    super.dispose();
  }

  void _search(String text) {
    _typing?.cancel();
    _typing = Timer(
      const Duration(milliseconds: 400),
      () => ref.read(wordFilterProvider.notifier).change(search: text.trim()),
    );
  }

  @override
  Widget build(BuildContext context) {
    final filter = ref.watch(wordFilterProvider);
    final words = ref.watch(wordListProvider);
    final stats = ref.watch(dashboardProvider).value?.words;
    final due = stats?.due ?? 0;
    final change = ref.read(wordFilterProvider.notifier).change;

    return PageScaffold(
      title: context.t('Vocabulary'),
      band: Band(
        lead: context.t('A few cards a day keep the words with you.'),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          spacing: 10,
          children: [
            Expanded(
              child: FilledButton(
                style: AppTheme.onTone,
                onPressed: due == 0 ? null : () => context.push('/cards/review'),
                child: Text(
                  due == 0 ? context.t('Nothing to review') : context.t('Review (:count)', {'count': due}),
                  textAlign: TextAlign.center,
                ),
              ),
            ),
            Expanded(
              child: FilledButton(
                style: AppTheme.paper,
                onPressed: () => context.push('/cards/practice'),
                child: Text(context.t('Random practice'), textAlign: TextAlign.center),
              ),
            ),
          ],
        ),
      ),
      onEnd: ref.read(wordListProvider.notifier).loadMore,
      onRefresh: () {
        ref.invalidate(wordMarksProvider);

        return ref.refresh(wordListProvider.future);
      },
      spacing: 0,
      children: [
        TextField(
          onChanged: _search,
          textInputAction: TextInputAction.search,
          decoration: InputDecoration(
            prefixIcon: const Icon(Icons.search),
            hintText: context.t('Search German or Indonesian'),
          ),
        ),
        const SizedBox(height: 14),
        _ChipRow(
          selected: filter.list,
          onSelected: (list) => change(list: list),
          choices: [
            ('', context.t('All words')),
            ('learned', context.t('Learned (:count)', {'count': stats?.learned ?? 0})),
            ('saved', context.t('Saved (:count)', {'count': stats?.saved ?? 0})),
            ('favorite', context.t('Favourites')),
          ],
        ),
        const SizedBox(height: 10),
        _ChipRow(
          selected: filter.level,
          onSelected: (level) => change(level: level),
          choices: [('', context.t('All levels')), for (final level in _levels) (level, level)],
        ),
        const SizedBox(height: 12),
        ...switch (words) {
          AsyncValue(hasValue: true, :final requireValue) when requireValue.items.isEmpty => [
            EmptyNote(
              context.t(switch (filter.list) {
                'learned' => 'Words from lessons you finish appear here.',
                '' => 'No words match this search.',
                _ => 'No words in this list yet.',
              }),
            ),
          ],
          AsyncValue(hasValue: true, :final requireValue) => [
            for (final word in requireValue.items) WordTile(word, key: ValueKey(word.id)),
            if (requireValue.nextCursor != null)
              const Padding(
                padding: EdgeInsets.all(24),
                child: Center(child: CircularProgressIndicator()),
              ),
          ],
          AsyncValue(hasError: true, :final error) => [
            FailureView(error: error!, onRetry: () => ref.invalidate(wordListProvider)),
          ],
          _ => const [
            Padding(
              padding: EdgeInsets.all(48),
              child: Center(child: CircularProgressIndicator()),
            ),
          ],
        },
      ],
    );
  }
}

/// Pilihan yang bisa digeser ke samping jika tidak muat.
class _ChipRow extends StatelessWidget {
  const _ChipRow({required this.choices, required this.selected, required this.onSelected});

  final List<(String value, String label)> choices;
  final String selected;
  final ValueChanged<String> onSelected;

  @override
  Widget build(BuildContext context) => SingleChildScrollView(
    scrollDirection: Axis.horizontal,
    clipBehavior: Clip.none,
    child: Row(
      spacing: 8,
      children: [
        for (final (value, label) in choices)
          ChoiceChip(label: Text(label), selected: selected == value, onSelected: (_) => onSelected(value)),
      ],
    ),
  );
}
