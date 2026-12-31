import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:german_course/app/router.dart';
import 'package:german_course/features/auth/data/user.dart';
import 'package:german_course/features/learning/application/learning_state.dart';
import 'package:german_course/features/notification/application/push.dart';
import 'package:german_course/features/progress/presentation/study_chart.dart';

import '../support/app.dart';
import '../support/fake_server.dart';
import '../support/pages.dart';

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

  testWidgets('halaman masuk memperkenalkan BPI hanya jika server mengirim kontaknya', (tester) async {
    final app = await TestApp.create(signedIn: false);
    app.server.routes['GET app-config'] = (_) => ok({
      'requires_consent': false,
      'terms_url': null,
      'privacy_url': null,
      'institute': {'website': 'https://bpi.test', 'phone': '+62 812 0000 0000'},
    });
    await app.open(tester);

    expect(find.bySemanticsLabel('Blickpunkt Institute (BPI)'), findsOneWidget);
    expect(find.text('Lihat kelas BPI'), findsOneWidget);
    expect(find.text('Tanya lewat WhatsApp'), findsOneWidget);
  });

  test('tautan WhatsApp memakai angka saja dan membawa pesannya', () {
    const institute = Institute(website: 'https://bpi.test', phone: '+62 812 0000 0000');

    expect(institute.whatsapp('Halo BPI, ').toString(), 'https://wa.me/6281200000000?text=Halo%20BPI%2C%20');
    expect(institute.classes.toString(), 'https://bpi.test/services');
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

    await app.tap(tester, find.text('Pekerjaan'));
    await app.tap(tester, find.text('Saya baru mulai belajar bahasa Jerman'));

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

    await app.tap(tester, find.widgetWithText(FilledButton, 'Pilih paket ini').first);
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

  for (final (name, changes, reason) in [
    ('AI belum disiapkan', {'availability': 'not_configured'}, 'Percakapan AI belum disiapkan.'),
    ('masih ada percakapan', {'running_session_id': 's1'}, 'Selesaikan dulu percakapan yang masih terbuka.'),
    ('menitnya habis', {'available_seconds': 0}, 'Menit AI Anda tidak cukup untuk memulai percakapan.'),
  ]) {
    testWidgets('tombol lanjut di halaman tutor menjelaskan kenapa mati saat $name', (tester) async {
      final app = await TestApp.create(
        routes: {
          ...pageRoutes(),
          'GET ai/quota': (_) => ok({
            'available_seconds': 300,
            'min_session_seconds': 60,
            'max_session_seconds': 900,
            'is_low': false,
            'needs_verification': false,
            'running_session_id': null,
            ...changes,
          }),
        },
      );
      await app.open(tester);
      await app.tap(tester, find.text('Tutor AI'));

      final button = find.widgetWithText(FilledButton, 'Lanjutkan', skipOffstage: false);
      await tester.ensureVisible(button);
      await tester.pump();
      expect(tester.widget<FilledButton>(button).onPressed, isNull);

      final note = find.descendant(
        of: find.ancestor(of: button, matching: find.byType(Column)).first,
        matching: find.text(reason),
      );
      expect(note, findsOneWidget);
    });
  }

  testWidgets('XP dan achievement tampil di beranda dan halaman progress', (tester) async {
    final app = await TestApp.create();
    await app.open(tester);
    expect(find.text('1.240 XP · 1 achievement'), findsOneWidget);

    await app.tap(tester, find.text('Tingkat XP 5'));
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

  for (final isDark in [false, true]) {
    testWidgets('semua halaman terbaca dengan huruf besar, tema ${isDark ? 'gelap' : 'terang'}', (
      tester,
    ) async {
      // Tampilan mengikuti pilihan di aplikasi, bukan pengaturan ponsel.
      tester.platformDispatcher
        ..textScaleFactorTestValue = 2
        ..platformBrightnessTestValue = isDark ? Brightness.light : Brightness.dark;
      addTearDown(tester.platformDispatcher.clearAllTestValues);
      final app = await TestApp.create(isDark: isDark, routes: pageRoutes());
      await app.open(tester);

      final problems = <String>[];

      for (final (path, text) in [
        ('/home', 'Hallo, Sari'),
        ('/learn', 'Ketuk satu anak tangga'),
        ('/tutor', 'Satu percakapan paling lama 15 menit.'),
        ('/vocabulary', 'Ulangi (2)'),
        ('/profile', 'sari@example.test'),
        ('/courses/c1', 'Sapaan dan perkenalan.'),
        ('/lessons/l1', 'Setelah lesson ini Anda bisa'),
        ('/grammar', 'Artikel der, die, das'),
        ('/grammar/g1', 'Artikel der, die, das'),
        ('/exercises/e1', 'Memilih sapaan'),
        ('/exercise-attempts/n1', 'Soal 1 dari 4'),
        ('/exercise-attempts/n0', '80%'),
        ('/assessments', 'Tes A1'),
        ('/assessments/as1', 'Tes A1'),
        ('/assessment-attempts/t1', '75%'),
        ('/assessment-attempts/t2', 'A2'),
        ('/conversations', 'Obrolan bebas'),
        ('/conversations/s1', 'Percakapan yang lancar.'),
        ('/cards/review', 'Kartu 1 dari 2'),
        ('/notifications', 'Waktunya belajar'),
        ('/progress', 'Lesson Pertama'),
        ('/analytics', 'Waktu belajar per hari'),
        ('/profile/subscription', 'Paket Free'),
        ('/profile/details', 'Target harian'),
        ('/profile/notifications', 'Lewat email'),
        ('/profile/devices', 'Pixel 9'),
        ('/profile/delete', 'Kata sandi Anda'),
      ]) {
        app.container.read(routerProvider).go(path);
        await app.settle(tester);

        if (find.textContaining(text).evaluate().isEmpty) {
          final seen = tester.widgetList<Text>(find.byType(Text)).map((item) => item.data).nonNulls;
          problems.add('$path: "$text" tidak ada. Yang tampil: ${seen.join(' | ')}');
        }

        // Tulisan yang meluber dilaporkan Flutter sebagai error.
        if (tester.takeException() case final error?) {
          problems.add('$path: $error');
        }

        for (final rule in [textContrastGuideline, androidTapTargetGuideline, labeledTapTargetGuideline]) {
          final result = await rule.evaluate(tester);

          if (!result.passed) {
            problems.add('$path: ${result.reason}');
          }
        }
      }

      // Semua halaman diperiksa dulu, supaya satu kesalahan tidak menutupi yang lain.
      expect(problems, isEmpty);
    });
  }
}
