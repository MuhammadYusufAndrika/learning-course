import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/json.dart';
import '../../../core/providers.dart';

class Word {
  const Word({
    required this.id,
    required this.german,
    this.article,
    this.plural,
    required this.partOfSpeech,
    required this.translation,
    this.exampleGerman,
    this.exampleTranslation,
    this.audioUrl,
    this.level,
    required this.isSaved,
    required this.isFavorite,
  });

  factory Word.fromJson(Json json) => Word(
    id: json['id'] as String,
    german: json['german'] as String,
    article: json['article'] as String?,
    plural: json['plural'] as String?,
    partOfSpeech: json['part_of_speech'] as String,
    translation: json['translation_id'] as String,
    exampleGerman: json['example_de'] as String?,
    exampleTranslation: json['example_id'] as String?,
    audioUrl: json['audio_url'] as String?,
    level: json['level'] as String?,
    isSaved: json['is_saved'] as bool,
    isFavorite: json['is_favorite'] as bool,
  );

  final String id;
  final String german;
  final String? article;
  final String? plural;
  final String partOfSpeech;
  final String translation;
  final String? exampleGerman;
  final String? exampleTranslation;
  final String? audioUrl;
  final String? level;
  final bool isSaved;
  final bool isFavorite;

  String get withArticle => [?article, german].join(' ');
}

class WordStats {
  const WordStats({required this.learned, required this.saved, required this.due, required this.mastered});

  factory WordStats.fromJson(Json json) => WordStats(
    learned: json['learned'] as int,
    saved: json['saved'] as int,
    due: json['due'] as int,
    mastered: json['mastered'] as int,
  );

  final int learned;
  final int saved;
  final int due;
  final int mastered;
}

/// Pilihan daftar kata. Nilai kosong berarti semua.
typedef WordFilter = ({String search, String level, String list});

class VocabularyRepository {
  const VocabularyRepository(this._api);

  final ApiClient _api;

  Future<Paged<Word>> words(WordFilter filter, {String? cursor}) async => Paged.fromBody(
    await _api.get(
      'vocabularies',
      query: {'search': filter.search, 'level': filter.level, 'list': filter.list, 'cursor': cursor},
    ),
    Word.fromJson,
  );

  /// Kartu yang sudah waktunya diulang, atau kata acak untuk latihan.
  Future<List<Word>> cards({required bool isReview}) async => listOf(
    (await _api.get(isReview ? 'vocabularies/review' : 'vocabularies/practice'))['data'],
    Word.fromJson,
  );

  Future<void> mark(String id, {bool? isSaved, bool? isFavorite}) =>
      _api.put('vocabularies/$id/saved', {'is_saved': ?isSaved, 'is_favorite': ?isFavorite});

  Future<void> review(String id, {required bool isCorrect}) =>
      _api.post('vocabularies/$id/review', {'correct': isCorrect});
}

final vocabularyRepositoryProvider = Provider((ref) => VocabularyRepository(ref.watch(apiProvider)));
