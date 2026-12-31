import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../features/assessment/presentation/assessment_pages.dart';
import '../features/auth/application/auth_state.dart';
import '../features/auth/presentation/forgot_password_page.dart';
import '../features/auth/presentation/login_page.dart';
import '../features/auth/presentation/onboarding_page.dart';
import '../features/auth/presentation/register_page.dart';
import '../features/conversation/presentation/history_page.dart';
import '../features/conversation/presentation/session_page.dart';
import '../features/conversation/presentation/tutor_page.dart';
import '../features/exercise/presentation/exercise_pages.dart';
import '../features/home/presentation/home_page.dart';
import '../features/home/presentation/splash_page.dart';
import '../features/learning/presentation/course_page.dart';
import '../features/learning/presentation/grammar_pages.dart';
import '../features/learning/presentation/learn_page.dart';
import '../features/learning/presentation/lesson_page.dart';
import '../features/notification/presentation/notification_pages.dart';
import '../features/profile/presentation/account_pages.dart';
import '../features/profile/presentation/profile_page.dart';
import '../features/progress/presentation/analytics_page.dart';
import '../features/progress/presentation/progress_page.dart';
import '../features/subscription/presentation/subscription_page.dart';
import '../features/vocabulary/presentation/cards_page.dart';
import '../features/vocabulary/presentation/vocabulary_page.dart';
import 'shell.dart';
import 'theme.dart';

const _guestPaths = ['/login', '/login/code', '/register', '/forgot-password'];

/// Menentukan halaman yang boleh dibuka menurut keadaan akun. Null berarti halaman yang diminta.
String? redirectFor(AuthState auth, String path) {
  final isGuestPage = _guestPaths.contains(path);

  return switch (auth) {
    AuthLoading() || AuthUnreachable() => path == '/' ? null : '/',
    SignedOut() => isGuestPage ? null : '/login',
    SignedIn(:final user) when user.learningGoal == null => path == '/onboarding' ? null : '/onboarding',
    SignedIn() => isGuestPage || path == '/' || path == '/onboarding' ? '/home' : null,
  };
}

final routerProvider = Provider<GoRouter>((ref) {
  final changes = ValueNotifier(0);
  ref.listen(authProvider, (_, _) => changes.value++);
  final root = GlobalKey<NavigatorState>();

  // Halaman detail menutupi navigasi bawah, dan bisa dibuka dari tab mana pun. Tiap bagian punya warnanya.
  GoRoute page(String path, Tone tone, Widget Function(GoRouterState state) build) => GoRoute(
    path: path,
    parentNavigatorKey: root,
    builder: (_, state) => ToneScope(tone: tone, child: build(state)),
  );

  StatefulShellBranch tab(String path, Tone tone, Widget child) => StatefulShellBranch(
    routes: [
      GoRoute(
        path: path,
        builder: (_, _) => ToneScope(tone: tone, child: child),
      ),
    ],
  );

  final router = GoRouter(
    navigatorKey: root,
    refreshListenable: changes,
    redirect: (_, state) => redirectFor(ref.read(authProvider), state.matchedLocation),
    errorBuilder: (_, _) => const LostPage(),
    routes: [
      page('/', Tone.sun, (_) => const SplashPage()),
      page('/login', Tone.sun, (_) => const LoginPage()),
      page('/login/code', Tone.lilac, (state) => LoginCodePage(challenge: state.extra as String? ?? '')),
      page('/register', Tone.mint, (_) => const RegisterPage()),
      page('/forgot-password', Tone.lilac, (_) => const ForgotPasswordPage()),
      page('/onboarding', Tone.sun, (_) => const OnboardingPage()),
      StatefulShellRoute.indexedStack(
        builder: (_, _, shell) => AppShell(shell: shell),
        branches: [
          tab('/home', AppShell.tones[0], const HomePage()),
          tab('/learn', AppShell.tones[1], const LearnPage()),
          tab('/tutor', AppShell.tones[2], const TutorPage()),
          tab('/vocabulary', AppShell.tones[3], const VocabularyPage()),
          tab('/profile', AppShell.tones[4], const ProfilePage()),
        ],
      ),
      page('/courses/:id', Tone.sky, (state) => CoursePage(id: state.pathParameters['id']!)),
      page(
        '/lessons/:id',
        Tone.sky,
        (state) => LessonPage(id: state.pathParameters['id']!, key: state.pageKey),
      ),
      page('/grammar', Tone.sky, (_) => const GrammarListPage()),
      page('/grammar/:id', Tone.sky, (state) => GrammarPage(id: state.pathParameters['id']!)),
      page('/exercises/:id', Tone.sky, (state) => ExercisePage(id: state.pathParameters['id']!)),
      page(
        '/exercise-attempts/:id',
        Tone.sky,
        (state) => ExerciseAttemptPage(
          // Pekerjaan lain harus memulai halaman baru.
          key: ValueKey(state.pathParameters['id']),
          id: state.pathParameters['id']!,
        ),
      ),
      page('/assessments', Tone.lilac, (_) => const AssessmentListPage()),
      page('/assessments/:id', Tone.lilac, (state) => AssessmentPage(id: state.pathParameters['id']!)),
      page(
        '/assessment-attempts/:id',
        Tone.lilac,
        (state) =>
            AssessmentAttemptPage(key: ValueKey(state.pathParameters['id']), id: state.pathParameters['id']!),
      ),
      page('/conversations', Tone.coral, (_) => const HistoryPage()),
      page('/conversations/:id', Tone.coral, (state) => SessionPage(id: state.pathParameters['id']!)),
      page(
        '/cards/:mode',
        Tone.mint,
        (state) => CardsPage(isReview: state.pathParameters['mode'] == 'review'),
      ),
      page('/notifications', Tone.sun, (_) => const NotificationsPage()),
      page('/progress', Tone.peach, (_) => const ProgressPage()),
      page('/analytics', Tone.peach, (_) => const AnalyticsPage()),
      page('/profile/subscription', Tone.lilac, (_) => const SubscriptionPage()),
      page('/profile/details', Tone.lilac, (_) => const ProfileDetailsPage()),
      page('/profile/notifications', Tone.lilac, (_) => const NotificationSettingsPage()),
      page('/profile/devices', Tone.lilac, (_) => const DevicesPage()),
      page('/profile/delete', Tone.lilac, (_) => const DeleteAccountPage()),
    ],
  );
  ref.onDispose(router.dispose);

  return router;
});

const _tabs = {'/home', '/learn', '/tutor', '/vocabulary', '/profile'};

/// Membuka halaman dari luar alur biasa, misalnya dari pemberitahuan. Tombol kembali menuju halaman sebelumnya.
void openInApp(GoRouter router, String path) =>
    _tabs.contains(path) ? router.go(path) : unawaited(router.push(path));

/// Alamat di aplikasi untuk alamat website yang dibawa pemberitahuan.
String appPathFor(String webPath) {
  final parts = Uri.parse(webPath).pathSegments;

  return switch (parts) {
    ['billing', ...] || ['pricing'] => '/profile/subscription',
    ['learn', 'conversation', final id] when id != 'history' => '/conversations/$id',
    ['learn', 'conversation', ...] => '/tutor',
    ['learn', 'lessons', final id] => '/lessons/$id',
    ['learn', 'courses', final id] => '/courses/$id',
    ['learn', 'vocabulary', ...] => '/vocabulary',
    ['learn', 'assessment-attempts', final id] => '/assessment-attempts/$id',
    ['learn', 'assessments', ...] => '/assessments',
    ['learn', 'progress'] => '/progress',
    ['learn', 'analytics'] => '/analytics',
    ['learn', ...] => '/learn',
    ['notifications'] => '/notifications',
    _ => '/home',
  };
}
