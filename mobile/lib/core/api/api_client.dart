import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';

import '../config.dart';
import '../json.dart';
import 'failure.dart';
import 'response_cache.dart';
import 'token_store.dart';

/// Satu-satunya jalan ke server. Mengurus token, bahasa, bentuk error, dan salinan offline.
class ApiClient {
  ApiClient({required this.tokens, required this.cache, HttpClientAdapter? adapter})
    : _dio = Dio(
        BaseOptions(
          baseUrl: '${Config.serverUrl}/api/v1/',
          connectTimeout: const Duration(seconds: 10),
          sendTimeout: const Duration(seconds: 20),
          receiveTimeout: const Duration(seconds: 30),
          headers: {'Accept': 'application/json'},
          validateStatus: (_) => true,
        ),
      ) {
    if (adapter != null) {
      _dio.httpClientAdapter = adapter;
    }
  }

  final TokenStore tokens;
  final ResponseCache cache;
  final Dio _dio;

  /// Bernilai true selama permintaan terakhir tidak sampai ke server.
  final ValueNotifier<bool> isOffline = ValueNotifier(false);

  /// Dipanggil ketika server mengakhiri sesi perangkat ini.
  void Function(String message)? onSessionEnded;

  String languageCode = 'id';

  String? _accessToken;
  Future<void>? _refreshing;

  Future<Json> get(String path, {Map<String, Object?>? query}) => send('GET', path, query: query);

  Future<Json> post(String path, [Object? body]) => send('POST', path, body: body ?? const {});

  Future<Json> put(String path, [Object? body]) => send('PUT', path, body: body ?? const {});

  Future<Json> patch(String path, Object body) => send('PATCH', path, body: body);

  Future<Json> delete(String path, [Object? body]) => send('DELETE', path, body: body);

  /// Seperti [get], tetapi tanpa koneksi memakai jawaban terakhir yang tersimpan.
  Future<Json> getSaved(String path) async {
    final key = '$languageCode $path';

    try {
      final body = await get(path);
      await cache.write(key, body);

      return body;
    } on OfflineFailure {
      final saved = await cache.read(key);

      if (saved == null) {
        rethrow;
      }

      return saved;
    }
  }

  Future<Json> send(String method, String path, {Object? body, Map<String, Object?>? query}) async {
    if (_accessToken == null) {
      await _refresh(null);
    }

    final used = _accessToken;
    var response = await _request(method, path, body: body, query: query, token: used);

    if (response.statusCode == 401) {
      await _refresh(used);
      response = await _request(method, path, body: body, query: query, token: _accessToken);
    }

    final failure = _failure(response);

    if (failure != null) {
      if (failure.status == 401 || failure.code == 'account_suspended') {
        await _endSession(failure.message);
      }

      throw failure;
    }

    return _body(response);
  }

  /// Permintaan tanpa sesi, seperti masuk dan mendaftar.
  Future<Json> sendAsGuest(String method, String path, [Object? body]) async {
    final response = await _request(method, path, body: body);

    return switch (_failure(response)) {
      final failure? => throw failure,
      null => _body(response),
    };
  }

  /// Memulai sesi dari jawaban login, pendaftaran, atau refresh.
  Future<void> startSession(Json tokenData) async {
    // Disimpan dulu: token lama sudah tidak berlaku di server.
    await tokens.write(tokenData['refresh_token'] as String);
    _accessToken = tokenData['access_token'] as String;
  }

  Future<void> forgetSession() async {
    _accessToken = null;
    await tokens.write(null);
    await cache.clear();
  }

  /// Hanya satu penukaran token berjalan pada satu waktu; permintaan lain menunggu hasilnya.
  Future<void> _refresh(String? rejected) {
    if (_accessToken != null && _accessToken != rejected) {
      return Future.value();
    }

    return _refreshing ??= _exchange().whenComplete(() => _refreshing = null);
  }

  Future<void> _exchange() async {
    final refreshToken = await tokens.read();

    if (refreshToken == null) {
      throw const ApiFailure(401, 'unauthenticated', '');
    }

    final response = await _request('POST', 'auth/refresh', body: {'refresh_token': refreshToken});
    final failure = _failure(response);

    if (failure != null) {
      if (failure.status == 401) {
        await _endSession(failure.message);
      }

      throw failure;
    }

    await startSession(Json.from(_body(response)['data'] as Map));
  }

  Future<void> _endSession(String message) async {
    await forgetSession();
    onSessionEnded?.call(message);
  }

  Future<Response<Object?>> _request(
    String method,
    String path, {
    Object? body,
    Map<String, Object?>? query,
    String? token,
  }) async {
    try {
      final response = await _dio.request<Object?>(
        path,
        data: body,
        queryParameters: {
          for (final MapEntry(:key, :value) in (query ?? const {}).entries)
            if (value != null && value != '') key: value,
        },
        options: Options(
          method: method,
          headers: {'Accept-Language': languageCode, if (token != null) 'Authorization': 'Bearer $token'},
        ),
      );
      isOffline.value = false;

      return response;
    } on DioException {
      isOffline.value = true;
      throw const OfflineFailure();
    }
  }

  ApiFailure? _failure(Response<Object?> response) {
    final status = response.statusCode ?? 0;

    return status >= 200 && status < 300 ? null : ApiFailure.fromBody(status, response.data);
  }

  Json _body(Response<Object?> response) => response.data is Map ? Json.from(response.data! as Map) : {};
}
