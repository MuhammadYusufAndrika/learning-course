import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../app/l10n.dart';
import '../../app/theme.dart';
import '../api/failure.dart';

/// Lebar isi dibatasi supaya teks tetap nyaman dibaca di tablet.
const double _contentWidth = 720;

/// Halaman dengan isi yang bisa digulir. Dengan [onEnd], isinya dianggap daftar panjang: hanya bagian
/// yang terlihat yang dibuat, dan [onEnd] dipanggil saat ujungnya hampir terlihat.
class PageScaffold extends StatelessWidget {
  const PageScaffold({
    super.key,
    this.title,
    required this.children,
    this.actions,
    this.onRefresh,
    this.onEnd,
    this.controller,
    this.bottom,
    this.spacing = 24,
  });

  final String? title;
  final List<Widget> children;
  final List<Widget>? actions;
  final Future<void> Function()? onRefresh;
  final Future<void> Function()? onEnd;
  final ScrollController? controller;
  final Widget? bottom;
  final double spacing;

  @override
  Widget build(BuildContext context) {
    final list = onEnd == null
        ? SingleChildScrollView(
            controller: controller,
            physics: const AlwaysScrollableScrollPhysics(),
            padding: _padding(context),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: spacing,
              children: children,
            ),
          )
        : NotificationListener<Notification>(
            onNotification: _checkEnd,
            child: ListView.separated(
              controller: controller,
              physics: const AlwaysScrollableScrollPhysics(),
              padding: _padding(context),
              itemCount: children.length,
              separatorBuilder: (_, _) => SizedBox(height: spacing),
              itemBuilder: (_, i) => children[i],
            ),
          );

    return Scaffold(
      appBar: AppBar(title: title == null ? null : Text(title!), actions: actions),
      body: SafeArea(
        top: false,
        child: onRefresh == null ? list : RefreshIndicator(onRefresh: onRefresh!, child: list),
      ),
      bottomNavigationBar: bottom,
    );
  }

  bool _checkEnd(Notification notification) {
    final metrics = switch (notification) {
      ScrollUpdateNotification(:final metrics) || ScrollMetricsNotification(:final metrics) => metrics,
      _ => null,
    };

    if (metrics != null && metrics.axis == Axis.vertical && metrics.extentAfter < 600) {
      onEnd!();
    }

    return false;
  }

  static EdgeInsets _padding(BuildContext context) {
    final side = ((MediaQuery.sizeOf(context).width - _contentWidth) / 2).clamp(20.0, double.infinity);

    return EdgeInsets.fromLTRB(side, 8, side, 32);
  }
}

/// Menampilkan data yang dimuat: tunggu, gagal dengan tombol coba lagi, atau isinya.
class AsyncPage<T> extends StatelessWidget {
  const AsyncPage({super.key, this.title, required this.value, required this.onRetry, required this.builder});

  final String? title;
  final AsyncValue<T> value;
  final VoidCallback onRetry;
  final Widget Function(T data) builder;

  @override
  Widget build(BuildContext context) {
    // Data lama tetap tampil selagi dimuat ulang.
    if (value.hasValue) {
      return builder(value.requireValue);
    }

    return Scaffold(
      appBar: AppBar(title: title == null ? null : Text(title!)),
      body: Center(
        child: value.hasError
            ? FailureView(error: value.error!, onRetry: onRetry)
            : const CircularProgressIndicator(),
      ),
    );
  }
}

class FailureView extends StatelessWidget {
  const FailureView({super.key, required this.error, required this.onRetry});

  final Object error;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    final needsPlan = error is ApiFailure && (error as ApiFailure).needsPlan;

    return Padding(
      padding: const EdgeInsets.all(32),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        spacing: 16,
        children: [
          Text(failureText(context, error), textAlign: TextAlign.center),
          if (needsPlan)
            FilledButton(
              onPressed: () => context.push('/profile/subscription'),
              child: Text(context.t('See plans')),
            )
          else
            OutlinedButton(onPressed: onRetry, child: Text(context.t('Try again'))),
        ],
      ),
    );
  }
}

String failureText(BuildContext context, Object error) => switch (error) {
  OfflineFailure() => context.t('No connection. Check your internet and try again.'),
  ApiFailure(:final message) when message.isNotEmpty => message,
  _ => context.t('Something went wrong. Please try again.'),
};

void showMessage(BuildContext context, String text, {SnackBarAction? action}) {
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(content: Text(text), action: action, persist: false));
}

void showFailure(BuildContext context, Object error) {
  showMessage(
    context,
    failureText(context, error),
    action: error is ApiFailure && error.needsPlan
        ? SnackBarAction(
            label: context.t('See plans'),
            onPressed: () => context.push('/profile/subscription'),
          )
        : null,
  );
}

/// Tombol yang tidak bisa ditekan dua kali selama pekerjaannya berjalan. Kegagalan ditampilkan sebagai pesan.
class ActionButton extends StatefulWidget {
  const ActionButton({
    super.key,
    required this.label,
    required this.onPressed,
    this.icon,
    this.style = ActionStyle.filled,
  });

  final String label;
  final Future<void> Function()? onPressed;
  final IconData? icon;
  final ActionStyle style;

  @override
  State<ActionButton> createState() => _ActionButtonState();
}

enum ActionStyle { filled, outlined, text, destructive }

class _ActionButtonState extends State<ActionButton> {
  bool _isBusy = false;

  Future<void> _run() async {
    setState(() => _isBusy = true);

    try {
      await widget.onPressed!();
    } on Failure catch (error) {
      if (mounted) {
        showFailure(context, error);
      }
    } finally {
      if (mounted) {
        setState(() => _isBusy = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final onPressed = _isBusy || widget.onPressed == null ? null : _run;
    final icon = _isBusy
        ? const SizedBox.square(dimension: 18, child: CircularProgressIndicator(strokeWidth: 2))
        : widget.icon == null
        ? null
        : Icon(widget.icon, size: 20);
    final label = Text(widget.label, textAlign: TextAlign.center);

    return switch (widget.style) {
      ActionStyle.filled => FilledButton.icon(onPressed: onPressed, icon: icon, label: label),
      ActionStyle.outlined => OutlinedButton.icon(onPressed: onPressed, icon: icon, label: label),
      ActionStyle.text => TextButton.icon(onPressed: onPressed, icon: icon, label: label),
      ActionStyle.destructive => FilledButton.icon(
        onPressed: onPressed,
        icon: icon,
        label: label,
        style: FilledButton.styleFrom(
          backgroundColor: context.colors.error,
          foregroundColor: context.colors.onError,
        ),
      ),
    };
  }
}

/// Bidang berwarna untuk hal utama di sebuah halaman.
class Panel extends StatelessWidget {
  const Panel({super.key, required this.child, this.padding = const EdgeInsets.all(20)});

  final Widget child;
  final EdgeInsets padding;

  @override
  Widget build(BuildContext context) => Material(
    color: context.colors.primaryContainer,
    borderRadius: BorderRadius.circular(16),
    child: DefaultTextStyle.merge(
      style: TextStyle(color: context.colors.onPrimaryContainer),
      child: Padding(padding: padding, child: child),
    ),
  );
}

/// Baris-baris dalam satu bingkai.
class LinkGroup extends StatelessWidget {
  const LinkGroup({super.key, required this.children});

  final List<Widget> children;

  @override
  Widget build(BuildContext context) => Material(
    type: MaterialType.transparency,
    shape: RoundedRectangleBorder(
      borderRadius: BorderRadius.circular(12),
      side: BorderSide(color: context.colors.outlineVariant),
    ),
    clipBehavior: Clip.antiAlias,
    child: Column(
      children: [
        for (final (i, child) in children.indexed) ...[if (i > 0) const Divider(), child],
      ],
    ),
  );
}

/// Nama dan nilainya dalam satu bingkai. Nilai turun ke baris berikutnya jika hurufnya besar.
class FactList extends StatelessWidget {
  const FactList(this.facts, {super.key});

  final List<(String label, String value)> facts;

  @override
  Widget build(BuildContext context) => LinkGroup(
    children: [
      for (final (label, value) in facts)
        MergeSemantics(
          child: Container(
            width: double.infinity,
            constraints: const BoxConstraints(minHeight: 48),
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            alignment: Alignment.centerLeft,
            child: SizedBox(
              width: double.infinity,
              child: Wrap(
                alignment: WrapAlignment.spaceBetween,
                crossAxisAlignment: WrapCrossAlignment.center,
                spacing: 16,
                children: [
                  Text(label),
                  Text(value, style: context.texts.titleMedium),
                ],
              ),
            ),
          ),
        ),
    ],
  );
}

class Section extends StatelessWidget {
  const Section({super.key, required this.title, required this.child, this.trailing});

  final String title;
  final Widget child;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    spacing: 12,
    children: [
      Row(
        children: [
          Expanded(
            child: Semantics(
              header: true,
              child: Text(title, style: context.texts.titleMedium?.copyWith(fontWeight: FontWeight.w600)),
            ),
          ),
          ?trailing,
        ],
      ),
      child,
    ],
  );
}

class Muted extends StatelessWidget {
  const Muted(this.text, {super.key, this.style});

  final String text;
  final TextStyle? style;

  @override
  Widget build(BuildContext context) =>
      Text(text, style: (style ?? context.texts.bodyMedium)?.copyWith(color: context.words.muted));
}

class PercentBar extends StatelessWidget {
  const PercentBar({super.key, required this.percent, required this.label});

  final int percent;
  final String label;

  @override
  Widget build(BuildContext context) => Semantics(
    label: label,
    value: '$percent%',
    excludeSemantics: true,
    child: LinearProgressIndicator(
      value: percent / 100,
      minHeight: 8,
      borderRadius: BorderRadius.circular(4),
      backgroundColor: context.colors.surfaceContainerHighest,
    ),
  );
}

/// Meminta kepastian sebelum tindakan yang tidak bisa dibatalkan.
Future<bool> confirm(
  BuildContext context, {
  required String title,
  required String text,
  required String action,
}) async =>
    await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(title),
        content: Text(text),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: Text(context.t('Cancel'))),
          FilledButton(
            style: FilledButton.styleFrom(
              backgroundColor: context.colors.error,
              foregroundColor: context.colors.onError,
            ),
            onPressed: () => Navigator.pop(context, true),
            child: Text(action),
          ),
        ],
      ),
    ) ??
    false;
