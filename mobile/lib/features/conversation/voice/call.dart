import 'dart:async';
import 'dart:convert';

import 'package:flutter/foundation.dart';

import '../../../core/api/failure.dart';
import '../../../core/countdown.dart';
import '../../../core/json.dart';
import '../data/conversation.dart';
import '../data/conversation_repository.dart';
import 'protocol.dart';
import 'transcript.dart';
import 'voice_link.dart';

enum CallPhase { idle, connecting, live, ending, finished, failed }

/// Satu percakapan suara. Audio mengalir langsung ke penyedia lewat WebRTC; server aplikasi yang
/// menyambungkan, menghitung waktu, dan menutupnya.
class Call extends ChangeNotifier {
  Call({
    required this.conversation,
    required this.repository,
    required this.createLink,
    this.reportEvery = const Duration(seconds: 10),
    this.silentTutorAfter = const Duration(seconds: 20),
    this.retryDelay = const Duration(seconds: 1),
  });

  final Conversation conversation;
  final ConversationRepository repository;
  final VoiceLink Function() createLink;
  final Duration reportEvery;

  /// Tutor selalu bicara lebih dulu. Jika tetap diam selama ini, suaranya tidak tersambung.
  final Duration silentTutorAfter;
  final Duration retryDelay;

  final Transcript _transcript = Transcript();
  final List<Timer> _timers = [];
  VoiceLink? link;
  CallPhase phase = CallPhase.idle;

  /// [MicrophoneProblem] atau [Failure] yang terakhir. Null berarti sambungannya yang gagal.
  Object? problem;
  Countdown? timeLeft;
  bool isMuted = false;
  bool _isReserved = false;
  bool _isDisposed = false;

  List<Line> get lines => _transcript.lines;

  bool get _isOver => _isDisposed || phase != CallPhase.connecting;

  bool get isRunning => phase == CallPhase.connecting || phase == CallPhase.live;

  Future<void> start() async {
    problem = null;
    _show(CallPhase.connecting);
    final link = this.link = createLink();

    try {
      await link.openMicrophone();
    } on MicrophoneFailure catch (error) {
      problem = error.problem;
      await _tearDown();
      _show(CallPhase.idle);

      return;
    }

    try {
      final protocol = VoiceProtocol.of(conversation.protocol);
      final offer = await link.prepare(
        channel: protocol.channel,
        onMessage: (message) => _read(protocol, message),
        onFailed: () => end(connectionFailed: true),
        onClosed: end,
      );

      // Halaman bisa ditinggalkan selagi izin mikrofon atau jaringan ditunggu.
      if (_isOver) {
        return;
      }

      _isReserved = true;
      final (:answer, :maxSeconds) = await repository.connect(conversation.id, offer);

      if (_isOver) {
        _complete(connectionFailed: false).ignore();

        return;
      }

      timeLeft = Countdown(maxSeconds, onEnd: end);
      _timers
        ..add(
          Timer(silentTutorAfter, () {
            if (!_transcript.hasTutorSpoken) {
              end(connectionFailed: true);
            }
          }),
        )
        ..add(Timer.periodic(reportEvery, (_) => _report()));
      await link.accept(answer);

      if (phase == CallPhase.connecting) {
        _show(CallPhase.live);
      }
    } on ApiFailure catch (error) {
      // Server sudah membatalkan dan mengembalikan kuotanya.
      problem = error;
      _isReserved = false;
      await _tearDown();
      _show(CallPhase.failed);
    } on Object {
      await end(connectionFailed: true);
    }
  }

  void toggleMute() {
    isMuted = !isMuted;
    link?.mute(isMuted);
    notifyListeners();
  }

  /// Menutup lewat server, karena hanya server yang tahu lama percakapan sebenarnya.
  Future<void> end({bool connectionFailed = false}) async {
    if (!isRunning) {
      return;
    }

    _show(CallPhase.ending);
    _stopTimers();
    link?.silence();

    // Penyedia ditutup oleh server. Jika perangkat menutup lebih dulu, durasi resminya tidak terbaca.
    final result = _isReserved ? await _complete(connectionFailed: connectionFailed) : null;
    _isReserved = false;
    await _tearDown();
    _show(result == null || result.status == 'failed' ? CallPhase.failed : CallPhase.finished);
  }

  @override
  void dispose() {
    final wasRunning = isRunning;
    _isDisposed = true;
    _stopTimers();

    if (wasRunning) {
      // Tidak ada lagi yang menunggu hasilnya.
      if (_isReserved) {
        _complete(connectionFailed: false).ignore();
      }

      _tearDown();
    }

    super.dispose();
  }

  void _read(VoiceProtocol protocol, String message) {
    if (_isDisposed) {
      return;
    }

    switch (protocol.read(Json.from(jsonDecode(message) as Map))) {
      case ProviderReady() when protocol.greeting != null:
        link?.send(jsonEncode(protocol.greeting));
      case Spoken(:final part):
        _transcript.add(part);
        notifyListeners();
      case ProviderEnded():
        end();
      case ProviderReady() || null:
    }
  }

  Future<void> _report() async {
    final batch = _transcript.take(50);

    try {
      if (await repository.report(conversation.id, batch) != 'active') {
        await end();
      }
    } on Failure catch (error) {
      _transcript.giveBack(batch);

      if (error is ApiFailure && error.status == 409) {
        await end();
      }
    }
  }

  Future<Conversation?> _complete({required bool connectionFailed}) async {
    final lines = _transcript.take(100);

    for (var attempt = 1; attempt <= 3; attempt++) {
      try {
        return await repository.complete(conversation.id, lines: lines, connectionFailed: connectionFailed);
      } on Failure {
        await Future<void>.delayed(retryDelay * attempt);
      }
    }

    return null;
  }

  void _show(CallPhase next) {
    phase = next;

    if (!_isDisposed) {
      notifyListeners();
    }
  }

  void _stopTimers() {
    for (final timer in _timers) {
      timer.cancel();
    }

    _timers.clear();
    timeLeft?.dispose();
    timeLeft = null;
  }

  Future<void> _tearDown() async {
    _stopTimers();
    final link = this.link;
    this.link = null;
    await link?.close();
  }
}
