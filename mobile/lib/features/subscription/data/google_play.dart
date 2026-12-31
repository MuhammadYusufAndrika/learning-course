import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:in_app_purchase/in_app_purchase.dart';
import 'package:in_app_purchase_android/billing_client_wrappers.dart';
import 'package:in_app_purchase_android/in_app_purchase_android.dart';

import 'subscription.dart';

enum StorePurchaseStatus { pending, paid, canceled, failed }

/// Pembelian menurut Google Play di perangkat ini. Yang menentukan akses tetap server.
class StorePurchase {
  const StorePurchase({
    required this.productId,
    required this.token,
    required this.status,
    required this.isAcknowledged,
    this.details,
  });

  final String productId;
  final String token;
  final StorePurchaseStatus status;

  /// Sudah dikonfirmasi ke Google. Yang tidak dikonfirmasi dalam 3 hari dikembalikan uangnya oleh Google.
  final bool isAcknowledged;
  final PurchaseDetails? details;
}

/// Produk dengan harga dari Google Play, dalam mata uang pengguna.
class StoreProduct {
  const StoreProduct({required this.offer, required this.price, this.details});

  final StoreOffer offer;
  final String price;
  final GooglePlayProductDetails? details;
}

/// Toko tidak bisa membuka halaman pembayarannya.
class StoreFailure implements Exception {
  const StoreFailure();
}

abstract interface class Store {
  Stream<List<StorePurchase>> get purchases;

  Future<bool> isAvailable();

  /// Hanya produk yang benar-benar ada di toko.
  Future<List<StoreProduct>> products(List<StoreOffer> offers);

  /// Membuka halaman pembayaran. Hasilnya datang lewat [purchases].
  Future<void> buy(StoreProduct product, {required String accountId, StorePurchase? replaces});

  Future<List<StorePurchase>> owned();

  /// Mengonfirmasi pembelian ke Google, setelah server menerimanya.
  Future<void> finish(StorePurchase purchase);
}

class GooglePlay implements Store {
  final InAppPurchase _store = InAppPurchase.instance;

  @override
  Stream<List<StorePurchase>> get purchases =>
      _store.purchaseStream.map((items) => items.map(_read).toList());

  @override
  Future<bool> isAvailable() async =>
      defaultTargetPlatform == TargetPlatform.android && await _store.isAvailable();

  @override
  Future<List<StoreProduct>> products(List<StoreOffer> offers) async {
    final found = await _store.queryProductDetails({for (final offer in offers) offer.productId});

    return [
      for (final offer in offers)
        for (final details in found.productDetails.whereType<GooglePlayProductDetails>())
          // Satu produk bisa punya beberapa paket dasar dan promo. Yang dijual hanya paket dasarnya.
          if (details.id == offer.productId && _isBasePlan(details, offer.basePlanId))
            StoreProduct(offer: offer, price: details.price, details: details),
    ];
  }

  bool _isBasePlan(GooglePlayProductDetails details, String basePlanId) {
    final index = details.subscriptionIndex;
    final plan = index == null ? null : details.productDetails.subscriptionOfferDetails?[index];

    return plan != null && plan.basePlanId == basePlanId && plan.offerId == null;
  }

  @override
  Future<void> buy(StoreProduct product, {required String accountId, StorePurchase? replaces}) async {
    final details = product.details!;
    final isOpened = await _store.buyNonConsumable(
      purchaseParam: GooglePlayPurchaseParam(
        productDetails: details,
        applicationUserName: accountId,
        offerToken: details.offerToken,
        changeSubscriptionParam: replaces == null
            ? null
            : ChangeSubscriptionParam(
                oldPurchaseDetails: replaces.details! as GooglePlayPurchaseDetails,
                // Naik paket berlaku saat itu juga dengan harga penuh. Turun paket mulai saat perpanjangan.
                replacementMode: product.offer.action == 'upgrade'
                    ? ReplacementMode.chargeFullPrice
                    : ReplacementMode.deferred,
              ),
      ),
    );

    if (!isOpened) {
      throw const StoreFailure();
    }
  }

  @override
  Future<List<StorePurchase>> owned() async {
    final addition = _store.getPlatformAddition<InAppPurchaseAndroidPlatformAddition>();
    final found = await addition.queryPastPurchases();

    if (found.error != null) {
      throw const StoreFailure();
    }

    return found.pastPurchases.map(_read).toList();
  }

  @override
  Future<void> finish(StorePurchase purchase) => _store.completePurchase(purchase.details!);

  StorePurchase _read(PurchaseDetails details) => StorePurchase(
    productId: details.productID,
    token: details.verificationData.serverVerificationData,
    status: switch (details.status) {
      PurchaseStatus.pending => StorePurchaseStatus.pending,
      PurchaseStatus.purchased || PurchaseStatus.restored => StorePurchaseStatus.paid,
      PurchaseStatus.canceled => StorePurchaseStatus.canceled,
      PurchaseStatus.error => StorePurchaseStatus.failed,
    },
    isAcknowledged: !details.pendingCompletePurchase,
    details: details,
  );
}
