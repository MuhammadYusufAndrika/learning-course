import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/config.dart';
import '../../../core/widgets/common.dart';
import '../../auth/application/auth_state.dart';

/// Tampil selama token yang tersimpan diperiksa.
class SplashPage extends ConsumerWidget {
  const SplashPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final auth = ref.watch(authProvider);

    return Scaffold(
      body: Center(
        child: auth is AuthUnreachable
            ? FailureView(error: auth.error, onRetry: ref.read(authProvider.notifier).restore)
            : Column(
                mainAxisSize: MainAxisSize.min,
                spacing: 24,
                children: [
                  Text(
                    Config.appName,
                    style: context.texts.headlineMedium?.copyWith(
                      fontWeight: FontWeight.w600,
                      color: context.colors.primary,
                    ),
                  ),
                  const SizedBox.square(dimension: 24, child: CircularProgressIndicator(strokeWidth: 3)),
                ],
              ),
      ),
    );
  }
}

/// Alamat yang tidak dikenal versi aplikasi ini.
class LostPage extends StatelessWidget {
  const LostPage({super.key});

  @override
  Widget build(BuildContext context) => PageScaffold(
    children: [
      Text(context.t('This page does not exist in the app.')),
      FilledButton(onPressed: () => context.go('/home'), child: Text(context.t('Go to Home'))),
    ],
  );
}
