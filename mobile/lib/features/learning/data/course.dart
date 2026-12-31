import '../../../core/json.dart';
import '../../exercise/data/exercise.dart';
import '../../vocabulary/data/word.dart';

class CourseProgress {
  const CourseProgress(this.completed, this.total, this.percent);

  factory CourseProgress.fromJson(Json json) =>
      CourseProgress(json['completed'] as int, json['total'] as int, json['percent'] as int);

  final int completed;
  final int total;
  final int percent;
}

class LessonSummary {
  const LessonSummary({
    required this.id,
    required this.title,
    this.description,
    this.minutes,
    this.courseTitle,
    required this.isLocked,
    required this.isCompleted,
  });

  factory LessonSummary.fromJson(Json json) => LessonSummary(
    id: json['id'] as String,
    title: json['title'] as String,
    description: json['description'] as String?,
    minutes: json['estimated_minutes'] as int?,
    courseTitle: json['course_title'] as String?,
    isLocked: json['is_locked'] as bool,
    isCompleted: json['is_completed'] as bool,
  );

  final String id;
  final String title;
  final String? description;
  final int? minutes;
  final String? courseTitle;
  final bool isLocked;
  final bool isCompleted;
}

class CourseModule {
  const CourseModule({required this.id, required this.title, this.description, required this.lessons});

  factory CourseModule.fromJson(Json json) => CourseModule(
    id: json['id'] as String,
    title: json['title'] as String,
    description: json['description'] as String?,
    lessons: listOf(json['lessons'], LessonSummary.fromJson),
  );

  final String id;
  final String title;
  final String? description;
  final List<LessonSummary> lessons;
}

class Course {
  const Course({
    required this.id,
    required this.title,
    this.description,
    this.level,
    required this.objectives,
    required this.isPremium,
    this.thumbnailUrl,
    required this.lessonCount,
    this.progress,
    required this.modules,
  });

  factory Course.fromJson(Json json) => Course(
    id: json['id'] as String,
    title: json['title'] as String,
    description: json['description'] as String?,
    level: json['level'] as String?,
    objectives: stringsOf(json['objectives']),
    isPremium: json['access_tier'] == 'premium',
    thumbnailUrl: json['thumbnail_url'] as String?,
    lessonCount: json['lesson_count'] as int,
    progress: maybe(json['progress'], CourseProgress.fromJson),
    modules: listOf(json['modules'], CourseModule.fromJson),
  );

  final String id;
  final String title;
  final String? description;
  final String? level;
  final List<String> objectives;
  final bool isPremium;
  final String? thumbnailUrl;
  final int lessonCount;
  final CourseProgress? progress;
  final List<CourseModule> modules;

  LessonSummary? get nextLesson => modules
      .expand((module) => module.lessons)
      .where((lesson) => !lesson.isCompleted && !lesson.isLocked)
      .firstOrNull;
}

class Level {
  const Level({required this.code, required this.name, required this.focus, required this.courses});

  factory Level.fromJson(Json json) => Level(
    code: json['code'] as String,
    name: json['name'] as String,
    focus: json['focus'] as String,
    courses: listOf(json['courses'], Course.fromJson),
  );

  final String code;
  final String name;
  final String focus;
  final List<Course> courses;
}

class Media {
  const Media({required this.url, required this.mime, this.alt});

  factory Media.fromJson(Json json) =>
      Media(url: json['url'] as String, mime: json['mime'] as String, alt: json['alt'] as String?);

  final String url;
  final String mime;
  final String? alt;

  bool get isImage => mime.startsWith('image/');

  bool get isAudio => mime.startsWith('audio/');
}

/// Potongan teks dengan gaya yang sama.
class RichSpan {
  const RichSpan(this.text, {this.isBold = false, this.isItalic = false});

  factory RichSpan.fromJson(Json json) =>
      RichSpan(json['text'] as String, isBold: json['bold'] == true, isItalic: json['italic'] == true);

  final String text;
  final bool isBold;
  final bool isItalic;
}

class RichBlock {
  const RichBlock({
    required this.type,
    this.spans = const [],
    this.isOrdered = false,
    this.items = const [],
    this.rows = const [],
  });

  factory RichBlock.fromJson(Json json) => RichBlock(
    type: json['type'] as String,
    spans: listOf(json['spans'], RichSpan.fromJson),
    isOrdered: json['ordered'] == true,
    items: [for (final item in json['items'] as List? ?? const []) listOf(item, RichSpan.fromJson)],
    rows: [
      for (final row in json['rows'] as List? ?? const [])
        [for (final cell in row as List) listOf(cell, RichSpan.fromJson)],
    ],
  );

  /// `heading`, `paragraph`, `list`, `table`, atau `note`.
  final String type;
  final List<RichSpan> spans;
  final bool isOrdered;
  final List<List<RichSpan>> items;
  final List<List<List<RichSpan>>> rows;
}

/// Kalimat Jerman dengan artinya.
class Sentence {
  const Sentence({required this.german, required this.translation, this.note});

  final String german;
  final String translation;
  final String? note;
}

class GrammarTopic {
  const GrammarTopic({
    required this.id,
    required this.title,
    this.level,
    required this.explanation,
    this.formula,
    this.notes,
    required this.examples,
    this.exercise,
  });

  factory GrammarTopic.fromJson(Json json) => GrammarTopic(
    id: json['id'] as String,
    title: json['title'] as String,
    level: json['level'] as String?,
    explanation: listOf(json['explanation'], RichBlock.fromJson),
    formula: json['formula'] as String?,
    notes: json['notes'] as String?,
    examples: listOf(
      json['examples'],
      (item) => Sentence(
        german: item['german'] as String,
        translation: item['translation_id'] as String,
        note: item['note'] as String?,
      ),
    ),
    exercise: maybe(json['exercise'], ExerciseLinkData.fromJson),
  );

  final String id;
  final String title;
  final String? level;
  final List<RichBlock> explanation;
  final String? formula;
  final String? notes;
  final List<Sentence> examples;
  final ExerciseLinkData? exercise;
}

/// Satu bagian isi lesson. Jenis yang belum dikenal versi aplikasi ini menjadi [UnknownContent].
sealed class LessonContent {
  const LessonContent(this.title);

  factory LessonContent.fromJson(Json json) {
    final title = json['title'] as String?;
    final body = objectOf(json['body']);
    final media = maybe(json['media'], Media.fromJson);

    return switch (json['type']) {
      'rich_text' => TextContent(title, listOf(body['blocks'], RichBlock.fromJson)),
      'image' => ImageContent(title, media, body['caption'] as String?),
      'audio' => AudioContent(title, media, body['transcript'] as String?),
      'video' => VideoContent(title, media, body['youtube_id'] as String?, body['transcript'] as String?),
      'vocabulary_list' => WordsContent(title, listOf(body['items'], Word.fromJson)),
      'grammar' => GrammarContent(title, maybe(body['topic'], GrammarTopic.fromJson)),
      'example_sentences' => SentencesContent(
        title,
        listOf(
          body['items'],
          (item) => Sentence(
            german: item['german'] as String,
            translation: item['translation'] as String,
            note: item['note'] as String?,
          ),
        ),
      ),
      'dialogue' => DialogueContent(title, [
        for (final line in listOf(body['lines'], (item) => item))
          (
            speaker: line['speaker'] as String,
            sentence: Sentence(german: line['german'] as String, translation: line['translation'] as String),
          ),
      ]),
      'download' => DownloadContent(title, media, body['name'] as String? ?? ''),
      _ => UnknownContent(title),
    };
  }

  final String? title;
}

class TextContent extends LessonContent {
  const TextContent(super.title, this.blocks);

  final List<RichBlock> blocks;
}

class ImageContent extends LessonContent {
  const ImageContent(super.title, this.media, this.caption);

  final Media? media;
  final String? caption;
}

class AudioContent extends LessonContent {
  const AudioContent(super.title, this.media, this.transcript);

  final Media? media;
  final String? transcript;
}

class VideoContent extends LessonContent {
  const VideoContent(super.title, this.media, this.youtubeId, this.transcript);

  final Media? media;
  final String? youtubeId;
  final String? transcript;
}

class WordsContent extends LessonContent {
  const WordsContent(super.title, this.words);

  final List<Word> words;
}

class GrammarContent extends LessonContent {
  const GrammarContent(super.title, this.topic);

  final GrammarTopic? topic;
}

class SentencesContent extends LessonContent {
  const SentencesContent(super.title, this.sentences);

  final List<Sentence> sentences;
}

class DialogueContent extends LessonContent {
  const DialogueContent(super.title, this.lines);

  final List<({String speaker, Sentence sentence})> lines;
}

class DownloadContent extends LessonContent {
  const DownloadContent(super.title, this.media, this.name);

  final Media? media;
  final String name;
}

class UnknownContent extends LessonContent {
  const UnknownContent(super.title);
}

class Lesson {
  const Lesson({
    required this.id,
    required this.title,
    this.description,
    required this.objectives,
    required this.courseId,
    required this.courseTitle,
    required this.moduleTitle,
    required this.needsExercise,
    required this.minimumPercent,
    required this.isCompleted,
    required this.contents,
    required this.exercises,
    this.previousId,
    this.nextId,
  });

  factory Lesson.fromJson(Json json) => Lesson(
    id: json['id'] as String,
    title: json['title'] as String,
    description: json['description'] as String?,
    objectives: stringsOf(json['objectives']),
    courseId: (json['course'] as Map)['id'] as String,
    courseTitle: (json['course'] as Map)['title'] as String,
    moduleTitle: (json['module'] as Map)['title'] as String,
    needsExercise: (json['completion'] as Map)['type'] == 'exercise_passed',
    minimumPercent: (json['completion'] as Map)['minimum_percent'] as int,
    isCompleted: json['is_completed'] as bool,
    contents: listOf(json['contents'], LessonContent.fromJson),
    exercises: listOf(json['exercises'], ExerciseLinkData.fromJson),
    previousId: json['previous_lesson_id'] as String?,
    nextId: json['next_lesson_id'] as String?,
  );

  final String id;
  final String title;
  final String? description;
  final List<String> objectives;
  final String courseId;
  final String courseTitle;
  final String moduleTitle;

  /// Lesson selesai setelah latihannya lulus, bukan dengan tombol.
  final bool needsExercise;
  final int minimumPercent;
  final bool isCompleted;
  final List<LessonContent> contents;
  final List<ExerciseLinkData> exercises;
  final String? previousId;
  final String? nextId;
}

class StudySummary {
  const StudySummary({
    required this.lessonsCompleted,
    required this.secondsTotal,
    required this.secondsToday,
    required this.dailyGoalMinutes,
    required this.streakDays,
    this.currentLevel,
  });

  factory StudySummary.fromJson(Json json) => StudySummary(
    lessonsCompleted: json['lessons_completed'] as int,
    secondsTotal: json['seconds_total'] as int,
    secondsToday: json['seconds_today'] as int,
    dailyGoalMinutes: json['daily_goal_minutes'] as int,
    streakDays: json['streak_days'] as int,
    currentLevel: json['current_level'] as String?,
  );

  final int lessonsCompleted;
  final int secondsTotal;
  final int secondsToday;
  final int dailyGoalMinutes;
  final int streakDays;
  final String? currentLevel;
}

class Activity {
  const Activity({required this.type, this.title, required this.at});

  factory Activity.fromJson(Json json) => Activity(
    type: json['type'] as String,
    title: json['title'] as String?,
    at: dateOf(json['occurred_at'])!,
  );

  final String type;
  final String? title;
  final DateTime at;
}
