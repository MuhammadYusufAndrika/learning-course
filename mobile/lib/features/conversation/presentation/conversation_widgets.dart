import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/labels.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/speech_bubble.dart';
import '../data/conversation.dart';

String conversationTitle(BuildContext context, Conversation item) =>
    item.scenarioTitle ?? context.t(Labels.conversationModes[item.mode]?.$1 ?? '');

/// Foto tutor, atau wajah berwarna dengan mulut yang mengikuti [level] suaranya. Sama seperti di website.
class TutorAvatar extends StatelessWidget {
  const TutorAvatar(this.tutor, {super.key, this.radius = 24, this.level = 0});

  final Tutor? tutor;
  final double radius;

  /// Kerasnya suara tutor, dari 0 sampai 1.
  final double level;

  @override
  Widget build(BuildContext context) {
    final url = tutor?.avatarUrl;

    return ExcludeSemantics(
      child: CircleAvatar(
        radius: radius,
        backgroundColor: context.tone(Tone.ofName(tutor?.name ?? '')).bright,
        foregroundImage: url == null ? null : NetworkImage(url),
        onForegroundImageError: url == null ? null : (_, _) {},
        child: CustomPaint(size: Size.square(radius * 2), painter: _FacePainter(level)),
      ),
    );
  }
}

class _FacePainter extends CustomPainter {
  const _FacePainter(this.level);

  final double level;

  @override
  void paint(Canvas canvas, Size size) {
    final white = Paint()..color = Colors.white;
    final dark = Paint()..color = ink;
    canvas.scale(size.width / 64);

    for (final (eye, pupil) in const [(22.0, 23.0), (42.0, 41.0)]) {
      canvas
        ..drawCircle(Offset(eye, 26), 7, white)
        ..drawCircle(Offset(pupil, 27), 3.4, dark);
    }

    // Diam: senyum tipis. Berbicara: mulut terbuka dari garis yang sama.
    canvas
      ..translate(0, 40)
      ..scale(1, 0.45 + level.clamp(0, 1) * 0.7)
      ..drawPath(
        Path()
          ..moveTo(23, 0)
          ..quadraticBezierTo(32, 4, 41, 0)
          ..quadraticBezierTo(40, 12, 32, 12)
          ..quadraticBezierTo(24, 12, 23, 0),
        dark,
      );
  }

  @override
  bool shouldRepaint(_FacePainter old) => old.level != level;
}

class ConversationTile extends StatelessWidget {
  const ConversationTile(this.item, {super.key});

  final Conversation item;

  @override
  Widget build(BuildContext context) => LinkCard(
    leading: TutorAvatar(item.tutor, radius: 22),
    title: conversationTitle(context, item),
    detail: [
      ?item.tutor?.name,
      ?item.level,
      clock(item.billedSeconds),
      context.dateTime(item.createdAt),
    ].join(' · '),
    trailing: item.isLocked
        ? Icon(Icons.lock, color: context.muted, semanticLabel: context.t('Paid plan'))
        : null,
    onTap: () => context.push('/conversations/${item.id}'),
  );
}

class TranscriptView extends StatelessWidget {
  const TranscriptView({super.key, required this.lines, required this.tutorName});

  final List<Line> lines;
  final String tutorName;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    spacing: 12,
    children: [
      for (final line in lines)
        ToneScope(
          key: ValueKey(line.sequence),
          tone: line.isUser ? Tone.sky : Tone.ofName(tutorName),
          child: SpeechBubble(
            name: line.isUser ? context.t('You') : tutorName,
            text: line.content,
            isRight: line.isUser,
          ),
        ),
    ],
  );
}
