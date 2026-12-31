import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../app/l10n.dart';
import '../application/auth_state.dart';
import 'form_page.dart';

class ForgotPasswordPage extends ConsumerStatefulWidget {
  const ForgotPasswordPage({super.key});

  @override
  ConsumerState<ForgotPasswordPage> createState() => _ForgotPasswordPageState();
}

class _ForgotPasswordPageState extends ConsumerState<ForgotPasswordPage> with FormSubmission {
  final _email = TextEditingController();
  bool _isSent = false;

  @override
  void dispose() {
    _email.dispose();
    super.dispose();
  }

  void _send() => submit(() async {
    await ref.read(authRepositoryProvider).sendResetLink(_email.text.trim());
    _isSent = true;
  });

  @override
  Widget build(BuildContext context) => FormPage(
    title: context.t('Forgot your password?'),
    greeting: Greeting.noProblem,
    hasError: failure != null,
    intro: _isSent
        ? context.t(
            'If this address has an account, a link is on its way. Open it to choose a new password, then log in here.',
          )
        : context.t('We send you a link to choose a new password.'),
    children: [
      if (!_isSent) ...[
        Field(
          controller: _email,
          label: context.t('Email address'),
          error: errorOf('email'),
          keyboard: TextInputType.emailAddress,
          autofill: const [AutofillHints.email],
          onSubmitted: _send,
        ),
        FormError(generalError(['email'])),
        submitButton(context.t('Send the link'), _send),
      ],
    ],
  );
}
