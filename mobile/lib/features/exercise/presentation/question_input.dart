import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/json.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/press.dart';
import '../data/question.dart';

/// Cara menjawab menurut jenis soal. Tanpa [onChanged], jawabannya hanya ditampilkan.
class QuestionInput extends StatelessWidget {
  const QuestionInput({super.key, required this.question, required this.answer, this.onChanged});

  final Question question;
  final Json answer;
  final ValueChanged<Json>? onChanged;

  @override
  Widget build(BuildContext context) => switch (question.type) {
    'multiple_choice' => _Choices(
      choices: question.options,
      value: answer['option'] as String?,
      isCorrect: question.result?.isCorrect,
      isGerman: true,
      onChanged: onChanged == null ? null : (id) => onChanged!({'option': id}),
    ),
    'true_false' => _Choices(
      choices: [Choice('true', context.t('True')), Choice('false', context.t('False'))],
      value: answer['value']?.toString(),
      isCorrect: question.result?.isCorrect,
      onChanged: onChanged == null ? null : (id) => onChanged!({'value': id == 'true'}),
    ),
    'matching' => _Matching(question: question, answer: answer, onChanged: onChanged),
    'sentence_arrangement' => _Arrangement(question: question, answer: answer, onChanged: onChanged),
    _ => _TextAnswer(answer: answer, onChanged: onChanged),
  };
}

/// Pilihan sebagai tombol besar bernomor. Setelah diperiksa, pilihannya berwarna menurut hasilnya.
class _Choices extends StatelessWidget {
  const _Choices({
    required this.choices,
    required this.value,
    this.isCorrect,
    this.isGerman = false,
    this.onChanged,
  });

  final List<Choice> choices;
  final String? value;
  final bool? isCorrect;
  final bool isGerman;
  final ValueChanged<String>? onChanged;

  @override
  Widget build(BuildContext context) {
    final list = Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 12,
      children: [for (final (i, choice) in choices.indexed) _choice(i, choice, isChosen: value == choice.id)],
    );

    return switch (isCorrect) {
      true => ToneScope(tone: Tone.mint, child: list),
      false => ToneScope(tone: Tone.coral, child: list),
      null => list,
    };
  }

  Widget _choice(int index, Choice choice, {required bool isChosen}) => Builder(
    builder: (context) => Semantics(
      inMutuallyExclusiveGroup: true,
      checked: isChosen,
      enabled: onChanged != null,
      child: PressCard(
        isSelected: isChosen,
        padding: const EdgeInsets.fromLTRB(12, 12, 16, 12),
        onTap: onChanged == null
            ? null
            : () {
                HapticFeedback.selectionClick();
                onChanged!(choice.id);
              },
        child: Row(
          spacing: 14,
          children: [
            ExcludeSemantics(
              child: isChosen
                  ? switch (isCorrect) {
                      true => const ToneBadge(icon: Icons.check_rounded, size: 38),
                      false => const ToneBadge(icon: Icons.close, size: 38),
                      null => ToneBadge(text: '${index + 1}', size: 38),
                    }
                  : ToneBadge(text: '${index + 1}', size: 38, isSoft: true),
            ),
            Expanded(
              child: Text(
                choice.label,
                locale: isGerman ? const Locale('de') : null,
                style: context.texts.bodyLarge?.copyWith(fontWeight: FontWeight.w500),
              ),
            ),
          ],
        ),
      ),
    ),
  );
}

class _TextAnswer extends StatefulWidget {
  const _TextAnswer({required this.answer, this.onChanged});

  final Json answer;
  final ValueChanged<Json>? onChanged;

  @override
  State<_TextAnswer> createState() => _TextAnswerState();
}

class _TextAnswerState extends State<_TextAnswer> {
  late final _text = TextEditingController(text: widget.answer['text'] as String? ?? '');
  final _focus = FocusNode();

  @override
  void dispose() {
    _text.dispose();
    _focus.dispose();
    super.dispose();
  }

  /// Menyisipkan huruf di posisi kursor, untuk papan ketik tanpa umlaut.
  void _insert(String letter) {
    final TextEditingValue(:text, :selection) = _text.value;
    final start = selection.isValid ? selection.start : text.length;
    final end = selection.isValid ? selection.end : text.length;
    _text.value = TextEditingValue(
      text: text.replaceRange(start, end, letter),
      selection: TextSelection.collapsed(offset: start + letter.length),
    );
    _focus.requestFocus();
    widget.onChanged!({'text': _text.text});
  }

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    spacing: 8,
    children: [
      TextField(
        controller: _text,
        focusNode: _focus,
        readOnly: widget.onChanged == null,
        autocorrect: false,
        enableSuggestions: false,
        maxLength: 500,
        buildCounter: (_, {required currentLength, required isFocused, maxLength}) => null,
        style: context.texts.titleLarge?.copyWith(fontWeight: FontWeight.w600),
        decoration: InputDecoration(
          labelText: context.t('Your answer'),
          hintText: widget.onChanged == null ? null : context.t('Type your answer in German'),
          hintStyle: context.texts.bodyLarge?.copyWith(color: context.muted),
        ),
        onChanged: (text) => widget.onChanged?.call({'text': text}),
      ),
      if (widget.onChanged != null)
        Row(
          spacing: 6,
          children: [
            for (final letter in ['ä', 'ö', 'ü', 'ß', 'Ä', 'Ö', 'Ü'])
              Expanded(
                child: PressCard(
                  color: context.tone().soft,
                  line: context.tone().bright,
                  radius: 14,
                  padding: const EdgeInsets.symmetric(vertical: 9),
                  onTap: () => _insert(letter),
                  child: Center(
                    child: Text(
                      letter,
                      semanticsLabel: context.t('Insert :letter', {'letter': letter}),
                      style: context.texts.titleLarge?.copyWith(color: context.tone().strong),
                    ),
                  ),
                ),
              ),
          ],
        ),
    ],
  );
}

/// Ketuk satu kata di kiri lalu artinya di kanan. Pasangan yang sudah jadi berwarna dan bernomor sama.
class _Matching extends StatefulWidget {
  const _Matching({required this.question, required this.answer, this.onChanged});

  final Question question;
  final Json answer;
  final ValueChanged<Json>? onChanged;

  @override
  State<_Matching> createState() => _MatchingState();
}

class _MatchingState extends State<_Matching> {
  String? _active;

  Map<String, String> get _pairs => Map<String, String>.from(objectOf(widget.answer['pairs']));

  void _save(Map<String, String> pairs, {required String? active}) {
    HapticFeedback.selectionClick();
    widget.onChanged!({'pairs': pairs});
    setState(() => _active = active);
  }

  void _pickLeft(String left) {
    final pairs = _pairs;

    if (pairs.remove(left) != null) {
      // Pasangan yang diketuk lagi dibuka supaya bisa diganti.
      _save(pairs, active: left);
    } else {
      setState(() => _active = left);
    }
  }

  void _pickRight(String right) {
    final pairs = _pairs;
    final owner = pairs.entries.where((pair) => pair.value == right).firstOrNull?.key;

    if (_active == null && owner == null) {
      return;
    }

    pairs.remove(owner);

    if (_active == null) {
      _save(pairs, active: owner);

      return;
    }

    pairs[_active!] = right;
    _save(
      pairs,
      active: widget.question.options.where((left) => !pairs.containsKey(left.id)).firstOrNull?.id,
    );
  }

  @override
  Widget build(BuildContext context) {
    final Question(:options, :matches) = widget.question;
    final pairs = _pairs;
    final isOpen = widget.onChanged != null;
    final order = [for (final left in options) left.id];
    final active = options.where((left) => left.id == _active).firstOrNull;
    String? labelOf(List<Choice> items, String? id) =>
        items.where((item) => item.id == id).firstOrNull?.label;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 14,
      children: [
        if (isOpen)
          Semantics(
            liveRegion: true,
            child: Muted(
              active == null
                  ? context.t('Tap a word on the left, then its partner.')
                  : context.t('Now tap the partner of “:word”.', {'word': active.label}),
            ),
          ),
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          spacing: 12,
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                spacing: 12,
                children: [
                  for (final (i, left) in options.indexed)
                    _PairTile(
                      label: left.label,
                      isGerman: true,
                      pair: pairs.containsKey(left.id) ? i : null,
                      partner: labelOf(matches, pairs[left.id]),
                      isActive: _active == left.id,
                      onTap: isOpen ? () => _pickLeft(left.id) : null,
                    ),
                ],
              ),
            ),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                spacing: 12,
                children: [
                  for (final right in matches)
                    () {
                      final owner = pairs.entries.where((pair) => pair.value == right.id).firstOrNull?.key;

                      return _PairTile(
                        label: right.label,
                        pair: owner == null ? null : order.indexOf(owner),
                        partner: labelOf(options, owner),
                        onTap: isOpen ? () => _pickRight(right.id) : null,
                      );
                    }(),
                ],
              ),
            ),
          ],
        ),
      ],
    );
  }
}

class _PairTile extends StatelessWidget {
  const _PairTile({
    required this.label,
    this.isGerman = false,
    this.pair,
    this.partner,
    this.isActive = false,
    this.onTap,
  });

  final String label;
  final bool isGerman;

  /// Urutan pasangannya, yang menentukan warna dan nomor.
  final int? pair;
  final String? partner;
  final bool isActive;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final isPaired = pair != null;

    return Semantics(
      button: true,
      selected: isActive,
      child: PressCard(
        color: isPaired ? context.tone(Tone.at(pair!)).bright : null,
        isSelected: isActive,
        radius: 16,
        padding: const EdgeInsets.fromLTRB(12, 12, 10, 12),
        onTap: onTap,
        child: Row(
          spacing: 6,
          children: [
            Expanded(
              child: Text(
                label,
                locale: isGerman ? const Locale('de') : null,
                semanticsLabel: partner == null
                    ? null
                    : context.t(':word, paired with :partner', {'word': label, 'partner': partner!}),
                style: context.texts.titleSmall?.copyWith(color: isPaired ? ink : null),
              ),
            ),
            if (isPaired)
              ExcludeSemantics(
                child: CircleAvatar(
                  radius: 11,
                  backgroundColor: ink,
                  child: MediaQuery.withNoTextScaling(
                    child: Text(
                      '${pair! + 1}',
                      style: context.texts.labelSmall?.copyWith(color: Colors.white, height: 1),
                    ),
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }
}

/// Kata diketuk satu per satu sampai menjadi kalimat.
class _Arrangement extends StatelessWidget {
  const _Arrangement({required this.question, required this.answer, this.onChanged});

  final Question question;
  final Json answer;
  final ValueChanged<Json>? onChanged;

  @override
  Widget build(BuildContext context) {
    final chosen = stringsOf(answer['tokens']);
    final words = {for (final option in question.options) option.id: option.label};

    void change(List<String> tokens) {
      HapticFeedback.selectionClick();
      onChanged?.call({'tokens': tokens});
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 20,
      children: [
        Semantics(
          container: true,
          label: context.t('Your sentence'),
          child: Container(
            constraints: const BoxConstraints(minHeight: 84),
            padding: const EdgeInsets.all(12),
            alignment: Alignment.centerLeft,
            decoration: BoxDecoration(color: context.tone().soft, borderRadius: BorderRadius.circular(20)),
            child: chosen.isEmpty
                ? Text(
                    onChanged == null
                        ? context.t('Not answered')
                        : context.t('Tap the words in the right order.'),
                  )
                : Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      for (final id in chosen)
                        _WordChip(
                          key: ValueKey(id),
                          label: words[id] ?? '',
                          isChosen: true,
                          onTap: onChanged == null ? null : () => change([...chosen]..remove(id)),
                        ),
                    ],
                  ),
          ),
        ),
        if (onChanged != null)
          Wrap(
            spacing: 8,
            runSpacing: 10,
            children: [
              for (final option in question.options)
                // Tempat kata yang sudah dipakai tetap kosong, supaya kata lain tidak bergeser.
                Visibility(
                  visible: !chosen.contains(option.id),
                  maintainState: true,
                  maintainAnimation: true,
                  maintainSize: true,
                  child: _WordChip(label: option.label, onTap: () => change([...chosen, option.id])),
                ),
            ],
          ),
      ],
    );
  }
}

class _WordChip extends StatelessWidget {
  const _WordChip({super.key, required this.label, this.isChosen = false, this.onTap});

  final String label;
  final bool isChosen;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) => TweenAnimationBuilder(
    tween: Tween<double>(begin: isChosen && context.hasMotion ? 0.8 : 1, end: 1),
    duration: const Duration(milliseconds: 180),
    curve: Curves.easeOutBack,
    builder: (context, scale, child) => Transform.scale(scale: scale, child: child),
    child: IntrinsicWidth(
      child: Semantics(
        button: onTap != null,
        child: PressCard(
          color: isChosen ? context.tone().bright : null,
          radius: 14,
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 11),
          onTap: onTap,
          child: Center(
            child: Text(
              label,
              locale: const Locale('de'),
              style: context.texts.titleMedium?.copyWith(color: isChosen ? ink : null),
            ),
          ),
        ),
      ),
    ),
  );
}
