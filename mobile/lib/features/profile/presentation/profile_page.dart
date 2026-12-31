import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../app/l10n.dart';
import '../../../app/settings.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/mascot.dart';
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
      band: Band(
        heading: user?.name,
        lead: [
          ?user?.email,
          if (plan != null) context.t(':plan plan', {'plan': plan}),
        ].join('\n'),
        mood: Mood.happy,
      ),
      spacing: 28,
      children: [
        LinkGroup(
          children: [
            _link(context, Icons.workspace_premium, Tone.sun, 'Plan and AI minutes', '/profile/subscription'),
            _link(context, Icons.insights, Tone.peach, 'Progress', '/progress'),
            _link(context, Icons.forum, Tone.coral, 'Your conversations', '/conversations'),
          ],
        ),
        LinkGroup(
          children: [
            _link(context, Icons.person, Tone.lilac, 'Your details', '/profile/details'),
            _link(context, Icons.notifications, Tone.mint, 'Notifications', '/profile/notifications'),
            _link(context, Icons.devices, Tone.sky, 'Signed-in devices', '/profile/devices'),
          ],
        ),
        Section(
          title: context.t('Appearance'),
          child: SegmentedButton<ThemeMode>(
            showSelectedIcon: false,
            segments: [
              for (final (mode, label) in const [(ThemeMode.light, 'Light'), (ThemeMode.dark, 'Dark')])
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

  Widget _link(BuildContext context, IconData icon, Tone tone, String label, String path) => ListTile(
    leading: ToneBadge(icon: icon, tone: tone, size: 40),
    title: Text(context.t(label)),
    trailing: const Icon(Icons.chevron_right),
    onTap: () => context.push(path),
  );
}
