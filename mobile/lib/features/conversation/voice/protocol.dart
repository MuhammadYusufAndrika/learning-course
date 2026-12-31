import '../../../core/json.dart';

/// Potongan ucapan. Potongan dengan [key] sama selalu masuk ke baris yang sama.
class SpeechPart {
  const SpeechPart({required this.isUser, required this.text, this.key, this.startMs, this.endMs});

  final bool isUser;
  final String text;
  final String? key;
  final int? startMs;
  final int? endMs;
}

sealed class VoiceSignal {
  const VoiceSignal();
}

class ProviderReady extends VoiceSignal {
  const ProviderReady();
}

class Spoken extends VoiceSignal {
  const Spoken(this.part);

  final SpeechPart part;
}

class ProviderEnded extends VoiceSignal {
  const ProviderEnded();
}

/// Cara membaca peristiwa dari satu penyedia suara. Buat yang baru untuk tiap percakapan.
sealed class VoiceProtocol {
  VoiceProtocol();

  factory VoiceProtocol.of(String? name) => name == 'gemini' ? GeminiProtocol() : OpenAiProtocol();

  /// Nama data channel yang ditentukan penyedia.
  String get channel;

  /// Pesan setelah tersambung, supaya tutor menyapa lebih dulu.
  Json? get greeting;

  VoiceSignal? read(Json event);
}

/// https://developers.openai.com/api/docs/guides/live-conversations.md
class OpenAiProtocol extends VoiceProtocol {
  @override
  String get channel => 'oai-events';

  @override
  Json? get greeting => null;

  @override
  VoiceSignal? read(Json event) => switch (event['type']) {
    'session.started' => const ProviderReady(),
    final type && ('session.input_transcript.delta' || 'session.output_transcript.delta') => Spoken(
      SpeechPart(
        isUser: type == 'session.input_transcript.delta',
        text: '${event['delta'] ?? ''}',
        startMs: _number(event['start_ms']),
        endMs: _number(event['end_ms']),
      ),
    ),
    'session.closed' => const ProviderEnded(),
    _ => null,
  };

  static int _number(Object? value) => value is num ? value.round() : 0;
}

/// https://ai.google.dev/gemini-api/docs/live-api/live-interactions
class GeminiProtocol extends VoiceProtocol {
  final Map<String, bool> _isUser = {};

  @override
  String get channel => 'events';

  @override
  Json? get greeting => {
    'event_type': 'input',
    'content': [
      {'type': 'text', 'text': 'Hallo!'},
    ],
  };

  @override
  VoiceSignal? read(Json event) {
    final key = '${event['transcript_id'] ?? ''}';

    switch (event['event_type']) {
      case 'interaction.connected':
        return const ProviderReady();
      case 'output.transcript.start':
        _isUser[key] = event['source'] == 'user';

        return null;
      // Teks sementara nanti dikirim ulang dalam bentuk akhirnya.
      case 'output.transcript.delta' when event['transcription_type'] != 'interim':
        return Spoken(SpeechPart(key: key, isUser: _isUser[key] ?? false, text: '${event['text'] ?? ''}'));
      case 'interaction.requires_reconnection' || 'interaction.completed' || 'interaction.cancelled':
        return const ProviderEnded();
      default:
        return null;
    }
  }
}
