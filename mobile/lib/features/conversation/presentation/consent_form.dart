import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../../auth/presentation/form_page.dart';
import '../application/conversation_state.dart';
import '../data/conversation.dart';
import '../data/conversation_repository.dart';

/// Dua persetujuan terpisah. Hanya pemrosesan suara yang wajib untuk berbicara dengan tutor.
class ConsentForm extends ConsumerStatefulWidget {
  const ConsentForm({super.key, required this.consent, required this.onSaved});

  final Consent consent;
  final VoidCallback onSaved;

  @override
  ConsumerState<ConsentForm> createState() => _ConsentFormState();
}

class _ConsentFormState extends ConsumerState<ConsentForm> {
  late Consent _choice = widget.consent;

  Future<void> _save() async {
    await ref.read(conversationRepositoryProvider).saveConsent(_choice);
    ref.invalidate(tutorDeskProvider);
    await ref.read(tutorDeskProvider.future);
    widget.onSaved();
  }

  @override
  Widget build(BuildContext context) => Panel(
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 12,
      children: [
        Text(
          context.t('Your voice and your privacy'),
          style: context.texts.titleMedium?.copyWith(
            fontWeight: FontWeight.w600,
            color: context.colors.onPrimaryContainer,
          ),
        ),
        Text(
          context.t(
            'The tutor is an AI, not a person. It can make mistakes. Do not share secrets while you talk.',
          ),
        ),
        CheckLine(
          value: _choice.voice,
          onChanged: (value) => setState(() => _choice = (voice: value, transcript: _choice.transcript)),
          title: Text(context.t('Process my voice')),
          detail: context.t(
            'Your voice is sent to an AI service while you talk. We do not save recordings. Needed to talk with a tutor.',
          ),
        ),
        CheckLine(
          value: _choice.transcript,
          onChanged: (value) => setState(() => _choice = (voice: _choice.voice, transcript: value)),
          title: Text(context.t('Keep the text of my conversations')),
          detail: context.t(
            'So you can read them again for up to 12 months. Without this, the text is deleted after your feedback is ready.',
          ),
        ),
        ActionButton(
          label: context.t('Save my choice'),
          onPressed: _choice.voice || widget.consent.voice ? _save : null,
        ),
      ],
    ),
  );
}
