import 'dart:async';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/failure.dart';
import '../../../core/providers.dart';
import '../data/notification_repository.dart';
import 'inbox.dart';

enum PushStatus {
  /// Belum diperiksa.
  unknown,

  /// Build ini tidak berisi konfigurasi Firebase.
  notConfigured,

  /// Pengguna belum atau tidak mengizinkan pemberitahuan.
  blocked,

  /// Diizinkan, tetapi Google belum menerima pendaftarannya.
  failed,
  on,
}

typedef PushMessage = ({String title, String body, String? path});

/// Menghubungkan perangkat ini dengan Firebase Cloud Messaging.
class PushController extends Notifier<PushStatus> {
  Future<bool>? _starting;
  final List<StreamSubscription<Object?>> _subscriptions = [];

  @override
  PushStatus build() {
    ref.onDispose(() {
      for (final item in _subscriptions) {
        item.cancel();
      }
    });

    return PushStatus.unknown;
  }

  /// Dipanggil setiap kali akun masuk. Izin hanya diminta sendiri satu kali.
  Future<void> connect() async {
    if (!await (_starting ??= _start())) {
      return;
    }

    final preferences = ref.read(preferencesProvider);

    if (await _isAllowed()) {
      await _register();
    } else if (preferences.getBool('asked_notifications') != true) {
      await preferences.setBool('asked_notifications', true);
      await ask();
    } else {
      state = PushStatus.blocked;
    }
  }

  /// Mengembalikan false jika Android tidak lagi menampilkan pertanyaannya.
  Future<bool> ask() async {
    final settings = await FirebaseMessaging.instance.requestPermission();

    if (settings.authorizationStatus == AuthorizationStatus.denied) {
      state = PushStatus.blocked;

      return false;
    }

    await _register();

    return true;
  }

  /// Perangkat yang sudah keluar dari akun tidak boleh menerima pemberitahuan akun itu.
  Future<void> disconnect() async {
    if (state != PushStatus.on) {
      return;
    }

    state = PushStatus.unknown;

    try {
      await FirebaseMessaging.instance.unregister();
    } on FirebaseException {
      // Server juga melupakan perangkat ini saat sesinya berakhir.
    }
  }

  Future<bool> _start() async {
    try {
      await Firebase.initializeApp();
    } on Object catch (error) {
      if (error is! FirebaseException && error is! PlatformException) {
        rethrow;
      }

      state = PushStatus.notConfigured;

      return false;
    }

    final messaging = FirebaseMessaging.instance;
    _subscriptions
      ..add(messaging.onRegistered.listen(_save))
      ..add(
        FirebaseMessaging.onMessage.listen((message) {
          ref.invalidate(unreadCountProvider);
          ref.read(arrivedMessageProvider.notifier).set(_read(message));
        }),
      )
      ..add(FirebaseMessaging.onMessageOpenedApp.listen(_open));

    final opened = await messaging.getInitialMessage();

    if (opened != null) {
      _open(opened);
    }

    return true;
  }

  Future<bool> _isAllowed() async {
    final settings = await FirebaseMessaging.instance.getNotificationSettings();

    return settings.authorizationStatus == AuthorizationStatus.authorized;
  }

  Future<void> _register() async {
    try {
      // Id perangkatnya datang lewat onRegistered.
      await FirebaseMessaging.instance.register();
      state = PushStatus.on;
    } on FirebaseException {
      // Misalnya Google Play services tidak ada atau sedang tidak terjangkau. Dicoba lagi saat aplikasi dibuka.
      state = PushStatus.failed;
    }
  }

  Future<void> _save(String installationId) async {
    try {
      await ref.read(notificationRepositoryProvider).savePushTarget(installationId);
    } on Failure {
      // Dikirim lagi saat aplikasi dibuka berikutnya.
    }
  }

  void _open(RemoteMessage message) => ref.read(openedPathProvider.notifier).set(_read(message).path);

  PushMessage _read(RemoteMessage message) => (
    title: message.notification?.title ?? '',
    body: message.notification?.body ?? '',
    path: message.data['path'] as String?,
  );
}

final pushProvider = NotifierProvider<PushController, PushStatus>(PushController.new);

class Latest<T> extends Notifier<T?> {
  @override
  T? build() => null;

  void set(T? value) => state = value;
}

/// Pemberitahuan yang datang selagi aplikasi terbuka.
final arrivedMessageProvider = NotifierProvider<Latest<PushMessage>, PushMessage?>(Latest.new);

/// Alamat website dari pemberitahuan yang ditekan, sampai aplikasi siap membukanya.
final openedPathProvider = NotifierProvider<Latest<String>, String?>(Latest.new);
