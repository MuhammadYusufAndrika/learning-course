import 'package:flutter_test/flutter_test.dart';
import 'package:german_course/core/api/failure.dart';
import 'package:german_course/core/json.dart';
import 'package:german_course/features/assessment/application/answer_saver.dart';
import 'package:german_course/features/exercise/data/question.dart';
import 'package:german_course/features/learning/data/course.dart';

Question question(String type, {int options = 0}) => Question.fromJson({
  'id': 'q',
  'type': type,
  'prompt': 'Soal',
  'media': null,
  'options': [
    for (var i = 0; i < options; i++) {'id': '$i', 'label': '$i'},
  ],
  'matches': null,
  'answer': <Object>[],
  'result': null,
});

void main() {
  test('jawaban yang belum lengkap dianggap belum dijawab', () {
    expect(question('multiple_choice').isAnswered(null), isFalse);
    expect(question('multiple_choice').isAnswered({'option': 'a'}), isTrue);
    expect(question('true_false').isAnswered({'value': false}), isTrue);
    expect(question('fill_blank').isAnswered({'text': '  '}), isFalse);
    expect(question('fill_blank').isAnswered({'text': 'bin'}), isTrue);
    expect(
      question('matching', options: 2).isAnswered({
        'pairs': {'0': 'a'},
      }),
      isFalse,
    );
    expect(
      question('matching', options: 1).isAnswered({
        'pairs': {'0': 'a'},
      }),
      isTrue,
    );
    expect(
      question('sentence_arrangement', options: 2).isAnswered({
        'tokens': ['0'],
      }),
      isFalse,
    );
    expect(
      question('sentence_arrangement', options: 2).isAnswered({
        'tokens': ['1', '0'],
      }),
      isTrue,
    );
  });

  test('objek kosong dari PHP datang sebagai daftar', () {
    expect(question('matching', options: 1).isAnswered({'pairs': <Object>[]}), isFalse);
  });

  test('isi lesson yang belum dikenal tidak menggagalkan halamannya', () {
    expect(
      LessonContent.fromJson({'type': 'hologram', 'title': null, 'body': <Object>[], 'media': null}),
      isA<UnknownContent>(),
    );
  });

  group('AnswerSaver', () {
    testWidgets('menyimpan jawaban terakhir sekali saja', (tester) async {
      final saved = <Answers>[];
      final saver = AnswerSaver(initial: const {}, save: (changes) async => saved.add(changes));

      saver.set('a', {'text': 'b'});
      saver.set('a', {'text': 'bin'});
      expect(saver.state, SaveState.saving);
      await tester.pump(const Duration(seconds: 2));

      expect(saved, [
        {
          'a': {'text': 'bin'},
        },
      ]);
      expect(saver.state, SaveState.saved);
      saver.dispose();
    });

    testWidgets('mencoba lagi setelah gagal, bersama jawaban yang baru', (tester) async {
      final saved = <Answers>[];
      var isOffline = true;
      final saver = AnswerSaver(
        initial: const {},
        save: (changes) async => isOffline ? throw const OfflineFailure() : saved.add(changes),
      );

      saver.set('a', {'text': 'bin'});
      await tester.pump(const Duration(seconds: 1));
      expect(saver.state, SaveState.failed);

      isOffline = false;
      saver.set('b', {'text': 'ist'});
      await tester.pump(const Duration(seconds: 6));

      expect(saved.single.keys, ['a', 'b']);
      expect(saver.state, SaveState.saved);
      saver.dispose();
    });

    testWidgets('jawaban yang berubah saat menyimpan tidak hilang', (tester) async {
      final saved = <Json>[];
      late AnswerSaver saver;
      saver = AnswerSaver(
        initial: const {},
        save: (changes) async {
          saved.add(changes['a']!);

          if (saved.length == 1) {
            saver.set('a', {'text': 'neu'});
          }
        },
      );

      saver.set('a', {'text': 'alt'});
      await tester.pump(const Duration(seconds: 1));
      await tester.pump(const Duration(seconds: 2));

      expect(saved, [
        {'text': 'alt'},
        {'text': 'neu'},
      ]);
      saver.dispose();
    });
  });
}
