import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/json.dart';
import '../../../core/paging.dart';
import '../../auth/application/auth_state.dart';
import '../../learning/application/learning_state.dart';
import '../data/word.dart';

class WordFilterState extends Notifier<WordFilter> {
  @override
  WordFilter build() => (search: '', level: '', list: '');

  void change({String? search, String? level, String? list}) =>
      state = (search: search ?? state.search, level: level ?? state.level, list: list ?? state.list);
}

final wordFilterProvider = NotifierProvider<WordFilterState, WordFilter>(WordFilterState.new);

class WordList extends PagedList<Word> {
  late WordFilter _filter;

  @override
  Future<Paged<Word>> build() {
    ref.watch(studyVersionProvider);
    _filter = ref.watch(wordFilterProvider);

    return super.build();
  }

  @override
  Future<Paged<Word>> load(String? cursor) =>
      ref.read(vocabularyRepositoryProvider).words(_filter, cursor: cursor);
}

final wordListProvider = AsyncNotifierProvider.autoDispose<WordList, Paged<Word>>(WordList.new);

typedef WordMark = ({bool isSaved, bool isFavorite});

/// Tanda simpan dan favorit yang diubah di perangkat ini, menurut id kata. Berlaku di semua halaman
/// tanpa memuat ulang daftarnya.
class WordMarks extends Notifier<Map<String, WordMark>> {
  @override
  Map<String, WordMark> build() {
    ref.watch(userProvider.select((user) => user?.id));

    return const {};
  }

  /// Tampilan berubah dulu, lalu dikembalikan jika gagal.
  Future<void> change(String id, {required WordMark from, required WordMark to}) async {
    state = {...state, id: to};

    try {
      await ref
          .read(vocabularyRepositoryProvider)
          .mark(
            id,
            isSaved: to.isSaved == from.isSaved ? null : to.isSaved,
            isFavorite: to.isFavorite == from.isFavorite ? null : to.isFavorite,
          );
    } on Object {
      state = {...state, id: from};
      rethrow;
    }
  }
}

final wordMarksProvider = NotifierProvider<WordMarks, Map<String, WordMark>>(WordMarks.new);
