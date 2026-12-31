import '../../../core/json.dart';
import '../../learning/data/course.dart';
import '../../vocabulary/data/word.dart';

/// XP dan jaraknya ke tingkat berikutnya.
class Rewards {
  const Rewards({
    required this.xp,
    required this.xpToday,
    required this.level,
    required this.levelStartsAt,
    required this.nextLevelAt,
    required this.longestStreakDays,
    required this.achievementsEarned,
  });

  factory Rewards.fromJson(Json json) => Rewards(
    xp: json['xp'] as int,
    xpToday: json['xp_today'] as int,
    level: json['xp_level'] as int,
    levelStartsAt: json['level_starts_at'] as int,
    nextLevelAt: json['next_level_at'] as int,
    longestStreakDays: json['longest_streak_days'] as int,
    achievementsEarned: json['achievements_earned'] as int,
  );

  final int xp;
  final int xpToday;
  final int level;
  final int levelStartsAt;
  final int nextLevelAt;
  final int longestStreakDays;
  final int achievementsEarned;

  int get percent => (xp - levelStartsAt) * 100 ~/ (nextLevelAt - levelStartsAt);
}

class Achievement {
  const Achievement({
    required this.id,
    required this.name,
    required this.description,
    required this.icon,
    required this.xp,
    required this.current,
    required this.target,
    this.earnedAt,
  });

  factory Achievement.fromJson(Json json) => Achievement(
    id: json['id'] as String,
    name: json['name'] as String,
    description: json['description'] as String,
    icon: json['icon'] as String,
    xp: json['xp'] as int,
    current: json['current'] as int,
    target: json['target'] as int,
    earnedAt: dateOf(json['earned_at']),
  );

  final String id;
  final String name;
  final String description;
  final String icon;
  final int xp;
  final int current;
  final int target;
  final DateTime? earnedAt;

  int get percent => target == 0 ? 0 : (current * 100 ~/ target).clamp(0, 100);
}

class Progress {
  const Progress({
    required this.summary,
    required this.exercisesCompleted,
    this.averagePercent,
    required this.testsPassed,
    required this.words,
    required this.courses,
    required this.activities,
    required this.rewards,
    required this.achievements,
  });

  factory Progress.fromJson(Json json, Json achievements) {
    final practice = Json.from(json['practice'] as Map);

    return Progress(
      summary: StudySummary.fromJson(Json.from(json['summary'] as Map)),
      exercisesCompleted: practice['exercises_completed'] as int,
      averagePercent: practice['average_exercise_percent'] as int?,
      testsPassed: practice['assessments_passed'] as int,
      words: WordStats.fromJson(Json.from(json['vocabulary'] as Map)),
      courses: listOf(json['courses'], Course.fromJson),
      activities: listOf(json['activities'], Activity.fromJson),
      rewards: Rewards.fromJson(Json.from(achievements['summary'] as Map)),
      achievements: listOf(achievements['achievements'], Achievement.fromJson),
    );
  }

  final StudySummary summary;
  final int exercisesCompleted;
  final int? averagePercent;
  final int testsPassed;
  final WordStats words;
  final List<Course> courses;
  final List<Activity> activities;
  final Rewards rewards;
  final List<Achievement> achievements;
}

typedef StudyDay = ({DateTime date, int seconds});

typedef ExerciseScore = ({String id, String title, int percent, int attempts});

typedef TestScore = ({String id, String title, int percent, DateTime? at});

class Analytics {
  const Analytics({
    required this.range,
    required this.ranges,
    required this.goalSeconds,
    required this.days,
    required this.totals,
    this.details,
  });

  factory Analytics.fromJson(Json json) => Analytics(
    range: json['range'] as int,
    ranges: List<int>.from(json['ranges'] as List),
    goalSeconds: json['daily_goal_seconds'] as int,
    days: listOf(
      json['days'],
      (day) => (date: DateTime.parse(day['date'] as String), seconds: day['seconds'] as int),
    ),
    totals: Map<String, int>.from(json['totals'] as Map),
    details: maybe(json['details'], AnalyticsDetails.fromJson),
  );

  final int range;
  final List<int> ranges;
  final int goalSeconds;
  final List<StudyDay> days;
  final Map<String, int> totals;

  /// Null jika paketnya tidak termasuk analitik lengkap.
  final AnalyticsDetails? details;
}

class AnalyticsDetails {
  const AnalyticsDetails({
    required this.exerciseTypes,
    required this.grammar,
    required this.tests,
    required this.skills,
    required this.boxes,
  });

  factory AnalyticsDetails.fromJson(Json json) => AnalyticsDetails(
    exerciseTypes: listOf(
      json['exercise_types'],
      (row) =>
          (type: row['type'] as String, percent: row['percent'] as int, attempts: row['attempts'] as int),
    ),
    grammar: listOf(
      json['grammar'],
      (row) => (
        id: row['id'] as String,
        title: row['title'] as String,
        percent: row['percent'] as int,
        attempts: row['attempts'] as int,
      ),
    ),
    tests: listOf(
      json['assessments'],
      (row) => (
        id: row['id'] as String,
        title: row['title'] as String,
        percent: row['score_percent'] as int? ?? 0,
        at: dateOf(row['submitted_at']),
      ),
    ),
    skills: objectOf(json['skills']).cast<String, int>(),
    boxes: List<int>.from(json['vocabulary_boxes'] as List),
  );

  final List<({String type, int percent, int attempts})> exerciseTypes;

  /// Nilai terendah lebih dulu.
  final List<ExerciseScore> grammar;
  final List<TestScore> tests;
  final Map<String, int> skills;
  final List<int> boxes;
}
