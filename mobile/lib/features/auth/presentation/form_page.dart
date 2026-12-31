import 'package:flutter/material.dart';

import '../../../app/theme.dart';
import '../../../core/api/failure.dart';
import '../../../core/config.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/mascot.dart';

/// Sapaan maskot di atas formulir: satu frasa Jerman beserta artinya. Sama seperti di website.
enum Greeting {
  back('Schön, dass du wieder da bist!', 'Senang Anda kembali!'),
  welcome('Herzlich willkommen!', 'Selamat datang!'),
  noProblem('Kein Problem!', 'Tidak masalah!');

  const Greeting(this.german, this.meaning);

  final String german;
  final String meaning;
}

/// Dikirim [Field] kata sandi ke atas, supaya maskotnya menutup mata.
class _SecretFocus extends Notification {
  const _SecretFocus({required this.hasFocus});

  final bool hasFocus;
}

/// Kerangka halaman masuk dan pendaftaran.
class FormPage extends StatefulWidget {
  const FormPage({
    super.key,
    required this.title,
    required this.greeting,
    this.intro,
    this.hasError = false,
    required this.children,
  });

  final String title;
  final Greeting greeting;
  final String? intro;
  final bool hasError;
  final List<Widget> children;

  @override
  State<FormPage> createState() => _FormPageState();
}

class _FormPageState extends State<FormPage> {
  bool _isHiding = false;

  bool _onSecret(_SecretFocus notification) {
    setState(() => _isHiding = notification.hasFocus);

    return true;
  }

  @override
  Widget build(BuildContext context) => NotificationListener<_SecretFocus>(
    onNotification: _onSecret,
    child: PageScaffold(
      title: Config.appName,
      band: Band(
        heading: widget.greeting.german,
        headingLocale: const Locale('de'),
        lead: widget.greeting.meaning,
        mood: _isHiding
            ? Mood.shy
            : widget.hasError
            ? Mood.oops
            : Mood.idle,
      ),
      children: [
        AutofillGroup(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            spacing: 18,
            children: [
              Semantics(header: true, child: Text(widget.title, style: context.texts.headlineMedium)),
              if (widget.intro != null) Text(widget.intro!),
              ...widget.children,
            ],
          ),
        ),
      ],
    ),
  );
}

class Field extends StatelessWidget {
  const Field({
    super.key,
    required this.controller,
    required this.label,
    this.error,
    this.isSecret = false,
    this.keyboard,
    this.autofill,
    this.helper,
    this.onSubmitted,
  });

  final TextEditingController controller;
  final String label;
  final String? error;
  final bool isSecret;
  final TextInputType? keyboard;
  final List<String>? autofill;
  final String? helper;
  final VoidCallback? onSubmitted;

  @override
  Widget build(BuildContext context) {
    final field = TextField(
      controller: controller,
      obscureText: isSecret,
      keyboardType: keyboard,
      autofillHints: autofill,
      autocorrect: false,
      enableSuggestions: !isSecret,
      textInputAction: onSubmitted == null ? TextInputAction.next : TextInputAction.done,
      onSubmitted: onSubmitted == null ? null : (_) => onSubmitted!(),
      decoration: InputDecoration(
        labelText: label,
        errorText: error,
        errorMaxLines: 4,
        helperText: helper,
        helperMaxLines: 3,
      ),
    );

    return isSecret
        ? Focus(
            canRequestFocus: false,
            skipTraversal: true,
            onFocusChange: (hasFocus) => _SecretFocus(hasFocus: hasFocus).dispatch(context),
            child: field,
          )
        : field;
  }
}

/// Pengiriman formulir: satu kali pada satu waktu, dengan pesan per isian dari server.
mixin FormSubmission<T extends StatefulWidget> on State<T> {
  bool isBusy = false;
  Failure? failure;

  String? errorOf(String field) => failure is ApiFailure ? (failure! as ApiFailure).field(field) : null;

  /// Pesan umum, jika kegagalannya bukan tentang isian yang tampil.
  String? generalError(List<String> fields) =>
      failure == null || fields.any((field) => errorOf(field) != null)
      ? null
      : failureText(context, failure!);

  Future<void> submit(Future<void> Function() work) async {
    if (isBusy) {
      return;
    }

    setState(() {
      isBusy = true;
      failure = null;
    });

    try {
      await work();
    } on Failure catch (error) {
      if (mounted) {
        setState(() => failure = error);
      }
    } finally {
      if (mounted) {
        setState(() => isBusy = false);
      }
    }
  }

  Widget submitButton(String label, VoidCallback? onPressed) => FilledButton(
    onPressed: isBusy ? null : onPressed,
    child: isBusy
        ? const SizedBox.square(dimension: 22, child: CircularProgressIndicator(strokeWidth: 3))
        : Text(label),
  );
}

class FormError extends StatelessWidget {
  const FormError(this.text, {super.key});

  final String? text;

  @override
  Widget build(BuildContext context) => text == null
      ? const SizedBox.shrink()
      : Semantics(
          liveRegion: true,
          child: Text(
            text!,
            style: TextStyle(color: context.colors.error, fontWeight: FontWeight.w600),
          ),
        );
}

/// Pilihan ya atau tidak dengan teks yang ikut bisa ditekan.
class CheckLine extends StatelessWidget {
  const CheckLine({
    super.key,
    required this.value,
    required this.onChanged,
    required this.title,
    this.detail,
  });

  final bool value;
  final ValueChanged<bool> onChanged;
  final Widget title;
  final String? detail;

  @override
  Widget build(BuildContext context) => CheckboxListTile(
    value: value,
    onChanged: (checked) => onChanged(checked ?? false),
    controlAffinity: ListTileControlAffinity.leading,
    contentPadding: EdgeInsets.zero,
    title: title,
    subtitle: detail == null ? null : Text(detail!),
  );
}
