import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../../auth/application/auth_state.dart';
import '../../subscription/data/subscription.dart';

/// Sisa waktu bicara, dan apa yang bisa dilakukan jika belum ada.
class QuotaNote extends ConsumerWidget {
  const QuotaNote(this.quota, {super.key, this.showsAction = true, this.isOnTone = false});

  final Quota quota;

  /// Beranda sudah punya tombol kirim ulang sendiri.
  final bool showsAction;

  /// Di atas bidang berwarna cerah, tulisannya selalu gelap.
  final bool isOnTone;

  @override
  Widget build(BuildContext context, WidgetRef ref) => quota.needsVerification
      ? Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(context.t('Confirm your email address to get your free AI minutes.')),
            if (showsAction) const ResendButton(),
          ],
        )
      : Text.rich(
          TextSpan(
            style: TextStyle(color: quota.isLow && !isOnTone ? context.colors.error : null),
            children: [
              TextSpan(
                text: clock(quota.availableSeconds),
                style: const TextStyle(fontWeight: FontWeight.w700),
              ),
              TextSpan(text: ' ${context.t('minutes left')}'),
            ],
          ),
        );
}

class ResendButton extends ConsumerWidget {
  const ResendButton({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) => ActionButton(
    label: context.t('Send the email again'),
    style: ActionStyle.text,
    onPressed: () async {
      await ref.read(authRepositoryProvider).resendVerification();

      if (context.mounted) {
        showMessage(context, context.t('The email is on its way.'));
      }
    },
  );
}
