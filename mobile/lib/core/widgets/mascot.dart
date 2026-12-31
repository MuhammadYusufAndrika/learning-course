import 'dart:async';
import 'dart:math' as math;

import 'package:flutter/gestures.dart';
import 'package:flutter/material.dart';

import '../../app/theme.dart';

enum Mood { idle, happy, oops, think, shy }

/// Balon logo yang hidup: matanya titik umlaut dan melirik ke arah sentuhan terakhir.
/// Hanya hiasan, jadi tidak dibaca pembaca layar.
class Mascot extends StatefulWidget {
  const Mascot({super.key, this.mood = Mood.idle, this.size = 96, this.color});

  final Mood mood;
  final double size;
  final Color? color;

  @override
  State<Mascot> createState() => _MascotState();
}

class _MascotState extends State<Mascot> with TickerProviderStateMixin {
  late final _blink = AnimationController(vsync: this, duration: const Duration(milliseconds: 220));
  late final _move = AnimationController(vsync: this, duration: const Duration(milliseconds: 600));
  final _gaze = ValueNotifier(const Offset(0, 2));
  late final Timer _blinking;
  bool _isTickled = false;

  @override
  void initState() {
    super.initState();
    _blinking = Timer.periodic(const Duration(seconds: 5), (_) {
      if (mounted && context.hasMotion) {
        _blink.forward(from: 0);
      }
    });
    GestureBinding.instance.pointerRouter.addGlobalRoute(_look);
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _react();
  }

  @override
  void didUpdateWidget(Mascot old) {
    super.didUpdateWidget(old);

    if (old.mood != widget.mood) {
      _react();
    }
  }

  @override
  void dispose() {
    GestureBinding.instance.pointerRouter.removeGlobalRoute(_look);
    _blinking.cancel();
    _blink.dispose();
    _move.dispose();
    _gaze.dispose();
    super.dispose();
  }

  void _react() {
    if ((widget.mood == Mood.happy || widget.mood == Mood.oops) && context.hasMotion) {
      _move.forward(from: 0);
    }
  }

  void _look(PointerEvent event) {
    if (event is! PointerDownEvent && event is! PointerMoveEvent) {
      return;
    }

    final box = context.findRenderObject();

    if (box is! RenderBox || !box.attached || !box.hasSize) {
      return;
    }

    final distance = event.position - box.localToGlobal(Offset(box.size.width / 2, box.size.height * 0.38));
    final reach = math.min(1, distance.distance / 160) * 4.5;
    _gaze.value = Offset.fromDirection(distance.direction, reach.toDouble());
  }

  Future<void> _tickle() async {
    if (_isTickled || !context.hasMotion) {
      return;
    }

    setState(() => _isTickled = true);
    await _move.forward(from: 0).orCancel.catchError((_) {});

    if (mounted) {
      setState(() => _isTickled = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final mood = _isTickled ? Mood.happy : widget.mood;

    return ExcludeSemantics(
      child: GestureDetector(
        onTap: _tickle,
        child: AnimatedBuilder(
          animation: _move,
          builder: (context, child) {
            final t = _move.value;
            final isStill = t == 0 || t == 1;

            return Transform.translate(
              // Dua lompatan saat senang, geleng singkat saat keliru.
              offset: isStill
                  ? Offset.zero
                  : mood == Mood.oops
                  ? Offset(math.sin(t * math.pi * 6) * 6 * (1 - t), 0)
                  : Offset(0, -(math.sin(t * math.pi * 2).abs()) * widget.size * 0.16 * (1 - t * 0.5)),
              child: child,
            );
          },
          child: RepaintBoundary(
            child: CustomPaint(
              size: Size(widget.size, widget.size * 114 / 120),
              painter: _MascotPainter(
                mood: mood,
                color: widget.color ?? AppTheme.of(Brightness.light).colorScheme.primary,
                blink: _blink,
                gaze: _gaze,
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _MascotPainter extends CustomPainter {
  _MascotPainter({required this.mood, required this.color, required this.blink, required this.gaze})
    : super(repaint: Listenable.merge([blink, gaze]));

  final Mood mood;
  final Color color;
  final Animation<double> blink;
  final ValueNotifier<Offset> gaze;

  /// Bentuk yang sama dengan logo, digambar di bidang 120 × 114.
  static final Path _body = Path()
    ..moveTo(30, 6)
    ..lineTo(90, 6)
    ..arcToPoint(const Offset(114, 30), radius: const Radius.circular(24))
    ..lineTo(114, 66)
    ..arcToPoint(const Offset(90, 90), radius: const Radius.circular(24))
    ..lineTo(54, 90)
    ..lineTo(28.8, 106.8)
    ..arcToPoint(const Offset(24, 104.4), radius: const Radius.circular(3))
    ..lineTo(24, 89.1)
    ..arcToPoint(const Offset(6, 66), radius: const Radius.circular(24))
    ..lineTo(6, 30)
    ..arcToPoint(const Offset(30, 6), radius: const Radius.circular(24))
    ..close();

  @override
  void paint(Canvas canvas, Size size) {
    canvas.scale(size.width / 120);
    final white = Paint()..color = Colors.white;
    final line = Paint()
      ..color = Colors.white
      ..style = PaintingStyle.stroke
      ..strokeWidth = 5
      ..strokeCap = StrokeCap.round
      ..strokeJoin = StrokeJoin.round;

    canvas.drawPath(_body, Paint()..color = color);

    if (mood == Mood.shy) {
      for (final x in [32.0, 70.0]) {
        canvas.drawPath(
          Path()
            ..moveTo(x, 44)
            ..relativeQuadraticBezierTo(9, 8, 18, 0),
          line,
        );
      }
    } else {
      final open = 1 - math.sin(blink.value * math.pi) * 0.92;
      final look = mood == Mood.think ? const Offset(3, -5) : gaze.value;

      canvas
        ..save()
        ..translate(0, 42)
        ..scale(1, open);

      for (final x in [41.0, 79.0]) {
        canvas
          ..drawCircle(Offset(x, 0), 13, white)
          ..drawCircle(Offset(x, 0) + look, 6, Paint()..color = ink);
      }

      canvas.restore();
    }

    if (mood != Mood.think) {
      for (final x in [25.0, 95.0]) {
        canvas.drawCircle(Offset(x, 62), 6, Paint()..color = const Color(0xE6FF9D8F));
      }
    }

    line.strokeWidth = 4.5;

    switch (mood) {
      case Mood.idle:
        canvas.drawPath(
          Path()
            ..moveTo(50, 68)
            ..relativeQuadraticBezierTo(10, 9, 20, 0),
          line,
        );
      case Mood.happy:
        canvas.drawPath(
          Path()
            ..moveTo(46, 64)
            ..lineTo(74, 64)
            ..arcToPoint(const Offset(46, 64), radius: const Radius.circular(14))
            ..close(),
          white,
        );
      case Mood.oops:
        canvas.drawPath(
          Path()
            ..moveTo(50, 72)
            ..relativeQuadraticBezierTo(5, -7, 10, 0)
            ..relativeQuadraticBezierTo(5, 7, 10, 0),
          line,
        );
      case Mood.think:
        canvas.drawLine(const Offset(54, 71), const Offset(67, 71), line);
      case Mood.shy:
        canvas.drawPath(
          Path()
            ..moveTo(53, 68)
            ..relativeQuadraticBezierTo(7, 6, 14, 0),
          line,
        );
    }
  }

  @override
  bool shouldRepaint(_MascotPainter old) => old.mood != mood || old.color != color;
}
