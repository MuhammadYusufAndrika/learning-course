import 'package:flutter_test/flutter_test.dart';
import 'package:german_course/core/api/api_client.dart';
import 'package:german_course/core/api/failure.dart';

import '../support/fake_server.dart';

void main() {
  late FakeServer server;
  late MemoryTokenStore tokens;
  late ApiClient api;
  late int sessions;

  setUp(() {
    sessions = 0;
    tokens = MemoryTokenStore('refresh-0');
    server = FakeServer({
      'POST auth/refresh': (_) => ok(session(++sessions)),
      'GET words': (request) =>
          request.token == 'access-$sessions' ? ok(['Haus']) : refused(401, 'unauthenticated'),
    });
    api = ApiClient(tokens: tokens, cache: MemoryCache(), adapter: server);
  });

  test('permintaan bersamaan hanya menukar token satu kali', () async {
    server.delay = const Duration(milliseconds: 5);

    final answers = await Future.wait([for (var i = 0; i < 5; i++) api.get('words')]);

    expect(answers.map((body) => body['data']), everyElement(['Haus']));
    expect(server.sent('POST auth/refresh'), hasLength(1));
    expect(tokens.token, 'refresh-1');
  });

  test('token yang kedaluwarsa ditukar, lalu permintaannya diulang', () async {
    await api.get('words');
    sessions = 7;

    await api.get('words');

    expect(server.sent('POST auth/refresh'), hasLength(2));
    expect(server.sent('POST auth/refresh').last.body, {'refresh_token': 'refresh-1'});
    expect(tokens.token, 'refresh-8');
  });

  test('sesi yang ditolak server berakhir di perangkat', () async {
    String? message;
    api.onSessionEnded = (text) => message = text;
    server.routes['POST auth/refresh'] = (_) => refused(401, 'invalid_refresh_token', 'Silakan masuk lagi.');

    await expectLater(api.get('words'), throwsA(isA<ApiFailure>()));

    expect(message, 'Silakan masuk lagi.');
    expect(tokens.token, isNull);
  });

  test('gangguan server saat menukar token tidak mengeluarkan pengguna', () async {
    server.routes['POST auth/refresh'] = (_) => refused(503, 'server_error');

    await expectLater(api.get('words'), throwsA(isA<ApiFailure>()));

    expect(tokens.token, 'refresh-0');
  });

  test('akun yang dinonaktifkan langsung dikeluarkan', () async {
    String? message;
    api.onSessionEnded = (text) => message = text;
    server.routes['GET words'] = (_) => refused(403, 'account_suspended', 'Akun dinonaktifkan.');

    await expectLater(api.get('words'), throwsA(isA<ApiFailure>()));

    expect(message, 'Akun dinonaktifkan.');
  });

  test('tanpa koneksi, jawaban terakhir dipakai', () async {
    await api.getSaved('words');
    server.isReachable = false;

    expect((await api.getSaved('words'))['data'], ['Haus']);
    expect(api.isOffline.value, isTrue);
    await expectLater(api.getSaved('courses'), throwsA(isA<OfflineFailure>()));

    // Salinan bahasa lain tidak tercampur.
    api.languageCode = 'en';
    await expectLater(api.getSaved('words'), throwsA(isA<OfflineFailure>()));
  });

  test('penolakan server tidak diganti salinan lama', () async {
    await api.getSaved('words');
    server.routes['GET words'] = (_) => refused(403, 'entitlement_required', 'Perlu paket.');

    await expectLater(
      api.getSaved('words'),
      throwsA(isA<ApiFailure>().having((error) => error.needsPlan, 'needsPlan', isTrue)),
    );
  });

  test('pesan validasi bisa dibaca per isian', () {
    final failure = ApiFailure.fromBody(422, {
      'error': {
        'code': 'validation_failed',
        'message': 'Periksa isian.',
        'details': {
          'email': ['Email sudah dipakai.'],
        },
      },
    });

    expect(failure.field('email'), 'Email sudah dipakai.');
    expect(failure.field('name'), isNull);
    expect(ApiFailure.fromBody(502, '<html>').code, 'server_error');
  });
}
