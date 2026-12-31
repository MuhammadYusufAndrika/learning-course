import '../../../core/json.dart';

class Tutor {
  const Tutor({
    required this.id,
    required this.name,
    required this.description,
    required this.recommendedLevels,
    this.avatarUrl,
  });

  factory Tutor.fromJson(Json json) => Tutor(
    id: json['id'] as String,
    name: json['name'] as String,
    description: json['description'] as String,
    recommendedLevels: stringsOf(json['recommended_levels']),
    avatarUrl: json['avatar_url'] as String?,
  );

  final String id;
  final String name;
  final String description;
  final List<String> recommendedLevels;
  final String? avatarUrl;
}

class Scenario {
  const Scenario({
    required this.id,
    required this.title,
    required this.description,
    required this.mode,
    required this.levels,
    this.userRole,
    required this.goals,
  });

  factory Scenario.fromJson(Json json) => Scenario(
    id: json['id'] as String,
    title: json['title'] as String,
    description: json['description'] as String? ?? '',
    mode: json['mode'] as String,
    levels: stringsOf(json['levels']),
    userRole: json['user_role'] as String?,
    goals: stringsOf(json['goals']),
  );

  final String id;
  final String title;
  final String description;
  final String mode;
  final List<String> levels;
  final String? userRole;
  final List<String> goals;
}

/// Persetujuan pengguna: suaranya diproses, dan teks percakapannya disimpan.
typedef Consent = ({bool voice, bool transcript});

/// Satu baris percakapan.
class Line {
  const Line({
    required this.sequence,
    required this.isUser,
    required this.content,
    required this.startMs,
    required this.endMs,
  });

  factory Line.fromJson(Json json) => Line(
    sequence: json['sequence'] as int,
    isUser: json['speaker'] == 'user',
    content: json['content'] as String,
    startMs: json['start_ms'] as int,
    endMs: json['end_ms'] as int,
  );

  final int sequence;
  final bool isUser;
  final String content;
  final int startMs;
  final int endMs;

  Json toJson() => {
    'sequence': sequence,
    'speaker': isUser ? 'user' : 'tutor',
    'content': content,
    'start_ms': startMs,
    'end_ms': endMs,
  };
}

typedef Score = ({String skill, int? score, String note});
typedef Mistake = ({String quote, String correction, String explanation});

class Evaluation {
  const Evaluation({
    required this.status,
    required this.isDetailed,
    required this.scores,
    required this.isPronunciationAvailable,
    required this.summary,
    required this.mistakes,
    required this.hiddenMistakes,
    required this.words,
    required this.grammar,
    required this.suggestions,
    this.stats,
  });

  factory Evaluation.fromJson(Json json) => Evaluation(
    status: json['status'] as String,
    isDetailed: json['is_detailed'] as bool,
    scores: listOf(
      json['scores'],
      (item) =>
          (skill: item['skill'] as String, score: item['score'] as int?, note: item['note'] as String? ?? ''),
    ),
    isPronunciationAvailable: json['pronunciation_available'] as bool,
    summary: json['summary'] as String? ?? '',
    mistakes: listOf(
      json['mistakes'],
      (item) => (
        quote: item['quote'] as String,
        correction: item['correction'] as String,
        explanation: item['explanation'] as String,
      ),
    ),
    hiddenMistakes: json['hidden_mistakes'] as int,
    words: listOf(
      json['vocabulary_items'],
      (item) => (title: item['german'] as String, detail: item['meaning'] as String),
    ),
    grammar: listOf(
      json['grammar_topics'],
      (item) => (title: item['title'] as String, detail: item['reason'] as String),
    ),
    suggestions: stringsOf(json['suggestions']),
    stats: maybe(
      json['stats'],
      (item) => (
        words: item['learner_words'] as int,
        turns: item['learner_turns'] as int,
        pace: item['words_per_minute'] as int,
      ),
    ),
  );

  /// `pending`, `completed`, `not_enough_speech`, atau `failed`.
  final String status;
  final bool isDetailed;
  final List<Score> scores;
  final bool isPronunciationAvailable;
  final String summary;
  final List<Mistake> mistakes;
  final int hiddenMistakes;
  final List<({String title, String detail})> words;
  final List<({String title, String detail})> grammar;
  final List<String> suggestions;
  final ({int words, int turns, int pace})? stats;
}

class Conversation {
  const Conversation({
    required this.id,
    required this.status,
    required this.mode,
    this.level,
    this.tutor,
    this.scenarioTitle,
    required this.createdAt,
    this.endReason,
    required this.billedSeconds,
    required this.isLocked,
    this.protocol,
    this.briefing,
    required this.isTranscriptDeleted,
    required this.lines,
    this.evaluation,
  });

  factory Conversation.fromJson(Json json) => Conversation(
    id: json['id'] as String,
    status: json['status'] as String,
    mode: json['mode'] as String,
    level: json['level'] as String?,
    tutor: maybe(json['tutor'], Tutor.fromJson),
    scenarioTitle: (json['scenario'] as Map?)?['title'] as String?,
    createdAt: dateOf(json['created_at'])!,
    endReason: json['end_reason'] as String?,
    billedSeconds: json['billed_seconds'] as int? ?? 0,
    isLocked: json['is_locked'] as bool,
    protocol: json['protocol'] as String?,
    briefing: maybe(json['briefing'], Scenario.fromJson),
    isTranscriptDeleted: json['transcript_deleted'] as bool? ?? false,
    lines: listOf(json['messages'], Line.fromJson),
    evaluation: maybe(json['evaluation'], Evaluation.fromJson),
  );

  final String id;

  /// `created`, `initializing`, `active`, `ending`, `completed`, `failed`, atau `canceled`.
  final String status;
  final String mode;
  final String? level;
  final Tutor? tutor;
  final String? scenarioTitle;
  final DateTime createdAt;
  final String? endReason;
  final int billedSeconds;

  /// Paket pengguna hanya membuka percakapan terbaru.
  final bool isLocked;

  /// Penyedia suara yang dipakai: `openai` atau `gemini`.
  final String? protocol;
  final Scenario? briefing;
  final bool isTranscriptDeleted;
  final List<Line> lines;
  final Evaluation? evaluation;
}
