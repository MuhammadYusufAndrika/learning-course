import 'package:flutter_test/flutter_test.dart';
import 'package:german_course/app/router.dart';
import 'package:german_course/features/auth/application/auth_state.dart';
import 'package:german_course/features/auth/data/user.dart';

SignedIn signedIn({String? goal = 'travel'}) => SignedIn(
  User(
    id: 'u',
    name: 'Sari',
    email: 'sari@example.test',
    isEmailVerified: true,
    locale: 'id',
    learningGoal: goal,
    dailyGoalMinutes: 15,
  ),
);

void main() {
  test('halaman yang boleh dibuka mengikuti keadaan akun', () {
    expect(redirectFor(const AuthLoading(), '/home'), '/');
    expect(redirectFor(const AuthLoading(), '/'), isNull);
    expect(redirectFor(const SignedOut(), '/home'), '/login');
    expect(redirectFor(const SignedOut(), '/register'), isNull);
    expect(redirectFor(signedIn(), '/login'), '/home');
    expect(redirectFor(signedIn(), '/'), '/home');
    expect(redirectFor(signedIn(), '/lessons/1'), isNull);
    expect(redirectFor(signedIn(goal: null), '/home'), '/onboarding');
    expect(redirectFor(signedIn(goal: null), '/onboarding'), isNull);
    expect(redirectFor(signedIn(), '/onboarding'), '/home');
  });

  test('alamat website dari pemberitahuan membuka halaman yang sama di aplikasi', () {
    expect(appPathFor('/billing'), '/profile/subscription');
    expect(appPathFor('/pricing'), '/profile/subscription');
    expect(appPathFor('/learn'), '/learn');
    expect(appPathFor('/learn/conversation'), '/tutor');
    expect(appPathFor('/learn/conversation/history'), '/tutor');
    expect(appPathFor('/learn/conversation/01ABC'), '/conversations/01ABC');
    expect(appPathFor('/learn/lessons/01ABC?x=1'), '/lessons/01ABC');
    expect(appPathFor('/learn/courses/01ABC'), '/courses/01ABC');
    expect(appPathFor('/learn/assessments'), '/assessments');
    expect(appPathFor('/learn/assessment-attempts/01ABC'), '/assessment-attempts/01ABC');
    expect(appPathFor('/learn/progress'), '/progress');
    expect(appPathFor('/dashboard'), '/home');
    expect(appPathFor('https://example.com/lain'), '/home');
  });
}
