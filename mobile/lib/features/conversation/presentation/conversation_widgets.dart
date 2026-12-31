import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/labels.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../data/conversation.dart';

String conversationTitle(BuildContext context, Conversation item) =>
    item.scenarioTitle ?? context.t(Labels.conversationModes[item.mode]?.$1 ?? '');

class TutorAvatar extends StatelessWidget {
  const TutorAvatar(this.tutor, {super.key, this.radius = 24});

  final Tutor? tutor;
  final double radius;

  @override
  Widget build(BuildContext context) {
    final url = tutor?.avatarUrl;
    final initials = (tutor?.name ?? 'AI').split(' ').take(2).map((word) => word.characters.first).join();

    return ExcludeSemantics(
      child: CircleAvatar(
        radius: radius,
        backgroundColor: context.colors.primary,
        foregroundImage: url == null ? null : NetworkImage(url),
        onForegroundImageError: url == null ? null : (_, _) {},
        child: Text(
          initials,
          style: TextStyle(
            color: context.colors.onPrimary,
            fontSize: radius * 0.8,
            fontWeight: FontWeight.w600,
          ),
        ),
      ),
    );
  }
}

class ConversationTile extends StatelessWidget {
  const ConversationTile(this.item, {super.key});

  final Conversation item;

  @override
  Widget build(BuildContext context) => ListTile(
    leading: TutorAvatar(item.tutor, radius: 20),
    title: Text(conversationTitle(context, item)),
    subtitle: Text(
      [
        ?item.tutor?.name,
        ?item.level,
        clock(item.billedSeconds),
        context.dateTime(item.createdAt),
      ].join(' · '),
    ),
    trailing: item.isLocked
        ? Icon(Icons.lock_outline, semanticLabel: context.t('Paid plan'))
        : const Icon(Icons.chevron_right),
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
    children: [for (final line in lines) _Bubble(line, tutorName, key: ValueKey(line.sequence))],
  );
}

class _Bubble extends StatelessWidget {
  const _Bubble(this.line, this.tutorName, {super.key});

  final Line line;
  final String tutorName;

  @override
  Widget build(BuildContext context) {
    final isUser = line.isUser;
    const corner = Radius.circular(18);

    return FractionallySizedBox(
      widthFactor: 0.85,
      alignment: isUser ? Alignment.centerRight : Alignment.centerLeft,
      child: Column(
        crossAxisAlignment: isUser ? CrossAxisAlignment.end : CrossAxisAlignment.start,
        spacing: 4,
        children: [
          Muted(isUser ? context.t('You') : tutorName, style: context.texts.bodySmall),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            decoration: BoxDecoration(
              color: isUser ? context.colors.primary : context.colors.surfaceContainerHigh,
              borderRadius: BorderRadius.only(
                topLeft: isUser ? corner : const Radius.circular(4),
                topRight: isUser ? const Radius.circular(4) : corner,
                bottomLeft: corner,
                bottomRight: corner,
              ),
            ),
            child: Text(
              line.content,
              locale: const Locale('de'),
              style: context.texts.bodyLarge?.copyWith(
                color: isUser ? context.colors.onPrimary : context.colors.onSurface,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
