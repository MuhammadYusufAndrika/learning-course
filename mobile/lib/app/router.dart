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

  // Halaman detail menutupi navigasi bawah, dan bisa dibuka dari tab mana pun.
  GoRoute page(String path, Widget Function(GoRouterState state) build) =>
      GoRoute(path: path, parentNavigatorKey: root, builder: (_, state) => build(state));

  StatefulShellBranch tab(String path, Widget child) => StatefulShellBranch(
    routes: [GoRoute(path: path, builder: (_, _) => child)],
  );

  final router = GoRouter(
    navigatorKey: root,
    refreshListenable: changes,
    redirect: (_, state) => redirectFor(ref.read(authProvider), state.matchedLocation),
    errorBuilder: (_, _) => const LostPage(),
    routes: [
      page('/', (_) => const SplashPage()),
      page('/login', (_) => const LoginPage()),
      page('/login/code', (state) => LoginCodePage(challenge: state.extra as String? ?? '')),
      page('/register', (_) => const RegisterPage()),
      page('/forgot-password', (_) => const ForgotPasswordPage()),
      page('/onboarding', (_) => const OnboardingPage()),
      StatefulShellRoute.indexedStack(
        builder: (_, _, shell) => AppShell(shell: shell),
        branches: [
          tab('/home', const HomePage()),
          tab('/learn', const LearnPage()),
          tab('/tutor', const TutorPage()),
          tab('/vocabulary', const VocabularyPage()),
          tab('/profile', const ProfilePage()),
        ],
      ),
      page('/courses/:id', (state) => CoursePage(id: state.pathParameters['id']!)),
      page('/lessons/:id', (state) => LessonPage(id: state.pathParameters['id']!, key: state.pageKey)),
      page('/grammar', (_) => const GrammarListPage()),
      page('/grammar/:id', (state) => GrammarPage(id: state.pathParameters['id']!)),
      page('/exercises/:id', (state) => ExercisePage(id: state.pathParameters['id']!)),
      page('/exercise-attempts/:id', (state) => ExerciseAttemptPage(id: state.pathParameters['id']!)),
      page('/assessments', (_) => const AssessmentListPage()),
      page('/assessments/:id', (state) => AssessmentPage(id: state.pathParameters['id']!)),
      page('/assessment-attempts/:id', (state) => AssessmentAttemptPage(id: state.pathParameters['id']!)),
      page('/conversations', (_) => const HistoryPage()),
      page('/conversations/:id', (state) => SessionPage(id: state.pathParameters['id']!)),
      page('/cards/:mode', (state) => CardsPage(isReview: state.pathParameters['mode'] == 'review')),
      page('/notifications', (_) => const NotificationsPage()),
      page('/progress', (_) => const ProgressPage()),
      page('/analytics', (_) => const AnalyticsPage()),
      page('/profile/subscription', (_) => const SubscriptionPage()),
      page('/profile/details', (_) => const ProfileDetailsPage()),
      page('/profile/notifications', (_) => const NotificationSettingsPage()),
      page('/profile/devices', (_) => const DevicesPage()),
      page('/profile/delete', (_) => const DeleteAccountPage()),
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
