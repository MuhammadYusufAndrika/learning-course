import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'api/api_client.dart';
import 'api/response_cache.dart';
import 'api/token_store.dart';

/// Diisi di `main()` sebelum aplikasi tampil.
final preferencesProvider = Provider<SharedPreferences>((ref) => throw UnimplementedError('preferences'));

final apiProvider = Provider<ApiClient>(
  (ref) => ApiClient(tokens: SecureTokenStore(), cache: FileResponseCache()),
);
