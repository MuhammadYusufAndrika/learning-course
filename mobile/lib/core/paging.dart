import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'api/failure.dart';
import 'json.dart';

/// Daftar panjang yang dimuat sebagian demi sebagian.
abstract class PagedList<T> extends AsyncNotifier<Paged<T>> {
  bool _isLoading = false;

  Future<Paged<T>> load(String? cursor);

  @override
  Future<Paged<T>> build() => load(null);

  Future<void> loadMore() async {
    final page = state.value;

    if (_isLoading || state.isLoading || page?.nextCursor == null) {
      return;
    }

    _isLoading = true;

    try {
      final next = await load(page!.nextCursor);

      // Daftarnya bisa dimuat ulang selama menunggu, misalnya karena filter berganti.
      if (ref.mounted && identical(state.value, page)) {
        state = AsyncData(page.followedBy(next));
      }
    } on Failure {
      // Dicoba lagi saat pengguna menggulir berikutnya.
    } finally {
      _isLoading = false;
    }
  }
}
