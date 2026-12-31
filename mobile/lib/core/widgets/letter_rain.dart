import 'package:flutter/material.dart';

import '../../app/theme.dart';

/// Perayaan singkat di atas [child]: huruf khas Jerman berjatuhan sekali.
class LetterRain extends StatefulWidget {
  const LetterRain({super.key, required this.isOn, required this.child});

  final bool isOn;
  final Widget child;

  @override
  State<LetterRain> createState() => _LetterRainState();
}

class _LetterRainState extends State<LetterRain> with SingleTickerProviderStateMixin {
  late final _fall = AnimationController(vsync: this, duration: const Duration(milliseconds: 3600));
  bool _hasStarted = false;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _start();
  }

  @override
  void didUpdateWidget(LetterRain old) {
    super.didUpdateWidget(old);
    _start();
  }

  void _start() {
    if (widget.isOn && !_hasStarted && context.hasMotion) {
      _hasStarted = true;
      _fall.forward();
    }
  }

  @override
  void dispose() {
    _fall.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Stack(
    children: [
      Positioned.fill(child: widget.child),
      Positioned.fill(
        child: IgnorePointer(
          child: AnimatedBuilder(
            animation: _fall,
            builder: (context, _) => _fall.isAnimating
                ? CustomPaint(
                    painter: _RainPainter(_fall.value, [
                      for (final tone in Tone.values) context.tone(tone).bright,
                    ]),
                  )
                : const SizedBox.shrink(),
          ),
        ),
      ),
    ],
  );
}

class _RainPainter extends CustomPainter {
  const _RainPainter(this.time, this.colors);

  final double time;
  final List<Color> colors;

  static const _letters = ['ä', 'ö', 'ü', 'ß'];

  @override
  void paint(Canvas canvas, Size size) {
    for (var i = 0; i < 28; i++) {
      // Tiap huruf punya saat mulai, lama jatuh, dan arah sendiri yang selalu sama.
      final start = (i * 67) % 700 / 3600;
      final length = (2200 + (i * 311) % 1400) / 3600;
      final t = ((time - start) / length).clamp(0.0, 1.0);

      if (t == 0 || t == 1) {
        continue;
      }

      final text = TextPainter(
        text: TextSpan(
          text: _letters[i % _letters.length],
          style: TextStyle(
            fontFamily: 'Gabarito',
            fontWeight: FontWeight.w800,
            fontSize: 40,
            color: colors[i % colors.length],
          ),
        ),
        textDirection: TextDirection.ltr,
      )..layout();
      final x = (i * 37) % 100 / 100 * size.width + t * ((i * 53) % 160 - 80);

      canvas
        ..save()
        ..translate(x, -50 + t * t * (size.height + 100))
        ..rotate(t * ((i * 97) % 540 - 270) / 57.3);
      text.paint(canvas, Offset(-text.width / 2, -text.height / 2));
      canvas.restore();
      text.dispose();
    }
  }

  @override
  bool shouldRepaint(_RainPainter old) => old.time != time;
}
