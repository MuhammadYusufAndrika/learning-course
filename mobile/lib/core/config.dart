import 'package:flutter/foundation.dart';

/// Pengaturan yang ditentukan saat build, bukan rahasia.
abstract final class Config {
  /// Alamat server, misalnya `--dart-define=API_URL=https://example.com`.
  /// Tanpa nilai, build debug memakai server lokal seperti terlihat dari emulator Android.
  static const String serverUrl = String.fromEnvironment(
    'API_URL',
    defaultValue: kDebugMode ? 'http://10.0.2.2:8000' : '',
  );

  static const String appName = 'E-Learning BPI';
}
