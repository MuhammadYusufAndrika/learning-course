import 'dart:convert';

import 'package:flutter/services.dart';
import 'package:flutter/widgets.dart';
import 'package:intl/intl.dart';

/// Teks Inggris menjadi kunci, sama seperti di website. Teks tanpa terjemahan tetap terbaca.
class AppText {
  const AppText(this.locale, this._words);

  final Locale locale;
  final Map<String, String> _words;

  static const List<Locale> supported = [Locale('id'), Locale('en')];
  static const LocalizationsDelegate<AppText> delegate = _Delegate();

  static AppText of(BuildContext context) => Localizations.of<AppText>(context, AppText)!;

  /// Nilai seperti `:name` diganti dari [values].
  String call(String text, [Map<String, Object> values = const {}]) {
    var result = _words[text] ?? text;
    final names = values.keys.toList()..sort((a, b) => b.length - a.length);

    for (final name in names) {
      result = result.replaceAll(':$name', '${values[name]}');
    }

    return result;
  }
}

class _Delegate extends LocalizationsDelegate<AppText> {
  const _Delegate();

  @override
  bool isSupported(Locale locale) =>
      AppText.supported.any((item) => item.languageCode == locale.languageCode);

  @override
  Future<AppText> load(Locale locale) async => AppText(
    locale,
    locale.languageCode == 'id'
        ? Map<String, String>.from(jsonDecode(await rootBundle.loadString('assets/lang/id.json')) as Map)
        : const {},
  );

  @override
  bool shouldReload(_Delegate old) => false;
}

extension AppTextContext on BuildContext {
  String t(String text, [Map<String, Object> values = const {}]) => AppText.of(this)(text, values);

  String get _language => AppText.of(this).locale.languageCode;

  /// Tanggal dan jam singkat.
  String dateTime(DateTime? value) =>
      value == null ? '-' : DateFormat.yMMMd(_language).add_Hm().format(value);

  /// Tanggal lengkap tanpa jam.
  String day(DateTime? value) => value == null ? '-' : DateFormat.yMMMMd(_language).format(value);

  String number(int value) => NumberFormat.decimalPattern(_language).format(value);

  /// Tanggal singkat tanpa tahun.
  String shortDay(DateTime value) => DateFormat.MMMd(_language).format(value);

  /// Lama belajar dalam menit, atau jam dan menit jika sudah satu jam.
  String duration(int seconds) {
    final minutes = seconds ~/ 60;

    return minutes < 60
        ? t(':count min', {'count': minutes})
        : t(':hours h :minutes min', {'hours': minutes ~/ 60, 'minutes': minutes % 60});
  }
}

/// Waktu sebagai `menit:detik`.
String clock(int seconds) => '${seconds ~/ 60}:${'${seconds % 60}'.padLeft(2, '0')}';
