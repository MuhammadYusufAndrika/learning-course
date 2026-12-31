import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/json.dart';
import '../../../core/providers.dart';
import 'course.dart';

class LearningRepository {
  const LearningRepository(this._api);

  final ApiClient _api;

  Future<List<Level>> levels() async => listOf((await _api.getSaved('cefr-levels'))['data'], Level.fromJson);

  Future<Course> course(String id) async => Course.fromJson(await _data('courses/$id'));

  Future<Lesson> lesson(String id) async => Lesson.fromJson(await _data('lessons/$id'));

  Future<List<({String id, String title, String level})>> grammarTopics() async => listOf(
    (await _api.getSaved('grammar-topics'))['data'],
    (item) => (id: item['id'] as String, title: item['title'] as String, level: item['level'] as String),
  );

  Future<GrammarTopic> grammarTopic(String id) async =>
      GrammarTopic.fromJson(await _data('grammar-topics/$id'));

  /// Mengembalikan XP yang didapat.
  Future<int> complete(String lessonId) async {
    final body = await _api.post('lessons/$lessonId/complete');

    return objectOf(body['data'])['xp_earned'] as int? ?? 0;
  }

  Future<void> reportStudyTime(String lessonId, int seconds) =>
      _api.post('learning/activities', {'lesson_id': lessonId, 'seconds': seconds});

  Future<void> chooseLevel(String level) => _api.put('learning/level', {'level': level});

  Future<Json> _data(String path) async => Json.from((await _api.getSaved(path))['data'] as Map);
}

final learningRepositoryProvider = Provider((ref) => LearningRepository(ref.watch(apiProvider)));
