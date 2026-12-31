import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:german_course/core/api/response_cache.dart';
import 'package:german_course/core/api/token_store.dart';
import 'package:german_course/core/json.dart';

typedef Request = ({String method, String path, Json body, Map<String, String> query, String? token});
typedef Answer = ({int status, Object? body});
typedef Handler = Answer Function(Request request);

Answer ok(Object? data, {Json? meta}) => (status: 200, body: {'data': data, 'meta': ?meta});

Answer refused(int status, String code, [String message = '', Json details = const {}]) => (
  status: status,
  body: {
    'error': {'code': code, 'message': message, 'details': details, 'request_id': 'r'},
  },
);

const Answer nothing = (status: 204, body: null);

/// Server tiruan untuk pengujian. Alamat yang tidak dikenal dianggap kesalahan di pengujian.
class FakeServer implements HttpClientAdapter {
  FakeServer([Map<String, Handler>? routes]) : routes = {...?routes};

  /// Kunci seperti `GET lessons/1`.
  final Map<String, Handler> routes;
  final List<Request> requests = [];
  bool isReachable = true;

  /// Waktu tunggu tiap jawaban, untuk menguji permintaan yang berjalan bersamaan.
  Duration delay = Duration.zero;

  List<Request> sent(String route) =>
      requests.where((item) => '${item.method} ${item.path}' == route).toList();

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    if (delay > Duration.zero) {
      await Future<void>.delayed(delay);
    }

    if (!isReachable) {
      throw DioException.connectionError(requestOptions: options, reason: 'offline');
    }

    final header = options.headers['Authorization'] as String?;
    final Request request = (
      method: options.method,
      path: options.uri.path.replaceFirst('/api/v1/', ''),
      body: options.data is Map ? Json.from(jsonDecode(jsonEncode(options.data)) as Map) : const {},
      query: options.uri.queryParameters,
      token: header?.replaceFirst('Bearer ', ''),
    );
    requests.add(request);
    final handler = routes['${request.method} ${request.path}'];

    if (handler == null) {
      throw StateError('Tidak ada jawaban untuk ${request.method} ${request.path}');
    }

    final (:status, :body) = handler(request);

    return ResponseBody.fromString(
      body == null ? '' : jsonEncode(body),
      status,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

class MemoryTokenStore implements TokenStore {
  MemoryTokenStore([this.token]);

  String? token;

  @override
  Future<String?> read() async => token;

  @override
  Future<void> write(String? refreshToken) async => token = refreshToken;
}

class MemoryCache implements ResponseCache {
  final Map<String, String> saved = {};

  @override
  Future<Json?> read(String key) async =>
      saved[key] == null ? null : Json.from(jsonDecode(saved[key]!) as Map);

  @override
  Future<void> write(String key, Json body) async => saved[key] = jsonEncode(body);

  @override
  Future<void> clear() async => saved.clear();
}

Json session(int number) => {
  'access_token': 'access-$number',
  'access_expires_at': '2026-01-01T00:00:00Z',
  'refresh_token': 'refresh-$number',
  'refresh_expires_at': '2026-02-01T00:00:00Z',
  'session_id': 's',
};
