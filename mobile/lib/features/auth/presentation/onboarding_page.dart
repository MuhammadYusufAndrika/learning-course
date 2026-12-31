import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/mascot.dart';
import '../../assessment/data/assessment.dart';
import '../../learning/data/learning_repository.dart';
import '../application/auth_state.dart';

const learningGoals = {
  'travel': 'Travel',
  'work': 'Work',
  'study': 'Study in Germany',
  'exam': 'A German exam',
  'family': 'Family and friends',
  'hobby': 'Just for fun',
};

const _goalIcons = {
  'travel': Icons.luggage,
  'work': Icons.work,
  'study': Icons.school,
  'exam': Icons.workspace_premium,
  'family': Icons.favorite,
  'hobby': Icons.sentiment_very_satisfied,
};

const dailyGoals = [5, 10, 15, 20, 30, 45, 60];

/// Dua pertanyaan pembuka, lalu memilih mulai dari awal atau lewat Placement Test.
class OnboardingPage extends ConsumerStatefulWidget {
  const OnboardingPage({super.key});

  @override
  ConsumerState<OnboardingPage> createState() => _OnboardingPageState();
}

class _OnboardingPageState extends ConsumerState<OnboardingPage> {
  String? _goal;
  int _minutes = 15;

  Future<void> _finish({required bool withTest}) async {
    final router = GoRouter.of(context);
    final placement = withTest ? await ref.read(assessmentRepositoryProvider).placement() : null;

    if (!withTest) {
      await ref.read(learningRepositoryProvider).chooseLevel('A1');
    }

    await ref.read(authProvider.notifier).updateProfile({
      'learning_goal': _goal,
      'daily_goal_minutes': _minutes,
    });
    router.go('/home');

    if (placement != null) {
      await router.push('/assessments/${placement.id}');
    }
  }

  @override
  Widget build(BuildContext context) {
    final name = ref.watch(userProvider)?.name ?? '';

    return PageScaffold(
      band: Band(
        heading: context.t('Hallo, :name', {'name': name}),
        lead: context.t('Two short questions, then you can start.'),
        mood: _goal == null ? Mood.idle : Mood.happy,
      ),
      spacing: 32,
      children: [
        Section(
          title: context.t('Why are you learning German?'),
          child: Wrap(
            spacing: 8,
            runSpacing: 4,
            children: [
              for (final MapEntry(:key, :value) in learningGoals.entries)
                ChoiceChip(
                  avatar: Icon(_goalIcons[key], color: _goal == key ? ink : context.tone().strong),
                  label: Text(context.t(value)),
                  selected: _goal == key,
                  onSelected: (_) => setState(() => _goal = key),
                ),
            ],
          ),
        ),
        Section(
          title: context.t('How much time do you have each day?'),
          child: Wrap(
            spacing: 8,
            runSpacing: 4,
            children: [
              for (final minutes in dailyGoals)
                ChoiceChip(
                  label: Text(context.t(':count min', {'count': minutes})),
                  selected: _minutes == minutes,
                  onSelected: (_) => setState(() => _minutes = minutes),
                ),
            ],
          ),
        ),
        Section(
          title: context.t('Where do you want to begin?'),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            spacing: 12,
            children: [
              ActionButton(
                label: context.t('I am new to German'),
                onPressed: _goal == null ? null : () => _finish(withTest: false),
              ),
              ActionButton(
                label: context.t('Find my level with a short test'),
                style: ActionStyle.outlined,
                onPressed: _goal == null ? null : () => _finish(withTest: true),
              ),
              if (_goal == null) Muted(context.t('Choose a reason first.')),
            ],
          ),
        ),
      ],
    );
  }
}
