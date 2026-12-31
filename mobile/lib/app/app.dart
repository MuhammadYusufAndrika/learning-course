import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/config.dart';
import '../core/providers.dart';
import '../features/auth/application/auth_state.dart';
import '../features/learning/application/learning_state.dart';
import '../features/notification/application/inbox.dart';
import '../features/notification/application/push.dart';
import '../features/subscription/application/store.dart';
import 'l10n.dart';
import 'router.dart';
import 'settings.dart';
import 'theme.dart';

class App extends ConsumerStatefulWidget {
  const App({super.key});

  @override
  ConsumerState<App> createState() => _AppState();
}

class _AppState extends ConsumerState<App> {
  final _messenger = GlobalKey<ScaffoldMessengerState>();
  late final AppLifecycleListener _lifecycle;
  late final ValueNotifier<bool> _isOffline;
  Timer? _reconnecting;

  @override
  void initState() {
    super.initState();
    _lifecycle = AppLifecycleListener(onRestart: _refresh);
    _isOffline = ref.read(apiProvider).isOffline..addListener(_onConnection);
  }

  @override
  void dispose() {
    _reconnecting?.cancel();
    _isOffline.removeListener(_onConnection);
    _lifecycle.dispose();
    super.dispose();
  }

  /// Selama offline, server dicoba berkala supaya halaman pulih tanpa perlu disentuh.
  void _onConnection() {
    _reconnecting?.cancel();

    if (_isOffline.value) {
      _reconnecting = Timer.periodic(const Duration(seconds: 10), (_) {
        if (WidgetsBinding.instance.lifecycleState == AppLifecycleState.resumed) {
          ref.read(apiProvider).sendAsGuest('GET', 'app-config').ignore();
        }
      });
    } else {
      ref.read(studyVersionProvider.notifier).bump();
    }
  }

  /// Aplikasi dibuka lagi. Progress, paket, dan akunnya bisa berubah di website sementara itu.
  void _refresh() {
    if (ref.read(authProvider) is! SignedIn) {
      return;
    }

    ref.read(authProvider.notifier).reload();
    ref.read(studyVersionProvider.notifier).bump();
    ref.invalidate(unreadCountProvider);
    ref.read(waitingLessonsProvider.notifier).send();
    ref.read(purchaseProvider.notifier).finishUnconfirmed();
  }

  /// Membuka pemberitahuan yang ditekan, setelah akunnya siap.
  void _openNotification() {
    final path = ref.read(openedPathProvider);

    if (path != null && ref.read(authProvider) is SignedIn) {
      ref.read(openedPathProvider.notifier).set(null);
      WidgetsBinding.instance.addPostFrameCallback(
        (_) => openInApp(ref.read(routerProvider), appPathFor(path)),
      );
    }
  }

  void _announce(PushMessage? message) {
    final messenger = _messenger.currentContext;

    if (message == null || messenger == null) {
      return;
    }

    _messenger.currentState!
      ..hideCurrentSnackBar()
      ..showSnackBar(
        SnackBar(
          content: Text('${message.title}\n${message.body}'),
          persist: false,
          action: message.path == null
              ? null
              : SnackBarAction(
                  label: messenger.t('Open'),
                  onPressed: () => openInApp(ref.read(routerProvider), appPathFor(message.path!)),
                ),
        ),
      );
  }

  @override
  Widget build(BuildContext context) {
    ref
      ..listen(authProvider, (_, _) => _openNotification())
      ..listen(openedPathProvider, (_, _) => _openNotification())
      ..listen(arrivedMessageProvider, (_, message) => _announce(message))
      // Keduanya harus tetap hidup di luar halamannya sendiri.
      ..watch(waitingLessonsProvider)
      ..watch(purchaseProvider.select((state) => state.isBusy));

    return MaterialApp.router(
      title: Config.appName,
      debugShowCheckedModeBanner: false,
      scaffoldMessengerKey: _messenger,
      routerConfig: ref.watch(routerProvider),
      theme: AppTheme.of(Brightness.light),
      darkTheme: AppTheme.of(Brightness.dark),
      themeMode: ref.watch(appearanceProvider),
      locale: ref.watch(languageProvider),
      supportedLocales: AppText.supported,
      localizationsDelegates: const [AppText.delegate, ...GlobalMaterialLocalizations.delegates],
    );
  }
}
