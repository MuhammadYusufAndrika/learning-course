import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/failure.dart';
import '../../../core/providers.dart';
import '../../auth/application/auth_state.dart';
import '../data/course.dart';
import '../data/learning_repository.dart';

/// Dinaikkan setiap kali progress berubah, supaya semua halaman yang menampilkannya memuat ulang.
class StudyVersion extends Notifier<int> {
  @override
  int build() {
    // Akun lain tidak boleh melihat data akun sebelumnya.
    ref.watch(userProvider.select((user) => user?.id));

    return 0;
  }

  void bump() => state++;
}

final studyVersionProvider = NotifierProvider<StudyVersion, int>(StudyVersion.new);

final levelsProvider = FutureProvider.autoDispose<List<Level>>((ref) {
  ref.watch(studyVersionProvider);

  return ref.watch(learningRepositoryProvider).levels();
});

final courseProvider = FutureProvider.autoDispose.family<Course, String>((ref, id) {
  ref.watch(studyVersionProvider);

  return ref.watch(learningRepositoryProvider).course(id);
});

final lessonProvider = FutureProvider.autoDispose.family<Lesson, String>((ref, id) {
  ref.watch(studyVersionProvider);

  return ref.watch(learningRepositoryProvider).lesson(id);
});

final grammarTopicsProvider = FutureProvider.autoDispose(
  (ref) => ref.watch(learningRepositoryProvider).grammarTopics(),
);

final grammarTopicProvider = FutureProvider.autoDispose.family<GrammarTopic, String>(
  (ref, id) => ref.watch(learningRepositoryProvider).grammarTopic(id),
);

/// Lesson yang diselesaikan tanpa koneksi. Dikirim begitu server terjangkau lagi.
class WaitingLessons extends Notifier<Set<String>> {
  bool _isSending = false;

  String get _key => 'waiting_lessons_${ref.read(userProvider)?.id}';

  @override
  Set<String> build() {
    final userId = ref.watch(userProvider.select((user) => user?.id));
    final api = ref.watch(apiProvider);

    void onConnection() {
      if (!api.isOffline.value) {
        send();
      }
    }

    api.isOffline.addListener(onConnection);
    ref.onDispose(() => api.isOffline.removeListener(onConnection));

    return userId == null
        ? const {}
        : {...?ref.watch(preferencesProvider).getStringList('waiting_lessons_$userId')};
  }

  /// XP yang didapat, atau 0 jika lesson-nya baru dikirim nanti.
  Future<int> complete(String lessonId) async {
    try {
      final xp = await ref.read(learningRepositoryProvider).complete(lessonId);
      ref.read(studyVersionProvider.notifier).bump();

      return xp;
    } on OfflineFailure {
      _save({...state, lessonId});

      return 0;
    }
  }

  Future<void> send() async {
    if (_isSending || state.isEmpty) {
      return;
    }

    _isSending = true;

    try {
      for (final id in state.toList()) {
        try {
          await ref.read(learningRepositoryProvider).complete(id);
        } on ApiFailure {
          // Ditolak server, misalnya materinya sudah ditarik. Mengulang tidak akan membantu.
        }

        _save({...state}..remove(id));
      }

      ref.read(studyVersionProvider.notifier).bump();
    } on OfflineFailure {
      // Dicoba lagi saat koneksi berikutnya.
    } finally {
      _isSending = false;
    }
  }

  void _save(Set<String> lessons) {
    state = lessons;
    ref.read(preferencesProvider).setStringList(_key, lessons.toList());
  }
}

final waitingLessonsProvider = NotifierProvider<WaitingLessons, Set<String>>(WaitingLessons.new);
