import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:german_course/app/router.dart';
import 'package:german_course/features/exercise/data/question.dart';

import '../support/app.dart';
import '../support/pages.dart';

Future<TestApp> _open(WidgetTester tester, String path) async {
  final app = await TestApp.create(routes: pageRoutes());
  await app.open(tester);
  app.container.read(routerProvider).go(path);
  await app.settle(tester);

  return app;
}

void main() {
  testWidgets('tebakan artikel yang salah bisa dicoba lagi sampai benar', (tester) async {
    final app = await _open(tester, '/home');
    expect(find.text('Pilih der, die, atau das.'), findsOneWidget);

    for (final article in ['der', 'die', 'das']) {
      if (find.text('Kata berikutnya').evaluate().isEmpty) {
        await app.tap(tester, find.text(article).last);
      }
    }

    await app.tap(tester, find.text('Kata berikutnya'));
    expect(find.text('Pilih der, die, atau das.'), findsOneWidget);
  });

  testWidgets('latihan dikerjakan dari soal pertama sampai hasilnya', (tester) async {
    final app = await _open(tester, '/exercises/e1');
    await app.tap(tester, find.text('Coba lagi'));
    expect(find.text('Soal 1 dari 4'), findsOneWidget);
    expect(find.text('Lewati dulu'), findsOneWidget);

    await app.tap(tester, find.text('das Haus'));
    await app.tap(tester, find.text('Soal berikutnya'));

    // Menjodohkan: kata kiri, lalu pasangannya. Pasangan yang salah bisa diganti.
    await app.tap(tester, find.text('Guten Morgen'));
    expect(find.text('Sekarang ketuk pasangan “Guten Morgen”.'), findsOneWidget);
    await app.tap(tester, find.text('Selamat malam'));
    expect(find.text('Sekarang ketuk pasangan “Gute Nacht”.'), findsOneWidget);
    await app.tap(tester, find.text('Selamat pagi'));
    await app.tap(tester, find.text('Guten Morgen'));
    await app.tap(tester, find.text('Selamat pagi'));
    await app.tap(tester, find.text('Selamat malam'));
    await app.tap(tester, find.text('Soal berikutnya'));

    for (final token in ['Ich', 'heiße', 'Sari']) {
      await app.tap(tester, find.text(token).last);
    }
    await app.tap(tester, find.text('Soal berikutnya'));

    await tester.enterText(find.byType(TextField), 'hei');
    await app.tap(tester, find.text('ß'));
    await tester.enterText(
      find.byType(TextField),
      '${tester.widget<TextField>(find.byType(TextField)).controller!.text}e',
    );
    await app.settle(tester);
    await app.tap(tester, find.text('Periksa jawaban'));

    final Answers answers = Map.from(
      app.server.sent('POST exercise-attempts/n1/submit').single.body['answers'] as Map,
    );
    expect(answers, {
      'q1': {'option': 'b'},
      'q2': {
        'pairs': {'l1': 'r2', 'l2': 'r1'},
      },
      'q3': {
        'tokens': ['t2', 't1', 't3'],
      },
      'q4': {'text': 'heiße'},
    });
    expect(find.text('100%'), findsOneWidget);
    expect(find.text('Benar semua!'), findsOneWidget);
    expect(find.text('Anda mendapat 50 XP.'), findsOneWidget);
  });

  testWidgets('kartu kata dibalik dulu, lalu dijawab', (tester) async {
    final app = await _open(tester, '/cards/review');
    app.server.routes['POST vocabularies/w1/review'] = pageRoutes()['POST notifications/read']!;
    app.server.routes['POST vocabularies/w2/review'] = pageRoutes()['POST notifications/read']!;
    expect(find.text('meja'), findsOneWidget);
    expect(find.text('der Tisch'), findsNothing);
    expect(find.text('Saya ingat'), findsNothing);

    await app.tap(tester, find.text('meja'));
    expect(find.text('der Tisch'), findsOneWidget);
    await app.tap(tester, find.text('Saya ingat'));
    expect(app.server.sent('POST vocabularies/w1/review').single.body, {'correct': true});
    expect(find.text('Kartu 2 dari 2'), findsOneWidget);

    await app.tap(tester, find.text('lampu'));
    await tester.drag(find.text('die Lampe'), const Offset(-600, 0));
    await app.settle(tester);
    expect(app.server.sent('POST vocabularies/w2/review').single.body, {'correct': false});
    expect(find.text('Bagus sekali!'), findsOneWidget);
  });

  testWidgets('terjemahan dan arti di lesson bisa ditutup', (tester) async {
    final app = await _open(tester, '/lessons/l1');
    expect(find.text('Selamat siang!'), findsOneWidget);

    await app.tap(tester, find.text('Sembunyikan terjemahan'));
    expect(find.text('Selamat siang!'), findsNothing);

    await app.tap(tester, find.text('Sembunyikan arti'));
    expect(find.textContaining('meja'), findsNothing);
    await app.tap(tester, find.text('Tampilkan artinya').first);
    expect(find.textContaining('meja'), findsWidgets);
    expect(find.textContaining('lampu'), findsNothing);
  });
}
