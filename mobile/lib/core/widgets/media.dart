import 'package:flutter/material.dart';
import 'package:just_audio/just_audio.dart';
import 'package:video_player/video_player.dart';

import '../../app/l10n.dart';
import '../../app/theme.dart';

/// Gambar dari server. Tanpa koneksi, teks penggantinya yang tampil.
class NetworkPicture extends StatelessWidget {
  const NetworkPicture({super.key, required this.url, this.alt});

  final String url;
  final String? alt;

  @override
  Widget build(BuildContext context) => ClipRRect(
    borderRadius: BorderRadius.circular(20),
    child: Image.network(
      url,
      semanticLabel: alt,
      excludeFromSemantics: alt == null,
      errorBuilder: (context, _, _) => MediaUnavailable(text: alt),
    ),
  );
}

class MediaUnavailable extends StatelessWidget {
  const MediaUnavailable({super.key, this.text});

  final String? text;

  @override
  Widget build(BuildContext context) => Container(
    width: double.infinity,
    padding: const EdgeInsets.all(16),
    decoration: BoxDecoration(
      color: context.colors.surfaceContainerHigh,
      borderRadius: BorderRadius.circular(20),
    ),
    child: Text([?text, context.t('This file could not be loaded.')].join('\n')),
  );
}

class AudioBar extends StatefulWidget {
  const AudioBar({super.key, required this.url});

  final String url;

  @override
  State<AudioBar> createState() => _AudioBarState();
}

class _AudioBarState extends State<AudioBar> {
  final _player = AudioPlayer();
  late final Future<Duration?> _loading = _player.setUrl(widget.url);

  @override
  void dispose() {
    _player.dispose();
    super.dispose();
  }

  Future<void> _toggle(PlayerState? state) async {
    if (state?.playing == true && state?.processingState != ProcessingState.completed) {
      await _player.pause();

      return;
    }

    if (state?.processingState == ProcessingState.completed) {
      await _player.seek(Duration.zero);
    }

    await _player.play();
  }

  @override
  Widget build(BuildContext context) => FutureBuilder(
    future: _loading,
    builder: (context, loading) {
      if (loading.hasError) {
        return const MediaUnavailable();
      }

      return StreamBuilder(
        stream: _player.playerStateStream,
        builder: (context, snapshot) {
          final state = snapshot.data;
          final isPlaying = state?.playing == true && state?.processingState != ProcessingState.completed;

          return Container(
            padding: const EdgeInsets.fromLTRB(10, 10, 18, 10),
            decoration: BoxDecoration(color: context.tone().soft, borderRadius: BorderRadius.circular(20)),
            child: Row(
              children: [
                IconButton.filled(
                  style: IconButton.styleFrom(minimumSize: const Size.square(52)),
                  onPressed: loading.connectionState == ConnectionState.done ? () => _toggle(state) : null,
                  icon: Icon(isPlaying ? Icons.pause : Icons.play_arrow),
                  tooltip: isPlaying ? context.t('Pause') : context.t('Play'),
                ),
                Expanded(
                  child: StreamBuilder(
                    stream: _player.positionStream,
                    builder: (context, position) => _Seek(
                      position: position.data ?? Duration.zero,
                      length: _player.duration ?? Duration.zero,
                      onSeek: _player.seek,
                    ),
                  ),
                ),
              ],
            ),
          );
        },
      );
    },
  );
}

class _Seek extends StatelessWidget {
  const _Seek({required this.position, required this.length, required this.onSeek});

  final Duration position;
  final Duration length;
  final ValueChanged<Duration> onSeek;

  @override
  Widget build(BuildContext context) {
    final end = length.inMilliseconds.toDouble();

    return Row(
      children: [
        Expanded(
          child: Slider(
            max: end == 0 ? 1 : end,
            value: position.inMilliseconds.toDouble().clamp(0, end),
            label: context.t('Position'),
            onChanged: end == 0 ? null : (value) => onSeek(Duration(milliseconds: value.round())),
          ),
        ),
        Text(clock((length - position).inSeconds.clamp(0, 86400))),
      ],
    );
  }
}

class VideoBox extends StatefulWidget {
  const VideoBox({super.key, required this.url});

  final String url;

  @override
  State<VideoBox> createState() => _VideoBoxState();
}

class _VideoBoxState extends State<VideoBox> {
  late final _video = VideoPlayerController.networkUrl(Uri.parse(widget.url));
  late final Future<void> _loading = _video.initialize();

  @override
  void dispose() {
    _video.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => FutureBuilder(
    future: _loading,
    builder: (context, loading) {
      if (loading.hasError) {
        return const MediaUnavailable();
      }

      if (loading.connectionState != ConnectionState.done) {
        return const AspectRatio(
          aspectRatio: 16 / 9,
          child: Center(child: CircularProgressIndicator()),
        );
      }

      return ValueListenableBuilder(
        valueListenable: _video,
        builder: (context, value, _) => Column(
          children: [
            ClipRRect(
              borderRadius: BorderRadius.circular(20),
              child: AspectRatio(aspectRatio: value.aspectRatio, child: VideoPlayer(_video)),
            ),
            Row(
              children: [
                IconButton(
                  onPressed: value.isPlaying ? _video.pause : _video.play,
                  icon: Icon(value.isPlaying ? Icons.pause : Icons.play_arrow),
                  tooltip: value.isPlaying ? context.t('Pause') : context.t('Play'),
                ),
                Expanded(
                  child: _Seek(position: value.position, length: value.duration, onSeek: _video.seekTo),
                ),
              ],
            ),
          ],
        ),
      );
    },
  );
}
