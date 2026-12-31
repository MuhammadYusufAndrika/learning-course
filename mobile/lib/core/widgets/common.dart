import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../app/l10n.dart';
import '../../app/theme.dart';
import '../api/failure.dart';
import 'mascot.dart';
import 'press.dart';

/// Lebar isi dibatasi supaya teks tetap nyaman dibaca di tablet.
const double _contentWidth = 720;
const _bandShape = RoundedRectangleBorder(borderRadius: BorderRadius.vertical(bottom: Radius.circular(28)));

double _sideOf(BuildContext context) =>
    ((MediaQuery.sizeOf(context).width - _contentWidth) / 2).clamp(20.0, double.infinity);

/// Bagian atas halaman yang berwarna, menyambung dengan bilah atas dan ikut tergulir.
class Band extends StatelessWidget {
  const Band({super.key, this.overline, this.heading, this.headingLocale, this.lead, this.mood, this.child});

  final String? overline;
  final String? heading;
  final Locale? headingLocale;
  final String? lead;

  /// Dengan nilai, maskotnya ikut tampil.
  final Mood? mood;
  final Widget? child;

  @override
  Widget build(BuildContext context) {
    final side = _sideOf(context);

    return Material(
      color: context.tone().bright,
      shape: _bandShape,
      child: DefaultTextStyle.merge(
        style: const TextStyle(color: ink),
        child: Padding(
          padding: EdgeInsets.fromLTRB(side, 4, side, 24),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            spacing: 18,
            children: [
              Row(
                spacing: 16,
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      spacing: 6,
                      children: [
                        if (overline != null)
                          Text(overline!, style: context.texts.titleSmall?.copyWith(color: ink)),
                        if (heading != null)
                          Semantics(
                            header: true,
                            child: Text(
                              heading!,
                              locale: headingLocale,
                              style: context.texts.headlineMedium?.copyWith(color: ink),
                            ),
                          ),
                        if (lead != null) Text(lead!, style: context.texts.bodyLarge?.copyWith(color: ink)),
                      ],
                    ),
                  ),
                  if (mood != null) Mascot(mood: mood!, size: 92),
                ],
              ),
              ?child,
            ],
          ),
        ),
      ),
    );
  }
}

/// Halaman dengan isi yang bisa digulir. Dengan [onEnd], isinya dianggap daftar panjang: hanya bagian
/// yang terlihat yang dibuat, dan [onEnd] dipanggil saat ujungnya hampir terlihat.
class PageScaffold extends StatelessWidget {
  const PageScaffold({
    super.key,
    this.title,
    this.band,
    required this.children,
    this.actions,
    this.onRefresh,
    this.onEnd,
    this.controller,
    this.bottom,
    this.spacing = 24,
  });

  final String? title;
  final Band? band;
  final List<Widget> children;
  final List<Widget>? actions;
  final Future<void> Function()? onRefresh;
  final Future<void> Function()? onEnd;
  final ScrollController? controller;
  final Widget? bottom;
  final double spacing;

  @override
  Widget build(BuildContext context) {
    final list = CustomScrollView(
      controller: controller,
      physics: const AlwaysScrollableScrollPhysics(),
      slivers: [
        if (band != null) SliverToBoxAdapter(child: band),
        SliverPadding(
          padding: EdgeInsets.fromLTRB(_sideOf(context), 24, _sideOf(context), 40),
          sliver: onEnd == null
              ? SliverToBoxAdapter(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    spacing: spacing,
                    children: children,
                  ),
                )
              : SliverList.separated(
                  itemCount: children.length,
                  separatorBuilder: (_, _) => SizedBox(height: spacing),
                  itemBuilder: (_, i) => children[i],
                ),
        ),
      ],
    );
    final body = onEnd == null
        ? list
        : NotificationListener<Notification>(onNotification: _checkEnd, child: list);

    return Scaffold(
      appBar: _bar(context, title, actions: actions, hasBand: band != null),
      body: SafeArea(
        top: false,
        child: onRefresh == null ? body : RefreshIndicator(onRefresh: onRefresh!, child: body),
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
}

/// Bilah atas. Tanpa bidang berwarna di bawahnya, tepi bawahnya sendiri yang membulat.
AppBar _bar(BuildContext context, String? title, {List<Widget>? actions, bool hasBand = false}) => AppBar(
  title: title == null ? null : Text(title),
  // Setelah tombol kembali, judul cukup berjarak sedikit.
  titleSpacing: ModalRoute.of(context)?.impliesAppBarDismissal ?? false ? 4 : null,
  actions: actions,
  actionsPadding: const EdgeInsets.only(right: 8),
  shape: hasBand ? null : _bandShape,
);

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
      appBar: _bar(context, title),
      body: Center(
        child: value.hasError
            ? SingleChildScrollView(
                child: FailureView(error: value.error!, onRetry: onRetry),
              )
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
        spacing: 20,
        children: [
          Mascot(mood: needsPlan ? Mood.think : Mood.oops, size: 112),
          Text(failureText(context, error), textAlign: TextAlign.center, style: context.texts.bodyLarge),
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

/// Belum ada isinya, dengan langkah berikutnya jika ada.
class EmptyNote extends StatelessWidget {
  const EmptyNote(this.text, {super.key, this.action, this.onAction});

  final String text;
  final String? action;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) => Panel(
    child: Row(
      spacing: 16,
      children: [
        const Mascot(mood: Mood.think, size: 64),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(text),
              if (action != null)
                TextButton(
                  style: TextButton.styleFrom(padding: EdgeInsets.zero),
                  onPressed: onAction,
                  child: Text(action!),
                ),
            ],
          ),
        ),
      ],
    ),
  );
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

enum ActionStyle { filled, outlined, text, destructive, onTone }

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
      ActionStyle.onTone => FilledButton.icon(
        onPressed: onPressed,
        icon: icon,
        label: label,
        style: AppTheme.onTone,
      ),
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

/// Bidang berwarna untuk hal utama di sebuah halaman. Warnanya mengikuti bagian aplikasi, kecuali disebut.
class Panel extends StatelessWidget {
  const Panel({
    super.key,
    required this.child,
    this.padding = const EdgeInsets.all(20),
    this.tone,
    this.isBright = false,
  });

  final Widget child;
  final EdgeInsets padding;
  final Tone? tone;
  final bool isBright;

  @override
  Widget build(BuildContext context) {
    final colors = context.tone(tone);

    return Material(
      color: isBright ? colors.bright : colors.soft,
      borderRadius: BorderRadius.circular(24),
      child: DefaultTextStyle.merge(
        style: TextStyle(color: isBright ? ink : context.colors.onSurface),
        child: Padding(padding: padding, child: child),
      ),
    );
  }
}

/// Baris-baris dalam satu bingkai.
class LinkGroup extends StatelessWidget {
  const LinkGroup({super.key, required this.children});

  final List<Widget> children;

  @override
  Widget build(BuildContext context) => Material(
    color: context.colors.surfaceContainerLow,
    shape: RoundedRectangleBorder(
      borderRadius: BorderRadius.circular(20),
      side: BorderSide(color: context.colors.outlineVariant, width: 2),
    ),
    clipBehavior: Clip.antiAlias,
    child: Padding(
      padding: const EdgeInsets.all(2),
      child: Column(
        children: [
          for (final (i, child) in children.indexed) ...[if (i > 0) const Divider(), child],
        ],
      ),
    ),
  );
}

/// Angka, huruf, atau ikon dalam kotak kecil berwarna.
class ToneBadge extends StatelessWidget {
  const ToneBadge({
    super.key,
    this.text,
    this.icon,
    this.tone,
    this.isSoft = false,
    this.size = 44,
    this.label,
  });

  final String? text;
  final IconData? icon;
  final Tone? tone;
  final bool isSoft;
  final double size;

  /// Untuk pembaca layar, jika ikonnya menyampaikan sesuatu.
  final String? label;

  @override
  Widget build(BuildContext context) {
    final colors = context.tone(tone);
    final color = isSoft ? colors.strong : ink;

    return SizedBox(
      // Tulisan yang panjang melebarkan kotaknya.
      width: (text?.length ?? 0) > 2 ? null : size,
      height: size,
      child: DecoratedBox(
        decoration: BoxDecoration(
          color: isSoft ? colors.soft : colors.bright,
          borderRadius: BorderRadius.circular(size * 0.32),
        ),
        child: Center(
          widthFactor: 1,
          child: icon != null
              ? Icon(icon, color: color, size: size * 0.55, semanticLabel: label)
              : Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 8),
                  child: MediaQuery.withNoTextScaling(
                    child: Text(
                      text ?? '',
                      maxLines: 1,
                      softWrap: false,
                      style: context.texts.titleLarge?.copyWith(color: color, fontSize: size * 0.42),
                    ),
                  ),
                ),
        ),
      ),
    );
  }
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
            constraints: const BoxConstraints(minHeight: 52),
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
  const Section({super.key, required this.title, required this.child, this.trailing, this.lead});

  final String title;
  final String? lead;
  final Widget child;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    spacing: 12,
    children: [
      Row(
        spacing: 8,
        children: [
          Expanded(
            child: Semantics(header: true, child: Text(title, style: context.texts.titleLarge)),
          ),
          ?trailing,
        ],
      ),
      if (lead != null) Muted(lead!),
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
      Text(text, style: (style ?? context.texts.bodyMedium)?.copyWith(color: context.muted));
}

/// Batang kemajuan yang mengisi pelan saat nilainya berubah.
class PercentBar extends StatelessWidget {
  const PercentBar({super.key, required this.percent, required this.label, this.tone, this.isOnBand = false});

  final int percent;
  final String label;
  final Tone? tone;

  /// Di atas bidang berwarna cerah, isinya gelap.
  final bool isOnBand;

  @override
  Widget build(BuildContext context) {
    final colors = context.tone(tone);

    return Semantics(
      label: label,
      value: '$percent%',
      excludeSemantics: true,
      child: TweenAnimationBuilder(
        tween: Tween<double>(begin: 0, end: percent.clamp(0, 100) / 100),
        duration: Duration(milliseconds: context.hasMotion ? 700 : 0),
        curve: Curves.easeOutCubic,
        builder: (context, value, _) => LinearProgressIndicator(
          value: value,
          minHeight: 14,
          borderRadius: BorderRadius.circular(7),
          color: isOnBand ? ink : Color.lerp(colors.bright, colors.strong, 0.35),
          backgroundColor: isOnBand ? Colors.white.withValues(alpha: 0.65) : colors.soft,
        ),
      ),
    );
  }
}

/// Meminta kepastian sebelum tindakan yang tidak bisa dibatalkan.
Future<bool> confirm(
  BuildContext context, {
  required String title,
  required String text,
  required String action,
  String? cancel,
  bool isDestructive = true,
}) async =>
    await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(title),
        content: Text(text),
        actionsOverflowButtonSpacing: 8,
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: Text(cancel ?? context.t('Cancel')),
          ),
          FilledButton(
            style: isDestructive
                ? FilledButton.styleFrom(
                    backgroundColor: context.colors.error,
                    foregroundColor: context.colors.onError,
                  )
                : null,
            onPressed: () => Navigator.pop(context, true),
            child: Text(action),
          ),
        ],
      ),
    ) ??
    false;

/// Kartu menuju halaman lain, dengan tanda di kiri.
class LinkCard extends StatelessWidget {
  const LinkCard({
    super.key,
    required this.title,
    this.detail,
    this.leading,
    this.trailing,
    required this.onTap,
    this.isSelected = false,
    this.child,
  });

  final String title;
  final String? detail;
  final Widget? leading;
  final Widget? trailing;
  final VoidCallback onTap;
  final bool isSelected;

  /// Isi tambahan di bawah judulnya.
  final Widget? child;

  @override
  Widget build(BuildContext context) => PressCard(
    onTap: onTap,
    isSelected: isSelected,
    line: isSelected ? context.colors.onSurface : null,
    padding: const EdgeInsets.fromLTRB(14, 12, 14, 12),
    child: Row(
      spacing: 14,
      children: [
        ?leading,
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            spacing: 2,
            children: [
              Text(title, style: context.texts.titleMedium),
              if (detail != null && detail!.isNotEmpty) Muted(detail!, style: context.texts.bodySmall),
              ?child,
            ],
          ),
        ),
        trailing ?? Icon(Icons.chevron_right, color: context.muted),
      ],
    ),
  );
}
