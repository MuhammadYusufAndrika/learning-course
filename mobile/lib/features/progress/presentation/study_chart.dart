import 'package:flutter/material.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../data/progress.dart';

/// Waktu belajar per hari. Sentuh atau geser untuk melihat nilai satu hari.
class StudyChart extends StatefulWidget {
  const StudyChart({super.key, required this.days, required this.goalSeconds});

  final List<StudyDay> days;
  final int goalSeconds;

  @override
  State<StudyChart> createState() => _StudyChartState();
}

class _StudyChartState extends State<StudyChart> {
  static const _height = 180.0;

  int? _selected;

  void _select(double x, double width) {
    final index = (x / width * widget.days.length).floor().clamp(0, widget.days.length - 1);

    if (index != _selected) {
      setState(() => _selected = index);
    }
  }

  @override
  Widget build(BuildContext context) {
    final days = widget.days;
    final index = (_selected ?? days.length - 1).clamp(0, days.length - 1);
    final longest = days.fold(widget.goalSeconds, (top, day) => day.seconds > top ? day.seconds : top);
    // Ruang di atas batang tertinggi, supaya garis target tidak menempel di tepi.
    final top = longest * 1.1;
    final studied = days.where((day) => day.seconds > 0).toList();
    final edge = context.texts.bodySmall?.copyWith(color: context.muted);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 8,
      children: [
        Wrap(
          alignment: WrapAlignment.spaceBetween,
          crossAxisAlignment: WrapCrossAlignment.end,
          spacing: 16,
          children: [
            Text(context.duration(days[index].seconds), style: context.texts.headlineMedium),
            Muted(context.day(days[index].date)),
          ],
        ),
        ExcludeSemantics(
          child: LayoutBuilder(
            builder: (context, box) => GestureDetector(
              behavior: HitTestBehavior.opaque,
              onTapDown: (details) => _select(details.localPosition.dx, box.maxWidth),
              onHorizontalDragUpdate: (details) => _select(details.localPosition.dx, box.maxWidth),
              child: SizedBox(
                height: _height,
                child: CustomPaint(
                  painter: _BarsPainter(
                    values: [for (final day in days) day.seconds / top],
                    goal: widget.goalSeconds / top,
                    selected: index,
                    bar: context.colors.primary,
                    line: context.muted,
                    base: context.colors.outlineVariant,
                    highlight: context.tone(Tone.sun).soft,
                  ),
                ),
              ),
            ),
          ),
        ),
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(context.shortDay(days.first.date), style: edge),
            Text(context.shortDay(days.last.date), style: edge),
          ],
        ),
        Muted(
          context.t('The dashed line is your daily goal, :time.', {
            'time': context.duration(widget.goalSeconds),
          }),
          style: context.texts.bodySmall,
        ),
        if (studied.isNotEmpty)
          ExpansionTile(
            tilePadding: EdgeInsets.zero,
            shape: const Border(),
            title: Text(context.t('Show as a list'), style: context.texts.titleSmall),
            children: [
              for (final day in studied.reversed)
                Padding(
                  padding: const EdgeInsets.symmetric(vertical: 6),
                  child: MergeSemantics(
                    child: Row(
                      children: [
                        Expanded(child: Text(context.day(day.date))),
                        Text(context.duration(day.seconds)),
                      ],
                    ),
                  ),
                ),
            ],
          ),
      ],
    );
  }
}

class _BarsPainter extends CustomPainter {
  const _BarsPainter({
    required this.values,
    required this.goal,
    required this.selected,
    required this.bar,
    required this.line,
    required this.base,
    required this.highlight,
  });

  /// Tinggi tiap batang, dari 0 sampai 1.
  final List<double> values;
  final double goal;
  final int selected;
  final Color bar;
  final Color line;
  final Color base;
  final Color highlight;

  @override
  void paint(Canvas canvas, Size size) {
    final slot = size.width / values.length;
    final width = (slot - (slot > 6 ? 2 : 1)).clamp(1.0, 24.0);
    const corner = Radius.circular(4);

    // Penanda hari yang dipilih, supaya hari tanpa kegiatan pun terlihat.
    canvas.drawRRect(
      RRect.fromRectAndRadius(Rect.fromLTWH(slot * selected, 0, slot, size.height), corner),
      Paint()..color = highlight,
    );
    canvas.drawLine(size.bottomLeft(Offset.zero), size.bottomRight(Offset.zero), Paint()..color = base);

    for (final (i, value) in values.indexed) {
      final left = slot * i + (slot - width) / 2;
      final rect = Rect.fromLTRB(left, size.height * (1 - value), left + width, size.height);
      canvas.drawRRect(
        RRect.fromRectAndCorners(rect, topLeft: corner, topRight: corner),
        Paint()..color = i == selected ? bar : bar.withValues(alpha: 0.55),
      );
    }

    final y = size.height * (1 - goal);
    final dash = Paint()
      ..color = line
      ..strokeWidth = 1.5;

    for (var x = 0.0; x < size.width; x += 10) {
      canvas.drawLine(Offset(x, y), Offset((x + 5).clamp(0, size.width), y), dash);
    }
  }

  @override
  bool shouldRepaint(_BarsPainter old) =>
      old.values != values || old.selected != selected || old.goal != goal || old.bar != bar;
}
