import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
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
    final change = ref.read(wordFilterProvider.notifier).change;

    return PageScaffold(
      title: context.t('Vocabulary'),
      onEnd: ref.read(wordListProvider.notifier).loadMore,
      onRefresh: () {
        ref.invalidate(wordMarksProvider);

        return ref.refresh(wordListProvider.future);
      },
      spacing: 0,
      children: [
        Row(
          spacing: 8,
          children: [
            Expanded(
              child: FilledButton(
                onPressed: (stats?.due ?? 0) == 0 ? null : () => context.push('/cards/review'),
                child: Text(context.t('Review (:count)', {'count': stats?.due ?? 0})),
              ),
            ),
            Expanded(
              child: OutlinedButton(
                onPressed: () => context.push('/cards/practice'),
                child: Text(context.t('Random practice'), textAlign: TextAlign.center),
              ),
            ),
          ],
        ),
        const SizedBox(height: 16),
        TextField(
          onChanged: _search,
          textInputAction: TextInputAction.search,
          decoration: InputDecoration(
            prefixIcon: const Icon(Icons.search),
            hintText: context.t('Search German or Indonesian'),
          ),
        ),
        const SizedBox(height: 8),
        Wrap(
          spacing: 8,
          crossAxisAlignment: WrapCrossAlignment.center,
          children: [
            for (final (value, label) in [
              ('', context.t('All words')),
              ('learned', context.t('Learned (:count)', {'count': stats?.learned ?? 0})),
              ('saved', context.t('Saved (:count)', {'count': stats?.saved ?? 0})),
              ('favorite', context.t('Favourites')),
            ])
              ChoiceChip(
                label: Text(label),
                selected: filter.list == value,
                onSelected: (_) => change(list: value),
              ),
            DropdownButton<String>(
              value: filter.level,
              underline: const SizedBox.shrink(),
              onChanged: (level) => change(level: level),
              items: [
                DropdownMenuItem(value: '', child: Text(context.t('All levels'))),
                for (final level in _levels) DropdownMenuItem(value: level, child: Text(level)),
              ],
            ),
          ],
        ),
        const SizedBox(height: 8),
        ...switch (words) {
          AsyncValue(hasValue: true, :final requireValue) when requireValue.items.isEmpty => [
            Muted(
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
