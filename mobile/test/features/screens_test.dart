import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:german_course/features/learning/application/learning_state.dart';
import 'package:german_course/features/notification/application/push.dart';
import 'package:german_course/features/progress/presentation/study_chart.dart';

import '../support/app.dart';
import '../support/fake_server.dart';

void main() {
  testWidgets('masuk menampilkan pesan server, lalu membuka beranda', (tester) async {
    final app = await TestApp.create(signedIn: false);
    app.server.routes['POST auth/login'] = (request) => request.body['password'] == 'benar'
        ? ok(session(1))
        : refused(422, 'invalid_credentials', 'Email atau kata sandi salah.');
    await app.open(tester);

    final fields = find.byType(TextField);
    await tester.enterText(fields.at(0), 'sari@example.test');
    await tester.enterText(fields.at(1), 'salah');
    await tester.tap(find.widgetWithText(FilledButton, 'Masuk'));
    await app.settle(tester);
    expect(find.text('Email atau kata sandi salah.'), findsOneWidget);

    await tester.enterText(fields.at(1), 'benar');
    await tester.tap(find.widgetWithText(FilledButton, 'Masuk'));
    await app.settle(tester);
    expect(find.text('Hallo, Sari'), findsOneWidget);
    expect(find.text('Lesson 1'), findsOneWidget);
    expect(app.tokens.token, 'refresh-1');
  });

  testWidgets('akun baru menjawab pertanyaan pembuka dulu', (tester) async {
    var goal = <String?>[null];
    final app = await TestApp.create(
      routes: {
        'GET auth/me': (_) => ok(user(goal: goal.last)),
        'PUT learning/level': (_) => ok({'level': 'A1'}),
        'PATCH profile': (request) {
          goal = [...goal, request.body['learning_goal'] as String?];

          return ok(user(goal: goal.last));
        },
      },
    );
    await app.open(tester);
    expect(find.text('Mengapa Anda belajar bahasa Jerman?'), findsOneWidget);

    await tester.tap(find.text('Pekerjaan'));
    await app.settle(tester);
    await tester.tap(find.text('Saya baru mulai belajar bahasa Jerman'));
    await app.settle(tester);

    expect(app.server.sent('PUT learning/level').single.body, {'level': 'A1'});
    expect(app.server.sent('PATCH profile').single.body, {'learning_goal': 'work', 'daily_goal_minutes': 15});
    expect(find.text('Hallo, Sari'), findsOneWidget);
  });

  testWidgets('paket dibeli dengan harga dari Google Play', (tester) async {
    final app = await TestApp.create();
    await app.open(tester);
    app.container.read(openedPathProvider.notifier).set('/billing');
    await app.settle(tester);

    expect(find.text('Paket Free'), findsOneWidget);
    expect(find.text('Rp99.000 per bulan'), findsNWidgets(2));
    expect(find.text('10 latihan per hari'), findsOneWidget);

    final button = find.widgetWithText(FilledButton, 'Pilih paket ini').first;
    await tester.ensureVisible(button);
    await tester.tap(button);
    await tester.pump();
    expect(app.store.bought.single, (productId: 'plan_basic', accountId: 'akun-1', replaces: null));
  });

  for (final (name, options, text) in [
    ('tanpa konfigurasi toko', storeOptions(configured: false), 'Pembelian di aplikasi belum dikonfigurasi.'),
    (
      'selama paket dari website berjalan',
      storeOptions(blockedBy: 'web', actions: {'basic': 'buy'}),
      'Paket Anda tidak dibeli di aplikasi ini.',
    ),
  ]) {
    testWidgets('tidak ada tombol beli $name', (tester) async {
      final app = await TestApp.create(
        routes: {
          'GET store-purchases/google': (_) => ok(options),
          'GET subscription/current': (_) =>
              ok(subscription(plan: 'Basic', isPaid: options['blocked_by'] != null, source: 'web')),
        },
      );
      await app.open(tester);
      app.container.read(openedPathProvider.notifier).set('/billing');
      await app.settle(tester);

      expect(find.textContaining(text), findsOneWidget);
      expect(find.widgetWithText(FilledButton, 'Pilih paket ini'), findsNothing);
      expect(find.textContaining('per bulan'), findsNothing);
    });
  }

  testWidgets('XP dan achievement tampil di beranda dan halaman progress', (tester) async {
    final app = await TestApp.create();
    await app.open(tester);
    expect(find.text('1.240 XP · 1 achievement'), findsOneWidget);

    await tester.ensureVisible(find.text('Tingkat XP 5'));
    await tester.tap(find.text('Tingkat XP 5'));
    await app.settle(tester);
    expect(find.text('1.240 XP (+30 hari ini)'), findsOneWidget);
    expect(find.text('260 XP lagi ke tingkat 6'), findsOneWidget);
    expect(find.text('Didapat pada 1 Maret 2026'), findsOneWidget);
    expect(find.text('4/7'), findsOneWidget);
  });

  testWidgets('analitik paket Free berhenti di tujuh hari dan menawarkan paket', (tester) async {
    final app = await TestApp.create();
    await app.open(tester);
    app.container.read(openedPathProvider.notifier).set('/learn/analytics');
    await app.settle(tester);

    expect(find.text('Tujuh hari terakhir'), findsOneWidget);
    expect(find.text('10 Maret 2026'), findsOneWidget);
    expect(find.byType(SegmentedButton<int>), findsNothing);
    expect(find.text('Ketahui apa yang perlu dilatih'), findsOneWidget);

    // Menyentuh batang pertama menampilkan nilai hari itu.
    final chart = tester.getRect(find.byType(StudyChart));
    final bars = tester.getRect(
      find.descendant(of: find.byType(StudyChart), matching: find.byType(LayoutBuilder)),
    );
    await tester.tapAt(Offset(chart.left + 5, bars.center.dy));
    await tester.pump();
    expect(find.text('4 Maret 2026'), findsOneWidget);
  });

  testWidgets('analitik lengkap bisa berganti rentang dan membuka latihan yang lemah', (tester) async {
    final app = await TestApp.create(
      routes: {
        'GET learning/analytics': (request) =>
            ok(analytics(range: int.parse(request.query['days'] ?? '30'), isFull: true)),
      },
    );
    await app.open(tester);
    app.container.read(openedPathProvider.notifier).set('/learn/analytics');
    await app.settle(tester);
    expect(find.text('Artikel'), findsOneWidget);
    expect(find.text('40% (2 kali)'), findsOneWidget);
    expect(find.text('4 kata'), findsOneWidget);
    expect(find.text('Ketahui apa yang perlu dilatih'), findsNothing);

    await tester.tap(find.text('90 hari'));
    await app.settle(tester);
    expect(app.server.sent('GET learning/analytics').last.query, {'days': '90'});
    expect(find.text('2 dari 90'), findsOneWidget);
  });

  testWidgets('lesson yang selesai saat offline dikirim begitu online', (tester) async {
    final app = await TestApp.create(routes: {'POST lessons/l1/complete': (_) => nothing});
    await app.open(tester);
    final waiting = app.container.read(waitingLessonsProvider.notifier);

    app.server.isReachable = false;
    unawaited(waiting.complete('l1'));
    await app.settle(tester);
    expect(app.container.read(waitingLessonsProvider), {'l1'});
    expect(app.preferences.getStringList('waiting_lessons_u1'), ['l1']);
    expect(find.textContaining('Anda sedang offline'), findsOneWidget);

    app.server.isReachable = true;
    await tester.pump(const Duration(seconds: 10));
    await app.settle(tester);
    expect(app.container.read(waitingLessonsProvider), isEmpty);
    expect(app.server.sent('POST lessons/l1/complete'), hasLength(1));
    expect(find.textContaining('Anda sedang offline'), findsNothing);
  });

  testWidgets('sesi yang dicabut kembali ke halaman masuk dengan alasannya', (tester) async {
    final app = await TestApp.create(
      routes: {
        'POST auth/refresh': (_) => refused(401, 'invalid_refresh_token', 'Sesi Anda sudah berakhir.'),
      },
    );
    await app.open(tester);

    expect(find.text('Sesi Anda sudah berakhir.'), findsOneWidget);
    expect(find.widgetWithText(FilledButton, 'Masuk'), findsOneWidget);
  });

  testWidgets('halaman tetap terbaca dengan huruf besar dan tema gelap', (tester) async {
    tester.platformDispatcher
      ..textScaleFactorTestValue = 2
      ..platformBrightnessTestValue = Brightness.dark;
    addTearDown(tester.platformDispatcher.clearAllTestValues);
    final app = await TestApp.create();
    await app.open(tester);

    // Tulisan yang meluber dilaporkan Flutter sebagai error dan menggagalkan tes ini.
    for (final (path, text) in [
      ('/dashboard', 'Hallo, Sari'),
      ('/billing', 'Paket Free'),
      ('/learn/progress', 'Lesson Pertama'),
      ('/learn/analytics', 'Waktu belajar per hari'),
    ]) {
      app.container.read(openedPathProvider.notifier).set(path);
      await app.settle(tester);

      expect(find.text(text), findsOneWidget);
      await expectLater(tester, meetsGuideline(textContrastGuideline));
      await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
      await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));
    }
  });
}
