import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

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
  bool _isForward = true;

  @override
  void dispose() {
    _scroll.dispose();
    super.dispose();
  }

  void _open(int index) {
    HapticFeedback.selectionClick();
    setState(() {
      _isForward = index > _index;
      _index = index;
    });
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
          cancel: context.t('Continue answering'),
          isDestructive: false,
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

    final isAnswered = question.isAnswered(widget.answers[question.id]);

    return PageScaffold(
      title: widget.title,
      controller: _scroll,
      bottom: DecoratedBox(
        decoration: BoxDecoration(
          color: context.colors.surface,
          border: Border(top: BorderSide(color: context.colors.outlineVariant, width: 2)),
        ),
        child: SafeArea(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(20, 12, 20, 12),
            child: Row(
              spacing: 12,
              children: [
                if (_index > 0)
                  OutlinedButton(
                    onPressed: () => _open(_index - 1),
                    child: Icon(Icons.arrow_back, semanticLabel: context.t('Previous question')),
                  ),
                Expanded(
                  child: isLast
                      ? ActionButton(label: widget.submitLabel, onPressed: _submit)
                      : isAnswered
                      ? FilledButton(
                          onPressed: () => _open(_index + 1),
                          child: Text(context.t('Next question')),
                        )
                      : OutlinedButton(
                          onPressed: () => _open(_index + 1),
                          child: Text(context.t('Skip for now')),
                        ),
                ),
              ],
            ),
          ),
        ),
      ),
      children: [
        Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 12,
          children: [
            ?widget.status,
            _Steps(
              answered: [for (final item in widget.questions) item.isAnswered(widget.answers[item.id])],
              current: _index,
            ),
            Text(
              context.t('Question :number of :total', {'number': _index + 1, 'total': total}),
              style: context.texts.labelLarge?.copyWith(color: context.tone().strong),
            ),
          ],
        ),
        if (widget.intro != null && _index == 0) Muted(widget.intro!),
        AnimatedSwitcher(
          duration: Duration(milliseconds: context.hasMotion ? 260 : 0),
          // Hanya soal yang baru yang bergerak masuk, supaya tinggi halamannya langsung benar.
          layoutBuilder: (current, _) => current!,
          transitionBuilder: (child, animation) => FadeTransition(
            opacity: animation,
            child: SlideTransition(
              position: Tween(
                begin: Offset(_isForward ? 0.15 : -0.15, 0),
                end: Offset.zero,
              ).animate(CurvedAnimation(parent: animation, curve: Curves.easeOutCubic)),
              child: child,
            ),
          ),
          child: QuestionView(
            key: ValueKey(question.id),
            question: question,
            answer: widget.answers[question.id] ?? const {},
            onChanged: (answer) => widget.onAnswer(question.id, answer),
          ),
        ),
      ],
    );
  }
}

/// Satu ruas untuk tiap soal: terisi jika sudah dijawab, bergaris jika sedang dibuka.
class _Steps extends StatelessWidget {
  const _Steps({required this.answered, required this.current});

  final List<bool> answered;
  final int current;

  @override
  Widget build(BuildContext context) {
    final colors = context.tone();

    return Semantics(
      label: context.t('Answered'),
      value: context.t(':count of :total', {
        'count': answered.where((isDone) => isDone).length,
        'total': answered.length,
      }),
      child: Row(
        spacing: answered.length > 20 ? 2 : 4,
        children: [
          for (final (i, isDone) in answered.indexed)
            Expanded(
              child: AnimatedContainer(
                duration: const Duration(milliseconds: 250),
                height: 12,
                decoration: BoxDecoration(
                  color: isDone
                      ? colors.strong
                      : i == current
                      ? colors.bright
                      : colors.soft,
                  borderRadius: BorderRadius.circular(6),
                  border: i == current ? Border.all(color: colors.strong, width: 2) : null,
                ),
              ),
            ),
        ],
      ),
    );
  }
}
