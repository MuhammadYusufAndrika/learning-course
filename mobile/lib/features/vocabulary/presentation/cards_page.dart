import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/german_voice.dart';
import '../../learning/application/learning_state.dart';
import '../data/word.dart';

final _cardsProvider = FutureProvider.autoDispose.family<List<Word>, bool>(
  (ref, isReview) => ref.watch(vocabularyRepositoryProvider).cards(isReview: isReview),
);

/// Kartu kata. Artinya tampil dulu, supaya siswa mengingat kata Jerman beserta artikelnya.
class CardsPage extends ConsumerStatefulWidget {
  const CardsPage({super.key, required this.isReview});

  final bool isReview;

  @override
  ConsumerState<CardsPage> createState() => _CardsPageState();
}

class _CardsPageState extends ConsumerState<CardsPage> {
  int _position = 0;
  int _known = 0;
  bool _isOpen = false;

  Future<void> _answer(Word word, {required bool isCorrect}) async {
    await ref.read(vocabularyRepositoryProvider).review(word.id, isCorrect: isCorrect);
    ref.read(studyVersionProvider.notifier).bump();

    if (mounted) {
      setState(() {
        _known += isCorrect ? 1 : 0;
        _position++;
        _isOpen = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final title = context.t(widget.isReview ? 'Review words' : 'Random practice');

    return AsyncPage(
      title: title,
      value: ref.watch(_cardsProvider(widget.isReview)),
      onRetry: () => ref.invalidate(_cardsProvider(widget.isReview)),
      builder: (cards) => PageScaffold(
        title: title,
        children: _position < cards.length ? _card(cards) : _ending(cards.length),
      ),
    );
  }

  List<Widget> _card(List<Word> cards) {
    final word = cards[_position];

    return [
      PercentBar(percent: (_position * 100 / cards.length).round(), label: context.t('Progress')),
      Muted('${_position + 1} / ${cards.length}'),
      Container(
        constraints: const BoxConstraints(minHeight: 260),
        padding: const EdgeInsets.all(24),
        alignment: Alignment.center,
        decoration: BoxDecoration(
          border: Border.all(color: context.colors.outlineVariant),
          borderRadius: BorderRadius.circular(16),
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          spacing: 12,
          children: [
            Text(word.translation, style: context.texts.headlineSmall, textAlign: TextAlign.center),
            if (_isOpen) ...[
              Semantics(
                liveRegion: true,
                child: GermanWord(
                  german: word.german,
                  article: word.article,
                  style: context.texts.headlineMedium,
                ),
              ),
              SpeakButton(text: word.withArticle, audioUrl: word.audioUrl),
              if (word.exampleGerman != null)
                Text(
                  '${word.exampleGerman}\n${word.exampleTranslation ?? ''}',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: context.words.muted),
                ),
            ],
          ],
        ),
      ),
      if (_isOpen)
        Row(
          spacing: 12,
          children: [
            Expanded(
              child: ActionButton(
                key: ValueKey('no-${word.id}'),
                label: context.t('Not yet'),
                style: ActionStyle.outlined,
                onPressed: () => _answer(word, isCorrect: false),
              ),
            ),
            Expanded(
              child: ActionButton(
                key: ValueKey('yes-${word.id}'),
                label: context.t('I knew it'),
                onPressed: () => _answer(word, isCorrect: true),
              ),
            ),
          ],
        )
      else
        FilledButton(
          onPressed: () => setState(() => _isOpen = true),
          child: Text(context.t('Show the German word')),
        ),
    ];
  }

  List<Widget> _ending(int total) => [
    Text(
      total > 0
          ? context.t('Done. You knew :known of :total words.', {'known': _known, 'total': total})
          : context.t(
              widget.isReview
                  ? 'No words are due right now. Finish a lesson or save words to fill this list.'
                  : 'Finish a lesson first, then practise its words here.',
            ),
      style: context.texts.titleMedium,
    ),
    FilledButton(onPressed: () => context.pop(), child: Text(context.t('Back to vocabulary'))),
  ];
}
