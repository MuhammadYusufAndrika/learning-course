import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/device.dart';
import '../../../core/json.dart';
import '../../../core/providers.dart';
import '../../../core/widgets/common.dart';
import '../../auth/application/auth_state.dart';
import '../../auth/presentation/form_page.dart';
import '../../auth/presentation/onboarding_page.dart';
import '../../learning/application/learning_state.dart';
import '../../subscription/application/store.dart';

class ProfileDetailsPage extends ConsumerStatefulWidget {
  const ProfileDetailsPage({super.key});

  @override
  ConsumerState<ProfileDetailsPage> createState() => _ProfileDetailsPageState();
}

class _ProfileDetailsPageState extends ConsumerState<ProfileDetailsPage> with FormSubmission {
  late final _user = ref.read(userProvider)!;
  late final _name = TextEditingController(text: _user.name);
  late String _language = _user.locale;
  late String _goal = _user.learningGoal!;
  late int _minutes = _user.dailyGoalMinutes;

  @override
  void dispose() {
    _name.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    final device = await DeviceInfo.read();
    await ref.read(authProvider.notifier).updateProfile({
      'name': _name.text.trim(),
      'locale': _language,
      'learning_goal': _goal,
      'daily_goal_minutes': _minutes,
      'timezone': ?device.timezone,
    });
    ref.read(studyVersionProvider.notifier).bump();

    if (mounted) {
      showMessage(context, context.t('Saved.'));
    }
  }

  @override
  Widget build(BuildContext context) => PageScaffold(
    title: context.t('Your details'),
    children: [
      Field(controller: _name, label: context.t('Name'), error: errorOf('name')),
      _select('Language of the app', _language, const {
        'id': 'Bahasa Indonesia',
        'en': 'English',
      }, (value) => _language = value),
      _select('Why are you learning German?', _goal, {
        for (final MapEntry(:key, :value) in learningGoals.entries) key: context.t(value),
      }, (value) => _goal = value),
      _select('Daily goal', _minutes, {
        for (final minutes in {...dailyGoals, _minutes}.toList()..sort())
          minutes: context.t(':count min', {'count': minutes}),
      }, (value) => _minutes = value),
      FormError(generalError(['name'])),
      submitButton(context.t('Save'), () => submit(_save)),
    ],
  );

  Widget _select<T>(String label, T value, Map<T, String> choices, ValueChanged<T> onChanged) =>
      DropdownButtonFormField<T>(
        initialValue: value,
        isExpanded: true,
        decoration: InputDecoration(labelText: context.t(label)),
        items: [
          for (final MapEntry(:key, :value) in choices.entries)
            DropdownMenuItem(value: key, child: Text(value)),
        ],
        onChanged: (next) {
          if (next != null) {
            setState(() => onChanged(next));
          }
        },
      );
}

typedef _Session = ({String id, String name, bool isCurrent, DateTime? lastUsed});

final _sessionsProvider = FutureProvider.autoDispose<List<_Session>>(
  (ref) async => listOf(
    (await ref.watch(apiProvider).get('auth/sessions'))['data'],
    (json) => (
      id: json['id'] as String,
      name: json['device_name'] as String,
      isCurrent: json['is_current'] as bool,
      lastUsed: dateOf(json['last_used_at']),
    ),
  ),
);

class DevicesPage extends ConsumerWidget {
  const DevicesPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final title = context.t('Signed-in devices');

    return AsyncPage(
      title: title,
      value: ref.watch(_sessionsProvider),
      onRetry: () => ref.invalidate(_sessionsProvider),
      builder: (sessions) => PageScaffold(
        title: title,
        onRefresh: () => ref.refresh(_sessionsProvider.future),
        children: [
          Text(context.t('Phones that are signed in to your account in this app.')),
          LinkGroup(
            children: [
              for (final session in sessions)
                Padding(
                  padding: const EdgeInsets.symmetric(vertical: 4),
                  child: ListTile(
                    leading: ToneBadge(icon: Icons.smartphone, isSoft: !session.isCurrent, size: 40),
                    title: Text(session.name),
                    subtitle: Text(
                      session.isCurrent
                          ? context.t('This device')
                          : context.t('Last used :date', {'date': context.dateTime(session.lastUsed)}),
                    ),
                    trailing: session.isCurrent
                        ? null
                        : ActionButton(
                            label: context.t('Log out'),
                            style: ActionStyle.text,
                            onPressed: () async {
                              await ref.read(apiProvider).delete('auth/sessions/${session.id}');
                              ref.invalidate(_sessionsProvider);
                            },
                          ),
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }
}

class DeleteAccountPage extends ConsumerStatefulWidget {
  const DeleteAccountPage({super.key});

  @override
  ConsumerState<DeleteAccountPage> createState() => _DeleteAccountPageState();
}

class _DeleteAccountPageState extends ConsumerState<DeleteAccountPage> with FormSubmission {
  final _password = TextEditingController();

  @override
  void dispose() {
    _password.dispose();
    super.dispose();
  }

  Future<void> _delete() async {
    if (await confirm(
      context,
      title: context.t('Delete your account for good?'),
      text: context.t('This cannot be undone.'),
      action: context.t('Delete account'),
    )) {
      await submit(() => ref.read(authProvider.notifier).deleteAccount(_password.text));
    }
  }

  @override
  Widget build(BuildContext context) {
    final hasStorePlan = ref.watch(subscriptionProvider).value?.source == 'google';

    return PageScaffold(
      title: context.t('Delete account'),
      children: [
        Text(
          context.t(
            'Your profile, progress, saved words, and conversations are deleted for good. A plan you paid for ends without a refund.',
          ),
        ),
        if (hasStorePlan)
          Panel(
            tone: Tone.sun,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 12,
              children: [
                Text(
                  context.t(
                    'Deleting your account does not cancel your Google Play subscription. Cancel it there first, or you keep paying.',
                  ),
                ),
                const FilledButton(onPressed: openGooglePlaySubscriptions, child: _OpenGooglePlay()),
              ],
            ),
          ),
        Field(
          controller: _password,
          label: context.t('Your password'),
          isSecret: true,
          autofill: const [AutofillHints.password],
          error: errorOf('password'),
        ),
        FormError(generalError(['password'])),
        FilledButton(
          style: FilledButton.styleFrom(
            backgroundColor: context.colors.error,
            foregroundColor: context.colors.onError,
          ),
          onPressed: isBusy ? null : _delete,
          child: Text(context.t('Delete account')),
        ),
        TextButton(onPressed: () => context.pop(), child: Text(context.t('Cancel'))),
      ],
    );
  }
}

class _OpenGooglePlay extends StatelessWidget {
  const _OpenGooglePlay();

  @override
  Widget build(BuildContext context) => Text(context.t('Open Google Play'));
}
