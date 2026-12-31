import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Refresh token disimpan terenkripsi oleh sistem. Access token hanya ada di memori.
abstract interface class TokenStore {
  Future<String?> read();

  Future<void> write(String? refreshToken);
}

class SecureTokenStore implements TokenStore {
  static const _storage = FlutterSecureStorage(
    iOptions: IOSOptions(accessibility: KeychainAccessibility.first_unlock_this_device),
  );
  static const _key = 'refresh_token';

  @override
  Future<String?> read() => _storage.read(key: _key);

  @override
  Future<void> write(String? refreshToken) =>
      refreshToken == null ? _storage.delete(key: _key) : _storage.write(key: _key, value: refreshToken);
}
