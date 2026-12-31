import 'dart:async';

import 'package:flutter/foundation.dart';

import '../../../core/api/failure.dart';
import '../../../core/json.dart';
import '../../exercise/data/question.dart';

enum SaveState { saved, saving, failed }

/// Menyimpan jawaban tes ke server sesaat setelah berubah, dan mencoba lagi jika gagal.
class AnswerSaver extends ChangeNotifier {
  AnswerSaver({required Answers initial, required this.save}) : answers = {...initial};

  static const _delay = Duration(seconds: 1);
  static const _retryDelay = Duration(seconds: 5);

  final Future<void> Function(Answers changes) save;
  Answers answers;
  SaveState state = SaveState.saved;

  Answers _pending = {};
  Timer? _timer;
  bool _isClosed = false;

  void set(String id, Json answer) {
    answers = {...answers, id: answer};
    _pending = {..._pending, id: answer};
    _schedule(state == SaveState.failed ? _retryDelay : _delay);
    _show(state == SaveState.failed ? SaveState.failed : SaveState.saving);
  }

  /// Tes sudah diserahkan, jadi tidak ada lagi yang perlu disimpan.
  void close() {
    _isClosed = true;
    _timer?.cancel();
  }

  @override
  void dispose() {
    close();
    super.dispose();
  }

  void _schedule(Duration delay) {
    _timer?.cancel();
    _timer = Timer(delay, _flush);
  }

  Future<void> _flush() async {
    final changes = _pending;

    try {
      await save(changes);
      // Jawaban yang berubah selama penyimpanan tetap menunggu giliran berikutnya.
      _pending = {
        for (final MapEntry(:key, :value) in _pending.entries)
          if (!identical(value, changes[key])) key: value,
      };
    } on Failure {
      if (!_isClosed) {
        _schedule(_retryDelay);
        _show(SaveState.failed);
      }

      return;
    }

    if (_isClosed) {
      return;
    }

    if (_pending.isEmpty) {
      _show(SaveState.saved);
    } else {
      _schedule(_delay);
      _show(SaveState.saving);
    }
  }

  void _show(SaveState next) {
    state = next;
    notifyListeners();
  }
}
