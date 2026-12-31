import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/api/failure.dart';
import '../../auth/application/auth_state.dart';
import '../../learning/application/learning_state.dart';
import '../data/google_play.dart';
import '../data/subscription.dart';

final subscriptionProvider = FutureProvider.autoDispose<Subscription>((ref) {
  ref.watch(studyVersionProvider);

  return ref.watch(subscriptionRepositoryProvider).current();
});

final plansProvider = FutureProvider.autoDispose<List<Plan>>(
  (ref) => ref.watch(subscriptionRepositoryProvider).plans(),
);

/// Bisa diganti di pengujian.
final storeProvider = Provider<Store>((ref) => GooglePlay());

/// Penawaran di toko untuk akun ini.
class StoreShelf {
  const StoreShelf({required this.options, required this.isAvailable, required this.products});

  final StoreOptions options;

  /// Google Play ada di perangkat ini dan pengguna sudah masuk di sana.
  final bool isAvailable;
  final Map<String, StoreProduct> products;
}

final storeShelfProvider = FutureProvider.autoDispose<StoreShelf>((ref) async {
  ref.watch(studyVersionProvider);
  final store = ref.watch(storeProvider);
  final options = await ref.watch(subscriptionRepositoryProvider).googleOptions();
  final isAvailable = options.isConfigured && await store.isAvailable();
  final products = isAvailable && options.offers.isNotEmpty
      ? await store.products(options.offers)
      : const <StoreProduct>[];

  return StoreShelf(
    options: options,
    isAvailable: isAvailable,
    products: {for (final product in products) product.offer.planCode: product},
  );
});

enum PurchaseNotice {
  /// Paketnya sudah terbuka.
  active,

  /// Turun paket dicatat, dan berlaku saat perpanjangan.
  changeSaved,

  /// Pembayaran belum lunas, misalnya tunai di toko.
  pending,

  /// Sudah dibayar, tetapi server belum bisa memeriksanya. Dicoba lagi otomatis.
  waiting,
  failed,

  /// Paket lama dibeli dengan akun Google lain, jadi tidak bisa diganti dari perangkat ini.
  otherGoogleAccount,
  nothingToRestore,
}

class PurchaseState {
  const PurchaseState({this.isBusy = false, this.notice, this.failure});

  final bool isBusy;
  final PurchaseNotice? notice;

  /// Penolakan dari server, dengan pesannya.
  final Failure? failure;
}

/// Membeli di Google Play, lalu membuka paketnya lewat server. Pembelian baru dikonfirmasi ke Google
/// setelah server menerimanya, supaya pembelian yang ditolak otomatis dikembalikan uangnya.
class PurchaseController extends Notifier<PurchaseState> {
  StreamSubscription<List<StorePurchase>>? _subscription;
  final Set<String> _checking = {};
  String? _action;

  Store get _store => ref.read(storeProvider);

  @override
  PurchaseState build() {
    final userId = ref.watch(userProvider.select((user) => user?.id));
    ref.onDispose(() => _subscription?.cancel());

    if (userId != null) {
      _subscription = _store.purchases.listen(_receive);
      Future.microtask(finishUnconfirmed);
    }

    return const PurchaseState();
  }

  Future<void> buy(StoreProduct product, String accountId) async {
    state = const PurchaseState(isBusy: true);
    final action = _action = product.offer.action;

    try {
      final old = action == 'buy' ? null : await _purchaseToReplace(product);

      if (action != 'buy' && old == null) {
        state = const PurchaseState(notice: PurchaseNotice.otherGoogleAccount);

        return;
      }

      await _store.buy(product, accountId: accountId, replaces: old);
    } on StoreFailure {
      state = const PurchaseState(notice: PurchaseNotice.failed);
    }
  }

  Future<StorePurchase?> _purchaseToReplace(StoreProduct product) async {
    final shelf = await ref.read(storeShelfProvider.future);
    final current = shelf.options.offers.where((offer) => offer.action == 'current').firstOrNull;
    final owned = (await _store.owned()).where((item) => item.status == StorePurchaseStatus.paid);

    return owned.where((item) => item.productId == current?.productId).firstOrNull ??
        owned.where((item) => item.productId != product.offer.productId).firstOrNull;
  }

  /// Pembelian yang dibayar tetapi belum sempat diperiksa server, misalnya karena koneksi terputus.
  Future<void> finishUnconfirmed() async {
    try {
      if (!await _store.isAvailable()) {
        return;
      }

      for (final item in await _store.owned()) {
        if (item.status == StorePurchaseStatus.paid && !item.isAcknowledged) {
          await _confirm(item);
        }
      }
    } on StoreFailure {
      // Dicoba lagi saat aplikasi dibuka berikutnya.
    }
  }

  /// Memulihkan semua pembelian akun Google ini, misalnya setelah ganti ponsel.
  Future<void> restore() async {
    state = const PurchaseState(isBusy: true);

    try {
      final owned = (await _store.owned()).where((item) => item.status == StorePurchaseStatus.paid).toList();

      if (owned.isEmpty) {
        state = const PurchaseState(notice: PurchaseNotice.nothingToRestore);
      }

      for (final item in owned) {
        await _confirm(item);
      }
    } on StoreFailure {
      state = const PurchaseState(notice: PurchaseNotice.failed);
    }
  }

  void clear() => state = const PurchaseState();

  Future<void> _receive(List<StorePurchase> items) async {
    for (final item in items) {
      switch (item.status) {
        case StorePurchaseStatus.paid:
          await _confirm(item);
        case StorePurchaseStatus.pending:
          state = const PurchaseState(notice: PurchaseNotice.pending);
        case StorePurchaseStatus.canceled:
          state = const PurchaseState();
        case StorePurchaseStatus.failed:
          state = const PurchaseState(notice: PurchaseNotice.failed);
      }
    }
  }

  Future<void> _confirm(StorePurchase item) async {
    if (!_checking.add(item.token)) {
      return;
    }

    state = const PurchaseState(isBusy: true);

    try {
      final result = await ref.read(subscriptionRepositoryProvider).verifyGoogle(item.token);

      if (result == 'pending') {
        state = const PurchaseState(notice: PurchaseNotice.pending);

        return;
      }

      if (!item.isAcknowledged) {
        await _store.finish(item);
      }

      state = PurchaseState(
        notice: _action == 'downgrade' ? PurchaseNotice.changeSaved : PurchaseNotice.active,
      );
      _action = null;
      ref.read(studyVersionProvider.notifier).bump();
    } on ApiFailure catch (error) {
      state = PurchaseState(failure: error);
    } on OfflineFailure {
      state = const PurchaseState(notice: PurchaseNotice.waiting);
    } finally {
      _checking.remove(item.token);
    }
  }
}

final purchaseProvider = NotifierProvider<PurchaseController, PurchaseState>(PurchaseController.new);

/// Halaman langganan milik pengguna di Google Play.
Future<void> openGooglePlaySubscriptions() => launchUrl(
  Uri.https('play.google.com', '/store/account/subscriptions'),
  mode: LaunchMode.externalApplication,
);
