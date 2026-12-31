import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/json.dart';
import '../../../core/paging.dart';
import '../../auth/application/auth_state.dart';
import '../data/notification_repository.dart';

/// Jumlah pemberitahuan yang belum dibaca.
final unreadCountProvider = FutureProvider<int>((ref) async {
  final userId = ref.watch(userProvider.select((user) => user?.id));

  return userId == null ? 0 : await ref.watch(notificationRepositoryProvider).unreadCount();
});

class Inbox extends PagedList<AppNotification> {
  @override
  Future<Paged<AppNotification>> load(String? cursor) =>
      ref.read(notificationRepositoryProvider).all(cursor: cursor);
}

final inboxProvider = AsyncNotifierProvider.autoDispose<Inbox, Paged<AppNotification>>(Inbox.new);

final notificationChoicesProvider = FutureProvider.autoDispose<NotificationChoices>(
  (ref) => ref.watch(notificationRepositoryProvider).choices(),
);
