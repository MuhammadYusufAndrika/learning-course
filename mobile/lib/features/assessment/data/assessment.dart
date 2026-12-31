import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/json.dart';
import '../../../core/providers.dart';
import '../../exercise/data/question.dart';

class Assessment {
  const Assessment({
    required this.id,
    required this.type,
    required this.title,
    this.description,
    this.level,
    required this.questionCount,
    required this.timeLimitSeconds,
    required this.passingScore,
    this.maxAttempts,
    required this.attemptsUsed,
    required this.isLocked,
    this.bestPercent,
    required this.isPassed,
    required this.hasOpenAttempt,
  });

  factory Assessment.fromJson(Json json) => Assessment(
    id: json['id'] as String,
    type: json['type'] as String,
    title: json['title'] as String,
    description: json['description'] as String?,
    level: json['level'] as String?,
    questionCount: json['question_count'] as int,
    timeLimitSeconds: json['time_limit_seconds'] as int,
    passingScore: json['passing_score'] as int,
    maxAttempts: json['max_attempts'] as int?,
    attemptsUsed: json['attempts_used'] as int,
    isLocked: json['is_locked'] as bool,
    bestPercent: json['best_percent'] as int?,
    isPassed: json['is_passed'] as bool,
    hasOpenAttempt: json['has_open_attempt'] as bool,
  );

  final String id;
  final String type;
  final String title;
  final String? description;
  final String? level;
  final int questionCount;
  final int timeLimitSeconds;
  final int passingScore;
  final int? maxAttempts;
  final int attemptsUsed;
  final bool isLocked;
  final int? bestPercent;
  final bool isPassed;
  final bool hasOpenAttempt;

  bool get isPlacement => type == 'placement';
}

class AssessmentAttempt {
  const AssessmentAttempt({
    required this.id,
    required this.isOpen,
    required this.isExpired,
    required this.assessmentId,
    required this.title,
    required this.isPlacement,
    required this.passingScore,
    required this.remainingSeconds,
    this.percent,
    this.isPassed,
    required this.levelScores,
    this.recommendedLevel,
    required this.questions,
    this.xpEarned = 0,
  });

  factory AssessmentAttempt.fromJson(Json json, {int xpEarned = 0}) {
    final assessment = Json.from(json['assessment'] as Map);

    return AssessmentAttempt(
      id: json['id'] as String,
      isOpen: json['status'] == 'in_progress',
      isExpired: json['status'] == 'expired',
      assessmentId: assessment['id'] as String,
      title: assessment['title'] as String,
      isPlacement: assessment['type'] == 'placement',
      passingScore: assessment['passing_score'] as int,
      remainingSeconds: json['remaining_seconds'] as int,
      percent: json['score_percent'] as int?,
      isPassed: json['is_passed'] as bool?,
      levelScores: maybe(json['level_scores'], (scores) => scores.cast<String, int>()) ?? const {},
      recommendedLevel: json['recommended_level'] as String?,
      questions: listOf(json['questions'], Question.fromJson),
      xpEarned: xpEarned,
    );
  }

  final String id;
  final bool isOpen;
  final bool isExpired;
  final String assessmentId;
  final String title;
  final bool isPlacement;
  final int passingScore;
  final int remainingSeconds;
  final int? percent;
  final bool? isPassed;
  final Map<String, int> levelScores;
  final String? recommendedLevel;
  final List<Question> questions;

  /// Hanya terisi tepat setelah diserahkan.
  final int xpEarned;
}

class AssessmentRepository {
  const AssessmentRepository(this._api);

  final ApiClient _api;

  Future<List<Assessment>> all({String? type}) async =>
      listOf((await _api.get('assessments', query: {'type': type}))['data'], Assessment.fromJson);

  /// Placement Test yang tersedia, jika ada.
  Future<Assessment?> placement() async => (await all(type: 'placement')).firstOrNull;

  /// Memulai tes, atau melanjutkan yang masih berjalan.
  Future<AssessmentAttempt> start(String id) async => _attempt(await _api.post('assessments/$id/attempts'));

  Future<AssessmentAttempt> attempt(String id) async => _attempt(await _api.get('assessment-attempts/$id'));

  Future<void> save(String id, Answers answers) =>
      _api.put('assessment-attempts/$id/answers', {'answers': answers});

  Future<AssessmentAttempt> submit(String id, Answers answers) async =>
      _attempt(await _api.post('assessment-attempts/$id/submit', {'answers': answers}));

  AssessmentAttempt _attempt(Json body) => AssessmentAttempt.fromJson(
    Json.from(body['data'] as Map),
    xpEarned: objectOf(body['meta'])['xp_earned'] as int? ?? 0,
  );
}

final assessmentRepositoryProvider = Provider((ref) => AssessmentRepository(ref.watch(apiProvider)));
