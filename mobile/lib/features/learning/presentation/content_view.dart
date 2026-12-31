import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/german_voice.dart';
import '../../../core/widgets/media.dart';
import '../../exercise/presentation/exercise_tile.dart';
import '../../vocabulary/presentation/word_tile.dart';
import '../data/course.dart';

/// Satu bagian isi lesson dengan judulnya.
class LessonContentView extends StatelessWidget {
  const LessonContentView(this.content, {super.key});

  final LessonContent content;

  @override
  Widget build(BuildContext context) {
    final title =
        content.title ??
        switch (content) {
          GrammarContent(:final topic) => topic?.title,
          _ => null,
        };

    return title == null ? _body(context) : Section(title: title, child: _body(context));
  }

  Widget _body(BuildContext context) => switch (content) {
    TextContent(:final blocks) => RichBlocks(blocks),
    ImageContent(:final media, :final caption) => Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      spacing: 8,
      children: [
        if (media != null) NetworkPicture(url: media.url, alt: media.alt ?? caption),
        if (caption != null) Muted(caption, style: context.texts.bodySmall),
      ],
    ),
    AudioContent(:final media, :final transcript) => Column(
      children: [
        if (media != null) AudioBar(url: media.url),
        if (transcript != null) _Transcript(transcript),
      ],
    ),
    VideoContent(:final media, :final youtubeId, :final transcript) => Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (media != null)
          VideoBox(url: media.url)
        else if (youtubeId != null)
          OutlinedButton.icon(
            onPressed: () => launchUrl(
              Uri.https('www.youtube.com', '/watch', {'v': youtubeId}),
              mode: LaunchMode.externalApplication,
            ),
            icon: const Icon(Icons.play_circle_outline),
            label: Text(context.t('Watch on YouTube')),
          ),
        if (transcript != null) _Transcript(transcript),
      ],
    ),
    WordsContent(:final words) => Column(
      children: [for (final word in words) WordTile(word, key: ValueKey(word.id))],
    ),
    GrammarContent(:final topic) => topic == null ? const SizedBox.shrink() : GrammarView(topic),
    SentencesContent(:final sentences) => Sentences(sentences),
    DialogueContent(:final lines) => Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 12,
      children: [
        for (final (:speaker, :sentence) in lines)
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Muted(speaker, style: context.texts.labelLarge),
              SentenceLine(sentence),
            ],
          ),
      ],
    ),
    DownloadContent(:final media, :final name) =>
      media == null
          ? const SizedBox.shrink()
          : OutlinedButton.icon(
              onPressed: () => launchUrl(Uri.parse(media.url), mode: LaunchMode.externalApplication),
              icon: const Icon(Icons.download_outlined),
              label: Text(name),
            ),
    UnknownContent() => Text(context.t('Update the app to see this part of the lesson.')),
  };
}

class _Transcript extends StatelessWidget {
  const _Transcript(this.text);

  final String text;

  @override
  Widget build(BuildContext context) => ExpansionTile(
    title: Text(context.t('Transcript')),
    tilePadding: EdgeInsets.zero,
    shape: const Border(),
    expandedAlignment: Alignment.topLeft,
    children: [Text(text, locale: const Locale('de'))],
  );
}

class RichBlocks extends StatelessWidget {
  const RichBlocks(this.blocks, {super.key});

  final List<RichBlock> blocks;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    spacing: 12,
    children: [for (final block in blocks) _block(context, block)],
  );

  Widget _block(BuildContext context, RichBlock block) {
    final style = context.texts.bodyLarge?.copyWith(height: 1.5);

    return switch (block.type) {
      'heading' => Semantics(
        header: true,
        child: _spans(block.spans, context.texts.titleMedium?.copyWith(fontWeight: FontWeight.w600)),
      ),
      'note' => Panel(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        child: _spans(block.spans, style?.copyWith(color: context.colors.onPrimaryContainer)),
      ),
      'list' => Column(
        spacing: 4,
        children: [
          for (final (i, item) in block.items.indexed)
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SizedBox(width: 28, child: Text(block.isOrdered ? '${i + 1}.' : '•', style: style)),
                Expanded(child: _spans(item, style)),
              ],
            ),
        ],
      ),
      'table' => SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: Table(
          defaultColumnWidth: const IntrinsicColumnWidth(),
          border: TableBorder(horizontalInside: BorderSide(color: context.colors.outlineVariant)),
          children: [
            for (final (i, row) in block.rows.indexed)
              TableRow(
                children: [
                  for (final cell in row)
                    Padding(
                      padding: const EdgeInsets.fromLTRB(0, 10, 24, 10),
                      child: _spans(cell, i == 0 ? style?.copyWith(fontWeight: FontWeight.w600) : style),
                    ),
                ],
              ),
          ],
        ),
      ),
      _ => _spans(block.spans, style),
    };
  }

  Widget _spans(List<RichSpan> spans, TextStyle? style) => Text.rich(
    TextSpan(
      style: style,
      children: [
        for (final span in spans)
          TextSpan(
            text: span.text,
            style: TextStyle(
              fontWeight: span.isBold ? FontWeight.w600 : null,
              fontStyle: span.isItalic ? FontStyle.italic : null,
            ),
          ),
      ],
    ),
  );
}

class Sentences extends StatelessWidget {
  const Sentences(this.sentences, {super.key});

  final List<Sentence> sentences;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    spacing: 12,
    children: [for (final sentence in sentences) SentenceLine(sentence)],
  );
}

class SentenceLine extends StatelessWidget {
  const SentenceLine(this.sentence, {super.key});

  final Sentence sentence;

  @override
  Widget build(BuildContext context) => Row(
    crossAxisAlignment: CrossAxisAlignment.start,
    children: [
      Expanded(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              sentence.german,
              locale: const Locale('de'),
              style: context.texts.titleMedium?.copyWith(fontWeight: FontWeight.w500),
            ),
            Muted(sentence.translation),
            if (sentence.note != null) Muted(sentence.note!, style: context.texts.bodySmall),
          ],
        ),
      ),
      SpeakButton(text: sentence.german),
    ],
  );
}

class GrammarView extends StatelessWidget {
  const GrammarView(this.topic, {super.key});

  final GrammarTopic topic;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    spacing: 20,
    children: [
      RichBlocks(topic.explanation),
      if (topic.formula != null)
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
          decoration: BoxDecoration(
            border: Border.all(color: context.colors.outlineVariant),
            borderRadius: BorderRadius.circular(10),
          ),
          child: Text(topic.formula!, style: context.texts.titleSmall),
        ),
      if (topic.examples.isNotEmpty) Sentences(topic.examples),
      if (topic.notes != null)
        Panel(padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12), child: Text(topic.notes!)),
      if (topic.exercise != null) Section(title: context.t('Practice'), child: ExerciseTile(topic.exercise!)),
    ],
  );
}
