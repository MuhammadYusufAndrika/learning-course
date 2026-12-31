import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/mascot.dart';
import '../../auth/application/auth_state.dart';
import '../../home/application/dashboard.dart';
import '../../home/presentation/quota_note.dart';
import '../application/store.dart';
import '../data/google_play.dart';
import '../data/subscription.dart';

class SubscriptionPage extends ConsumerWidget {
  const SubscriptionPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final title = context.t('Plan and AI minutes');
    final quota = ref.watch(dashboardProvider).value?.quota;

    return AsyncPage(
      title: title,
      value: ref.watch(subscriptionProvider),
      onRetry: () => ref.invalidate(subscriptionProvider),
      builder: (subscription) => PageScaffold(
        title: title,
        onRefresh: () {
          ref
            ..invalidate(storeShelfProvider)
            ..invalidate(dashboardProvider);

          return ref.refresh(subscriptionProvider.future);
        },
        band: _current(context, subscription, quota),
        spacing: 28,
        children: [
          const _Notice(),
          if (subscription.source == 'google') _Managed(subscription),
          _Plans(subscription),
        ],
      ),
    );
  }

  Band _current(BuildContext context, Subscription subscription, Quota? quota) {
    final Subscription(:plan, :status, :endsAt, :nextPlan, :paidUntil) = subscription;

    return Band(
      heading: context.t(':plan plan', {'plan': plan.name}),
      lead: status == 'suspended'
          ? context.t('Suspended. The paid features are closed. Contact us if you think this is a mistake.')
          : endsAt == null
          ? null
          : context.t(subscription.isAutoRenewing ? 'Renews on :date' : 'Active until :date', {
              'date': context.day(endsAt),
            }),
      mood: status == 'suspended' ? Mood.oops : Mood.idle,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        spacing: 6,
        children: [
          if (nextPlan != null)
            Text(
              context.t('After that: :plan until :date', {
                'plan': nextPlan.name,
                'date': context.day(paidUntil),
              }),
            ),
          if (quota != null) QuotaNote(quota, isOnTone: true),
        ],
      ),
    );
  }
}

/// Paket dari Google Play diatur di sana.
class _Managed extends StatelessWidget {
  const _Managed(this.subscription);

  final Subscription subscription;

  @override
  Widget build(BuildContext context) => Section(
    title: context.t('Bought in Google Play'),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 12,
      children: [
        if (subscription.status == 'past_due')
          Text(
            context.t(
              'Google Play could not charge you. Update your payment method there before :date to keep your access.',
              {'date': context.day(subscription.endsAt)},
            ),
            style: TextStyle(color: context.colors.error, fontWeight: FontWeight.w600),
          ),
        if (subscription.renewsAs case final next?)
          Text(context.t('From the next renewal you have the :plan plan.', {'plan': next.name})),
        Text(
          context.t(
            'Google Play charges you and renews this plan. Change or cancel it there; it also works on the website until it ends.',
          ),
        ),
        OutlinedButton(onPressed: openGooglePlaySubscriptions, child: Text(context.t('Open Google Play'))),
      ],
    ),
  );
}

/// Hasil pembelian terakhir.
class _Notice extends ConsumerWidget {
  const _Notice();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final PurchaseState(:isBusy, :notice, :failure) = ref.watch(purchaseProvider);

    if (isBusy) {
      return LinearProgressIndicator(minHeight: 8, borderRadius: BorderRadius.circular(4));
    }

    final text = failure != null
        ? failureText(context, failure)
        : switch (notice) {
            null => null,
            PurchaseNotice.active => context.t('Your plan is active. Enjoy learning!'),
            PurchaseNotice.changeSaved => context.t('Saved. The new plan starts at the next renewal.'),
            PurchaseNotice.pending => context.t(
              'Google Play is still waiting for your payment. Your plan opens as soon as it is paid.',
            ),
            PurchaseNotice.waiting => context.t(
              'You have paid, but we could not check it yet. We try again when you are online. You are not charged twice.',
            ),
            PurchaseNotice.failed => context.t('Google Play could not finish this. You were not charged.'),
            PurchaseNotice.otherGoogleAccount => context.t(
              'Your plan was bought with another Google account. Choose that account in the Play Store, then try again.',
            ),
            PurchaseNotice.nothingToRestore => context.t('This Google account has no purchase to restore.'),
          };

    return text == null
        ? const SizedBox.shrink()
        : Semantics(
            liveRegion: true,
            child: Panel(
              tone: failure != null || notice == PurchaseNotice.failed ? Tone.coral : Tone.mint,
              padding: const EdgeInsets.fromLTRB(18, 4, 4, 4),
              child: Row(
                children: [
                  Expanded(
                    child: Padding(padding: const EdgeInsets.symmetric(vertical: 12), child: Text(text)),
                  ),
                  IconButton(
                    onPressed: ref.read(purchaseProvider.notifier).clear,
                    icon: const Icon(Icons.close),
                    tooltip: context.t('Close'),
                  ),
                ],
              ),
            ),
          );
  }
}

class _Plans extends ConsumerWidget {
  const _Plans(this.subscription);

  final Subscription subscription;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final plans = ref.watch(plansProvider);
    final shelf = ref.watch(storeShelfProvider);

    if (plans.value == null || shelf.value == null) {
      final error = plans.error ?? shelf.error;

      return error == null
          ? const Center(child: CircularProgressIndicator())
          : FailureView(
              error: error,
              onRetry: () => ref
                ..invalidate(plansProvider)
                ..invalidate(storeShelfProvider),
            );
    }

    final StoreShelf(:options, :isAvailable, :products) = shelf.value!;
    final isVerified = ref.watch(userProvider)?.isEmailVerified ?? false;
    final blocked = switch (options.blockedBy) {
      'web' => context.t(
        'Your plan was not bought in this app. You can buy one here after it ends on :date.',
        {'date': context.day(subscription.paidUntil ?? subscription.endsAt)},
      ),
      'apple' => context.t('Your plan was bought in the App Store. Change it there.'),
      'suspended' => null,
      _ when !options.isConfigured => context.t('Purchases in the app are not set up yet.'),
      _ when !isAvailable => context.t(
        'Google Play is not available on this device. Sign in to the Play Store, then try again.',
      ),
      _ => null,
    };
    final canBuy = blocked == null && options.blockedBy == null;

    return Section(
      title: context.t('Plans'),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: 16,
        children: [
          if (blocked != null)
            Panel(
              tone: Tone.sun,
              padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 14),
              child: Text(blocked),
            ),
          for (final (i, plan) in plans.value!.indexed)
            _PlanCard(
              tone: Tone.at(i),
              plan: plan,
              isCurrent: plan.code == subscription.plan.code,
              product: canBuy ? products[plan.code] : null,
              accountId: options.accountId,
              isVerified: isVerified,
            ),
          if (options.isConfigured && isAvailable) ...[
            ActionButton(
              label: context.t('Restore purchases'),
              style: ActionStyle.text,
              onPressed: ref.read(purchaseProvider.notifier).restore,
            ),
            if (canBuy)
              Muted(
                context.t(
                  'The plan renews every month through Google Play until you cancel. Cancel any time in the Play Store.',
                ),
                style: context.texts.bodySmall,
              ),
          ],
        ],
      ),
    );
  }
}

class _PlanCard extends ConsumerWidget {
  const _PlanCard({
    required this.tone,
    required this.plan,
    required this.isCurrent,
    required this.product,
    required this.accountId,
    required this.isVerified,
  });

  final Tone tone;
  final Plan plan;
  final bool isCurrent;
  final StoreProduct? product;
  final String accountId;
  final bool isVerified;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isBusy = ref.watch(purchaseProvider).isBusy;
    final product = this.product;
    final action = switch (product?.offer.action) {
      'buy' => 'Choose this plan',
      'upgrade' => 'Upgrade now',
      'downgrade' => 'Switch at the next renewal',
      _ => null,
    };

    return Material(
      color: context.colors.surface,
      clipBehavior: Clip.antiAlias,
      shape: RoundedRectangleBorder(
        side: BorderSide(color: context.tone(tone).bright, width: 3),
        borderRadius: BorderRadius.circular(28),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          ColoredBox(
            color: context.tone(tone).bright,
            child: Padding(
              padding: const EdgeInsets.fromLTRB(20, 14, 20, 14),
              child: Wrap(
                alignment: WrapAlignment.spaceBetween,
                crossAxisAlignment: WrapCrossAlignment.center,
                spacing: 12,
                children: [
                  Text(plan.name, style: context.texts.headlineSmall?.copyWith(color: ink)),
                  if (isCurrent)
                    Text(context.t('Your plan'), style: context.texts.titleMedium?.copyWith(color: ink))
                  else if (product != null)
                    Text(
                      context.t(':price a month', {'price': product.price}),
                      style: context.texts.titleMedium?.copyWith(color: ink),
                    ),
                ],
              ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 18, 20, 20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 12,
              children: [
                for (final line in _contents(context))
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    spacing: 10,
                    children: [
                      Icon(Icons.check_rounded, size: 22, color: context.tone(tone).strong),
                      Expanded(child: Text(line)),
                    ],
                  ),
                if (product != null && action != null) ...[
                  FilledButton(
                    onPressed: isBusy || !isVerified
                        ? null
                        : () => ref.read(purchaseProvider.notifier).buy(product, accountId),
                    child: Text(context.t(action)),
                  ),
                  if (!isVerified) Muted(context.t('Confirm your email address before buying a plan.')),
                  if (product.offer.action == 'upgrade')
                    Muted(
                      context.t(
                        'You pay the full price now and the new plan starts at once. Google Play adds the unused part of your old plan as extra days.',
                      ),
                      style: context.texts.bodySmall,
                    ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  /// Isi paket dalam kalimat biasa, dibaca dari nilai yang diatur admin.
  List<String> _contents(BuildContext context) {
    final features = plan.features;
    final minutes = {'count': plan.quotaSeconds ~/ 60};
    final feedback = features['conversation.advanced_evaluation'];

    return [
      plan.code == 'free'
          ? context.t(':count minutes with the AI tutor, once', minutes)
          : context.t(':count minutes with the AI tutor each month', minutes),
      features['lessons.premium'] == true
          ? context.t('All lessons')
          : context.t('Free lessons and the first lesson of each paid course'),
      if (features['exercises.daily_limit'] case final int limit)
        context.t(':count exercises a day', {'count': limit})
      else
        context.t('As many exercises as you like'),
      features['assessments'] == true ? context.t('All tests') : context.t('Placement Test'),
      if (features['conversation.history'] case final int limit)
        context.t('Your :count latest conversations', {'count': limit})
      else
        context.t('All your past conversations'),
      switch (feedback) {
        0 => context.t('Short feedback: scores and three main corrections'),
        final int count => context.t('Detailed feedback :count times a month, then short', {'count': count}),
        _ => context.t('Detailed feedback after every conversation'),
      },
      features['analytics'] == true
          ? context.t('Analytics for 90 days, with your weak points')
          : context.t('Study time of the last 7 days'),
    ];
  }
}
