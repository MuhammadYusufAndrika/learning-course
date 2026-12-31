import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../core/widgets/common.dart';
import '../application/conversation_state.dart';
import 'conversation_widgets.dart';

class HistoryPage extends ConsumerWidget {
  const HistoryPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final title = context.t('Your conversations');

    return AsyncPage(
      title: title,
      value: ref.watch(conversationHistoryProvider),
      onRetry: () => ref.invalidate(conversationHistoryProvider),
      builder: (page) => PageScaffold(
        title: title,
        spacing: 12,
        onEnd: ref.read(conversationHistoryProvider.notifier).loadMore,
        onRefresh: () => ref.refresh(conversationHistoryProvider.future),
        children: [
          if (page.items.isEmpty)
            EmptyNote(
              context.t('You have not talked with a tutor yet.'),
              action: context.t('Start talking'),
              onAction: () => context.go('/tutor'),
            ),
          for (final item in page.items) ConversationTile(item, key: ValueKey(item.id)),
        ],
      ),
    );
  }
}
