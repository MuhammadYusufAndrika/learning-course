import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/config.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/institute_logo.dart';
import '../../../core/widgets/mascot.dart';
import '../../auth/application/auth_state.dart';

/// Tampil selama token yang tersimpan diperiksa.
class SplashPage extends ConsumerWidget {
  const SplashPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final auth = ref.watch(authProvider);

    return Scaffold(
      backgroundColor: context.tone().bright,
      body: Center(
        child: auth is AuthUnreachable
            ? Padding(
                padding: const EdgeInsets.all(20),
                child: Material(
                  color: context.colors.surface,
                  borderRadius: BorderRadius.circular(28),
                  child: FailureView(error: auth.error, onRetry: ref.read(authProvider.notifier).restore),
                ),
              )
            : Column(
                mainAxisSize: MainAxisSize.min,
                spacing: 20,
                children: [
                  const Mascot(size: 144),
                  Text(Config.appName, style: context.texts.headlineLarge?.copyWith(color: ink)),
                  const InstituteLogo(),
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
    band: Band(heading: context.t('This page does not exist in the app.'), mood: Mood.oops),
    children: [FilledButton(onPressed: () => context.go('/home'), child: Text(context.t('Go to Home')))],
  );
}
