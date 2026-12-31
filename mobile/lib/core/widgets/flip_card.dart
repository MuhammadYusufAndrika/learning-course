import 'dart:math' as math;

import 'package:flutter/material.dart';

import '../../app/theme.dart';

/// Kartu yang berputar ke sisi belakangnya.
class FlipCard extends StatelessWidget {
  const FlipCard({super.key, required this.isFlipped, required this.front, required this.back});

  final bool isFlipped;
  final Widget front;
  final Widget back;

  @override
  Widget build(BuildContext context) => TweenAnimationBuilder(
    tween: Tween<double>(begin: 0, end: isFlipped ? 1 : 0),
    duration: Duration(milliseconds: context.hasMotion ? 450 : 0),
    curve: Curves.easeInOutCubic,
    builder: (context, turn, _) {
      final isBack = turn > 0.5;

      return Transform(
        alignment: Alignment.center,
        transform: Matrix4.identity()
          ..setEntry(3, 2, 0.0012)
          // Sisi belakang diputar balik supaya tulisannya tidak terbalik.
          ..rotateY((isBack ? turn - 1 : turn) * math.pi),
        child: isBack ? back : front,
      );
    },
  );
}
