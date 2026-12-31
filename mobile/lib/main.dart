import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'app/app.dart';
import 'core/config.dart';
import 'core/providers.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  if (Config.serverUrl.isEmpty) {
    throw StateError('Build rilis memerlukan --dart-define=API_URL=https://alamat-server.');
  }

  await initializeDateFormatting();

  runApp(
    ProviderScope(
      // Pengguna memutuskan sendiri kapan mencoba lagi, dan setiap halaman punya tombolnya.
      retry: (_, _) => null,
      overrides: [preferencesProvider.overrideWithValue(await SharedPreferences.getInstance())],
      child: const App(),
    ),
  );
}
