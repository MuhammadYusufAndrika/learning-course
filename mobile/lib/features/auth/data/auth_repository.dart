import '../../../core/api/api_client.dart';
import '../../../core/device.dart';
import '../../../core/json.dart';
import 'user.dart';

class AuthRepository {
  const AuthRepository(this._api);

  final ApiClient _api;

  Future<Policies> policies() async =>
      Policies.fromJson(Json.from((await _api.sendAsGuest('GET', 'app-config'))['data'] as Map));

  /// Mengembalikan token tantangan jika akun memakai 2FA, atau null jika sudah masuk.
  Future<String?> signIn(String email, String password) async {
    final data = await _start('auth/login', {'email': email, 'password': password});

    return data['challenge_token'] as String?;
  }

  Future<void> answerChallenge(String challenge, String code, {required bool isRecoveryCode}) => _start(
    'auth/two-factor-challenge',
    {'challenge_token': challenge, isRecoveryCode ? 'recovery_code' : 'code': code},
  );

  Future<void> register({
    required String name,
    required String email,
    required String password,
    required String confirmation,
    required bool acceptsTerms,
  }) async {
    final device = await DeviceInfo.read();

    await _start('auth/register', {
      'name': name,
      'email': email,
      'password': password,
      'password_confirmation': confirmation,
      'locale': _api.languageCode,
      'timezone': ?device.timezone,
      if (acceptsTerms) 'accept_terms': true,
    });
  }

  Future<Json> _start(String path, Json body) async {
    final device = await DeviceInfo.read();
    final answer = await _api.sendAsGuest('POST', path, {
      ...body,
      'device_name': device.name,
      'platform': DeviceInfo.platform,
    });
    final data = Json.from(answer['data'] as Map);

    if (data['access_token'] != null) {
      await _api.startSession(data);
    }

    return data;
  }

  Future<void> sendResetLink(String email) =>
      _api.sendAsGuest('POST', 'auth/forgot-password', {'email': email});

  Future<void> resendVerification() => _api.post('auth/email/resend');

  Future<User> me() async => _user(await _api.getSaved('auth/me'));

  Future<User> updateProfile(Json changes) async => _user(await _api.patch('profile', changes));

  Future<void> signOut() => _api.post('auth/logout');

  Future<void> deleteAccount(String password) => _api.delete('account', {'password': password});

  User _user(Json body) => User.fromJson(Json.from(body['data'] as Map));
}
