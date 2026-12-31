import '../../../core/json.dart';

class User {
  const User({
    required this.id,
    required this.name,
    required this.email,
    required this.isEmailVerified,
    required this.locale,
    required this.learningGoal,
    required this.dailyGoalMinutes,
  });

  factory User.fromJson(Json json) => User(
    id: json['id'] as String,
    name: json['name'] as String,
    email: json['email'] as String,
    isEmailVerified: json['email_verified'] as bool,
    locale: json['locale'] as String,
    learningGoal: json['learning_goal'] as String?,
    dailyGoalMinutes: json['daily_goal_minutes'] as int,
  );

  final String id;
  final String name;
  final String email;
  final bool isEmailVerified;
  final String locale;

  /// Null selama pengguna belum menjawab pertanyaan pembuka.
  final String? learningGoal;
  final int dailyGoalMinutes;
}

/// Syarat pendaftaran yang ditentukan server.
class Policies {
  const Policies({required this.requiresConsent, this.termsUrl, this.privacyUrl});

  factory Policies.fromJson(Json json) => Policies(
    requiresConsent: json['requires_consent'] as bool,
    termsUrl: json['terms_url'] as String?,
    privacyUrl: json['privacy_url'] as String?,
  );

  final bool requiresConsent;
  final String? termsUrl;
  final String? privacyUrl;
}
