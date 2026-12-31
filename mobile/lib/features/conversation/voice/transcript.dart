import 'dart:math';

import '../data/conversation.dart';
import 'protocol.dart';

/// Menyusun potongan ucapan menjadi baris percakapan, dan mengingat baris yang belum terkirim.
class Transcript {
  /// Jeda yang memisahkan dua ucapan dari pembicara yang sama.
  static const _pauseMs = 1500;

  /// Server menolak baris yang lebih panjang dari 2.000 huruf dan lebih dari 600 baris.
  static const _maxLength = 1500;
  static const _maxLines = 600;

  final Stopwatch _time = Stopwatch()..start();
  final Map<String, int> _open = {};
  final Set<int> _unsent = {};
  List<Line> lines = const [];

  bool get hasTutorSpoken => lines.any((line) => !line.isUser);

  void add(SpeechPart part) {
    final now = _time.elapsedMilliseconds;
    final start = part.startMs ?? now;
    final end = part.endMs ?? now;
    final key = part.key ?? (part.isUser ? 'user' : 'tutor');
    final sequence = _open[key];
    final line = sequence == null ? null : lines[sequence - 1];

    if (line != null &&
        line.content.length < _maxLength &&
        (part.key != null || line.sequence == lines.length || start - line.endMs < _pauseMs)) {
      lines = [...lines]
        ..[line.sequence - 1] = Line(
          sequence: line.sequence,
          isUser: line.isUser,
          content: line.content + part.text,
          startMs: line.startMs,
          endMs: max(line.endMs, end),
        );
      _unsent.add(line.sequence);
    } else if (part.text.trim().isNotEmpty && lines.length < _maxLines) {
      final added = Line(
        sequence: lines.length + 1,
        isUser: part.isUser,
        content: part.text.trimLeft(),
        startMs: start,
        endMs: end,
      );
      lines = [...lines, added];
      _open[key] = added.sequence;
      _unsent.add(added.sequence);
    }
  }

  /// Baris yang baru atau berubah sejak pengiriman terakhir.
  List<Line> take(int limit) {
    final batch = (_unsent.toList()..sort()).take(limit).toList();
    _unsent.removeAll(batch);

    return [for (final sequence in batch) lines[sequence - 1]];
  }

  /// Pengiriman gagal, jadi baris ini harus dicoba lagi.
  void giveBack(List<Line> batch) => _unsent.addAll(batch.map((line) => line.sequence));
}
