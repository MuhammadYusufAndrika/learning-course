import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../core/providers.dart';
import 'l10n.dart';
import 'theme.dart';

/// Navigasi bawah, dengan pemberitahuan saat tidak ada koneksi.
class AppShell extends ConsumerWidget {
  const AppShell({super.key, required this.shell});

  final StatefulNavigationShell shell;

  @override
  Widget build(BuildContext context, WidgetRef ref) => Scaffold(
    body: Column(
      children: [
        Expanded(child: shell),
        ValueListenableBuilder(
          valueListenable: ref.watch(apiProvider).isOffline,
          builder: (context, isOffline, _) => isOffline
              ? Container(
                  width: double.infinity,
                  color: context.colors.surfaceContainerHighest,
                  padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 8),
                  child: Text(
                    context.t('You are offline. Lessons you opened before still work.'),
                    style: context.texts.bodySmall,
                  ),
                )
              : const SizedBox.shrink(),
        ),
      ],
    ),
    bottomNavigationBar: NavigationBar(
      selectedIndex: shell.currentIndex,
      onDestinationSelected: (index) => shell.goBranch(index, initialLocation: index == shell.currentIndex),
      destinations: [
        for (final (icon, selected, label) in const [
          (Icons.home_outlined, Icons.home, 'Home'),
          (Icons.school_outlined, Icons.school, 'Learn'),
          (Icons.mic_none, Icons.mic, 'AI Tutor'),
          (Icons.style_outlined, Icons.style, 'Vocabulary'),
          (Icons.person_outline, Icons.person, 'Profile'),
        ])
          NavigationDestination(icon: Icon(icon), selectedIcon: Icon(selected), label: context.t(label)),
      ],
    ),
  );
}
