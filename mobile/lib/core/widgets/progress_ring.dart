import 'dart:math' as math;

import 'package:flutter/material.dart';

import '../../app/theme.dart';

/// Lingkaran kemajuan dengan isi di tengahnya.
class ProgressRing extends StatelessWidget {
  const ProgressRing({super.key, required this.percent, required this.label, this.size = 112});

  final int percent;
  final String label;
  final double size;

  @override
  Widget build(BuildContext context) {
    final colors = context.tone();

    return Semantics(
      label: label,
      value: '$percent%',
      excludeSemantics: true,
      child: TweenAnimationBuilder(
        tween: Tween<double>(begin: 0, end: percent.clamp(0, 100) / 100),
        duration: Duration(milliseconds: context.hasMotion ? 900 : 0),
        curve: Curves.easeOutCubic,
        builder: (context, value, child) => CustomPaint(
          painter: _RingPainter(value, Color.lerp(colors.bright, colors.strong, 0.12)!, colors.soft),
          child: child,
        ),
        child: SizedBox.square(
          dimension: size,
          child: Center(
            child: MediaQuery.withNoTextScaling(child: Text('$percent%', style: context.texts.headlineSmall)),
          ),
        ),
      ),
    );
  }
}

class _RingPainter extends CustomPainter {
  const _RingPainter(this.value, this.color, this.track);

  final double value;
  final Color color;
  final Color track;

  @override
  void paint(Canvas canvas, Size size) {
    const width = 15.0;
    final box = (Offset.zero & size).deflate(width / 2);
    final paint = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = width
      ..strokeCap = StrokeCap.round;

    canvas.drawArc(box, 0, math.pi * 2, false, paint..color = track);

    if (value > 0) {
      canvas.drawArc(box, -math.pi / 2, math.pi * 2 * value, false, paint..color = color);
    }
  }

  @override
  bool shouldRepaint(_RingPainter old) => old.value != value || old.color != color;
}
