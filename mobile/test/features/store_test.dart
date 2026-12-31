import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:german_course/features/auth/application/auth_state.dart';
import 'package:german_course/features/learning/application/learning_state.dart';
import 'package:german_course/features/subscription/application/store.dart';
import 'package:german_course/features/subscription/data/google_play.dart';
import 'package:german_course/features/subscription/data/subscription.dart';

import '../support/app.dart';
import '../support/fake_server.dart';

StorePurchase purchase({
  String plan = 'basic',
  String token = 'token-1',
  StorePurchaseStatus status = StorePurchaseStatus.paid,
  bool acknowledged = false,
}) => StorePurchase(productId: 'plan_$plan', token: token, status: status, isAcknowledged: acknowledged);

StoreProduct product(String plan, String action) => StoreProduct(
  offer: StoreOffer(planCode: plan, productId: 'plan_$plan', basePlanId: 'monthly', action: action),
  price: 'Rp99.000',
);

Answer verified(String state) =>
    ok({'store': 'google', 'plan_code': 'basic', 'state': state, 'expires_at': null, 'is_renewing': true});

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  late TestApp app;
  late ProviderContainer container;

  Future<void> settle() => Future<void>.delayed(const Duration(milliseconds: 60));

  // Menunggu hasilnya, bukan lama yang tetap: proses masuk yang pertama jauh lebih lambat di komputer yang sibuk.
  Future<void> until(bool Function() isDone) async {
    final watch = Stopwatch()..start();

    while (!isDone() && watch.elapsed < const Duration(seconds: 5)) {
      await Future<void>.delayed(const Duration(milliseconds: 5));
    }

    await settle();
  }

  Future<void> signIn({List<StorePurchase> owned = const []}) async {
    app = await TestApp.create(routes: {'POST store-purchases/google': (_) => verified('active')});
    app.store.items = owned;
    container = app.container;
    addTearDown(container.dispose);
    container
      ..listen(authProvider, (_, _) {})
      ..listen(purchaseProvider, (_, _) {})
      ..listen(studyVersionProvider, (_, _) {});
    await until(() => container.read(userProvider) != null);
  }

  PurchaseController controller() => container.read(purchaseProvider.notifier);
  PurchaseState state() => container.read(purchaseProvider);
  Future<void> outcome() => until(() => state().notice != null || state().failure != null);

  test('pembelian dikonfirmasi ke Google hanya setelah server menerimanya', () async {
    await signIn();
    final version = container.read(studyVersionProvider);

    await controller().buy(product('basic', 'buy'), 'akun-1');
    expect(app.store.bought.single, (productId: 'plan_basic', accountId: 'akun-1', replaces: null));
    expect(state().isBusy, isTrue);

    app.store.deliver(purchase());
    await outcome();

    expect(app.server.sent('POST store-purchases/google').single.body, {'purchase_token': 'token-1'});
    expect(app.store.finished, ['token-1']);
    expect(state().notice, PurchaseNotice.active);
    expect(container.read(studyVersionProvider), greaterThan(version));
  });

  test('pembelian yang ditolak server tidak dikonfirmasi, supaya uangnya dikembalikan', () async {
    await signIn();
    app.server.routes['POST store-purchases/google'] = (_) =>
        refused(409, 'already_subscribed', 'Anda sudah berlangganan.');

    app.store.deliver(purchase());
    await outcome();

    expect(app.store.finished, isEmpty);
    expect(state().failure?.toString(), contains('already_subscribed'));
  });

  test('pembelian yang belum sempat diperiksa dicoba lagi saat online', () async {
    await signIn();
    app.server.isReachable = false;
    app.store
      ..deliver(purchase())
      ..items = [purchase()];
    await outcome();
    expect(state().notice, PurchaseNotice.waiting);
    expect(app.store.finished, isEmpty);

    app.server.isReachable = true;
    await controller().finishUnconfirmed();

    expect(app.store.finished, ['token-1']);
    expect(state().notice, PurchaseNotice.active);
  });

  test('pembelian yang tertinggal diselesaikan saat aplikasi dibuka', () async {
    await signIn(
      owned: [
        purchase(),
        purchase(token: 'lama', acknowledged: true),
        purchase(token: 'tunai', status: StorePurchaseStatus.pending),
      ],
    );
    await outcome();

    expect(app.server.sent('POST store-purchases/google').map((item) => item.body['purchase_token']), [
      'token-1',
    ]);
    expect(app.store.finished, ['token-1']);
  });

  test('pembayaran yang belum lunas dan yang dibatalkan tidak dikirim ke server', () async {
    await signIn();

    app.store.deliver(purchase(status: StorePurchaseStatus.pending));
    await outcome();
    expect(state().notice, PurchaseNotice.pending);

    app.store.deliver(purchase(status: StorePurchaseStatus.canceled));
    await until(() => state().notice == null);
    expect(state().notice, isNull);
    expect(app.server.sent('POST store-purchases/google'), isEmpty);
  });

  test('naik paket menggantikan pembelian yang sedang berjalan', () async {
    await signIn(owned: [purchase(token: 'lama', acknowledged: true)]);
    app.server.routes['GET store-purchases/google'] = (_) =>
        ok(storeOptions(actions: {'basic': 'current', 'pro': 'upgrade'}));

    await controller().buy(product('pro', 'upgrade'), 'akun-1');

    expect(app.store.bought.single.replaces, 'lama');
  });

  test('turun paket baru berlaku saat perpanjangan', () async {
    await signIn(
      owned: [purchase(plan: 'pro', token: 'lama', acknowledged: true)],
    );
    app.server.routes['GET store-purchases/google'] = (_) =>
        ok(storeOptions(actions: {'basic': 'downgrade', 'pro': 'current'}));

    await controller().buy(product('basic', 'downgrade'), 'akun-1');
    app.store.deliver(purchase(token: 'baru'));
    await outcome();

    expect(state().notice, PurchaseNotice.changeSaved);
  });

  test('paket dari akun Google lain tidak bisa diganti di sini', () async {
    await signIn();
    app.server.routes['GET store-purchases/google'] = (_) =>
        ok(storeOptions(actions: {'basic': 'current', 'pro': 'upgrade'}));

    await controller().buy(product('pro', 'upgrade'), 'akun-1');

    expect(app.store.bought, isEmpty);
    expect(state().notice, PurchaseNotice.otherGoogleAccount);
  });

  test('memulihkan pembelian', () async {
    await signIn();
    await controller().restore();
    expect(state().notice, PurchaseNotice.nothingToRestore);

    app.store.items = [purchase(acknowledged: true)];
    await controller().restore();

    expect(app.server.sent('POST store-purchases/google'), hasLength(1));
    expect(app.store.finished, isEmpty);
    expect(state().notice, PurchaseNotice.active);
  });

  test('toko yang tidak bisa dibuka', () async {
    await signIn();
    app.store.canOpen = false;

    await controller().buy(product('basic', 'buy'), 'akun-1');

    expect(state().notice, PurchaseNotice.failed);
  });
}
