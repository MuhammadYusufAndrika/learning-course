import 'dart:convert';
import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:german_course/app/labels.dart';

void main() {
  final words = Map<String, String>.from(jsonDecode(File('assets/lang/id.json').readAsStringSync()) as Map);
  final placeholder = RegExp(r':[a-z]+');

  test('setiap teks di kode punya terjemahan', () {
    // Semua literal di dalam `t(...)`, termasuk yang dipilih dengan `? :` atau `switch`.
    final call = RegExp(r'\.t\(((?:[^()]|\((?:[^()]|\([^()]*\))*\))*)\)');
    final literal = RegExp(r"'((?:\\.|[^'\\\n])*)'");
    final missing = <String>{};

    for (final file in Directory('lib').listSync(recursive: true).whereType<File>()) {
      for (final match in call.allMatches(file.readAsStringSync())) {
        // Nilai untuk placeholder berada di dalam kurung kurawal setelah koma. Isi `switch` tetap dibaca.
        final text = match.group(1)!.replaceAll(RegExp(r',\s*\{[^{}]*\}'), '');

        for (final item in literal.allMatches(text)) {
          final key = item.group(1)!.replaceAll(r"\'", "'");

          // Potongan kosong, dan nama pilihan di dalam syarat seperti `mode == 'guided'`.
          if (key.contains(RegExp('^[A-Z:]| ')) && !words.containsKey(key)) {
            missing.add(key);
          }
        }
      }
    }

    expect(missing, isEmpty);
  });

  test('teks yang diterjemahkan di dalam widget punya terjemahan', () {
    final argument = RegExp(r"\b(?:title|note|empty|label|lead|text|action|cancel): '([A-Z][^'\\\n]*)'");
    final texts = {
      for (final file in Directory('lib').listSync(recursive: true).whereType<File>())
        for (final match in argument.allMatches(file.readAsStringSync())) match.group(1)!,
    };

    expect(texts, isNotEmpty);
    expect(texts.where((text) => !words.containsKey(text)), isEmpty);
  });

  test('setiap nama tampilan punya terjemahan', () {
    final labels = [
      ...Labels.exerciseTypes.values,
      ...Labels.assessmentTypes.values,
      ...Labels.partsOfSpeech.values,
      ...Labels.activityTypes.values,
      for (final (label, description) in Labels.conversationModes.values) ...[label, description],
      ...Labels.skills.values,
      ...Labels.notificationTypes.values,
      ...Labels.vocabularyBoxes,
    ];

    expect(labels.where((label) => !words.containsKey(label)), isEmpty);
  });

  test('terjemahan memakai placeholder yang sama', () {
    Set<String> names(String text) => placeholder.allMatches(text).map((match) => match.group(0)!).toSet();

    expect(
      words.entries.where((item) => !names(item.value).containsAll(names(item.key))).map((item) => item.key),
      isEmpty,
    );
  });
}
