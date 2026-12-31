import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../core/widgets/common.dart';
import '../application/auth_state.dart';
import 'form_page.dart';

class LoginPage extends ConsumerStatefulWidget {
  const LoginPage({super.key});

  @override
  ConsumerState<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends ConsumerState<LoginPage> with FormSubmission {
  final _email = TextEditingController();
  final _password = TextEditingController();

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    super.dispose();
  }

  void _signIn() => submit(() async {
    final challenge = await ref.read(authProvider.notifier).signIn(_email.text.trim(), _password.text);

    if (challenge != null && mounted) {
      await context.push('/login/code', extra: challenge);
    }
  });

  @override
  Widget build(BuildContext context) {
    final auth = ref.watch(authProvider);

    return FormPage(
      title: context.t('Log in to your account'),
      greeting: Greeting.back,
      hasError: failure != null,
      children: [
        if (auth is SignedOut && (auth.message ?? '').isNotEmpty && failure == null)
          Panel(padding: const EdgeInsets.all(16), child: Text(auth.message!)),
        Field(
          controller: _email,
          label: context.t('Email address'),
          error: errorOf('email'),
          keyboard: TextInputType.emailAddress,
          autofill: const [AutofillHints.email],
        ),
        Field(
          controller: _password,
          label: context.t('Password'),
          error: errorOf('password'),
          isSecret: true,
          autofill: const [AutofillHints.password],
          onSubmitted: _signIn,
        ),
        FormError(generalError(['email', 'password'])),
        submitButton(context.t('Log in'), _signIn),
        TextButton(
          onPressed: () => context.push('/forgot-password'),
          child: Text(context.t('Forgot your password?')),
        ),
        OutlinedButton(
          onPressed: () => context.push('/register'),
          child: Text(context.t('Create a new account')),
        ),
      ],
    );
  }
}

/// Langkah kedua untuk akun dengan 2FA.
class LoginCodePage extends ConsumerStatefulWidget {
  const LoginCodePage({super.key, required this.challenge});

  final String challenge;

  @override
  ConsumerState<LoginCodePage> createState() => _LoginCodePageState();
}

class _LoginCodePageState extends ConsumerState<LoginCodePage> with FormSubmission {
  final _code = TextEditingController();
  bool _isRecovery = false;

  @override
  void dispose() {
    _code.dispose();
    super.dispose();
  }

  void _send() => submit(
    () => ref
        .read(authProvider.notifier)
        .answerChallenge(widget.challenge, _code.text.trim(), isRecoveryCode: _isRecovery),
  );

  @override
  Widget build(BuildContext context) {
    final field = _isRecovery ? 'recovery_code' : 'code';

    return FormPage(
      title: context.t('Confirm it is you'),
      greeting: Greeting.back,
      hasError: failure != null,
      intro: _isRecovery
          ? context.t('Enter one of your recovery codes.')
          : context.t('Enter the code from your authenticator app.'),
      children: [
        Field(
          controller: _code,
          label: _isRecovery ? context.t('Recovery code') : context.t('Code'),
          error: errorOf(field),
          keyboard: _isRecovery ? TextInputType.text : TextInputType.number,
          autofill: const [AutofillHints.oneTimeCode],
          onSubmitted: _send,
        ),
        FormError(generalError([field])),
        submitButton(context.t('Continue'), _send),
        TextButton(
          onPressed: () => setState(() {
            _isRecovery = !_isRecovery;
            _code.clear();
            failure = null;
          }),
          child: Text(
            _isRecovery ? context.t('Use the authenticator app') : context.t('Use a recovery code'),
          ),
        ),
      ],
    );
  }
}
