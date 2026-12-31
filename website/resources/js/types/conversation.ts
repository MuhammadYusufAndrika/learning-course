export type ConversationMode = 'guided' | 'free' | 'roleplay';

export type Tutor = {
    id: string;
    name: string;
    description: string;
    recommended_levels: string[];
    avatar_url: string | null;
};

export type Scenario = {
    id: string;
    title: string;
    description: string;
    mode: ConversationMode;
    levels: string[];
    user_role: string | null;
    tutor_role: string | null;
    goals: string[];
};

export type AiQuota = {
    granted_seconds: number;
    used_seconds: number;
    reserved_seconds: number;
    available_seconds: number;
    is_low: boolean;
    needs_verification: boolean;
    ends_at: string | null;
    max_session_seconds: number;
    min_session_seconds: number;
    availability: 'open' | 'paused' | 'not_configured';
    running_session_id: string | null;
};

export type VoiceConsent = { voice: boolean; transcript: boolean };

export type EvaluationStatus =
    | 'pending'
    | 'completed'
    | 'not_enough_speech'
    | 'failed';

export type ConversationSummary = {
    id: string;
    status:
        | 'created'
        | 'initializing'
        | 'active'
        | 'ending'
        | 'completed'
        | 'failed'
        | 'canceled';
    mode: ConversationMode;
    level: string | null;
    tutor: Tutor | null;
    scenario: { id: string; title: string } | null;
    created_at: string;
    started_at: string | null;
    deadline_at: string | null;
    ended_at: string | null;
    end_reason:
        | 'user'
        | 'time_limit'
        | 'connection_lost'
        | 'connection_failed'
        | 'provider_failed'
        | null;
    billed_seconds: number | null;
    is_locked: boolean;
    evaluation_status: EvaluationStatus | null;
};

export type ConversationLine = {
    sequence: number;
    speaker: 'user' | 'tutor';
    content: string;
    start_ms: number;
    end_ms: number;
};

export type Evaluation = {
    status: EvaluationStatus;
    is_detailed: boolean;
    scores: { skill: string; score: number | null; note: string }[];
    pronunciation_available: boolean;
    pronunciation: number | null;
    summary: string;
    mistakes: { quote: string; correction: string; explanation: string }[];
    hidden_mistakes: number;
    vocabulary_items: { german: string; meaning: string }[];
    grammar_topics: { title: string; reason: string }[];
    suggestions: string[];
    stats: {
        learner_turns: number;
        learner_words: number;
        learner_seconds: number;
        words_per_minute: number;
    } | null;
};

export type Conversation = ConversationSummary & {
    protocol: 'openai' | 'gemini' | null;
    briefing: Scenario | null;
    transcript_deleted: boolean;
    messages: ConversationLine[];
    evaluation: Evaluation | null;
};
