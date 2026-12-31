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
import '../../learning/presentation/course_page.dart';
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
    final large = context.texts.titleMedium?.copyWith(color: context.colors.onPrimaryContainer);
    final avatar = TutorAvatar(conversation.tutor, radius: 48);

    return Panel(
      child: Column(
        spacing: 16,
        children: [
          if (call.link case final link? when call.phase == CallPhase.live)
            _Meter(levels: link.levels, child: avatar)
          else
            Padding(padding: const EdgeInsets.all(16), child: avatar),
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
              onPressed: call.start,
              icon: const Icon(Icons.mic),
              label: Text(context.t('Start talking')),
            ),
            const _BeforeStart(),
          ],
          if (call.phase == CallPhase.failed)
            FilledButton(onPressed: () => context.go('/tutor'), child: Text(context.t('Start again'))),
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
      style: context.texts.bodySmall?.copyWith(color: context.colors.onPrimaryContainer),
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
      const SizedBox.square(dimension: 20, child: CircularProgressIndicator(strokeWidth: 2)),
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
    style: const TextStyle(fontWeight: FontWeight.w600),
  );
}

/// Lingkaran di sekitar tutor yang membesar mengikuti suaranya.
class _Meter extends StatelessWidget {
  const _Meter({required this.levels, required this.child});

  final ValueListenable<VoiceLevels> levels;
  final Widget child;

  @override
  Widget build(BuildContext context) => ValueListenableBuilder(
    valueListenable: levels,
    builder: (context, level, child) => AnimatedContainer(
      duration: const Duration(milliseconds: 200),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: context.colors.primary.withValues(alpha: (level.tutor * 2).clamp(0, 0.35)),
      ),
      child: child,
    ),
    child: child,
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
      child: Padding(
        padding: const EdgeInsets.fromLTRB(20, 8, 20, 12),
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
                    style: context.texts.titleLarge?.copyWith(
                      fontWeight: FontWeight.w600,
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
                  borderRadius: BorderRadius.circular(4),
                  backgroundColor: context.colors.surfaceContainerHighest,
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
                  constraints: const BoxConstraints(minWidth: 72, minHeight: 52),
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
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    spacing: 16,
    children: [
      Text(scenario.description),
      if (scenario.userRole != null) Section(title: context.t('Your role'), child: Text(scenario.userRole!)),
      if (scenario.goals.isNotEmpty)
        Section(title: context.t('Try to do this'), child: Bullets(scenario.goals)),
    ],
  );
}
