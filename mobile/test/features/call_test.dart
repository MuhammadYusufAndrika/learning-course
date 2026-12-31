import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:german_course/core/api/api_client.dart';
import 'package:german_course/core/json.dart';
import 'package:german_course/features/conversation/data/conversation.dart';
import 'package:german_course/features/conversation/data/conversation_repository.dart';
import 'package:german_course/features/conversation/voice/call.dart';
import 'package:german_course/features/conversation/voice/voice_link.dart';

import '../support/fake_server.dart';

class FakeLink implements VoiceLink {
  FakeLink({this.microphone});

  final MicrophoneProblem? microphone;
  final List<String> sent = [];
  bool isMuted = false;
  bool isSilent = false;
  bool isClosed = false;
  String? answer;
  late void Function(String) say;
  late VoidCallback fail;
  late VoidCallback hangUp;

  @override
  final ValueNotifier<VoiceLevels> levels = ValueNotifier((user: 0, tutor: 0));

  @override
  Future<void> openMicrophone() async {
    if (microphone != null) {
      throw MicrophoneFailure(microphone!);
    }
  }

  @override
  Future<String> prepare({
    required String channel,
    required void Function(String message) onMessage,
    required VoidCallback onFailed,
    required VoidCallback onClosed,
  }) async {
    say = onMessage;
    fail = onFailed;
    hangUp = onClosed;

    return 'v=0';
  }

  @override
  Future<void> accept(String answer) async => this.answer = answer;

  @override
  void send(String message) => sent.add(message);

  @override
  void mute(bool isMuted) => this.isMuted = isMuted;

  @override
  void silence() => isSilent = true;

  @override
  Future<void> close() async => isClosed = true;
}

Json conversation({String status = 'created', String protocol = 'openai'}) => {
  'id': 'c1',
  'status': status,
  'mode': 'free',
  'level': 'A1',
  'created_at': '2026-01-01T00:00:00Z',
  'is_locked': false,
  'protocol': protocol,
};

void main() {
  late FakeServer server;
  late FakeLink link;

  setUp(() {
    link = FakeLink();
    server = FakeServer({
      'POST auth/refresh': (_) => ok(session(1)),
      'POST ai/sessions/c1/initialize': (_) => ok({'sdp_answer': 'jawaban', 'max_seconds': 300}),
      'PUT ai/sessions/c1/transcript': (_) => ok({'status': 'active'}),
      'POST ai/sessions/c1/complete': (_) => ok(conversation(status: 'completed')),
    });
  });

  Call create({
    String protocol = 'openai',
    Duration report = const Duration(minutes: 1),
    Duration silent = const Duration(minutes: 1),
  }) => Call(
    conversation: Conversation.fromJson(conversation(protocol: protocol)),
    repository: ConversationRepository(
      ApiClient(tokens: MemoryTokenStore('refresh-0'), cache: MemoryCache(), adapter: server),
    ),
    createLink: () => link,
    reportEvery: report,
    silentTutorAfter: silent,
    retryDelay: Duration.zero,
  );

  const spoken = '{"type":"session.output_transcript.delta","delta":"Hallo!","start_ms":0,"end_ms":500}';

  Future<void> settle([int ms = 5]) => Future<void>.delayed(Duration(milliseconds: ms));

  test('percakapan dari awal sampai akhir', () async {
    final call = create(report: const Duration(milliseconds: 20));

    await call.start();
    expect(call.phase, CallPhase.live);
    expect(call.timeLeft!.value, 300);
    expect(link.answer, 'jawaban');

    link.say(spoken);
    expect(call.lines.single.content, 'Hallo!');
    call.toggleMute();
    expect(link.isMuted, isTrue);

    await settle(40);
    final report = server.sent('PUT ai/sessions/c1/transcript').first.body['messages'] as List;
    expect(report.single, containsPair('speaker', 'tutor'));

    await call.end();
    expect(call.phase, CallPhase.finished);
    expect(link.isSilent, isTrue);
    expect(link.isClosed, isTrue);
    expect(server.sent('POST ai/sessions/c1/complete').single.body['connection_failed'], isFalse);
  });

  test('Gemini disapa lebih dulu', () async {
    final call = create(protocol: 'gemini');
    await call.start();

    link.say('{"event_type":"interaction.connected"}');

    expect(link.sent.single, contains('Hallo!'));
    await call.end();
  });

  test('izin mikrofon yang ditolak tidak memakai kuota', () async {
    link = FakeLink(microphone: MicrophoneProblem.noPermission);
    final call = create();

    await call.start();

    expect(call.phase, CallPhase.idle);
    expect(call.problem, MicrophoneProblem.noPermission);
    expect(server.requests, isEmpty);
  });

  test('penolakan server tampil dengan pesannya', () async {
    server.routes['POST ai/sessions/c1/initialize'] = (_) =>
        refused(409, 'quota_insufficient', 'Menit AI Anda habis.');
    final call = create();

    await call.start();

    expect(call.phase, CallPhase.failed);
    expect('${call.problem}', contains('quota_insufficient'));
    expect(server.sent('POST ai/sessions/c1/complete'), isEmpty);
  });

  test('tutor yang tetap diam dilaporkan sebagai sambungan gagal', () async {
    server.routes['POST ai/sessions/c1/complete'] = (_) => ok(conversation(status: 'failed'));
    final call = create(silent: const Duration(milliseconds: 10));

    await call.start();
    await settle(40);

    expect(call.phase, CallPhase.failed);
    expect(server.sent('POST ai/sessions/c1/complete').single.body['connection_failed'], isTrue);
  });

  test('percakapan yang sudah diakhiri server ikut berakhir di perangkat', () async {
    server.routes['PUT ai/sessions/c1/transcript'] = (_) => ok({'status': 'completed'});
    final call = create(report: const Duration(milliseconds: 10));

    await call.start();
    await settle(40);

    expect(call.phase, CallPhase.finished);
  });

  test('baris yang gagal terkirim dikirim lagi saat berakhir', () async {
    final call = create(report: const Duration(milliseconds: 10));
    await call.start();
    server.isReachable = false;
    link.say(spoken);
    await settle(25);

    server.isReachable = true;
    server.routes['PUT ai/sessions/c1/transcript'] = (_) => refused(500, 'server_error');
    await call.end();

    expect(server.sent('POST ai/sessions/c1/complete').last.body['messages'], hasLength(1));
  });

  test('sambungan suara yang putus mengakhiri percakapan', () async {
    final call = create();
    await call.start();

    link.hangUp();
    await settle();

    expect(call.phase, CallPhase.finished);
  });

  test('meninggalkan halaman tetap mengakhiri percakapan di server', () async {
    final call = create();
    await call.start();

    call.dispose();
    await settle();

    expect(server.sent('POST ai/sessions/c1/complete'), hasLength(1));
    expect(link.isClosed, isTrue);
  });

  test('halaman yang ditinggalkan saat masih menyambung tidak membiarkan sesi terbuka', () async {
    server.delay = const Duration(milliseconds: 10);
    final call = create();
    unawaited(call.start());
    await settle(15);

    call.dispose();
    await settle(80);

    expect(server.sent('POST ai/sessions/c1/complete'), isNotEmpty);
    expect(link.isClosed, isTrue);
  });
}
