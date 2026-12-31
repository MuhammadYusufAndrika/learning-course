import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../core/providers.dart';
import 'l10n.dart';
import 'theme.dart';

/// Navigasi bawah, dengan pemberitahuan saat tidak ada koneksi.
class AppShell extends ConsumerWidget {
  const AppShell({super.key, required this.shell});

  /// Warna tiap tab, dalam urutan navigasinya.
  static const tones = [Tone.sun, Tone.sky, Tone.coral, Tone.mint, Tone.lilac];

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
                  color: ink,
                  padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 10),
                  child: Text(
                    context.t('You are offline. Lessons you opened before still work.'),
                    style: context.texts.bodySmall?.copyWith(color: Colors.white),
                  ),
                )
              : const SizedBox.shrink(),
        ),
      ],
    ),
    bottomNavigationBar: ToneScope(
      tone: tones[shell.currentIndex],
      child: _Tabs(shell: shell),
    ),
  );
}

class _Tabs extends StatelessWidget {
  const _Tabs({required this.shell});

  final StatefulNavigationShell shell;

  @override
  Widget build(BuildContext context) => DecoratedBox(
    decoration: BoxDecoration(
      border: Border(top: BorderSide(color: context.colors.outlineVariant, width: 2)),
    ),
    child: NavigationBar(
      selectedIndex: shell.currentIndex,
      onDestinationSelected: (index) {
        HapticFeedback.selectionClick();
        shell.goBranch(index, initialLocation: index == shell.currentIndex);
      },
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
