import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/json.dart';
import '../../../core/providers.dart';

class AppNotification {
  const AppNotification({
    required this.id,
    required this.title,
    required this.body,
    required this.path,
    required this.isRead,
    required this.at,
  });

  factory AppNotification.fromJson(Json json) => AppNotification(
    id: json['id'] as String,
    title: json['title'] as String,
    body: json['body'] as String,
    path: json['path'] as String,
    isRead: json['read_at'] != null,
    at: dateOf(json['created_at'])!,
  );

  final String id;
  final String title;
  final String body;

  /// Alamat halaman di website. Aplikasi menerjemahkannya dengan `appPathFor`.
  final String path;
  final bool isRead;
  final DateTime at;
}

/// Pilihan per jenis pemberitahuan, untuk email dan push.
typedef NotificationChoices = ({Map<String, bool> email, Map<String, bool> push});

class NotificationRepository {
  const NotificationRepository(this._api);

  final ApiClient _api;

  Future<Paged<AppNotification>> all({String? cursor}) async =>
      Paged.fromBody(await _api.get('notifications', query: {'cursor': cursor}), AppNotification.fromJson);

  Future<int> unreadCount() async =>
      ((await _api.get('notifications'))['meta'] as Map)['unread_count'] as int;

  Future<void> markAllRead() => _api.post('notifications/read');

  Future<NotificationChoices> choices() async => _choices(await _api.get('notification-preferences'));

  Future<NotificationChoices> choose(String type, {bool? email, bool? push}) async =>
      _choices(await _api.put('notification-preferences', {'type': type, 'email': ?email, 'push': ?push}));

  /// Alamat perangkat ini di Firebase Cloud Messaging.
  Future<void> savePushTarget(String installationId) =>
      _api.put('devices/push-token', {'token': installationId});

  NotificationChoices _choices(Json body) {
    final data = Json.from(body['data'] as Map);

    return (
      email: Map<String, bool>.from(objectOf(data['email'])),
      push: Map<String, bool>.from(objectOf(data['push'])),
    );
  }
}

final notificationRepositoryProvider = Provider((ref) => NotificationRepository(ref.watch(apiProvider)));
