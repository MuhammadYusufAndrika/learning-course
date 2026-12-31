import 'package:flutter/material.dart';

import '../../app/theme.dart';
import 'common.dart';

/// Satu baris percakapan dalam warna pembicaranya.
class SpeechBubble extends StatelessWidget {
  const SpeechBubble({
    super.key,
    required this.name,
    required this.text,
    this.detail,
    this.isRight = false,
    this.trailing,
  });

  final String name;
  final String text;
  final String? detail;
  final bool isRight;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) {
    const round = Radius.circular(22);
    const tail = Radius.circular(6);

    return FractionallySizedBox(
      widthFactor: 0.88,
      alignment: isRight ? Alignment.centerRight : Alignment.centerLeft,
      child: Column(
        crossAxisAlignment: isRight ? CrossAxisAlignment.end : CrossAxisAlignment.start,
        spacing: 4,
        children: [
          Text(name, style: context.texts.labelMedium?.copyWith(color: context.tone().strong)),
          Container(
            padding: EdgeInsets.fromLTRB(16, 12, trailing == null ? 16 : 4, 12),
            decoration: BoxDecoration(
              color: context.tone().soft,
              borderRadius: BorderRadius.only(
                topLeft: isRight ? round : tail,
                topRight: isRight ? tail : round,
                bottomLeft: round,
                bottomRight: round,
              ),
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Flexible(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        text,
                        locale: const Locale('de'),
                        style: context.texts.bodyLarge?.copyWith(fontWeight: FontWeight.w500),
                      ),
                      if (detail != null) Muted(detail!),
                    ],
                  ),
                ),
                ?trailing,
              ],
            ),
          ),
        ],
      ),
    );
  }
}
