export type Progress = { completed: number; total: number; percent: number };

export type LessonSummary = {
    id: string;
    title: string;
    description: string | null;
    kind: string;
    estimated_minutes: number | null;
    course_title: string | null;
    is_locked: boolean;
    is_completed: boolean;
};

export type CourseModule = {
    id: string;
    title: string;
    description: string | null;
    objectives: string[];
    estimated_minutes: number | null;
    lessons: LessonSummary[];
};

export type Course = {
    id: string;
    title: string;
    description: string | null;
    level: string | null;
    objectives: string[];
    estimated_minutes: number | null;
    access_tier: 'free' | 'premium';
    thumbnail_url: string | null;
    lesson_count: number;
    is_enrolled: boolean;
    progress: Progress | null;
    modules?: CourseModule[];
};

export type Level = {
    code: string;
    name: string;
    focus: string;
    courses: Course[];
};

export type Media = {
    id: string;
    url: string;
    mime: string;
    alt: string | null;
};

export type Vocabulary = {
    id: string;
    german: string;
    article: string | null;
    plural: string | null;
    part_of_speech: string;
    translation_id: string;
    translation_en: string | null;
    example_de: string | null;
    example_id: string | null;
    audio_url: string | null;
    level: string | null;
    category: string | null;
    is_saved: boolean;
    is_favorite: boolean;
    box: number | null;
    next_review_at: string | null;
};

export type VocabularyStats = {
    learned: number;
    saved: number;
    due: number;
    mastered: number;
};

export type Span = { text: string; bold?: true; italic?: true };

export type TextBlock = {
    type: 'heading' | 'paragraph' | 'list' | 'table' | 'note';
    spans?: Span[];
    ordered?: boolean;
    items?: Span[][];
    rows?: Span[][][];
};

export type ExerciseSummary = {
    id: string;
    title: string;
    type: string;
    question_count: number;
    is_locked: boolean;
    best_percent: number | null;
};

export type GrammarExample = {
    german: string;
    translation_id: string;
    translation_en: string | null;
    note: string | null;
};

export type GrammarTopic = {
    id: string;
    title: string;
    level: string | null;
    explanation: TextBlock[];
    formula: string | null;
    notes: string | null;
    examples: GrammarExample[];
    exercise: ExerciseSummary | null;
};

type ContentOf<T extends string, B> = {
    type: T;
    title: string | null;
    body: B;
    media: Media | null;
};

export type LessonContent =
    | ContentOf<'rich_text', { blocks: TextBlock[] }>
    | ContentOf<'image', { caption: string | null }>
    | ContentOf<'audio', { transcript: string | null }>
    | ContentOf<
          'video',
          { transcript: string | null; youtube_id?: string | null }
      >
    | ContentOf<'vocabulary_list', { items: Vocabulary[] }>
    | ContentOf<'grammar', { topic: GrammarTopic | null }>
    | ContentOf<
          'example_sentences',
          {
              items: {
                  german: string;
                  translation: string;
                  note: string | null;
              }[];
          }
      >
    | ContentOf<
          'dialogue',
          { lines: { speaker: string; german: string; translation: string }[] }
      >
    | ContentOf<'download', { name: string }>;

export type Lesson = {
    id: string;
    title: string;
    description: string | null;
    kind: string;
    objectives: string[];
    estimated_minutes: number | null;
    course: { id: string; title: string };
    module: { id: string; title: string };
    completion: { type: 'viewed' | 'exercise_passed'; minimum_percent: number };
    is_completed: boolean;
    contents: LessonContent[];
    exercises: ExerciseSummary[];
    previous_lesson_id: string | null;
    next_lesson_id: string | null;
};

export type Choice = { id: string; label: string };

export type Answer = {
    option?: string;
    value?: boolean;
    text?: string;
    pairs?: Record<string, string>;
    tokens?: string[];
};

export type Answers = Record<string, Answer>;

export type Question = {
    id: string;
    type:
        | 'multiple_choice'
        | 'true_false'
        | 'fill_blank'
        | 'matching'
        | 'sentence_arrangement'
        | 'translation'
        | 'short_answer';
    prompt: string;
    media: Media | null;
    options: Choice[];
    matches: Choice[];
    answer: Answer;
    result: {
        is_correct: boolean | null;
        score: number | null;
        max_score: number;
        checked_by_ai: boolean;
        notes: string[];
        solution: string[];
        explanation: string | null;
    } | null;
};

export type ExerciseAttemptSummary = {
    id: string;
    status: 'in_progress' | 'submitted';
    attempt_no: number;
    score_percent: number | null;
    submitted_at: string | null;
};

export type LessonReference = { id: string; title: string };

export type ExerciseAttempt = {
    id: string;
    status: 'in_progress' | 'submitted';
    attempt_no: number;
    exercise: { id: string; title: string; instruction: string | null };
    lesson: LessonReference | null;
    submitted_at: string | null;
    score_percent: number | null;
    pending_count: number;
    questions: Question[];
};

export type AssessmentType = 'placement' | 'module' | 'course' | 'level';

export type AssessmentSummary = {
    id: string;
    type: AssessmentType;
    title: string;
    description: string | null;
    level: string | null;
    question_count: number;
    time_limit_seconds: number;
    passing_score: number;
    max_attempts: number | null;
    attempts_used: number;
    has_open_attempt: boolean;
    is_locked: boolean;
    best_percent: number | null;
    is_passed: boolean;
};

export type AssessmentResult = {
    id: string;
    title: string;
    type: AssessmentType;
    score_percent: number;
    is_passed: boolean | null;
    recommended_level: string | null;
    submitted_at: string;
};

export type AssessmentAttempt = {
    id: string;
    status: 'in_progress' | 'submitted' | 'expired';
    assessment: {
        id: string;
        title: string;
        type: AssessmentType;
        passing_score: number;
    };
    deadline_at: string;
    remaining_seconds: number;
    score_percent: number | null;
    is_passed: boolean | null;
    level_scores: Record<string, number> | null;
    recommended_level: string | null;
    questions: Question[];
};

export type StudySummary = {
    lessons_completed: number;
    seconds_total: number;
    seconds_today: number;
    daily_goal_minutes: number;
    streak_days: number;
    current_level: string | null;
};

export type Rewards = {
    xp: number;
    xp_today: number;
    xp_level: number;
    level_starts_at: number;
    next_level_at: number;
    longest_streak_days: number;
    achievements_earned: number;
};

export type Achievement = {
    id: string;
    name: string;
    description: string;
    icon:
        | 'book'
        | 'speech'
        | 'flame'
        | 'words'
        | 'grammar'
        | 'pencil'
        | 'check'
        | 'graduation'
        | 'trophy';
    xp: number;
    current: number;
    target: number;
    earned_at: string | null;
};

/** Satu nilai pada satu tanggal, `YYYY-MM-DD`. */
export type DayValue = { date: string; value: number };

export type AnalyticsDetails = {
    exercise_types: { type: string; percent: number; attempts: number }[];
    grammar: { id: string; title: string; percent: number; attempts: number }[];
    assessments: AssessmentResult[];
    skills: Record<string, number>;
    vocabulary_boxes: number[];
};

export type LearningAnalytics = {
    range: number;
    ranges: number[];
    is_full: boolean;
    daily_goal_seconds: number;
    days: { date: string; seconds: number }[];
    totals: {
        seconds: number;
        active_days: number;
        lessons: number;
        exercises: number;
        assessments: number;
        conversations: number;
        conversation_seconds: number;
    };
    details: AnalyticsDetails | null;
};

export type Activity = {
    type: string;
    title: string | null;
    occurred_at: string;
};
