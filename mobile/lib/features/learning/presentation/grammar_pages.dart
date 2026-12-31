import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../application/learning_state.dart';
import 'content_view.dart';

class GrammarListPage extends ConsumerWidget {
  const GrammarListPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final title = context.t('Grammar');

    return AsyncPage(
      title: title,
      value: ref.watch(grammarTopicsProvider),
      onRetry: () => ref.invalidate(grammarTopicsProvider),
      builder: (topics) => PageScaffold(
        title: title,
        band: Band(lead: context.t('One short page per topic, with examples to hear.')),
        spacing: 32,
        children: [
          if (topics.isEmpty) EmptyNote(context.t('No grammar topics yet.')),
          for (final level in {for (final topic in topics) topic.level})
            ToneScope(
              tone: Tone.ofLevel(level),
              child: Section(
                title: context.t('Level :level', {'level': level}),
                child: Column(
                  spacing: 12,
                  children: [
                    for (final topic in topics.where((item) => item.level == level))
                      LinkCard(
                        leading: const ToneBadge(icon: Icons.spellcheck),
                        title: topic.title,
                        onTap: () => context.push('/grammar/${topic.id}'),
                      ),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}

class GrammarPage extends ConsumerWidget {
  const GrammarPage({super.key, required this.id});

  final String id;

  @override
  Widget build(BuildContext context, WidgetRef ref) => AsyncPage(
    value: ref.watch(grammarTopicProvider(id)),
    onRetry: () => ref.invalidate(grammarTopicProvider(id)),
    builder: (topic) => PageScaffold(
      band: Band(overline: context.t('Grammar'), heading: topic.title),
      children: [GrammarView(topic)],
    ),
  );
}
