import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../app/l10n.dart';
import '../../../app/settings.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../../auth/application/auth_state.dart';
import '../../auth/data/user.dart';
import '../../home/application/dashboard.dart';

final _policiesProvider = FutureProvider<Policies>((ref) => ref.watch(authRepositoryProvider).policies());

class ProfilePage extends ConsumerWidget {
  const ProfilePage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final user = ref.watch(userProvider);
    final plan = ref.watch(dashboardProvider).value?.subscription.plan.name;
    final policies = ref.watch(_policiesProvider).value;

    return PageScaffold(
      title: context.t('Profile'),
      spacing: 28,
      children: [
        Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(user?.name ?? '', style: context.texts.titleLarge?.copyWith(fontWeight: FontWeight.w600)),
            Muted(user?.email ?? ''),
          ],
        ),
        LinkGroup(
          children: [
            _link(
              context,
              Icons.workspace_premium_outlined,
              'Plan and AI minutes',
              '/profile/subscription',
              plan,
            ),
            _link(context, Icons.insights_outlined, 'Progress', '/progress'),
            _link(context, Icons.forum_outlined, 'Your conversations', '/conversations'),
          ],
        ),
        LinkGroup(
          children: [
            _link(context, Icons.person_outline, 'Your details', '/profile/details'),
            _link(context, Icons.notifications_none, 'Notifications', '/profile/notifications'),
            _link(context, Icons.devices_outlined, 'Signed-in devices', '/profile/devices'),
          ],
        ),
        Section(
          title: context.t('Appearance'),
          child: SegmentedButton<ThemeMode>(
            showSelectedIcon: false,
            segments: [
              for (final (mode, label) in const [
                (ThemeMode.system, 'System'),
                (ThemeMode.light, 'Light'),
                (ThemeMode.dark, 'Dark'),
              ])
                ButtonSegment(value: mode, label: Text(context.t(label))),
            ],
            selected: {ref.watch(appearanceProvider)},
            onSelectionChanged: (modes) => ref.read(appearanceProvider.notifier).choose(modes.first),
          ),
        ),
        Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 8,
          children: [
            ActionButton(
              label: context.t('Log out'),
              icon: Icons.logout,
              style: ActionStyle.outlined,
              onPressed: ref.read(authProvider.notifier).signOut,
            ),
            TextButton(
              style: TextButton.styleFrom(foregroundColor: context.colors.error),
              onPressed: () => context.push('/profile/delete'),
              child: Text(context.t('Delete account')),
            ),
            for (final (label, url) in [
              ('Terms of Service', policies?.termsUrl),
              ('Privacy Policy', policies?.privacyUrl),
            ])
              if (url != null)
                TextButton(
                  onPressed: () => launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication),
                  child: Text(context.t(label)),
                ),
          ],
        ),
      ],
    );
  }

  Widget _link(BuildContext context, IconData icon, String label, String path, [String? detail]) => ListTile(
    leading: Icon(icon),
    title: Text(context.t(label)),
    subtitle: detail == null ? null : Text(detail),
    trailing: const Icon(Icons.chevron_right),
    onTap: () => context.push(path),
  );
}
