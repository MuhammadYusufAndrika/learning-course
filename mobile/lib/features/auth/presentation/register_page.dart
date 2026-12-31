import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../app/l10n.dart';
import '../../../core/widgets/common.dart';
import '../application/auth_state.dart';
import '../data/user.dart';
import 'form_page.dart';

final policiesProvider = FutureProvider.autoDispose<Policies>(
  (ref) => ref.watch(authRepositoryProvider).policies(),
);

class RegisterPage extends ConsumerStatefulWidget {
  const RegisterPage({super.key});

  @override
  ConsumerState<RegisterPage> createState() => _RegisterPageState();
}

class _RegisterPageState extends ConsumerState<RegisterPage> with FormSubmission {
  final _name = TextEditingController();
  final _email = TextEditingController();
  final _password = TextEditingController();
  final _confirmation = TextEditingController();
  bool _accepts = false;

  @override
  void dispose() {
    for (final controller in [_name, _email, _password, _confirmation]) {
      controller.dispose();
    }

    super.dispose();
  }

  void _register() => submit(
    () => ref
        .read(authProvider.notifier)
        .register(
          name: _name.text.trim(),
          email: _email.text.trim(),
          password: _password.text,
          confirmation: _confirmation.text,
          acceptsTerms: _accepts,
        ),
  );

  @override
  Widget build(BuildContext context) {
    final policies = ref.watch(policiesProvider);

    if (!policies.hasValue) {
      return AsyncPage(
        value: policies,
        onRetry: () => ref.invalidate(policiesProvider),
        builder: (_) => const SizedBox.shrink(),
      );
    }

    final Policies(:requiresConsent, :termsUrl, :privacyUrl) = policies.requireValue;

    return FormPage(
      title: context.t('Create a new account'),
      greeting: Greeting.welcome,
      hasError: failure != null,
      children: [
        Field(
          controller: _name,
          label: context.t('Name'),
          error: errorOf('name'),
          keyboard: TextInputType.name,
          autofill: const [AutofillHints.name],
        ),
        Field(
          controller: _email,
          label: context.t('Email address'),
          error: errorOf('email'),
          keyboard: TextInputType.emailAddress,
          autofill: const [AutofillHints.newUsername],
        ),
        Field(
          controller: _password,
          label: context.t('Password'),
          error: errorOf('password'),
          isSecret: true,
          autofill: const [AutofillHints.newPassword],
        ),
        Field(
          controller: _confirmation,
          label: context.t('Confirm password'),
          isSecret: true,
          autofill: const [AutofillHints.newPassword],
          onSubmitted: _register,
        ),
        if (requiresConsent) ...[
          CheckLine(
            value: _accepts,
            onChanged: (value) => setState(() => _accepts = value),
            title: Text(context.t('I agree to the Terms of Service and the Privacy Policy')),
          ),
          FormError(errorOf('accept_terms')),
        ],
        if (termsUrl != null || privacyUrl != null)
          Wrap(
            children: [
              if (termsUrl != null)
                TextButton(
                  onPressed: () => launchUrl(Uri.parse(termsUrl)),
                  child: Text(context.t('Terms of Service')),
                ),
              if (privacyUrl != null)
                TextButton(
                  onPressed: () => launchUrl(Uri.parse(privacyUrl)),
                  child: Text(context.t('Privacy Policy')),
                ),
            ],
          ),
        FormError(generalError(['name', 'email', 'password', 'accept_terms'])),
        submitButton(context.t('Create account'), requiresConsent && !_accepts ? null : _register),
      ],
    );
  }
}
