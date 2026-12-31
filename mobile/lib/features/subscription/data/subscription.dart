import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/json.dart';
import '../../../core/providers.dart';

class Quota {
  const Quota({
    required this.availableSeconds,
    required this.isLow,
    required this.needsVerification,
    this.maxSessionSeconds = 0,
    this.minSessionSeconds = 0,
    this.availability = 'open',
  });

  factory Quota.fromJson(Json json) => Quota(
    availableSeconds: json['available_seconds'] as int,
    isLow: json['is_low'] as bool,
    needsVerification: json['needs_verification'] as bool,
    maxSessionSeconds: json['max_session_seconds'] as int? ?? 0,
    minSessionSeconds: json['min_session_seconds'] as int? ?? 0,
    availability: json['availability'] as String? ?? 'open',
  );

  final int availableSeconds;
  final bool isLow;
  final bool needsVerification;
  final int maxSessionSeconds;
  final int minSessionSeconds;

  /// `open`, `paused`, atau `not_configured`.
  final String availability;
}

typedef PlanName = ({String code, String name});

PlanName _planName(Json json) => (code: json['code'] as String, name: json['name'] as String);

class Subscription {
  const Subscription({
    required this.plan,
    required this.isPaid,
    this.status,
    this.endsAt,
    this.paidUntil,
    required this.isCanceled,
    this.source,
    required this.isAutoRenewing,
    this.renewsAs,
    this.nextPlan,
  });

  factory Subscription.fromJson(Json json) => Subscription(
    plan: _planName(Json.from(json['plan'] as Map)),
    isPaid: json['is_paid'] as bool,
    status: json['status'] as String?,
    endsAt: dateOf(json['ends_at']),
    paidUntil: dateOf(json['paid_until']),
    isCanceled: json['is_canceled'] as bool,
    source: json['source'] as String?,
    isAutoRenewing: json['is_auto_renewing'] as bool,
    renewsAs: maybe(json['renews_as'], _planName),
    nextPlan: maybe(json['next'], (next) => _planName(Json.from(next['plan'] as Map))),
  );

  final PlanName plan;
  final bool isPaid;
  final String? status;
  final DateTime? endsAt;
  final DateTime? paidUntil;
  final bool isCanceled;

  /// `web`, `google`, atau `apple`.
  final String? source;
  final bool isAutoRenewing;
  final PlanName? renewsAs;
  final PlanName? nextPlan;
}

class Plan {
  const Plan({required this.code, required this.name, required this.quotaSeconds, required this.features});

  factory Plan.fromJson(Json json) => Plan(
    code: json['code'] as String,
    name: json['name'] as String,
    quotaSeconds: json['ai_quota_seconds'] as int,
    features: objectOf(json['features']),
  );

  final String code;
  final String name;
  final int quotaSeconds;

  /// Nilai true, false, angka batas, atau null untuk tanpa batas.
  final Json features;
}

/// Produk Google Play yang boleh ditawarkan kepada akun ini, menurut server.
class StoreOffer {
  const StoreOffer({
    required this.planCode,
    required this.productId,
    required this.basePlanId,
    required this.action,
  });

  factory StoreOffer.fromJson(Json json) => StoreOffer(
    planCode: json['plan_code'] as String,
    productId: json['product_id'] as String,
    basePlanId: json['base_plan_id'] as String,
    action: json['action'] as String,
  );

  final String planCode;
  final String productId;
  final String basePlanId;

  /// `buy`, `current`, `upgrade`, atau `downgrade`.
  final String action;
}

class StoreOptions {
  const StoreOptions({
    required this.isConfigured,
    required this.accountId,
    this.blockedBy,
    required this.offers,
  });

  factory StoreOptions.fromJson(Json json) => StoreOptions(
    isConfigured: json['is_configured'] as bool,
    accountId: json['account_id'] as String,
    blockedBy: json['blocked_by'] as String?,
    offers: listOf(json['products'], StoreOffer.fromJson),
  );

  final bool isConfigured;

  /// Penanda akun yang dititipkan ke Google Play supaya pembelian tidak bisa dipakai akun lain.
  final String accountId;

  /// `web`, `apple`, atau `suspended` jika akun ini tidak bisa membeli di sini.
  final String? blockedBy;
  final List<StoreOffer> offers;
}

class SubscriptionRepository {
  const SubscriptionRepository(this._api);

  final ApiClient _api;

  Future<Subscription> current() async =>
      Subscription.fromJson(Json.from((await _api.get('subscription/current'))['data'] as Map));

  Future<List<Plan>> plans() async => listOf((await _api.get('subscription/plans'))['data'], Plan.fromJson);

  Future<StoreOptions> googleOptions() async =>
      StoreOptions.fromJson(Json.from((await _api.get('store-purchases/google'))['data'] as Map));

  /// Server memeriksa pembelian langsung ke Google. Mengembalikan keadaannya, misalnya `active`.
  Future<String> verifyGoogle(String purchaseToken) async =>
      ((await _api.post('store-purchases/google', {'purchase_token': purchaseToken}))['data'] as Map)['state']
          as String;
}

final subscriptionRepositoryProvider = Provider((ref) => SubscriptionRepository(ref.watch(apiProvider)));
