import 'package:german_course/core/json.dart';

import 'app.dart';
import 'fake_server.dart';

/// Isi untuk halaman belajar, latihan, tes, dan percakapan. Dipakai bersama [signedInRoutes].
Json _choice(String id, String label) => {'id': id, 'label': label};

Json _question(
  String id,
  String type,
  String prompt, {
  List<Json> options = const [],
  List<Json>? matches,
  Json answer = const {},
  Json? result,
}) => {
  'id': id,
  'type': type,
  'prompt': prompt,
  'media': null,
  'options': options,
  'matches': matches,
  'answer': answer,
  'result': result,
};

Json _result({required bool? isCorrect, List<String> solution = const []}) => {
  'is_correct': isCorrect,
  'score': isCorrect == true ? 1 : 0,
  'checked_by_ai': false,
  'notes': <String>[],
  'solution': solution,
  'explanation': 'Haus selalu memakai das.',
};

final _choices = [_choice('a', 'der Haus'), _choice('b', 'das Haus')];
final _left = [_choice('l1', 'Guten Morgen'), _choice('l2', 'Gute Nacht')];
final _right = [_choice('r1', 'Selamat malam'), _choice('r2', 'Selamat pagi')];
final _tokens = [_choice('t1', 'heiße'), _choice('t2', 'Ich'), _choice('t3', 'Sari')];

List<Json> _openQuestions() => [
  _question('q1', 'multiple_choice', 'Mana yang benar?', options: _choices),
  _question('q2', 'matching', 'Jodohkan sapaannya.', options: _left, matches: _right),
  _question('q3', 'sentence_arrangement', 'Susun kalimatnya.', options: _tokens),
  _question('q4', 'fill_blank', 'Ich ___ Sari.'),
];

List<Json> _checkedQuestions() => [
  _question(
    'q1',
    'multiple_choice',
    'Mana yang benar?',
    options: _choices,
    answer: {'option': 'a'},
    result: _result(isCorrect: false, solution: ['das Haus']),
  ),
  _question(
    'q2',
    'matching',
    'Jodohkan sapaannya.',
    options: _left,
    matches: _right,
    answer: {
      'pairs': {'l1': 'r2', 'l2': 'r1'},
    },
    result: _result(isCorrect: true),
  ),
  _question(
    'q3',
    'translation',
    'Saya Sari.',
    answer: {'text': 'Ich Sari'},
    result: _result(isCorrect: null),
  ),
];

Json _exerciseAttempt({bool isOpen = true, int percent = 100}) => {
  'id': 'n1',
  'status': isOpen ? 'in_progress' : 'submitted',
  'exercise': {'id': 'e1', 'title': 'Memilih sapaan', 'instruction': 'Pilih jawaban yang tepat.'},
  'lesson': {'id': 'l1'},
  'score_percent': isOpen ? null : percent,
  'pending_count': 0,
  'questions': isOpen ? _openQuestions() : _checkedQuestions(),
};

Json _exercise() => {
  'id': 'e1',
  'title': 'Memilih sapaan',
  'instruction': 'Pilih jawaban yang tepat.',
  'type': 'multiple_choice',
  'question_count': 4,
  'is_locked': false,
  'best_percent': 80,
  'max_attempts': null,
};

Json _word(String id, String article, String german, String meaning) => {
  'id': id,
  'german': german,
  'article': article,
  'plural': null,
  'part_of_speech': 'noun',
  'translation_id': meaning,
  'example_de': 'Das ist $german.',
  'example_id': 'Itu $meaning.',
  'audio_url': null,
  'level': 'A1',
  'is_saved': true,
  'is_favorite': false,
};

final _words = [_word('w1', 'der', 'Tisch', 'meja'), _word('w2', 'die', 'Lampe', 'lampu')];

Json _course() => {
  'id': 'c1',
  'title': 'Jerman A1',
  'description': 'Sapaan dan perkenalan.',
  'level': 'A1',
  'objectives': ['Menyapa orang'],
  'access_tier': 'free',
  'thumbnail_url': null,
  'lesson_count': 2,
  'progress': {'completed': 1, 'total': 2, 'percent': 50},
  'modules': [
    {
      'id': 'm1',
      'title': 'Halo!',
      'description': null,
      'lessons': [lessonSummary(1), lessonSummary(2, locked: true)],
    },
  ],
};

Json _grammar() => {
  'id': 'g1',
  'title': 'Artikel der, die, das',
  'level': 'A1',
  'explanation': [
    {
      'type': 'paragraph',
      'spans': [
        {'text': 'Setiap kata benda punya artikel.'},
      ],
    },
    {
      'type': 'note',
      'spans': [
        {'text': 'Hafalkan bersama katanya.', 'bold': true},
      ],
    },
  ],
  'formula': 'Artikel + kata benda',
  'notes': 'Mädchen memakai das.',
  'examples': [
    {'german': 'Das ist der Tisch.', 'translation_id': 'Itu mejanya.', 'note': null},
  ],
  'exercise': _exercise(),
};

Json _lesson() => {
  ...lessonSummary(1),
  'course': {'id': 'c1', 'title': 'Jerman A1'},
  'module': {'id': 'm1', 'title': 'Halo!'},
  'objectives': ['Menyapa orang'],
  'completion': {'type': 'manual', 'minimum_percent': 0},
  'contents': [
    {
      'type': 'dialogue',
      'title': 'Di kafe',
      'body': {
        'lines': [
          {'speaker': 'Anna', 'german': 'Guten Tag!', 'translation': 'Selamat siang!'},
          {'speaker': 'Tom', 'german': 'Hallo, Anna.', 'translation': 'Halo, Anna.'},
        ],
      },
      'media': null,
    },
    {
      'type': 'vocabulary_list',
      'title': 'Kosakata',
      'body': {'items': _words},
      'media': null,
    },
  ],
  'exercises': [_exercise()],
  'previous_lesson_id': null,
  'next_lesson_id': 'l2',
};

Json _assessment({bool isPlacement = false}) => {
  'id': isPlacement ? 'as2' : 'as1',
  'type': isPlacement ? 'placement' : 'level',
  'title': isPlacement ? 'Placement Test' : 'Tes A1',
  'description': 'Uji hasil belajar Anda.',
  'level': isPlacement ? null : 'A1',
  'question_count': 3,
  'time_limit_seconds': 1200,
  'passing_score': 70,
  'max_attempts': 3,
  'attempts_used': 1,
  'is_locked': false,
  'best_percent': 60,
  'is_passed': false,
  'has_open_attempt': false,
};

Json _assessmentAttempt({bool isPlacement = false}) => {
  'id': isPlacement ? 't2' : 't1',
  'status': 'submitted',
  'assessment': _assessment(isPlacement: isPlacement),
  'remaining_seconds': 0,
  'score_percent': 75,
  'is_passed': isPlacement ? null : true,
  'level_scores': isPlacement ? {'A1': 90, 'A2': 40} : null,
  'recommended_level': isPlacement ? 'A2' : null,
  'questions': _checkedQuestions(),
};

const _tutor = {
  'id': 'tu1',
  'name': 'Mia',
  'description': 'Ramah dan sabar.',
  'recommended_levels': ['A1'],
  'avatar_url': null,
};

Json _conversation() => {
  'id': 's1',
  'status': 'completed',
  'mode': 'free',
  'level': 'A1',
  'tutor': _tutor,
  'scenario': null,
  'created_at': '2026-03-09T03:00:00Z',
  'end_reason': 'user',
  'billed_seconds': 95,
  'is_locked': false,
  'protocol': null,
  'briefing': null,
  'messages': [
    {'sequence': 1, 'speaker': 'tutor', 'content': 'Hallo! Wie heißt du?', 'start_ms': 0, 'end_ms': 900},
    {'sequence': 2, 'speaker': 'user', 'content': 'Ich bin heiße Sari.', 'start_ms': 900, 'end_ms': 1900},
  ],
  'evaluation': {
    'status': 'completed',
    'is_detailed': true,
    'scores': [
      {'skill': 'grammar', 'score': 60, 'note': 'Perhatikan kata kerja.'},
    ],
    'pronunciation_available': false,
    'summary': 'Percakapan yang lancar.',
    'mistakes': [
      {
        'quote': 'Ich bin heiße Sari.',
        'correction': 'Ich heiße Sari.',
        'explanation': 'Satu kata kerja cukup.',
      },
    ],
    'hidden_mistakes': 0,
    'vocabulary_items': [
      {'german': 'heißen', 'meaning': 'bernama'},
    ],
    'grammar_topics': [
      {'title': 'Kata kerja', 'reason': 'Posisi kedua.'},
    ],
    'suggestions': ['Ulangi perkenalan diri.'],
    'stats': {'learner_words': 4, 'learner_turns': 1, 'words_per_minute': 60},
  },
};

Map<String, Handler> pageRoutes() => {
  'GET cefr-levels': (_) => ok([
    for (final (code, name) in [
      ('A1', 'Pemula'),
      ('A2', 'Dasar'),
      ('B1', 'Menengah'),
      ('B2', 'Menengah atas'),
      ('C1', 'Mahir'),
      ('C2', 'Sangat mahir'),
    ])
      {
        'code': code,
        'name': name,
        'focus': 'Sapaan, keluarga, dan belanja.',
        'courses': code == 'A1' ? [_course()] : <Object>[],
      },
  ]),
  'GET courses/c1': (_) => ok(_course()),
  'GET lessons/l1': (_) => ok(_lesson()),
  'POST lessons/l1/complete': (_) => ok(<String, Object?>{}, meta: {'xp_earned': 20}),
  'POST learning/activities': (_) => nothing,
  'GET grammar-topics': (_) => ok([_grammar()]),
  'GET grammar-topics/g1': (_) => ok(_grammar()),
  'GET exercises/e1': (_) => ok(_exercise()),
  'GET exercises/e1/attempts': (_) => ok([
    {
      'id': 'n0',
      'status': 'submitted',
      'attempt_no': 1,
      'score_percent': 80,
      'submitted_at': '2026-03-09T03:00:00Z',
    },
  ]),
  'POST exercises/e1/start': (_) => ok(_exerciseAttempt()),
  'GET exercise-attempts/n1': (_) => ok(_exerciseAttempt()),
  'GET exercise-attempts/n0': (_) => ok(_exerciseAttempt(isOpen: false, percent: 80)),
  'POST exercise-attempts/n1/submit': (_) => ok(_exerciseAttempt(isOpen: false), meta: {'xp_earned': 50}),
  'GET vocabularies': (_) => ok(_words, meta: {'next_cursor': null}),
  'GET vocabularies/review': (_) => ok(_words),
  'GET vocabularies/practice': (_) => ok(_words),
  'GET assessments': (_) => ok([_assessment(), _assessment(isPlacement: true)]),
  'GET assessments/as1': (_) => ok(_assessment()),
  'GET assessment-attempts/t1': (_) => ok(_assessmentAttempt()),
  'GET assessment-attempts/t2': (_) => ok(_assessmentAttempt(isPlacement: true)),
  'GET ai/tutors': (_) => ok([_tutor]),
  'GET ai/scenarios': (_) => ok(<Object>[]),
  'GET ai/quota': (_) => ok({
    'available_seconds': 300,
    'max_session_seconds': 900,
    'is_low': false,
    'needs_verification': false,
    'running_session_id': null,
  }),
  'GET ai/consent': (_) => ok({'voice': true, 'transcript': true}),
  'GET ai/sessions': (_) => ok([_conversation()], meta: {'next_cursor': null}),
  'GET ai/sessions/s1': (_) => ok(_conversation()),
  'GET notifications': (_) => ok(
    [
      {
        'id': 'p1',
        'title': 'Waktunya belajar',
        'body': 'Lima menit cukup.',
        'path': '/learn',
        'read_at': null,
        'created_at': '2026-03-09T03:00:00Z',
      },
    ],
    meta: {'next_cursor': null, 'unread_count': 1},
  ),
  'POST notifications/read': (_) => nothing,
  'GET notification-preferences': (_) => ok({
    'email': {'study_reminder': true},
    'push': {'study_reminder': false},
  }),
  'GET auth/sessions': (_) => ok([
    {'id': 'd1', 'device_name': 'Pixel 9', 'is_current': true, 'last_used_at': null},
    {'id': 'd2', 'device_name': 'Pixel 6', 'is_current': false, 'last_used_at': '2026-03-09T03:00:00Z'},
  ]),
};
