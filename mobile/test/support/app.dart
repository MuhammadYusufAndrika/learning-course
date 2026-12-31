import 'dart:async';

import 'package:flutter/services.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:german_course/app/app.dart';
import 'package:german_course/core/api/api_client.dart';
import 'package:german_course/core/json.dart';
import 'package:german_course/core/providers.dart';
import 'package:german_course/features/subscription/application/store.dart';
import 'package:german_course/features/subscription/data/google_play.dart';
import 'package:german_course/features/subscription/data/subscription.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'fake_server.dart';

/// Google Play tiruan.
class FakeStore implements Store {
  final StreamController<List<StorePurchase>> _purchases = StreamController.broadcast();
  final List<({String productId, String accountId, String? replaces})> bought = [];
  final List<String> finished = [];
  List<StorePurchase> items = [];
  bool available = true;
  bool canOpen = true;

  void deliver(StorePurchase purchase) => _purchases.add([purchase]);

  @override
  Stream<List<StorePurchase>> get purchases => _purchases.stream;

  @override
  Future<bool> isAvailable() async => available;

  @override
  Future<List<StoreProduct>> products(List<StoreOffer> offers) async => [
    for (final offer in offers) StoreProduct(offer: offer, price: 'Rp99.000'),
  ];

  @override
  Future<void> buy(StoreProduct product, {required String accountId, StorePurchase? replaces}) async {
    if (!canOpen) {
      throw const StoreFailure();
    }

    bought.add((productId: product.offer.productId, accountId: accountId, replaces: replaces?.token));
  }

  @override
  Future<List<StorePurchase>> owned() async => items;

  @override
  Future<void> finish(StorePurchase purchase) async => finished.add(purchase.token);
}

Json user({bool verified = true, String? goal = 'travel'}) => {
  'id': 'u1',
  'name': 'Sari',
  'email': 'sari@example.test',
  'email_verified': verified,
  'locale': 'id',
  'timezone': 'Asia/Jakarta',
  'learning_goal': goal,
  'daily_goal_minutes': 15,
  'created_at': '2026-01-01T00:00:00Z',
};

Json lessonSummary(int number, {bool locked = false}) => {
  'id': 'l$number',
  'title': 'Lesson $number',
  'description': null,
  'kind': 'mixed',
  'estimated_minutes': 15,
  'course_title': 'Jerman A1',
  'is_locked': locked,
  'is_completed': false,
};

Json subscription({String plan = 'Free', bool isPaid = false, String? source}) => {
  'plan': {'code': plan.toLowerCase(), 'name': plan},
  'is_paid': isPaid,
  'status': isPaid ? 'active' : null,
  'ends_at': isPaid ? '2026-06-01T00:00:00Z' : null,
  'paid_until': isPaid ? '2026-06-01T00:00:00Z' : null,
  'is_canceled': false,
  'source': source,
  'is_auto_renewing': source == 'google',
  'renews_as': null,
  'next': null,
};

Json storeOptions({bool configured = true, String? blockedBy, Map<String, String> actions = const {}}) => {
  'is_configured': configured,
  'account_id': 'akun-1',
  'blocked_by': blockedBy,
  'products': [
    for (final MapEntry(:key, :value) in actions.entries)
      {'plan_code': key, 'product_id': 'plan_$key', 'base_plan_id': 'monthly', 'action': value},
  ],
};

const Json rewards = {
  'xp': 1240,
  'xp_today': 30,
  'xp_level': 5,
  'level_starts_at': 1000,
  'next_level_at': 1500,
  'longest_streak_days': 9,
  'achievements_earned': 1,
};

/// Paket Free hanya mendapat satu rentang tanpa rincian.
Json analytics({int range = 7, bool isFull = false}) => {
  'range': range,
  'ranges': isFull ? [7, 30, 90] : [7],
  'is_full': isFull,
  'daily_goal_seconds': 900,
  'days': [
    for (var i = range - 1; i >= 0; i--)
      {
        'date': DateTime(2026, 3, 10 - i).toIso8601String().substring(0, 10),
        'seconds': i == 0
            ? 1500
            : i == 2
            ? 600
            : 0,
      },
  ],
  'totals': {
    'seconds': 2100,
    'active_days': 2,
    'lessons': 1,
    'exercises': 3,
    'assessments': 0,
    'conversations': 1,
    'conversation_seconds': 240,
  },
  'details': isFull
      ? {
          'exercise_types': [
            {'type': 'grammar_quiz', 'percent': 55, 'attempts': 3},
          ],
          'grammar': [
            {'id': 'e1', 'title': 'Artikel', 'percent': 40, 'attempts': 2},
          ],
          'assessments': <Object>[],
          'skills': <Object>[],
          'vocabulary_boxes': [4, 2, 0, 0, 1],
        }
      : null,
};

Map<String, Handler> progressRoutes() => {
  'GET learning/progress': (_) => ok({
    'summary': {
      'lessons_completed': 3,
      'seconds_total': 5400,
      'seconds_today': 300,
      'daily_goal_minutes': 15,
      'streak_days': 4,
      'current_level': 'A1',
    },
    'practice': {'exercises_completed': 3, 'average_exercise_percent': 55, 'assessments_passed': 0},
    'vocabulary': {'learned': 5, 'saved': 2, 'due': 2, 'mastered': 0},
    'courses': <Object>[],
    'activities': <Object>[],
  }),
  'GET achievements': (_) => ok({
    'summary': rewards,
    'achievements': [
      {
        'id': 'a1',
        'name': 'Lesson Pertama',
        'description': 'Selesaikan satu lesson.',
        'icon': 'book',
        'xp': 20,
        'current': 1,
        'target': 1,
        'earned_at': '2026-03-01T03:00:00Z',
      },
      {
        'id': 'a2',
        'name': 'Tujuh Hari Beruntun',
        'description': 'Belajar tujuh hari berturut-turut.',
        'icon': 'gambar-baru',
        'xp': 50,
        'current': 4,
        'target': 7,
        'earned_at': null,
      },
    ],
  }),
  'GET learning/analytics': (request) => ok(analytics(range: int.parse(request.query['days'] ?? '7'))),
};

/// Jawaban server untuk akun yang sudah masuk.
Map<String, Handler> signedInRoutes() => {
  'GET app-config': (_) => ok(<String, Object?>{}),
  'POST auth/refresh': (_) => ok(session(1)),
  'GET auth/me': (_) => ok(user()),
  'GET notifications': (_) => ok(<Object>[], meta: {'next_cursor': null, 'unread_count': 2}),
  'GET learning/dashboard': (_) => ok({
    'summary': {
      'lessons_completed': 3,
      'seconds_total': 5400,
      'seconds_today': 300,
      'daily_goal_minutes': 15,
      'streak_days': 4,
      'current_level': 'A1',
    },
    'next_lesson': lessonSummary(1),
    'recommended_lessons': <Object>[],
    'latest_assessment': null,
    'vocabulary': {'learned': 5, 'saved': 2, 'due': 2, 'mastered': 0},
    'activities': <Object>[],
    'subscription': subscription(),
    'ai_quota': {'available_seconds': 300, 'is_low': false, 'needs_verification': false},
    'rewards': rewards,
  }),
  ...progressRoutes(),
  'GET subscription/current': (_) => ok(subscription()),
  'GET subscription/plans': (_) => ok([
    for (final (name, price, minutes) in [('Free', 0, 5), ('Basic', 99000, 30), ('Pro', 199000, 75)])
      {
        'code': name.toLowerCase(),
        'name': name,
        'price': price,
        'currency': 'IDR',
        'billing_interval': price == 0 ? null : 'month',
        'ai_quota_seconds': minutes * 60,
        'features': {
          'lessons.premium': price > 0,
          'exercises.daily_limit': price > 0 ? null : 10,
          'assessments': price > 0,
          'conversation.history': price > 0 ? null : 3,
          'conversation.advanced_evaluation': price > 0 ? null : 0,
          'analytics': false,
        },
      },
  ]),
  'GET store-purchases/google': (_) => ok(storeOptions(actions: {'basic': 'buy', 'pro': 'buy'})),
};

/// Lingkungan aplikasi dengan server dan toko tiruan.
class TestApp {
  TestApp._(this.server, this.tokens, this.store, this.preferences);

  static Future<TestApp> create({
    bool signedIn = true,
    bool isDark = false,
    Map<String, Handler>? routes,
  }) async {
    SharedPreferences.setMockInitialValues({'language': 'id', if (isDark) 'appearance': 'dark'});
    // Isi cache dari tes sebelumnya terikat pada jam palsu tes itu.
    rootBundle.clear();

    return TestApp._(
      FakeServer({...signedInRoutes(), ...?routes}),
      MemoryTokenStore(signedIn ? 'refresh-0' : null),
      FakeStore(),
      await SharedPreferences.getInstance(),
    );
  }

  final FakeServer server;
  final MemoryTokenStore tokens;
  final FakeStore store;
  final SharedPreferences preferences;

  late final ProviderContainer container = ProviderContainer(
    retry: (_, _) => null,
    overrides: [
      preferencesProvider.overrideWithValue(preferences),
      apiProvider.overrideWithValue(ApiClient(tokens: tokens, cache: MemoryCache(), adapter: server)),
      storeProvider.overrideWithValue(store),
    ],
  );

  Future<void> open(WidgetTester tester) async {
    tester.view
      ..physicalSize = const Size(1080, 2340)
      ..devicePixelRatio = 2.625;
    addTearDown(tester.view.reset);
    addTearDown(container.dispose);
    tester.binding.handleAppLifecycleStateChanged(AppLifecycleState.resumed);
    // Suara ponsel tidak ada di pengujian.
    tester.binding.defaultBinaryMessenger.setMockMethodCallHandler(
      const MethodChannel('flutter_tts'),
      (_) async => 1,
    );
    await tester.pumpWidget(UncontrolledProviderScope(container: container, child: const App()));
    await settle(tester);
  }

  /// Menggulir sampai terlihat, lalu mengetuknya.
  Future<void> tap(WidgetTester tester, Finder finder) async {
    await tester.ensureVisible(finder);
    await tester.pump();
    await tester.tap(finder);
    await settle(tester);
  }

  /// Menunggu jawaban server tiruan dan berkas bahasa, yang tidak memakai jam palsu pengujian.
  Future<void> settle(WidgetTester tester) async {
    for (var i = 0; i < 12; i++) {
      await tester.runAsync(() => Future<void>.delayed(const Duration(milliseconds: 5)));
      await tester.pump(const Duration(milliseconds: 100));
    }
  }
}
