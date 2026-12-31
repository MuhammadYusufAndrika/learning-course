import 'package:flutter/material.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/json.dart';
import '../../../core/widgets/common.dart';
import '../data/question.dart';
import 'question_view.dart';

/// Satu soal per layar, dengan tombol sebelumnya dan berikutnya. Dipakai latihan dan tes.
class QuestionStepper extends StatefulWidget {
  const QuestionStepper({
    super.key,
    required this.title,
    this.intro,
    this.status,
    required this.questions,
    required this.answers,
    required this.submitLabel,
    required this.onAnswer,
    required this.onSubmit,
  });

  final String title;
  final String? intro;
  final Widget? status;
  final List<Question> questions;
  final Answers answers;
  final String submitLabel;
  final void Function(String id, Json answer) onAnswer;
  final Future<void> Function() onSubmit;

  @override
  State<QuestionStepper> createState() => _QuestionStepperState();
}

class _QuestionStepperState extends State<QuestionStepper> {
  final _scroll = ScrollController();
  late int _index = _firstUnanswered();

  @override
  void dispose() {
    _scroll.dispose();
    super.dispose();
  }

  void _open(int index) {
    setState(() => _index = index);
    _scroll.jumpTo(0);
  }

  int _firstUnanswered() {
    final index = widget.questions.indexWhere((item) => !item.isAnswered(widget.answers[item.id]));

    return index < 0 ? widget.questions.length - 1 : index;
  }

  Future<void> _submit() async {
    final open = widget.questions.where((item) => !item.isAnswered(widget.answers[item.id])).length;

    if (open > 0 &&
        !await confirm(
          context,
          title: context.t(':count questions are not answered', {'count': open}),
          text: context.t('They count as wrong. Do you want to finish anyway?'),
          action: widget.submitLabel,
        )) {
      _open(_firstUnanswered());

      return;
    }

    await widget.onSubmit();
  }

  @override
  Widget build(BuildContext context) {
    final question = widget.questions[_index];
    final total = widget.questions.length;
    final isLast = _index == total - 1;

    return PageScaffold(
      title: widget.title,
      controller: _scroll,
      bottom: SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 8, 20, 12),
          child: Row(
            spacing: 12,
            children: [
              if (_index > 0)
                OutlinedButton(onPressed: () => _open(_index - 1), child: Text(context.t('Back'))),
              Expanded(
                child: isLast
                    ? ActionButton(label: widget.submitLabel, onPressed: _submit)
                    : FilledButton(onPressed: () => _open(_index + 1), child: Text(context.t('Next'))),
              ),
            ],
          ),
        ),
      ),
      children: [
        Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 8,
          children: [
            ?widget.status,
            PercentBar(percent: ((_index + 1) * 100 / total).round(), label: context.t('Progress')),
            Muted('${_index + 1} / $total', style: context.texts.bodySmall),
          ],
        ),
        if (widget.intro != null && _index == 0) Muted(widget.intro!),
        QuestionView(
          key: ValueKey(question.id),
          question: question,
          number: _index + 1,
          answer: widget.answers[question.id] ?? const {},
          onChanged: (answer) => widget.onAnswer(question.id, answer),
        ),
      ],
    );
  }
}
