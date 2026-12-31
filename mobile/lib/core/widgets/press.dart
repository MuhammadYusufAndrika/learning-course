import 'package:flutter/material.dart';

import '../../app/theme.dart';

/// Bentuk tombol dengan tepi bawah yang tebal. Saat ditekan, permukaannya turun menutupi tepi itu.
class PressBorder extends OutlinedBorder {
  const PressBorder({
    super.side,
    required this.radius,
    this.edge,
    this.depth = defaultDepth,
    this.isDown = false,
  });

  static const double defaultDepth = 4;

  final double radius;

  /// Warna tepinya. Tanpa nilai, tepinya warna permukaan yang lebih gelap.
  final Color? edge;
  final double depth;
  final bool isDown;

  double get _left => isDown ? 0 : depth;

  RRect _outer(Rect rect) =>
      RRect.fromLTRBR(rect.left, rect.top + depth - _left, rect.right, rect.bottom, Radius.circular(radius));

  RRect _face(Rect rect) {
    final outer = _outer(rect);

    return RRect.fromLTRBR(outer.left, outer.top, outer.right, outer.bottom - _left, Radius.circular(radius));
  }

  @override
  PressBorder copyWith({BorderSide? side}) =>
      PressBorder(side: side ?? this.side, radius: radius, edge: edge, depth: depth, isDown: isDown);

  @override
  ShapeBorder scale(double t) =>
      PressBorder(side: side.scale(t), radius: radius * t, edge: edge, depth: depth * t, isDown: isDown);

  @override
  Path getOuterPath(Rect rect, {TextDirection? textDirection}) => Path()..addRRect(_outer(rect));

  @override
  Path getInnerPath(Rect rect, {TextDirection? textDirection}) =>
      Path()..addRRect(_face(rect).deflate(side.width));

  @override
  void paint(Canvas canvas, Rect rect, {TextDirection? textDirection}) {
    final face = _face(rect);

    if (_left > 0) {
      canvas.drawDRRect(_outer(rect), face, Paint()..color = edge ?? Colors.black.withValues(alpha: 0.28));
    }

    if (side.style != BorderStyle.none) {
      canvas.drawRRect(
        face.deflate(side.width / 2),
        Paint()
          ..style = PaintingStyle.stroke
          ..strokeWidth = side.width
          ..color = side.color,
      );
    }
  }

  @override
  bool operator ==(Object other) =>
      other is PressBorder &&
      other.side == side &&
      other.radius == radius &&
      other.edge == edge &&
      other.depth == depth &&
      other.isDown == isDown;

  @override
  int get hashCode => Object.hash(side, radius, edge, depth, isDown);
}

/// Kartu yang bisa ditekan dan terasa seperti tombol. Tanpa [onTap], kartunya datar.
class PressCard extends StatefulWidget {
  const PressCard({
    super.key,
    required this.child,
    this.onTap,
    this.color,
    this.line,
    this.isSelected = false,
    this.padding = const EdgeInsets.all(16),
    this.radius = 20,
    this.depth = PressBorder.defaultDepth,
  });

  final Widget child;
  final VoidCallback? onTap;

  /// Warna permukaan. Tanpa nilai: putih dengan garis tepi.
  final Color? color;
  final Color? line;
  final bool isSelected;
  final EdgeInsets padding;
  final double radius;
  final double depth;

  @override
  State<PressCard> createState() => _PressCardState();
}

class _PressCardState extends State<PressCard> {
  bool _isDown = false;

  @override
  Widget build(BuildContext context) {
    final tone = context.tone();
    final line =
        widget.line ??
        (widget.isSelected
            ? tone.strong
            : widget.color == null
            ? context.colors.outlineVariant
            : null);
    final depth = widget.onTap == null ? 0.0 : widget.depth;
    final shape = PressBorder(
      radius: widget.radius,
      side: line == null ? BorderSide.none : BorderSide(color: line, width: 2),
      edge: line,
      depth: depth,
      isDown: _isDown,
    );

    return Material(
      color: widget.color ?? (widget.isSelected ? tone.soft : context.colors.surfaceContainerLow),
      shape: shape,
      animationDuration: const Duration(milliseconds: 80),
      child: InkWell(
        onTap: widget.onTap,
        onHighlightChanged: (isDown) => setState(() => _isDown = isDown),
        customBorder: shape,
        child: Padding(
          padding: widget.padding + EdgeInsets.only(top: _isDown ? depth : 0, bottom: _isDown ? 0 : depth),
          child: widget.child,
        ),
      ),
    );
  }
}
