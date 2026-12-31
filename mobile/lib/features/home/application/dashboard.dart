import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/json.dart';
import '../../../core/providers.dart';
import '../../learning/application/learning_state.dart';
import '../../learning/data/course.dart';
import '../../progress/data/progress.dart';
import '../../subscription/data/subscription.dart';
import '../../vocabulary/data/word.dart';

typedef TestResult = ({String id, String title, int? percent});

TestResult _testResult(Json json) =>
    (id: json['id'] as String, title: json['title'] as String, percent: json['score_percent'] as int?);

class Dashboard {
  const Dashboard({
    required this.summary,
    this.nextLesson,
    required this.recommended,
    this.latestTest,
    required this.words,
    required this.activities,
    required this.subscription,
    required this.quota,
    this.rewards,
  });

  factory Dashboard.fromJson(Json json) => Dashboard(
    summary: StudySummary.fromJson(Json.from(json['summary'] as Map)),
    nextLesson: maybe(json['next_lesson'], LessonSummary.fromJson),
    recommended: listOf(json['recommended_lessons'], LessonSummary.fromJson),
    latestTest: maybe(json['latest_assessment'], _testResult),
    words: WordStats.fromJson(Json.from(json['vocabulary'] as Map)),
    activities: listOf(json['activities'], Activity.fromJson),
    subscription: Subscription.fromJson(Json.from(json['subscription'] as Map)),
    quota: Quota.fromJson(Json.from(json['ai_quota'] as Map)),
    rewards: maybe(json['rewards'], Rewards.fromJson),
  );

  final StudySummary summary;
  final LessonSummary? nextLesson;
  final List<LessonSummary> recommended;
  final TestResult? latestTest;
  final WordStats words;
  final List<Activity> activities;
  final Subscription subscription;
  final Quota quota;

  /// Null pada simpanan offline dari versi aplikasi sebelum ada XP.
  final Rewards? rewards;
}

final dashboardProvider = FutureProvider.autoDispose<Dashboard>((ref) async {
  ref.watch(studyVersionProvider);
  final body = await ref.watch(apiProvider).getSaved('learning/dashboard');

  return Dashboard.fromJson(Json.from(body['data'] as Map));
});
