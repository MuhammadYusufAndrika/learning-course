import 'package:flutter_test/flutter_test.dart';
import 'package:german_course/features/conversation/voice/protocol.dart';
import 'package:german_course/features/conversation/voice/transcript.dart';

SpeechPart said(String text, {bool isUser = false, int start = 0, int? end, String? key}) =>
    SpeechPart(isUser: isUser, text: text, startMs: start, endMs: end ?? start, key: key);

void main() {
  group('Transcript', () {
    test('potongan dari pembicara yang sama menjadi satu baris', () {
      final transcript = Transcript()
        ..add(said(' Guten'))
        ..add(said(' Tag!', start: 400, end: 700));

      expect(transcript.lines.single.content, 'Guten Tag!');
      expect(transcript.lines.single.endMs, 700);
      expect(transcript.hasTutorSpoken, isTrue);
    });

    test('ucapan yang tumpang tindih tetap di barisnya, dan jeda membuat baris baru', () {
      final transcript = Transcript()
        ..add(said('Wie heißen', end: 500))
        ..add(said('Ich', isUser: true, start: 600, end: 700))
        ..add(said(' Sie?', start: 800, end: 1000))
        ..add(said('Schön.', start: 4000));

      expect(transcript.lines.map((line) => line.content), ['Wie heißen Sie?', 'Ich', 'Schön.']);
    });

    test('kunci dari penyedia menentukan barisnya', () {
      final transcript = Transcript()
        ..add(said('Hallo', key: 'a'))
        ..add(said('Ja', key: 'b', isUser: true))
        ..add(said(' du', key: 'a', start: 9000));

      expect(transcript.lines.map((line) => line.content), ['Hallo du', 'Ja']);
    });

    test('baris kosong tidak dibuat', () {
      final transcript = Transcript()..add(said('  '));

      expect(transcript.lines, isEmpty);
    });

    test('hanya baris yang berubah yang dikirim lagi', () {
      final transcript = Transcript()
        ..add(said('Eins', key: 'a'))
        ..add(said('Zwei', key: 'b'));

      expect(transcript.take(1).single.content, 'Eins');
      final rest = transcript.take(50);
      expect(rest.single.content, 'Zwei');
      expect(transcript.take(50), isEmpty);

      transcript
        ..giveBack(rest)
        ..add(said('!', key: 'a'));
      expect(transcript.take(50).map((line) => line.content), ['Eins!', 'Zwei']);
    });
  });

  group('Protokol', () {
    test('OpenAI', () {
      final protocol = VoiceProtocol.of('openai');

      expect(protocol.channel, 'oai-events');
      expect(protocol.greeting, isNull);
      expect(protocol.read({'type': 'session.started'}), isA<ProviderReady>());
      expect(protocol.read({'type': 'session.closed'}), isA<ProviderEnded>());
      expect(protocol.read({'type': 'session.other'}), isNull);

      final signal = protocol.read({
        'type': 'session.input_transcript.delta',
        'delta': 'Ich',
        'start_ms': 10,
        'end_ms': 20.4,
      });
      expect(
        signal,
        isA<Spoken>()
            .having((item) => item.part.isUser, 'isUser', isTrue)
            .having((item) => item.part.text, 'text', 'Ich')
            .having((item) => item.part.endMs, 'endMs', 20),
      );
    });

    test('Gemini', () {
      final protocol = VoiceProtocol.of('gemini');

      expect(protocol.channel, 'events');
      expect(protocol.greeting, isNotNull);
      expect(protocol.read({'event_type': 'interaction.connected'}), isA<ProviderReady>());
      expect(
        protocol.read({'event_type': 'output.transcript.start', 'transcript_id': 1, 'source': 'user'}),
        isNull,
      );
      expect(
        protocol.read({'event_type': 'output.transcript.delta', 'transcript_id': 1, 'text': 'Ja'}),
        isA<Spoken>().having((item) => item.part.isUser, 'isUser', isTrue),
      );
      expect(
        protocol.read({
          'event_type': 'output.transcript.delta',
          'transcript_id': 1,
          'text': 'J',
          'transcription_type': 'interim',
        }),
        isNull,
      );
      expect(protocol.read({'event_type': 'interaction.completed'}), isA<ProviderEnded>());
    });
  });
}
