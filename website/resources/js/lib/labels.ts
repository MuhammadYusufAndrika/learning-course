import type { ConversationMode } from '@/types';

/** Nama tampilan untuk nilai dari server. Kuncinya diterjemahkan lewat `t()`. */
export const exerciseTypes: Record<string, string> = {
    multiple_choice: 'Multiple choice',
    fill_blank: 'Fill in the blank',
    matching: 'Matching',
    sentence_arrangement: 'Sentence arrangement',
    translation: 'Translation',
    true_false: 'True or false',
    short_answer: 'Short answer',
    listening: 'Listening',
    vocabulary_quiz: 'Vocabulary quiz',
    grammar_quiz: 'Grammar quiz',
};

export const assessmentTypes: Record<string, string> = {
    placement: 'Placement Test',
    module: 'Module test',
    course: 'Course test',
    level: 'Level test',
};

export const partsOfSpeech: Record<string, string> = {
    noun: 'Noun',
    verb: 'Verb',
    adjective: 'Adjective',
    adverb: 'Adverb',
    pronoun: 'Pronoun',
    preposition: 'Preposition',
    conjunction: 'Conjunction',
    number: 'Number',
    phrase: 'Phrase',
    other: 'Other',
};

export const activityTypes: Record<string, string> = {
    lesson_completed: 'Finished a lesson',
    exercise_submitted: 'Did an exercise',
    assessment_submitted: 'Took a test',
    vocabulary_reviewed: 'Reviewed vocabulary',
    conversation_completed: 'Talked with an AI tutor',
};

export const conversationModes: Record<
    ConversationMode,
    { label: string; description: string }
> = {
    guided: {
        label: 'Guided practice',
        description: 'The tutor leads you through a topic step by step.',
    },
    roleplay: {
        label: 'Role play',
        description: 'You and the tutor play a scene from daily life.',
    },
    free: {
        label: 'Free talk',
        description: 'Talk about anything you like.',
    },
};

export const skills: Record<string, string> = {
    grammar: 'Grammar',
    vocabulary: 'Vocabulary',
    fluency: 'Fluency',
    comprehension: 'Understanding',
    response_quality: 'Quality of answers',
};

/** Kotak review, dari kata baru sampai yang dikuasai. */
export const vocabularyBoxes = [
    'Just started',
    'Review after 2 days',
    'Review after 4 days',
    'Review after 8 days',
    'You know these well',
];

export const aiPurposes: Record<string, string> = {
    voice: 'Conversation',
    evaluation: 'Feedback',
    grading: 'Checking answers',
};

export const promptNames: Record<string, string> = {
    base: 'Basic rules for every tutor',
    correction: 'How the tutor corrects mistakes',
    'level.A1': 'Language at level A1',
    'level.A2': 'Language at level A2',
    'level.B1': 'Language at level B1',
    'level.B2': 'Language at level B2',
    'level.C1': 'Language at level C1',
    'level.C2': 'Language at level C2',
    'mode.guided': 'Guided practice',
    'mode.free': 'Free talk',
    'mode.roleplay': 'Role play',
    evaluation: 'Feedback after a conversation',
    grading: 'Checking open answers',
};

export const ledgerTypes: Record<string, string> = {
    grant: 'Given',
    reserve: 'Held for a conversation',
    release: 'Returned',
    consume: 'Used',
    adjust: 'Changed by an admin',
    expire: 'Expired',
};

export const paymentStatuses: Record<string, string> = {
    pending: 'Waiting for payment',
    failed: 'Not accepted',
    canceled: 'Canceled',
    expired: 'Expired',
    paid: 'Paid',
    partially_refunded: 'Partly refunded',
    refunded: 'Refunded',
};

export const paymentMethods: Record<string, string> = {
    qris: 'QRIS',
    bank_transfer: 'Virtual Account',
    echannel: 'Mandiri Bill',
    credit_card: 'Card',
    gopay: 'GoPay',
    shopeepay: 'ShopeePay',
    dana: 'DANA',
    ovo: 'OVO',
    cstore: 'Convenience store',
    akulaku: 'Akulaku',
    kredivo: 'Kredivo',
};

export const paymentProblems: Record<string, string> = {
    challenge: 'Card held by Midtrans',
    mismatch: 'Wrong amount',
    chargeback: 'Taken back by the bank',
    gateway_error: 'Payment page failed',
};

export const purchaseKinds: Record<string, string> = {
    new: 'New plan',
    renewal: 'Extension',
    upgrade: 'Upgrade',
    downgrade: 'Switch to a smaller plan',
};

export const subscriptionStatuses: Record<string, string> = {
    pending: 'Starts later',
    active: 'Active',
    past_due: 'Payment overdue',
    suspended: 'Suspended',
    expired: 'Ended',
    canceled: 'Ended, not renewed',
    refunded: 'Refunded',
};

export const refundStatuses: Record<string, string> = {
    requested: 'Waiting for a decision',
    processing: 'Being sent',
    completed: 'Sent',
    failed: 'Refused by Midtrans',
    rejected: 'Rejected',
};

export const subscriptionEvents: Record<string, string> = {
    new: 'Bought',
    renewal: 'Bought as an extension',
    upgrade: 'Bought as an upgrade',
    downgrade: 'Bought as a smaller plan',
    started: 'Started',
    ended: 'Ended',
    replaced: 'Replaced by a bigger plan',
    moved: 'Dates moved',
    refunded: 'Refunded',
    suspended: 'Suspended',
    restored: 'Restored',
    cancel_requested: 'User stopped renewing',
    cancel_undone: 'User wants to renew again',
    reminder_7: 'Reminder, 7 days left',
    reminder_3: 'Reminder, 3 days left',
    reminder_1: 'Reminder, 1 day left',
    payment_late: 'Renewal could not be charged',
    payment_recovered: 'Renewal was charged after all',
};

export const subscriptionSources: Record<string, string> = {
    web: 'Website',
    google: 'Google Play',
    apple: 'App Store',
};

export const storeStates: Record<string, string> = {
    pending: 'Waiting for payment',
    active: 'Active',
    grace: 'Payment overdue',
    canceled: 'Not renewed',
    on_hold: 'On hold, payment missing',
    paused: 'Paused by the user',
    expired: 'Ended',
};

export const planFeatures: Record<string, string> = {
    'lessons.premium': 'Paid lessons and exercises',
    'exercises.daily_limit': 'Exercises per day',
    assessments: 'Paid tests',
    'conversation.history': 'Past conversations that can be opened',
    'conversation.advanced_evaluation': 'Detailed feedback per month',
    analytics: 'Full analytics',
};
