import 'package:flutter/material.dart';

import '../../../app/theme.dart';
import '../../../core/api/failure.dart';
import '../../../core/widgets/common.dart';

/// Kerangka halaman masuk dan pendaftaran.
class FormPage extends StatelessWidget {
  const FormPage({super.key, required this.title, this.intro, required this.children});

  final String title;
  final String? intro;
  final List<Widget> children;

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(),
    body: SafeArea(
      child: Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.fromLTRB(24, 0, 24, 32),
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 420),
            child: AutofillGroup(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                spacing: 16,
                children: [
                  Semantics(
                    header: true,
                    child: Text(
                      title,
                      style: context.texts.headlineSmall?.copyWith(fontWeight: FontWeight.w600),
                    ),
                  ),
                  if (intro != null) Text(intro!),
                  ...children,
                ],
              ),
            ),
          ),
        ),
      ),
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
  Widget build(BuildContext context) => TextField(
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
        ? const SizedBox.square(dimension: 20, child: CircularProgressIndicator(strokeWidth: 2))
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
          child: Text(text!, style: TextStyle(color: context.colors.error)),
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
