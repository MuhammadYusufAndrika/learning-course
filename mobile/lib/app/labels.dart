/// Nama tampilan untuk nilai dari server. Kuncinya diterjemahkan lewat `t()`.
abstract final class Labels {
  static const exerciseTypes = {
    'multiple_choice': 'Multiple choice',
    'fill_blank': 'Fill in the blank',
    'matching': 'Matching',
    'sentence_arrangement': 'Sentence arrangement',
    'translation': 'Translation',
    'true_false': 'True or false',
    'short_answer': 'Short answer',
    'listening': 'Listening',
    'vocabulary_quiz': 'Vocabulary quiz',
    'grammar_quiz': 'Grammar quiz',
  };

  static const assessmentTypes = {
    'placement': 'Placement Test',
    'module': 'Module test',
    'course': 'Course test',
    'level': 'Level test',
  };

  static const partsOfSpeech = {
    'noun': 'Noun',
    'verb': 'Verb',
    'adjective': 'Adjective',
    'adverb': 'Adverb',
    'pronoun': 'Pronoun',
    'preposition': 'Preposition',
    'conjunction': 'Conjunction',
    'number': 'Number',
    'phrase': 'Phrase',
    'other': 'Other',
  };

  static const activityTypes = {
    'lesson_completed': 'Finished a lesson',
    'exercise_submitted': 'Did an exercise',
    'assessment_submitted': 'Took a test',
    'vocabulary_reviewed': 'Reviewed vocabulary',
    'conversation_completed': 'Talked with an AI tutor',
  };

  static const conversationModes = {
    'guided': ('Guided practice', 'The tutor leads you through a topic step by step.'),
    'roleplay': ('Role play', 'You and the tutor play a scene from daily life.'),
    'free': ('Free talk', 'Talk about anything you like.'),
  };

  static const skills = {
    'grammar': 'Grammar',
    'vocabulary': 'Vocabulary',
    'fluency': 'Fluency',
    'comprehension': 'Understanding',
    'response_quality': 'Quality of answers',
  };

  /// Kotak review, dari kata baru sampai yang dikuasai.
  static const vocabularyBoxes = [
    'Just started',
    'Review after 2 days',
    'Review after 4 days',
    'Review after 8 days',
    'You know these well',
  ];

  static const planFeatures = {
    'lessons.premium': 'Paid lessons and exercises',
    'exercises.daily_limit': 'Exercises per day',
    'assessments': 'Paid tests',
    'conversation.history': 'Past conversations that can be opened',
    'conversation.advanced_evaluation': 'Detailed feedback per month',
    'analytics': 'Full analytics',
  };

  static const notificationTypes = {
    'study_reminder': 'Study reminder in the evening',
    'quota_low': 'AI minutes running low',
    'assessment_result': 'Test results that come later',
    'new_content': 'New courses at your level',
    'subscription_ending': 'Before your plan ends',
    'subscription_ended': 'When your plan has ended',
  };
}
