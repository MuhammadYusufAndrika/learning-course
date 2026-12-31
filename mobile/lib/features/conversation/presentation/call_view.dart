import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:wakelock_plus/wakelock_plus.dart';

import '../../../app/l10n.dart';
import '../../../app/labels.dart';
import '../../../app/theme.dart';
import '../../../core/api/failure.dart';
import '../../../core/widgets/common.dart';
import '../application/conversation_state.dart';
import '../data/conversation.dart';
import '../data/conversation_repository.dart';
import '../voice/call.dart';
import '../voice/voice_link.dart';
import 'conversation_widgets.dart';

/// Bisa diganti di pengujian.
final voiceLinkProvider = Provider<VoiceLink Function()>((ref) => WebRtcLink.new);

class CallView extends ConsumerStatefulWidget {
  const CallView({super.key, required this.conversation, required this.onFinished});

  final Conversation conversation;
  final VoidCallback onFinished;

  @override
  ConsumerState<CallView> createState() => _CallViewState();
}

class _CallViewState extends ConsumerState<CallView> {
  late final Call _call;
  late final AppLifecycleListener _lifecycle;
  final _scroll = ScrollController();

  @override
  void initState() {
    super.initState();
    _call = Call(
      conversation: widget.conversation,
      repository: ref.read(conversationRepositoryProvider),
      createLink: ref.read(voiceLinkProvider),
    )..addListener(_onChange);
    // Android mematikan mikrofon aplikasi yang tidak terlihat, jadi percakapannya diakhiri supaya
    // waktunya tidak terus berjalan.
    _lifecycle = AppLifecycleListener(onPause: _call.end);
  }

  @override
  void dispose() {
    _lifecycle.dispose();
    _call.dispose();
    _scroll.dispose();
    WakelockPlus.disable().ignore();
    super.dispose();
  }

  void _onChange() {
    if (_call.phase == CallPhase.finished) {
      widget.onFinished();

      return;
    }

    WakelockPlus.toggle(enable: _call.isRunning).ignore();
    _followLastLine();
    setState(() {});
  }

  /// Siswa yang menggulir ke atas untuk membaca tidak ditarik ke bawah lagi.
  void _followLastLine() {
    if (!_scroll.hasClients || _scroll.position.extentAfter > 160 || _call.lines.isEmpty) {
      return;
    }

    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (_scroll.hasClients) {
        _scroll.jumpTo(_scroll.position.maxScrollExtent);
      }
    });
  }

  Future<void> _confirmEnd() async {
    if (await confirm(
      context,
      title: context.t('End this conversation?'),
      text: context.t('You will see your feedback right after.'),
      action: context.t('End conversation'),
    )) {
      await _call.end();
    }
  }

  @override
  Widget build(BuildContext context) {
    final conversation = widget.conversation;
    final phase = _call.phase;

    return PopScope(
      canPop: !_call.isRunning && phase != CallPhase.ending,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop && _call.isRunning) {
          _confirmEnd();
        }
      },
      child: PageScaffold(
        title: conversationTitle(context, conversation),
        controller: _scroll,
        bottom: phase == CallPhase.live ? _Controls(_call) : null,
        children: [
          Muted(
            [
              ?conversation.tutor?.name,
              ?conversation.level,
              context.t(Labels.conversationModes[conversation.mode]?.$1 ?? ''),
            ].join(' · '),
          ),
          _Stage(call: _call, conversation: conversation),
          if (conversation.briefing != null) _Briefing(conversation.briefing!),
          if (_call.lines.isNotEmpty)
            TranscriptView(lines: _call.lines, tutorName: conversation.tutor?.name ?? context.t('Tutor')),
        ],
      ),
    );
  }
}

/// Bidang utama: tutor dan keadaan sambungan.
class _Stage extends StatelessWidget {
  const _Stage({required this.call, required this.conversation});

  final Call call;
  final Conversation conversation;

  @override
  Widget build(BuildContext context) {
    final name = conversation.tutor?.name ?? context.t('Tutor');
    final large = context.texts.headlineSmall?.copyWith(color: ink);
    final avatar = TutorAvatar(conversation.tutor, radius: 56);

    return Panel(
      isBright: true,
      child: Column(
        spacing: 16,
        children: [
          if (call.link case final link? when call.phase == CallPhase.live)
            SizedBox.square(
              dimension: 164,
              child: Center(
                child: _Meter(levels: link.levels, tutor: conversation.tutor),
              ),
            )
          else
            Padding(padding: const EdgeInsets.all(8), child: avatar),
          Semantics(
            liveRegion: true,
            child: Column(
              spacing: 8,
              children: switch (call.phase) {
                CallPhase.idle => [
                  Text(
                    context.t(':name is ready to talk', {'name': name}),
                    style: large,
                    textAlign: TextAlign.center,
                  ),
                  Text(
                    context.t(
                      'Use headphones if you can, and allow the microphone. You can interrupt the tutor at any time.',
                    ),
                    textAlign: TextAlign.center,
                  ),
                ],
                CallPhase.connecting => [_Waiting(context.t('Connecting…'))],
                CallPhase.live => [
                  if (call.lines.isEmpty)
                    Text(context.t('Connected. The tutor speaks first.'), textAlign: TextAlign.center),
                ],
                CallPhase.ending || CallPhase.finished => [_Waiting(context.t('Ending the conversation…'))],
                CallPhase.failed => [_Problem(call.problem)],
              },
            ),
          ),
          if (call.phase == CallPhase.idle) ...[
            if (call.problem != null) _Problem(call.problem),
            FilledButton.icon(
              style: AppTheme.onTone,
              onPressed: call.start,
              icon: const Icon(Icons.mic),
              label: Text(context.t('Start talking')),
            ),
            const _BeforeStart(),
          ],
          if (call.phase == CallPhase.failed)
            FilledButton(
              style: AppTheme.onTone,
              onPressed: () => context.go('/tutor'),
              child: Text(context.t('Start again')),
            ),
        ],
      ),
    );
  }
}

class _BeforeStart extends ConsumerWidget {
  const _BeforeStart();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final quota = ref.watch(tutorDeskProvider).value?.quota;

    return Text(
      [
        if (quota != null)
          context.t('You can talk for up to :duration.', {
            'duration': context.duration(
              quota.availableSeconds < quota.maxSessionSeconds
                  ? quota.availableSeconds
                  : quota.maxSessionSeconds,
            ),
          }),
        context.t('The conversation ends when you leave the app or take a phone call.'),
      ].join(' '),
      textAlign: TextAlign.center,
      style: context.texts.bodySmall?.copyWith(color: ink),
    );
  }
}

class _Waiting extends StatelessWidget {
  const _Waiting(this.text);

  final String text;

  @override
  Widget build(BuildContext context) => Row(
    mainAxisAlignment: MainAxisAlignment.center,
    spacing: 12,
    children: [
      const SizedBox.square(dimension: 20, child: CircularProgressIndicator(strokeWidth: 3, color: ink)),
      Flexible(child: Text(text)),
    ],
  );
}

class _Problem extends StatelessWidget {
  const _Problem(this.problem);

  final Object? problem;

  @override
  Widget build(BuildContext context) => Text(
    switch (problem) {
      MicrophoneProblem.noPermission => context.t(
        'The microphone is blocked. Allow it for this app in your phone settings, then try again.',
      ),
      MicrophoneProblem.unavailable => context.t(
        'The microphone could not be used. It may be in use by another app.',
      ),
      final Failure failure => failureText(context, failure),
      _ => context.t('The connection failed. If the tutor never spoke, your AI minutes were not used.'),
    },
    textAlign: TextAlign.center,
    style: context.texts.titleMedium?.copyWith(color: ink),
  );
}

/// Lingkaran di sekitar tutor yang membesar mengikuti suaranya.
class _Meter extends StatelessWidget {
  const _Meter({required this.levels, required this.tutor});

  final ValueListenable<VoiceLevels> levels;
  final Tutor? tutor;

  @override
  Widget build(BuildContext context) => ValueListenableBuilder(
    valueListenable: levels,
    builder: (context, level, _) => AnimatedContainer(
      duration: const Duration(milliseconds: 200),
      padding: EdgeInsets.all(12 + (level.tutor * 24).clamp(0, 12)),
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: Colors.white.withValues(alpha: 0.35 + (level.tutor * 2).clamp(0, 0.65)),
      ),
      child: TutorAvatar(tutor, radius: 56, level: level.tutor * 3),
    ),
  );
}

/// Selalu terlihat selama percakapan: sisa waktu, tanda bahwa suara siswa terdengar, dan tombolnya.
class _Controls extends StatelessWidget {
  const _Controls(this.call);

  final Call call;

  @override
  Widget build(BuildContext context) {
    final microphone = call.isMuted ? context.t('Microphone is off') : context.t('Microphone is on');

    return SafeArea(
      child: Container(
        padding: const EdgeInsets.fromLTRB(20, 12, 20, 12),
        decoration: BoxDecoration(
          border: Border(top: BorderSide(color: context.colors.outlineVariant, width: 2)),
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          spacing: 10,
          children: [
            ValueListenableBuilder(
              valueListenable: call.timeLeft!,
              builder: (context, left, _) => Row(
                spacing: 8,
                children: [
                  Text(
                    clock(left),
                    style: context.texts.headlineSmall?.copyWith(
                      fontFeatures: const [FontFeature.tabularFigures()],
                    ),
                  ),
                  Expanded(
                    child: left <= 60
                        ? Text(context.t('Less than a minute left. Time to say goodbye.'))
                        : Muted(context.t('left in this conversation')),
                  ),
                ],
              ),
            ),
            ValueListenableBuilder(
              valueListenable: call.link!.levels,
              builder: (context, level, _) => ExcludeSemantics(
                child: LinearProgressIndicator(
                  value: call.isMuted ? 0 : (level.user * 3).clamp(0, 1).toDouble(),
                  minHeight: 8,
                  borderRadius: BorderRadius.circular(4),
                  color: context.tone(Tone.sky).strong,
                  backgroundColor: context.tone(Tone.sky).soft,
                ),
              ),
            ),
            Row(
              spacing: 12,
              children: [
                IconButton.filledTonal(
                  onPressed: call.toggleMute,
                  tooltip: microphone,
                  isSelected: !call.isMuted,
                  constraints: const BoxConstraints(minWidth: 72, minHeight: 56),
                  icon: const Icon(Icons.mic_off),
                  selectedIcon: const Icon(Icons.mic),
                ),
                Expanded(
                  child: FilledButton.icon(
                    style: FilledButton.styleFrom(
                      backgroundColor: context.colors.error,
                      foregroundColor: context.colors.onError,
                    ),
                    onPressed: call.end,
                    icon: const Icon(Icons.call_end),
                    label: Text(context.t('End conversation')),
                  ),
                ),
              ],
            ),
            if (call.isMuted) Text(microphone, style: context.texts.bodySmall),
          ],
        ),
      ),
    );
  }
}

class _Briefing extends StatelessWidget {
  const _Briefing(this.scenario);

  final Scenario scenario;

  @override
  Widget build(BuildContext context) {
    final heading = context.texts.titleMedium?.copyWith(color: ink);

    return Panel(
      tone: Tone.sun,
      isBright: true,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: 6,
        children: [
          Text(scenario.description),
          if (scenario.userRole != null) ...[
            const SizedBox(height: 4),
            Text(context.t('Your role'), style: heading),
            Text(scenario.userRole!),
          ],
          if (scenario.goals.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(context.t('Try to do this'), style: heading),
            _Goals(scenario.goals),
          ],
        ],
      ),
    );
  }
}

/// Siswa mencentang sendiri tujuan yang sudah dicapai. Tidak disimpan dan tidak dinilai.
class _Goals extends StatefulWidget {
  const _Goals(this.goals);

  final List<String> goals;

  @override
  State<_Goals> createState() => _GoalsState();
}

class _GoalsState extends State<_Goals> {
  final _done = <String>{};

  @override
  Widget build(BuildContext context) => Column(
    children: [
      for (final goal in widget.goals)
        MergeSemantics(
          child: InkWell(
            onTap: () => setState(() => _done.contains(goal) ? _done.remove(goal) : _done.add(goal)),
            borderRadius: BorderRadius.circular(12),
            child: ConstrainedBox(
              constraints: const BoxConstraints(minHeight: 48),
              child: Row(
                spacing: 12,
                children: [
                  Semantics(
                    checked: _done.contains(goal),
                    child: Icon(
                      _done.contains(goal) ? Icons.check_circle : Icons.circle_outlined,
                      color: ink,
                    ),
                  ),
                  Expanded(
                    child: Text(
                      goal,
                      style: TextStyle(
                        color: ink,
                        decoration: _done.contains(goal) ? TextDecoration.lineThrough : null,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
    ],
  );
}
