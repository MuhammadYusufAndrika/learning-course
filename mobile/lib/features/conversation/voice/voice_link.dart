import 'dart:async';
import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:flutter_webrtc/flutter_webrtc.dart';

/// Kerasnya suara, 0 sampai 1.
typedef VoiceLevels = ({double user, double tutor});

enum MicrophoneProblem { noPermission, unavailable }

class MicrophoneFailure implements Exception {
  const MicrophoneFailure(this.problem);

  final MicrophoneProblem problem;
}

/// Sambungan suara langsung antara perangkat dan penyedia.
abstract interface class VoiceLink {
  ValueListenable<VoiceLevels> get levels;

  /// Melempar [MicrophoneFailure] jika mikrofon tidak bisa dipakai.
  Future<void> openMicrophone();

  /// Menyiapkan sambungan dan mengembalikan SDP offer.
  Future<String> prepare({
    required String channel,
    required void Function(String message) onMessage,
    required VoidCallback onFailed,
    required VoidCallback onClosed,
  });

  Future<void> accept(String answer);

  void send(String message);

  void mute(bool isMuted);

  /// Mematikan mikrofon dan suara tutor, tanpa memutus sambungan.
  void silence();

  Future<void> close();
}

class WebRtcLink implements VoiceLink {
  static const _iceTimeout = Duration(seconds: 5);

  @override
  final ValueNotifier<VoiceLevels> levels = ValueNotifier((user: 0, tutor: 0));

  MediaStream? _microphone;
  RTCPeerConnection? _peer;
  RTCDataChannel? _channel;
  MediaStreamTrack? _tutor;
  Timer? _meter;
  bool _isClosed = false;

  @override
  Future<void> openMicrophone() async {
    try {
      _microphone = await navigator.mediaDevices.getUserMedia({
        'audio': {'echoCancellation': true, 'noiseSuppression': true, 'autoGainControl': true},
        'video': false,
      });
    } catch (error) {
      // Plugin melempar teks biasa, bukan Exception.
      throw MicrophoneFailure(
        '$error'.contains('NotAllowedError') ? MicrophoneProblem.noPermission : MicrophoneProblem.unavailable,
      );
    }
  }

  @override
  Future<String> prepare({
    required String channel,
    required void Function(String message) onMessage,
    required VoidCallback onFailed,
    required VoidCallback onClosed,
  }) async {
    final peer = _peer = await createPeerConnection({'sdpSemantics': 'unified-plan'});
    final gathered = Completer<void>();
    peer
      ..onTrack = (event) {
        _tutor = event.track;
      }
      ..onConnectionState = (state) {
        if (state == RTCPeerConnectionState.RTCPeerConnectionStateFailed && !_isClosed) {
          onFailed();
        }
      }
      ..onIceGatheringState = (state) {
        if (state == RTCIceGatheringState.RTCIceGatheringStateComplete && !gathered.isCompleted) {
          gathered.complete();
        }
      };

    for (final track in _microphone!.getAudioTracks()) {
      await peer.addTrack(track, _microphone!);
    }

    _channel = await peer.createDataChannel(channel, RTCDataChannelInit())
      ..onMessage = (message) {
        onMessage(message.isBinary ? utf8.decode(message.binary) : message.text);
      }
      ..onDataChannelState = (state) {
        if (state == RTCDataChannelState.RTCDataChannelClosed && !_isClosed) {
          onClosed();
        }
      };

    await peer.setLocalDescription(await peer.createOffer());
    // Kandidat yang terkumpul sampai batas waktu biasanya sudah cukup untuk tersambung.
    await gathered.future.timeout(_iceTimeout, onTimeout: () {});

    return (await peer.getLocalDescription())?.sdp ?? '';
  }

  @override
  Future<void> accept(String answer) async {
    await _peer!.setRemoteDescription(RTCSessionDescription(answer, 'answer'));
    // Pengeras suara, kecuali headset sedang tersambung.
    await Helper.setSpeakerphoneOnButPreferBluetooth();
    _meter = Timer.periodic(const Duration(milliseconds: 200), (_) => _measure());
  }

  @override
  void send(String message) => _channel?.send(RTCDataChannelMessage(message));

  @override
  void mute(bool isMuted) {
    for (final track in _microphone?.getAudioTracks() ?? const <MediaStreamTrack>[]) {
      track.enabled = !isMuted;
    }
  }

  @override
  void silence() {
    mute(true);
    _tutor?.enabled = false;
    _meter?.cancel();
  }

  @override
  Future<void> close() async {
    _isClosed = true;
    _meter?.cancel();
    await _channel?.close();
    await _peer?.close();

    for (final track in _microphone?.getTracks() ?? const <MediaStreamTrack>[]) {
      await track.stop();
    }

    await _microphone?.dispose();
    await _peer?.dispose();

    if (defaultTargetPlatform == TargetPlatform.android) {
      // Suara aplikasi lain kembali ke jalur biasa.
      await Helper.clearAndroidCommunicationDevice();
    }
  }

  Future<void> _measure() async {
    final List<StatsReport> reports;

    try {
      reports = await _peer!.getStats();
    } on Object {
      // Sambungannya bisa ditutup selagi diukur.
      return;
    }

    double level(String type) => reports
        .where((report) => report.type == type)
        .map((report) => report.values['audioLevel'])
        .whereType<num>()
        .fold(0, (loudest, value) => value > loudest ? value.toDouble() : loudest);

    levels.value = (user: level('media-source'), tutor: level('inbound-rtp'));
  }
}
