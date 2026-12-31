import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/api/failure.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/flip_card.dart';
import '../../../core/widgets/german_voice.dart';
import '../../../core/widgets/letter_rain.dart';
import '../../../core/widgets/mascot.dart';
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

  Future<void> _review(Word word, {required bool isCorrect}) async {
    await ref.read(vocabularyRepositoryProvider).review(word.id, isCorrect: isCorrect);
    ref.read(studyVersionProvider.notifier).bump();
  }

  void _next({required bool isCorrect}) {
    if (mounted) {
      setState(() {
        _known += isCorrect ? 1 : 0;
        _position++;
        _isOpen = false;
      });
    }
  }

  Future<void> _answer(Word word, {required bool isCorrect}) async {
    await _review(word, isCorrect: isCorrect);
    _next(isCorrect: isCorrect);
  }

  /// Kartu yang digeser hanya hilang jika jawabannya tersimpan.
  Future<bool> _swipe(Word word, {required bool isCorrect}) async {
    try {
      await _review(word, isCorrect: isCorrect);

      return true;
    } on Failure catch (error) {
      if (mounted) {
        showFailure(context, error);
      }

      return false;
    }
  }

  void _flip() {
    HapticFeedback.selectionClick();
    setState(() => _isOpen = !_isOpen);
  }

  @override
  Widget build(BuildContext context) {
    final title = context.t(widget.isReview ? 'Review words' : 'Random practice');

    return AsyncPage(
      title: title,
      value: ref.watch(_cardsProvider(widget.isReview)),
      onRetry: () => ref.invalidate(_cardsProvider(widget.isReview)),
      builder: (cards) {
        final isDone = _position >= cards.length;

        return LetterRain(
          isOn: isDone && cards.isNotEmpty,
          child: isDone
              ? PageScaffold(title: title, band: _ending(cards.length), children: const [])
              : PageScaffold(title: title, children: _card(cards)),
        );
      },
    );
  }

  List<Widget> _card(List<Word> cards) {
    final word = cards[_position];

    return [
      Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: 8,
        children: [
          PercentBar(percent: (_position * 100 / cards.length).round(), label: context.t('Progress')),
          Text(
            context.t('Card :number of :total', {'number': _position + 1, 'total': cards.length}),
            style: context.texts.labelLarge?.copyWith(color: context.tone().strong),
          ),
        ],
      ),
      Dismissible(
        key: ValueKey(word.id),
        direction: _isOpen ? DismissDirection.horizontal : DismissDirection.none,
        background: const _SwipeHint(tone: Tone.mint, label: 'I knew it', isRight: false),
        secondaryBackground: const _SwipeHint(tone: Tone.coral, label: 'Not yet', isRight: true),
        confirmDismiss: (direction) => _swipe(word, isCorrect: direction == DismissDirection.startToEnd),
        onDismissed: (direction) => _next(isCorrect: direction == DismissDirection.startToEnd),
        resizeDuration: null,
        child: GestureDetector(
          onTap: _flip,
          child: FlipCard(
            isFlipped: _isOpen,
            front: _Face(
              children: [
                Text(
                  word.translation,
                  style: context.texts.headlineLarge?.copyWith(color: ink),
                  textAlign: TextAlign.center,
                ),
                Text(context.t('Say it in German, then flip the card'), textAlign: TextAlign.center),
              ],
            ),
            back: _Face(
              tone: Tone.ofArticle(word.article) ?? Tone.sun,
              children: [
                Semantics(
                  liveRegion: true,
                  child: Text(
                    word.withArticle,
                    locale: const Locale('de'),
                    textAlign: TextAlign.center,
                    style: context.texts.headlineLarge?.copyWith(color: ink),
                  ),
                ),
                SpeakButton(text: word.withArticle, audioUrl: word.audioUrl, color: ink),
                if (word.exampleGerman != null)
                  Text(
                    '${word.exampleGerman}\n${word.exampleTranslation ?? ''}',
                    textAlign: TextAlign.center,
                  ),
              ],
            ),
          ),
        ),
      ),
      if (_isOpen) ...[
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
        ),
        Muted(context.t('Or swipe the card: right if you knew it, left if not.')),
      ] else
        FilledButton(onPressed: _flip, child: Text(context.t('Show the German word'))),
    ];
  }

  Band _ending(int total) => Band(
    heading: context.t(total > 0 ? 'Well done!' : 'No cards for now'),
    lead: total > 0
        ? context.t('Done. You knew :known of :total words.', {'known': _known, 'total': total})
        : context.t(
            widget.isReview
                ? 'No words are due right now. Finish a lesson or save words to fill this list.'
                : 'Finish a lesson first, then practise its words here.',
          ),
    mood: total > 0 ? Mood.happy : Mood.think,
    child: FilledButton(
      style: AppTheme.onTone,
      onPressed: () => context.pop(),
      child: Text(context.t('Back to vocabulary')),
    ),
  );
}

/// Satu sisi kartu. Sisi belakangnya berwarna menurut artikel katanya.
class _Face extends StatelessWidget {
  const _Face({required this.children, this.tone});

  final List<Widget> children;
  final Tone? tone;

  @override
  Widget build(BuildContext context) => Panel(
    tone: tone,
    isBright: true,
    child: ConstrainedBox(
      constraints: const BoxConstraints(minHeight: 280, minWidth: double.infinity),
      child: Column(mainAxisAlignment: MainAxisAlignment.center, spacing: 14, children: children),
    ),
  );
}

/// Terlihat di belakang kartu yang sedang digeser.
class _SwipeHint extends StatelessWidget {
  const _SwipeHint({required this.tone, required this.label, required this.isRight});

  final Tone tone;
  final String label;
  final bool isRight;

  @override
  Widget build(BuildContext context) => Container(
    alignment: isRight ? Alignment.centerRight : Alignment.centerLeft,
    padding: const EdgeInsets.symmetric(horizontal: 24),
    decoration: BoxDecoration(color: context.tone(tone).soft, borderRadius: BorderRadius.circular(24)),
    child: Text(
      context.t(label),
      style: context.texts.titleLarge?.copyWith(color: context.tone(tone).strong),
    ),
  );
}
