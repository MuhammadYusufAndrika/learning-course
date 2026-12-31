import '../json.dart';

/// Kegagalan yang bisa dijelaskan kepada pengguna.
sealed class Failure implements Exception {
  const Failure();
}

/// Server tidak terjangkau.
class OfflineFailure extends Failure {
  const OfflineFailure();
}

/// Server menolak permintaan. Pesannya sudah dalam bahasa pengguna.
class ApiFailure extends Failure {
  const ApiFailure(this.status, this.code, this.message, [this.details = const {}]);

  factory ApiFailure.fromBody(int status, Object? body) {
    final error = body is Map && body['error'] is Map ? body['error'] as Map : const {};
    final details = error['details'];

    return ApiFailure(
      status,
      error['code'] as String? ?? 'server_error',
      error['message'] as String? ?? '',
      details is Map ? Json.from(details) : const {},
    );
  }

  final int status;
  final String code;
  final String message;
  final Json details;

  /// Pesan validasi untuk satu isian.
  String? field(String name) {
    final messages = code == 'validation_failed' ? details[name] : null;

    return messages is List && messages.isNotEmpty ? '${messages.first}' : null;
  }

  /// Fitur ini memerlukan paket berbayar.
  bool get needsPlan => code == 'entitlement_required' || code == 'daily_limit_reached';

  @override
  String toString() => 'ApiFailure($status, $code)';
}
