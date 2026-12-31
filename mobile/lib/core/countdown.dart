import 'dart:async';

import 'package:flutter/foundation.dart';

/// Sisa detik. Memakai jam perangkat, jadi tetap benar walaupun layar sempat mati.
class Countdown extends ValueNotifier<int> {
  Countdown(super.seconds, {required this.onEnd}) : _end = DateTime.now().add(Duration(seconds: seconds)) {
    _timer = Timer.periodic(const Duration(milliseconds: 500), (_) => _tick());
  }

  final VoidCallback onEnd;
  final DateTime _end;
  late final Timer _timer;

  void _tick() {
    final left = (_end.difference(DateTime.now()).inMilliseconds / 1000).ceil();
    value = left < 0 ? 0 : left;

    if (left <= 0) {
      _timer.cancel();
      onEnd();
    }
  }

  @override
  void dispose() {
    _timer.cancel();
    super.dispose();
  }
}
