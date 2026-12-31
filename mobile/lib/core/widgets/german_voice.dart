import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_tts/flutter_tts.dart';
import 'package:just_audio/just_audio.dart';

import '../../app/l10n.dart';
import '../../app/theme.dart';

/// Rekaman kata jika ada, atau suara Jerman di perangkat.
class GermanVoice {
  final FlutterTts _tts = FlutterTts();
  final AudioPlayer _player = AudioPlayer();

  Future<bool> prepare() async {
    if (await _tts.isLanguageAvailable('de-DE') != true) {
      return false;
    }

    await _tts.setLanguage('de-DE');
    // Sedikit lebih lambat dari bicara biasa.
    await _tts.setSpeechRate(0.45);

    return true;
  }

  Future<void> speak(String text, String? audioUrl) async {
    if (audioUrl == null) {
      await _tts.stop();
      await _tts.speak(text);

      return;
    }

    try {
      await _player.setUrl(audioUrl);
      await _player.play();
    } on Exception {
      // Rekamannya tidak terjangkau; suara perangkat lebih baik daripada diam.
      await _tts.speak(text);
    }
  }

  Future<void> dispose() async {
    await _tts.stop();
    await _player.dispose();
  }
}

final germanVoiceProvider = Provider((ref) {
  final voice = GermanVoice();
  ref.onDispose(voice.dispose);

  return voice;
});

/// Bernilai false jika perangkat tidak punya suara Jerman.
final hasGermanVoiceProvider = FutureProvider<bool>((ref) => ref.watch(germanVoiceProvider).prepare());

/// Tanpa rekaman dan tanpa suara Jerman, tombolnya tidak tampil.
class SpeakButton extends ConsumerWidget {
  const SpeakButton({super.key, required this.text, this.audioUrl, this.color});

  final String text;
  final String? audioUrl;
  final Color? color;

  @override
  Widget build(BuildContext context, WidgetRef ref) =>
      audioUrl == null && ref.watch(hasGermanVoiceProvider).value != true
      ? const SizedBox.shrink()
      : IconButton(
          icon: const Icon(Icons.volume_up),
          color: color ?? context.tone().strong,
          tooltip: context.t('Listen to “:text”', {'text': text}),
          onPressed: () => ref.read(germanVoiceProvider).speak(text, audioUrl),
        );
}

/// Kata dengan artikelnya. Warna artikel membantu mengingat gender kata.
class GermanWord extends StatelessWidget {
  const GermanWord({super.key, required this.german, this.article, this.style});

  final String german;
  final String? article;
  final TextStyle? style;

  @override
  Widget build(BuildContext context) => Text.rich(
    TextSpan(
      style: style ?? context.texts.titleLarge,
      locale: const Locale('de'),
      children: [
        if (article != null)
          TextSpan(
            text: '$article ',
            style: switch (Tone.ofArticle(article)) {
              final tone? => TextStyle(color: context.tone(tone).strong),
              null => null,
            },
          ),
        TextSpan(text: german),
      ],
    ),
  );
}
