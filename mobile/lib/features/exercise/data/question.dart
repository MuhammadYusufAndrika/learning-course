import '../../../core/json.dart';
import '../../learning/data/course.dart';

/// Jawaban dalam bentuk yang diterima server, dengan id soal sebagai kunci.
typedef Answers = Map<String, Json>;

class Choice {
  const Choice(this.id, this.label);

  factory Choice.fromJson(Json json) => Choice(json['id'] as String, json['label'] as String);

  final String id;
  final String label;
}

class QuestionResult {
  const QuestionResult({
    this.isCorrect,
    this.score,
    required this.isCheckedByAi,
    required this.notes,
    required this.solution,
    this.explanation,
  });

  factory QuestionResult.fromJson(Json json) => QuestionResult(
    isCorrect: json['is_correct'] as bool?,
    score: json['score'] as num?,
    isCheckedByAi: json['checked_by_ai'] as bool,
    notes: stringsOf(json['notes']),
    solution: stringsOf(json['solution']),
    explanation: json['explanation'] as String?,
  );

  /// Null selama jawaban menunggu diperiksa.
  final bool? isCorrect;
  final num? score;
  final bool isCheckedByAi;
  final List<String> notes;
  final List<String> solution;
  final String? explanation;
}

class Question {
  const Question({
    required this.id,
    required this.type,
    required this.prompt,
    this.media,
    required this.options,
    required this.matches,
    required this.answer,
    this.result,
  });

  factory Question.fromJson(Json json) => Question(
    id: json['id'] as String,
    type: json['type'] as String,
    prompt: json['prompt'] as String,
    media: maybe(json['media'], Media.fromJson),
    options: listOf(json['options'], Choice.fromJson),
    matches: listOf(json['matches'], Choice.fromJson),
    // PHP mengirim jawaban kosong sebagai daftar.
    answer: maybe(json['answer'], (value) => value) ?? const {},
    result: maybe(json['result'], QuestionResult.fromJson),
  );

  final String id;
  final String type;
  final String prompt;
  final Media? media;
  final List<Choice> options;
  final List<Choice> matches;
  final Json answer;

  /// Null selama soal masih bisa dijawab.
  final QuestionResult? result;

  bool isAnswered(Json? answer) => switch (type) {
    'multiple_choice' => answer?['option'] != null,
    'true_false' => answer?['value'] != null,
    'matching' => objectOf(answer?['pairs']).length == options.length,
    'sentence_arrangement' => (answer?['tokens'] as List?)?.length == options.length,
    _ => (answer?['text'] as String? ?? '').trim().isNotEmpty,
  };
}
