import 'package:flutter/material.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/json.dart';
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
      isGerman: true,
      onChanged: onChanged == null ? null : (id) => onChanged!({'option': id}),
    ),
    'true_false' => _Choices(
      choices: [Choice('true', context.t('True')), Choice('false', context.t('False'))],
      value: answer['value']?.toString(),
      onChanged: onChanged == null ? null : (id) => onChanged!({'value': id == 'true'}),
    ),
    'matching' => _Matching(question: question, answer: answer, onChanged: onChanged),
    'sentence_arrangement' => _Arrangement(question: question, answer: answer, onChanged: onChanged),
    _ => _TextAnswer(answer: answer, onChanged: onChanged),
  };
}

class _Choices extends StatelessWidget {
  const _Choices({required this.choices, required this.value, this.isGerman = false, this.onChanged});

  final List<Choice> choices;
  final String? value;
  final bool isGerman;
  final ValueChanged<String>? onChanged;

  @override
  Widget build(BuildContext context) => RadioGroup<String>(
    groupValue: value,
    onChanged: (id) {
      if (id != null) {
        onChanged?.call(id);
      }
    },
    child: Column(
      spacing: 8,
      children: [
        for (final choice in choices)
          Material(
            color: value == choice.id ? context.colors.primaryContainer : Colors.transparent,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(10),
              side: BorderSide(
                color: value == choice.id ? context.colors.primary : context.colors.outlineVariant,
              ),
            ),
            clipBehavior: Clip.antiAlias,
            child: RadioListTile<String>(
              value: choice.id,
              enabled: onChanged != null,
              title: Text(
                choice.label,
                locale: isGerman ? const Locale('de') : null,
                style: TextStyle(color: context.colors.onSurface),
              ),
            ),
          ),
      ],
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
        decoration: InputDecoration(labelText: context.t('Your answer')),
        onChanged: (text) => widget.onChanged?.call({'text': text}),
      ),
      if (widget.onChanged != null)
        Wrap(
          spacing: 4,
          children: [
            for (final letter in ['ä', 'ö', 'ü', 'ß', 'Ä', 'Ö', 'Ü'])
              OutlinedButton(
                style: OutlinedButton.styleFrom(minimumSize: const Size(44, 44), padding: EdgeInsets.zero),
                onPressed: () => _insert(letter),
                child: Text(letter, semanticsLabel: context.t('Insert :letter', {'letter': letter})),
              ),
          ],
        ),
    ],
  );
}

class _Matching extends StatelessWidget {
  const _Matching({required this.question, required this.answer, this.onChanged});

  final Question question;
  final Json answer;
  final ValueChanged<Json>? onChanged;

  @override
  Widget build(BuildContext context) {
    final pairs = Map<String, String>.from(objectOf(answer['pairs']));

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 14,
      children: [
        for (final left in question.options)
          if (onChanged == null)
            Text.rich(
              TextSpan(
                children: [
                  TextSpan(text: left.label, locale: const Locale('de')),
                  const TextSpan(text: ' – '),
                  TextSpan(
                    text:
                        question.matches.where((right) => right.id == pairs[left.id]).firstOrNull?.label ??
                        '…',
                  ),
                ],
              ),
            )
          else
            DropdownMenuFormField<String>(
              key: ValueKey(left.id),
              initialSelection: pairs[left.id],
              expandedInsets: EdgeInsets.zero,
              requestFocusOnTap: false,
              label: Text(left.label, locale: const Locale('de')),
              hintText: context.t('Choose'),
              dropdownMenuEntries: [
                for (final right in question.matches)
                  DropdownMenuEntry(
                    value: right.id,
                    label: right.label,
                    trailingIcon: pairs.entries.any((pair) => pair.value == right.id && pair.key != left.id)
                        ? const Icon(Icons.check, size: 18)
                        : null,
                  ),
              ],
              onSelected: (id) {
                if (id != null) {
                  onChanged?.call({
                    'pairs': {...pairs, left.id: id},
                  });
                }
              },
            ),
      ],
    );
  }
}

class _Arrangement extends StatelessWidget {
  const _Arrangement({required this.question, required this.answer, this.onChanged});

  final Question question;
  final Json answer;
  final ValueChanged<Json>? onChanged;

  @override
  Widget build(BuildContext context) {
    final chosen = stringsOf(answer['tokens']);
    final words = {for (final option in question.options) option.id: option.label};

    void change(List<String> tokens) => onChanged?.call({'tokens': tokens});

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 12,
      children: [
        Semantics(
          container: true,
          label: context.t('Your sentence'),
          child: Container(
            constraints: const BoxConstraints(minHeight: 64),
            padding: const EdgeInsets.all(8),
            alignment: Alignment.centerLeft,
            decoration: BoxDecoration(
              border: Border.all(color: context.colors.outline),
              borderRadius: BorderRadius.circular(10),
            ),
            child: chosen.isEmpty
                ? Text(
                    onChanged == null
                        ? context.t('Not answered')
                        : context.t('Tap the words in the right order.'),
                    style: TextStyle(color: context.words.muted),
                  )
                : Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      for (final id in chosen)
                        FilledButton(
                          style: _wordStyle,
                          onPressed: onChanged == null ? () {} : () => change([...chosen]..remove(id)),
                          child: Text(words[id] ?? '', locale: const Locale('de')),
                        ),
                    ],
                  ),
          ),
        ),
        if (onChanged != null)
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (final option in question.options.where((item) => !chosen.contains(item.id)))
                OutlinedButton(
                  style: _wordStyle,
                  onPressed: () => change([...chosen, option.id]),
                  child: Text(option.label, locale: const Locale('de')),
                ),
            ],
          ),
      ],
    );
  }

  static final _wordStyle = ButtonStyle(
    minimumSize: const WidgetStatePropertyAll(Size(48, 44)),
    padding: const WidgetStatePropertyAll(EdgeInsets.symmetric(horizontal: 14)),
  );
}
