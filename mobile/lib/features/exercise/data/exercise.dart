import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/json.dart';
import '../../../core/providers.dart';
import 'question.dart';

/// Latihan seperti yang tampil di lesson.
class ExerciseLinkData {
  const ExerciseLinkData({
    required this.id,
    required this.title,
    required this.type,
    required this.questionCount,
    required this.isLocked,
    this.bestPercent,
  });

  factory ExerciseLinkData.fromJson(Json json) => ExerciseLinkData(
    id: json['id'] as String,
    title: json['title'] as String,
    type: json['type'] as String,
    questionCount: json['question_count'] as int,
    isLocked: json['is_locked'] as bool,
    bestPercent: json['best_percent'] as int?,
  );

  final String id;
  final String title;
  final String type;
  final int questionCount;
  final bool isLocked;
  final int? bestPercent;
}

class Exercise {
  const Exercise({
    required this.id,
    required this.title,
    this.instruction,
    required this.type,
    required this.questionCount,
    this.maxAttempts,
  });

  factory Exercise.fromJson(Json json) => Exercise(
    id: json['id'] as String,
    title: json['title'] as String,
    instruction: json['instruction'] as String?,
    type: json['type'] as String,
    questionCount: json['question_count'] as int,
    maxAttempts: json['max_attempts'] as int?,
  );

  final String id;
  final String title;
  final String? instruction;
  final String type;
  final int questionCount;
  final int? maxAttempts;
}

class ExerciseResult {
  const ExerciseResult({
    required this.id,
    required this.isOpen,
    required this.number,
    this.percent,
    this.submittedAt,
  });

  factory ExerciseResult.fromJson(Json json) => ExerciseResult(
    id: json['id'] as String,
    isOpen: json['status'] == 'in_progress',
    number: json['attempt_no'] as int,
    percent: json['score_percent'] as int?,
    submittedAt: dateOf(json['submitted_at']),
  );

  final String id;
  final bool isOpen;
  final int number;
  final int? percent;
  final DateTime? submittedAt;
}

class ExerciseAttempt {
  const ExerciseAttempt({
    required this.id,
    required this.isOpen,
    required this.exerciseId,
    required this.title,
    this.instruction,
    this.lessonId,
    this.percent,
    required this.pendingCount,
    required this.questions,
    this.xpEarned = 0,
  });

  factory ExerciseAttempt.fromJson(Json json, {int xpEarned = 0}) => ExerciseAttempt(
    id: json['id'] as String,
    isOpen: json['status'] == 'in_progress',
    exerciseId: (json['exercise'] as Map)['id'] as String,
    title: (json['exercise'] as Map)['title'] as String,
    instruction: (json['exercise'] as Map)['instruction'] as String?,
    lessonId: (json['lesson'] as Map?)?['id'] as String?,
    percent: json['score_percent'] as int?,
    pendingCount: json['pending_count'] as int,
    questions: listOf(json['questions'], Question.fromJson),
    xpEarned: xpEarned,
  );

  final String id;
  final bool isOpen;
  final String exerciseId;
  final String title;
  final String? instruction;
  final String? lessonId;
  final int? percent;

  /// Jawaban yang masih menunggu diperiksa.
  final int pendingCount;
  final List<Question> questions;

  /// Hanya terisi tepat setelah diserahkan.
  final int xpEarned;
}

class ExerciseRepository {
  const ExerciseRepository(this._api);

  final ApiClient _api;

  Future<Exercise> exercise(String id) async =>
      Exercise.fromJson(Json.from((await _api.get('exercises/$id'))['data'] as Map));

  Future<List<ExerciseResult>> results(String id) async =>
      listOf((await _api.get('exercises/$id/attempts'))['data'], ExerciseResult.fromJson);

  /// Memulai latihan, atau melanjutkan yang belum diserahkan.
  Future<ExerciseAttempt> start(String id) async => _attempt(await _api.post('exercises/$id/start'));

  Future<ExerciseAttempt> attempt(String id) async => _attempt(await _api.get('exercise-attempts/$id'));

  Future<ExerciseAttempt> submit(String id, Answers answers) async =>
      _attempt(await _api.post('exercise-attempts/$id/submit', {'answers': answers}));

  ExerciseAttempt _attempt(Json body) => ExerciseAttempt.fromJson(
    Json.from(body['data'] as Map),
    xpEarned: objectOf(body['meta'])['xp_earned'] as int? ?? 0,
  );
}

final exerciseRepositoryProvider = Provider((ref) => ExerciseRepository(ref.watch(apiProvider)));
