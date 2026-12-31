import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/german_voice.dart';
import '../../../core/widgets/mascot.dart';
import '../../../core/widgets/press.dart';

const _words = [
  ('Haus', 'das', 'rumah'),
  ('Tisch', 'der', 'meja'),
  ('Lampe', 'die', 'lampu'),
  ('Buch', 'das', 'buku'),
  ('Stadt', 'die', 'kota'),
  ('Schlüssel', 'der', 'kunci'),
  ('Mädchen', 'das', 'anak perempuan'),
  ('Apfel', 'der', 'apel'),
  ('Blume', 'die', 'bunga'),
  ('Brot', 'das', 'roti'),
];
const _articles = ['der', 'die', 'das'];

/// Permainan kecil: tebak artikelnya, lalu kartu berubah ke warna artikel itu. Sama seperti di website.
class ArticleGame extends StatefulWidget {
  const ArticleGame({super.key});

  @override
  State<ArticleGame> createState() => _ArticleGameState();
}

class _ArticleGameState extends State<ArticleGame> {
  int _index = DateTime.now().day % _words.length;
  Set<String> _wrong = {};
  bool _isSolved = false;
  int _streak = 0;

  void _guess(String article) {
    final isRight = article == _words[_index].$2;

    setState(() {
      if (isRight) {
        _isSolved = true;
        _streak = _wrong.isEmpty ? _streak + 1 : 0;
      } else {
        _wrong = {..._wrong, article};
        _streak = 0;
      }
    });

    isRight ? HapticFeedback.mediumImpact() : HapticFeedback.heavyImpact();
  }

  void _next() => setState(() {
    _index = (_index + 1) % _words.length;
    _wrong = {};
    _isSolved = false;
  });

  @override
  Widget build(BuildContext context) {
    final (german, article, meaning) = _words[_index];
    final color = _isSolved
        ? context.tone(Tone.ofArticle(article)).bright
        : context.colors.surfaceContainerLow;
    final text = _isSolved ? ink : context.colors.onSurface;

    return AnimatedContainer(
      duration: const Duration(milliseconds: 250),
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: color,
        borderRadius: BorderRadius.circular(28),
        border: Border.all(color: _isSolved ? color : context.colors.outlineVariant, width: 2),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: 16,
        children: [
          Wrap(
            alignment: WrapAlignment.spaceBetween,
            crossAxisAlignment: WrapCrossAlignment.center,
            spacing: 12,
            children: [
              Text(
                context.t('Which article is right?'),
                style: context.texts.titleLarge?.copyWith(color: text),
              ),
              if (_streak > 1)
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(color: ink, borderRadius: BorderRadius.circular(10)),
                  child: Text(
                    context.t(':count in a row', {'count': _streak}),
                    style: context.texts.labelMedium?.copyWith(color: Colors.white),
                  ),
                ),
            ],
          ),
          Row(
            spacing: 12,
            children: [
              Expanded(
                child: Semantics(
                  label: _isSolved ? '$article $german' : german,
                  excludeSemantics: true,
                  child: AnimatedSwitcher(
                    duration: Duration(milliseconds: context.hasMotion ? 250 : 0),
                    layoutBuilder: (current, old) =>
                        Stack(alignment: Alignment.centerLeft, children: [...old, ?current]),
                    transitionBuilder: (child, animation) => FadeTransition(
                      opacity: animation,
                      child: SlideTransition(
                        position: Tween(begin: const Offset(0.15, 0), end: Offset.zero).animate(animation),
                        child: child,
                      ),
                    ),
                    child: FittedBox(
                      key: ValueKey(_index),
                      fit: BoxFit.scaleDown,
                      alignment: Alignment.centerLeft,
                      child: Text.rich(
                        TextSpan(
                          locale: const Locale('de'),
                          children: [
                            TextSpan(
                              text: '${_isSolved ? article : '___'}\n',
                              style: context.texts.headlineMedium?.copyWith(
                                color: _isSolved ? ink : context.colors.outline,
                              ),
                            ),
                            TextSpan(
                              text: german,
                              style: context.texts.displaySmall?.copyWith(color: text),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                ),
              ),
              Mascot(
                key: ValueKey((_index, _wrong.length)),
                size: 88,
                mood: _isSolved
                    ? Mood.happy
                    : _wrong.isEmpty
                    ? Mood.idle
                    : Mood.oops,
              ),
            ],
          ),
          Row(
            spacing: 10,
            children: [
              for (final item in _articles)
                Expanded(
                  child: _ArticleButton(
                    article: item,
                    isCrossed: _wrong.contains(item),
                    isFaded: _wrong.contains(item) || (_isSolved && item != article),
                    isAnswer: _isSolved && item == article,
                    onTap: _isSolved || _wrong.contains(item) ? null : () => _guess(item),
                  ),
                ),
            ],
          ),
          Semantics(
            liveRegion: true,
            child: _isSolved
                ? Row(
                    children: [
                      Expanded(
                        child: Text(
                          '$article $german: $meaning',
                          style: context.texts.titleMedium?.copyWith(color: ink),
                        ),
                      ),
                      IconTheme.merge(
                        data: const IconThemeData(color: ink),
                        child: SpeakButton(text: '$article $german', color: ink),
                      ),
                      Flexible(
                        child: FilledButton(
                          style: AppTheme.onTone,
                          onPressed: _next,
                          child: Text(context.t('Next word'), textAlign: TextAlign.center),
                        ),
                      ),
                    ],
                  )
                : Text(
                    context.t(_wrong.isEmpty ? 'Pick der, die, or das.' : 'Not that one. Try another.'),
                    style: TextStyle(color: context.muted),
                  ),
          ),
        ],
      ),
    );
  }
}

class _ArticleButton extends StatelessWidget {
  const _ArticleButton({
    required this.article,
    required this.isCrossed,
    required this.isFaded,
    required this.isAnswer,
    required this.onTap,
  });

  final String article;
  final bool isCrossed;
  final bool isFaded;
  final bool isAnswer;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) => AnimatedOpacity(
    duration: const Duration(milliseconds: 200),
    opacity: isFaded ? 0.45 : 1,
    child: Semantics(
      button: true,
      enabled: onTap != null,
      child: PressCard(
        color: isAnswer ? Colors.white : context.tone(Tone.ofArticle(article)).bright,
        padding: const EdgeInsets.symmetric(vertical: 14),
        radius: 16,
        onTap: onTap,
        child: Center(
          child: Text(
            article,
            locale: const Locale('de'),
            style: context.texts.headlineSmall?.copyWith(
              color: ink,
              decoration: isCrossed ? TextDecoration.lineThrough : null,
            ),
          ),
        ),
      ),
    ),
  );
}
