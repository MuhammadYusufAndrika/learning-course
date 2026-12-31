import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../app/l10n.dart';
import '../../../app/labels.dart';
import '../../../app/theme.dart';
import '../../../core/api/failure.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/german_voice.dart';
import '../application/word_list.dart';
import '../data/word.dart';

class WordTile extends ConsumerStatefulWidget {
  const WordTile(this.word, {super.key, this.isCovered = false});

  final Word word;

  /// Artinya ditutup sampai baris ini diketuk.
  final bool isCovered;

  @override
  ConsumerState<WordTile> createState() => _WordTileState();
}

class _WordTileState extends ConsumerState<WordTile> {
  bool _isUncovered = false;

  @override
  void didUpdateWidget(WordTile old) {
    super.didUpdateWidget(old);

    if (old.isCovered != widget.isCovered) {
      _isUncovered = false;
    }
  }

  @override
  Widget build(BuildContext context) {
    final word = widget.word;
    final isCovered = widget.isCovered && !_isUncovered;
    final mark =
        ref.watch(wordMarksProvider.select((marks) => marks[word.id])) ??
        (isSaved: word.isSaved, isFavorite: word.isFavorite);

    Future<void> change(WordMark next) async {
      try {
        await ref.read(wordMarksProvider.notifier).change(word.id, from: mark, to: next);
      } on Failure catch (error) {
        if (context.mounted) {
          showFailure(context, error);
        }
      }
    }

    return Container(
      padding: const EdgeInsets.symmetric(vertical: 14),
      decoration: BoxDecoration(
        border: Border(bottom: BorderSide(color: context.colors.outlineVariant, width: 2)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              spacing: 2,
              children: [
                GermanWord(german: word.german, article: word.article),
                if (word.plural != null)
                  Muted(context.t('pl. :word', {'word': word.plural!}), style: context.texts.bodySmall),
                if (isCovered)
                  TextButton(
                    style: TextButton.styleFrom(padding: EdgeInsets.zero),
                    onPressed: () => setState(() => _isUncovered = true),
                    child: Text(context.t('Show the meaning')),
                  )
                else ...[
                  Text.rich(
                    TextSpan(
                      text: word.translation,
                      children: [
                        TextSpan(
                          text: '  ${context.t(Labels.partsOfSpeech[word.partOfSpeech] ?? '')}',
                          style: context.texts.bodySmall?.copyWith(color: context.muted),
                        ),
                      ],
                    ),
                  ),
                  if (word.exampleGerman != null)
                    Text.rich(
                      TextSpan(
                        style: context.texts.bodySmall,
                        children: [
                          TextSpan(text: '${word.exampleGerman} ', locale: const Locale('de')),
                          TextSpan(
                            text: word.exampleTranslation,
                            style: TextStyle(color: context.muted),
                          ),
                        ],
                      ),
                    ),
                ],
              ],
            ),
          ),
          SpeakButton(text: word.withArticle, audioUrl: word.audioUrl),
          IconButton(
            isSelected: mark.isSaved,
            icon: const Icon(Icons.bookmark_border),
            selectedIcon: Icon(Icons.bookmark, color: context.colors.primary),
            tooltip: context.t('Save for review'),
            onPressed: () {
              HapticFeedback.lightImpact();
              change((isSaved: !mark.isSaved, isFavorite: mark.isFavorite));
            },
          ),
          IconButton(
            isSelected: mark.isFavorite,
            icon: const Icon(Icons.favorite_border),
            selectedIcon: Icon(Icons.favorite, color: context.tone(Tone.coral).strong),
            tooltip: context.t('Favourite'),
            onPressed: () {
              HapticFeedback.lightImpact();
              change((isSaved: mark.isSaved, isFavorite: !mark.isFavorite));
            },
          ),
        ],
      ),
    );
  }
}
