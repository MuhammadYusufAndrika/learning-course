import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../app/settings.dart';
import '../../../core/api/failure.dart';
import '../../../core/json.dart';
import '../../../core/providers.dart';
import '../../notification/application/push.dart';
import '../data/auth_repository.dart';
import '../data/user.dart';

sealed class AuthState {
  const AuthState();
}

/// Token yang tersimpan sedang diperiksa.
class AuthLoading extends AuthState {
  const AuthLoading();
}

/// Server tidak terjangkau dan belum ada salinan akun di perangkat.
class AuthUnreachable extends AuthState {
  const AuthUnreachable(this.error);

  final Object error;
}

class SignedOut extends AuthState {
  const SignedOut([this.message]);

  /// Alasan sesi diakhiri oleh server.
  final String? message;
}

class SignedIn extends AuthState {
  const SignedIn(this.user);

  final User user;
}

final authRepositoryProvider = Provider((ref) => AuthRepository(ref.watch(apiProvider)));

class AuthController extends Notifier<AuthState> {
  AuthRepository get _repository => ref.read(authRepositoryProvider);

  @override
  AuthState build() {
    ref.read(apiProvider).onSessionEnded = (message) {
      state = SignedOut(message);
      ref.read(pushProvider.notifier).disconnect();
    };
    Future.microtask(restore);

    return const AuthLoading();
  }

  Future<void> restore() async {
    state = const AuthLoading();

    try {
      if (await ref.read(apiProvider).tokens.read() == null) {
        state = const SignedOut();
      } else {
        await _load();
      }
    } on Failure catch (error) {
      // Sesi yang ditolak server sudah menjadi SignedOut lewat onSessionEnded.
      if (state is AuthLoading) {
        state = AuthUnreachable(error);
      }
    }
  }

  /// Mengembalikan token tantangan 2FA jika masih diperlukan.
  Future<String?> signIn(String email, String password) async {
    final challenge = await _repository.signIn(email, password);

    if (challenge == null) {
      await _load();
    }

    return challenge;
  }

  Future<void> answerChallenge(String challenge, String code, {required bool isRecoveryCode}) async {
    await _repository.answerChallenge(challenge, code, isRecoveryCode: isRecoveryCode);
    await _load();
  }

  Future<void> register({
    required String name,
    required String email,
    required String password,
    required String confirmation,
    required bool acceptsTerms,
  }) async {
    await _repository.register(
      name: name,
      email: email,
      password: password,
      confirmation: confirmation,
      acceptsTerms: acceptsTerms,
    );
    await _load();
  }

  Future<void> updateProfile(Json changes) async => _enter(await _repository.updateProfile(changes));

  /// Memeriksa lagi akun, misalnya setelah email dikonfirmasi di browser.
  Future<void> reload() async {
    if (state is SignedIn) {
      try {
        await _load();
      } on Failure {
        // Data akun yang lama tetap dipakai.
      }
    }
  }

  Future<void> signOut() async {
    try {
      await _repository.signOut();
    } on Failure {
      // Tetap keluar di perangkat ini. Server mengakhiri sesinya saat token kedaluwarsa.
    }

    await _leave();
  }

  Future<void> deleteAccount(String password) async {
    await _repository.deleteAccount(password);
    await _leave();
  }

  Future<void> _load() async => _enter(await _repository.me());

  void _enter(User user) {
    ref.read(languageProvider.notifier).choose(user.locale);
    state = SignedIn(user);

    // Setelah pertanyaan pembuka, supaya permintaan izinnya tidak muncul sebelum pengguna mengenal aplikasi.
    if (user.learningGoal != null) {
      ref.read(pushProvider.notifier).connect();
    }
  }

  Future<void> _leave() async {
    await ref.read(pushProvider.notifier).disconnect();
    await ref.read(apiProvider).forgetSession();
    state = const SignedOut();
  }
}

final authProvider = NotifierProvider<AuthController, AuthState>(AuthController.new);

/// Akun yang sedang masuk. Hanya dipakai di halaman setelah login.
final userProvider = Provider<User?>(
  (ref) => switch (ref.watch(authProvider)) {
    SignedIn(:final user) => user,
    _ => null,
  },
);
