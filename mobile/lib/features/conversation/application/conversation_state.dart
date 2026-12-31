import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/json.dart';
import '../../../core/paging.dart';
import '../../learning/application/learning_state.dart';
import '../../subscription/data/subscription.dart';
import '../data/conversation.dart';
import '../data/conversation_repository.dart';

/// Isi halaman tutor: pilihan, sisa waktu, dan persetujuan.
class TutorDesk {
  const TutorDesk({
    required this.tutors,
    required this.scenarios,
    required this.quota,
    required this.runningId,
    required this.consent,
  });

  final List<Tutor> tutors;
  final List<Scenario> scenarios;
  final Quota quota;
  final String? runningId;
  final Consent consent;

  bool get hasEnoughTime => quota.availableSeconds >= quota.minSessionSeconds;

  /// Kalimat alasan percakapan baru belum bisa dimulai, atau null jika bisa.
  String? get blocker => switch (quota.availability) {
    'open' when runningId != null => 'Finish your open conversation first.',
    'open' when quota.needsVerification => 'Confirm your email address to get your free AI minutes.',
    'open' when !hasEnoughTime => 'Your AI minutes are not enough to start a conversation.',
    'open' => null,
    'paused' => 'AI conversations are paused for now. Please try again later.',
    _ => 'AI conversations are not set up yet.',
  };
}

final tutorDeskProvider = FutureProvider.autoDispose<TutorDesk>((ref) async {
  ref.watch(studyVersionProvider);
  final repository = ref.watch(conversationRepositoryProvider);
  final (tutors, scenarios, status, consent) = await (
    repository.tutors(),
    repository.scenarios(),
    repository.quota(),
    repository.consent(),
  ).wait;

  return TutorDesk(
    tutors: tutors,
    scenarios: scenarios,
    quota: status.quota,
    runningId: status.runningId,
    consent: consent,
  );
});

class ConversationHistory extends PagedList<Conversation> {
  @override
  Future<Paged<Conversation>> build() {
    ref.watch(studyVersionProvider);

    return super.build();
  }

  @override
  Future<Paged<Conversation>> load(String? cursor) =>
      ref.read(conversationRepositoryProvider).history(cursor: cursor);
}

final conversationHistoryProvider =
    AsyncNotifierProvider.autoDispose<ConversationHistory, Paged<Conversation>>(ConversationHistory.new);
