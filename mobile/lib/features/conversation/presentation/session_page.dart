import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../core/api/failure.dart';
import '../../../core/widgets/common.dart';
import '../../learning/application/learning_state.dart';
import '../data/conversation.dart';
import '../data/conversation_repository.dart';
import 'call_view.dart';
import 'conversation_widgets.dart';
import 'result_view.dart';

/// Satu percakapan: sebelum dimulai, selama berjalan, atau hasilnya.
class SessionPage extends ConsumerStatefulWidget {
  const SessionPage({super.key, required this.id});

  final String id;

  @override
  ConsumerState<SessionPage> createState() => _SessionPageState();
}

class _SessionPageState extends ConsumerState<SessionPage> {
  AsyncValue<Conversation> _conversation = const AsyncLoading();
  Timer? _poll;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _poll?.cancel();
    super.dispose();
  }

  Future<void> _load() async {
    final repository = ref.read(conversationRepositoryProvider);
    final next = await AsyncValue.guard(() => repository.conversation(widget.id));

    if (!mounted) {
      return;
    }

    // Kegagalan sesaat saat menunggu evaluasi tidak menghapus isi yang sudah tampil.
    if (next.hasValue || !_conversation.hasValue) {
      setState(() => _conversation = next);
    }

    if (_conversation.value?.evaluation?.status == 'pending') {
      _poll = Timer(const Duration(seconds: 3), _load);
    }
  }

  Future<void> _afterCall() async {
    ref.read(studyVersionProvider.notifier).bump();
    await _load();
  }

  /// Suaranya tidak bisa disambungkan lagi, jadi yang tersisa hanya mengakhirinya.
  Future<void> _endInterrupted() async {
    try {
      await ref.read(conversationRepositoryProvider).complete(widget.id);
    } on ApiFailure {
      // Sudah diakhiri server.
    }

    await _afterCall();
  }

  @override
  Widget build(BuildContext context) => AsyncPage(
    value: _conversation,
    onRetry: () {
      setState(() => _conversation = const AsyncLoading());
      _load();
    },
    builder: (conversation) => switch (conversation.status) {
      'created' => CallView(conversation: conversation, onFinished: _afterCall),
      'completed' => ResultView(conversation: conversation, onChanged: _load),
      'failed' || 'canceled' => PageScaffold(
        title: conversationTitle(context, conversation),
        children: [
          EmptyNote(
            context.t('The connection failed. If the tutor never spoke, your AI minutes were not used.'),
          ),
          FilledButton(onPressed: () => context.go('/tutor'), child: Text(context.t('Start again'))),
        ],
      ),
      _ => PageScaffold(
        title: conversationTitle(context, conversation),
        children: [
          Text(
            context.t(
              'This conversation is open on another device, or it was interrupted. You cannot rejoin it here.',
            ),
          ),
          ActionButton(label: context.t('End it and see the feedback'), onPressed: _endInterrupted),
        ],
      ),
    },
  );
}
