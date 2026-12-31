import 'package:flutter/material.dart';

import '../core/widgets/press.dart';

/// Enam warna cerah. Nilainya sama dengan website (`resources/css/app.css`).
enum Tone {
  sky,
  coral,
  mint,
  sun,
  lilac,
  peach;

  /// Warna bergilir untuk daftar yang urutannya tetap.
  static Tone at(int index) => values[index % values.length];

  /// Biru, merah, dan hijau adalah warna artikel yang lazim di kelas bahasa Jerman.
  static Tone? ofArticle(String? article) => switch (article) {
    'der' => sky,
    'die' => coral,
    'das' => mint,
    _ => null,
  };

  static Tone ofLevel(String? code) => switch (code) {
    'A1' => mint,
    'B1' => sun,
    'B2' => peach,
    'C1' => coral,
    'C2' => lilac,
    _ => sky,
  };

  /// Tiap tutor selalu memakai warna yang sama.
  static Tone ofName(String name) =>
      at(name.codeUnits.indexed.fold(0, (sum, item) => sum + (item.$1 + 1) * item.$2));
}

/// Warna untuk bidang besar, untuk bidang lembut, dan untuk tulisan di atas bidang lembut atau putih.
typedef ToneColors = ({Color bright, Color soft, Color strong});

/// Tulisan di atas warna cerah selalu gelap, juga di tampilan gelap.
const Color ink = Color(0xFF1F1B3D);

const _light = <Tone, ToneColors>{
  Tone.sky: (bright: Color(0xFF7CCBFF), soft: Color(0xFFE4F4FF), strong: Color(0xFF0A5FC4)),
  Tone.coral: (bright: Color(0xFFFF9D8F), soft: Color(0xFFFFEBE7), strong: Color(0xFFC72A3C)),
  Tone.mint: (bright: Color(0xFF74E0A4), soft: Color(0xFFE0F9EA), strong: Color(0xFF0B7A45)),
  Tone.sun: (bright: Color(0xFFFFD43B), soft: Color(0xFFFFF5CF), strong: Color(0xFF8F5A00)),
  Tone.lilac: (bright: Color(0xFFC5B0FF), soft: Color(0xFFF0EBFF), strong: Color(0xFF6538D6)),
  Tone.peach: (bright: Color(0xFFFFB45E), soft: Color(0xFFFFEFDB), strong: Color(0xFFA84A00)),
};

const _dark = <Tone, ToneColors>{
  Tone.sky: (bright: Color(0xFF7CCBFF), soft: Color(0xFF16324D), strong: Color(0xFF9AD6FF)),
  Tone.coral: (bright: Color(0xFFFF9D8F), soft: Color(0xFF4A2429), strong: Color(0xFFFFB3A8)),
  Tone.mint: (bright: Color(0xFF74E0A4), soft: Color(0xFF173C2B), strong: Color(0xFF8BE8B4)),
  Tone.sun: (bright: Color(0xFFFFD43B), soft: Color(0xFF3B3316), strong: Color(0xFFFFD965)),
  Tone.lilac: (bright: Color(0xFFC5B0FF), soft: Color(0xFF33285C), strong: Color(0xFFD0C0FF)),
  Tone.peach: (bright: Color(0xFFFFB45E), soft: Color(0xFF452D14), strong: Color(0xFFFFC583)),
};

/// Warna di luar [ColorScheme]: enam warna cerah, dan warna bagian aplikasi yang sedang dibuka.
@immutable
class AppColors extends ThemeExtension<AppColors> {
  const AppColors({required this.tones, required this.muted, this.tone = Tone.sun});

  final Map<Tone, ToneColors> tones;
  final Color muted;
  final Tone tone;

  @override
  AppColors copyWith({Tone? tone}) => AppColors(tones: tones, muted: muted, tone: tone ?? this.tone);

  @override
  AppColors lerp(AppColors? other, double t) => other == null || t < 0.5 ? this : other;
}

extension AppThemeContext on BuildContext {
  ColorScheme get colors => Theme.of(this).colorScheme;

  TextTheme get texts => Theme.of(this).textTheme;

  AppColors get _extra => Theme.of(this).extension<AppColors>()!;

  Color get muted => _extra.muted;

  /// Warna bagian ini, atau warna lain jika disebut.
  ToneColors tone([Tone? tone]) => _extra.tones[tone ?? _extra.tone]!;

  /// Hiasan yang bergerak dilewati jika pengguna mematikan animasi di perangkatnya.
  bool get hasMotion => !MediaQuery.disableAnimationsOf(this);
}

/// Memberi warna pada satu bagian aplikasi.
class ToneScope extends StatelessWidget {
  const ToneScope({super.key, required this.tone, required this.child});

  final Tone tone;
  final Widget child;

  @override
  Widget build(BuildContext context) =>
      Theme(data: AppTheme.of(Theme.of(context).brightness, tone), child: child);
}

abstract final class AppTheme {
  static const _display = 'Gabarito';
  static const _body = 'Figtree';

  static final Map<(Brightness, Tone), ThemeData> _built = {};

  static ThemeData of(Brightness brightness, [Tone tone = Tone.sun]) => _built[(brightness, tone)] ??= _build(
    brightness == Brightness.light ? _lightColors : _darkColors,
    brightness == Brightness.light
        ? AppColors(tones: _light, muted: const Color(0xFF5D5A78), tone: tone)
        : AppColors(tones: _dark, muted: const Color(0xFFA9A5C7), tone: tone),
  );

  static const _lightColors = ColorScheme.light(
    primary: Color(0xFF2F4DF0),
    onPrimary: Color(0xFFFFFFFF),
    primaryContainer: Color(0xFFE8ECFF),
    onPrimaryContainer: ink,
    secondary: Color(0xFF2F4DF0),
    onSecondary: Color(0xFFFFFFFF),
    secondaryContainer: Color(0xFFE8ECFF),
    onSecondaryContainer: ink,
    error: Color(0xFFD42A3F),
    onError: Color(0xFFFFFFFF),
    surface: Color(0xFFFFFFFF),
    onSurface: ink,
    onSurfaceVariant: Color(0xFF5D5A78),
    surfaceContainerLowest: Color(0xFFFFFFFF),
    surfaceContainerLow: Color(0xFFFFFFFF),
    surfaceContainer: Color(0xFFF5F4FB),
    surfaceContainerHigh: Color(0xFFF1F0F9),
    surfaceContainerHighest: Color(0xFFECEAF6),
    outline: Color(0xFFCFCCDF),
    outlineVariant: Color(0xFFE3E1EF),
    surfaceTint: Colors.transparent,
  );

  static const _darkColors = ColorScheme.dark(
    primary: Color(0xFF8EA2FF),
    onPrimary: Color(0xFF17152B),
    primaryContainer: Color(0xFF2F3366),
    onPrimaryContainer: Color(0xFFF4F2FF),
    secondary: Color(0xFF8EA2FF),
    onSecondary: Color(0xFF17152B),
    secondaryContainer: Color(0xFF2F3366),
    onSecondaryContainer: Color(0xFFF4F2FF),
    error: Color(0xFFFFB3A8),
    onError: Color(0xFF3A0509),
    surface: Color(0xFF17152B),
    onSurface: Color(0xFFF4F2FF),
    onSurfaceVariant: Color(0xFFA9A5C7),
    surfaceContainerLowest: Color(0xFF17152B),
    surfaceContainerLow: Color(0xFF211E3A),
    surfaceContainer: Color(0xFF26233F),
    surfaceContainerHigh: Color(0xFF2D2A4A),
    surfaceContainerHighest: Color(0xFF35325A),
    outline: Color(0xFF4B4775),
    outlineVariant: Color(0xFF35325A),
    surfaceTint: Colors.transparent,
  );

  /// Tombol utama di atas bidang berwarna cerah.
  static final ButtonStyle onTone = FilledButton.styleFrom(
    backgroundColor: ink,
    foregroundColor: Colors.white,
  );

  /// Tombol pendamping di atas bidang berwarna cerah.
  static final ButtonStyle paper = FilledButton.styleFrom(
    backgroundColor: Colors.white,
    foregroundColor: ink,
  );

  static TextTheme _texts(ColorScheme colors) {
    TextStyle display(double size, FontWeight weight, [double height = 1.15]) => TextStyle(
      fontFamily: _display,
      fontSize: size,
      fontWeight: weight,
      height: height,
      color: colors.onSurface,
    );
    TextStyle body(double size, [FontWeight weight = FontWeight.w400]) => TextStyle(
      fontFamily: _body,
      fontSize: size,
      fontWeight: weight,
      height: 1.45,
      letterSpacing: 0,
      color: colors.onSurface,
    );

    return TextTheme(
      displayMedium: display(56, FontWeight.w800, 1),
      displaySmall: display(42, FontWeight.w800, 1.05),
      headlineLarge: display(34, FontWeight.w800, 1.1),
      headlineMedium: display(28, FontWeight.w800),
      headlineSmall: display(24, FontWeight.w800),
      titleLarge: display(21, FontWeight.w700, 1.2),
      titleMedium: display(18, FontWeight.w700, 1.25),
      titleSmall: body(16, FontWeight.w600),
      bodyLarge: body(17),
      bodyMedium: body(16),
      bodySmall: body(14),
      labelLarge: display(17, FontWeight.w700, 1.2),
      labelMedium: body(14, FontWeight.w600),
      labelSmall: body(12, FontWeight.w600),
    );
  }

  static ThemeData _build(ColorScheme colors, AppColors extra) {
    final texts = _texts(colors);
    final tone = extra.tones[extra.tone]!;
    const depth = PressBorder.defaultDepth;

    // Isi tombol ikut turun bersama permukaannya saat ditekan.
    final padding = WidgetStateProperty.resolveWith((states) {
      final isDown = states.contains(WidgetState.pressed);

      return EdgeInsets.fromLTRB(20, 11 + (isDown ? depth : 0), 20, 11 + (isDown ? 0 : depth));
    });

    ButtonStyle button({required Color background, required Color text, Color? line}) => ButtonStyle(
      minimumSize: const WidgetStatePropertyAll(Size(64, 56)),
      padding: padding,
      textStyle: WidgetStatePropertyAll(texts.labelLarge),
      elevation: const WidgetStatePropertyAll(0),
      backgroundColor: WidgetStateProperty.resolveWith(
        (states) => states.contains(WidgetState.disabled) ? colors.surfaceContainerHigh : background,
      ),
      foregroundColor: WidgetStateProperty.resolveWith(
        (states) => states.contains(WidgetState.disabled) ? extra.muted : text,
      ),
      iconColor: const WidgetStatePropertyAll(null),
      side: WidgetStateProperty.resolveWith(
        (states) => states.contains(WidgetState.focused)
            ? BorderSide(color: colors.onSurface, width: 2)
            : line == null || states.contains(WidgetState.disabled)
            ? BorderSide.none
            : BorderSide(color: line, width: 2),
      ),
      shape: WidgetStateProperty.resolveWith(
        (states) => PressBorder(
          radius: 16,
          edge: line,
          depth: states.contains(WidgetState.disabled) ? 0 : depth,
          isDown: states.contains(WidgetState.pressed),
        ),
      ),
      animationDuration: const Duration(milliseconds: 80),
    );

    OutlineInputBorder field(Color color) => OutlineInputBorder(
      borderRadius: BorderRadius.circular(16),
      borderSide: BorderSide(color: color, width: 2),
    );

    return ThemeData(
      colorScheme: colors,
      extensions: [extra],
      fontFamily: _body,
      textTheme: texts,
      scaffoldBackgroundColor: colors.surface,
      appBarTheme: AppBarTheme(
        backgroundColor: tone.bright,
        foregroundColor: ink,
        elevation: 0,
        scrolledUnderElevation: 0,
        centerTitle: false,
        titleSpacing: 20,
        titleTextStyle: texts.headlineSmall?.copyWith(color: ink),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: button(background: colors.primary, text: colors.onPrimary),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: button(
          background: colors.surfaceContainerLow,
          text: colors.onSurface,
          line: colors.outlineVariant,
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          foregroundColor: colors.primary,
          minimumSize: const Size(48, 48),
          padding: const EdgeInsets.symmetric(horizontal: 12),
          textStyle: texts.labelLarge?.copyWith(fontSize: 16),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: colors.surfaceContainerLow,
        contentPadding: const EdgeInsets.symmetric(horizontal: 18, vertical: 18),
        border: field(colors.outline),
        enabledBorder: field(colors.outline),
        focusedBorder: field(colors.primary),
        errorBorder: field(colors.error),
        focusedErrorBorder: field(colors.error),
        labelStyle: TextStyle(color: extra.muted),
        hintStyle: TextStyle(color: extra.muted),
      ),
      chipTheme: ChipThemeData(
        showCheckmark: false,
        // Chip hanya membaca warna per keadaan dari warnanya, bukan dari gaya tulisannya.
        labelStyle: texts.titleSmall!.copyWith(
          color: WidgetStateColor.resolveWith(
            (states) => states.contains(WidgetState.selected) ? ink : colors.onSurface,
          ),
        ),
        color: WidgetStateProperty.resolveWith(
          (states) => states.contains(WidgetState.selected) ? tone.bright : colors.surfaceContainerLow,
        ),
        side: WidgetStateBorderSide.resolveWith(
          (states) => BorderSide(
            color: states.contains(WidgetState.selected) ? tone.bright : colors.outlineVariant,
            width: 2,
          ),
        ),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 11),
      ),
      segmentedButtonTheme: SegmentedButtonThemeData(
        style: ButtonStyle(
          minimumSize: const WidgetStatePropertyAll(Size(48, 48)),
          textStyle: WidgetStatePropertyAll(texts.labelLarge?.copyWith(fontSize: 16)),
          side: WidgetStatePropertyAll(BorderSide(color: colors.outlineVariant, width: 2)),
          shape: WidgetStatePropertyAll(RoundedRectangleBorder(borderRadius: BorderRadius.circular(16))),
          backgroundColor: WidgetStateProperty.resolveWith(
            (states) => states.contains(WidgetState.selected) ? tone.bright : colors.surfaceContainerLow,
          ),
          foregroundColor: WidgetStateProperty.resolveWith(
            (states) => states.contains(WidgetState.selected) ? ink : colors.onSurface,
          ),
        ),
      ),
      listTileTheme: ListTileThemeData(
        titleTextStyle: texts.titleSmall,
        subtitleTextStyle: texts.bodySmall?.copyWith(color: extra.muted),
        iconColor: tone.strong,
      ),
      dividerTheme: DividerThemeData(color: colors.outlineVariant, space: 2, thickness: 2),
      progressIndicatorTheme: ProgressIndicatorThemeData(color: tone.strong),
      navigationBarTheme: NavigationBarThemeData(
        backgroundColor: colors.surface,
        indicatorColor: tone.bright,
        elevation: 0,
        iconTheme: WidgetStateProperty.resolveWith(
          (states) => IconThemeData(color: states.contains(WidgetState.selected) ? ink : extra.muted),
        ),
        labelTextStyle: WidgetStateProperty.resolveWith(
          (states) => states.contains(WidgetState.selected)
              ? texts.labelSmall?.copyWith(fontWeight: FontWeight.w700)
              : texts.labelSmall?.copyWith(color: extra.muted),
        ),
      ),
      dialogTheme: DialogThemeData(
        backgroundColor: colors.surfaceContainerLow,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(28)),
        titleTextStyle: texts.headlineSmall,
        contentTextStyle: texts.bodyMedium,
      ),
      snackBarTheme: SnackBarThemeData(
        behavior: SnackBarBehavior.floating,
        backgroundColor: ink,
        contentTextStyle: texts.bodyMedium?.copyWith(color: Colors.white),
        actionTextColor: _light[Tone.sun]!.bright,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      ),
      expansionTileTheme: ExpansionTileThemeData(iconColor: tone.strong, textColor: colors.onSurface),
    );
  }
}
