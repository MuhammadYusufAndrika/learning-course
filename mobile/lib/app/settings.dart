import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/providers.dart';
import 'l10n.dart';

/// Bahasa aplikasi. Awalnya mengikuti perangkat, lalu mengikuti akun.
class LanguageSetting extends Notifier<Locale> {
  @override
  Locale build() {
    final saved = ref.watch(preferencesProvider).getString('language');
    final device = WidgetsBinding.instance.platformDispatcher.locale.languageCode;
    final code = saved ?? (device == 'id' ? 'id' : 'en');
    ref.read(apiProvider).languageCode = code;

    return AppText.supported.firstWhere(
      (item) => item.languageCode == code,
      orElse: () => AppText.supported.first,
    );
  }

  void choose(String code) {
    ref.read(preferencesProvider).setString('language', code);
    ref.read(apiProvider).languageCode = code;
    state = Locale(code);
  }
}

final languageProvider = NotifierProvider<LanguageSetting, Locale>(LanguageSetting.new);

/// Tampilan terang, kecuali pengguna sendiri memilih yang gelap.
class AppearanceSetting extends Notifier<ThemeMode> {
  @override
  ThemeMode build() => ref.watch(preferencesProvider).getString('appearance') == ThemeMode.dark.name
      ? ThemeMode.dark
      : ThemeMode.light;

  void choose(ThemeMode mode) {
    ref.read(preferencesProvider).setString('appearance', mode.name);
    state = mode;
  }
}

final appearanceProvider = NotifierProvider<AppearanceSetting, ThemeMode>(AppearanceSetting.new);
