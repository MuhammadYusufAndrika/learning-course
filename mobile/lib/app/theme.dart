import 'package:flutter/material.dart';

/// Warna di luar [ColorScheme]: gender kata, dan teks sekunder. Nilainya sama dengan website.
@immutable
class AppColors extends ThemeExtension<AppColors> {
  const AppColors({required this.der, required this.die, required this.das, required this.muted});

  final Color der;
  final Color die;
  final Color das;
  final Color muted;

  Color get success => das;

  Color? article(String? article) => switch (article) {
    'der' => der,
    'die' => die,
    'das' => das,
    _ => null,
  };

  @override
  AppColors copyWith() => this;

  @override
  AppColors lerp(AppColors? other, double t) => other == null || t < 0.5 ? this : other;
}

extension AppThemeContext on BuildContext {
  ColorScheme get colors => Theme.of(this).colorScheme;

  TextTheme get texts => Theme.of(this).textTheme;

  AppColors get words => Theme.of(this).extension<AppColors>()!;
}

abstract final class AppTheme {
  static final ThemeData light = _build(
    const ColorScheme.light(
      primary: Color(0xFF005B63),
      onPrimary: Color(0xFFFAFAFA),
      primaryContainer: Color(0xFFD8F5F6),
      onPrimaryContainer: Color(0xFF02353A),
      secondary: Color(0xFF005B63),
      onSecondary: Color(0xFFFAFAFA),
      secondaryContainer: Color(0xFFD8F5F6),
      onSecondaryContainer: Color(0xFF02353A),
      error: Color(0xFFBE2038),
      onError: Color(0xFFFFFFFF),
      surface: Color(0xFFFFFFFF),
      onSurface: Color(0xFF0F1D20),
      onSurfaceVariant: Color(0xFF5F6B6D),
      surfaceContainerLowest: Color(0xFFFFFFFF),
      surfaceContainerLow: Color(0xFFF6F8F8),
      surfaceContainer: Color(0xFFF2F5F5),
      surfaceContainerHigh: Color(0xFFEDF1F1),
      surfaceContainerHighest: Color(0xFFE7ECEC),
      outline: Color(0xFF8A9698),
      outlineVariant: Color(0xFFE1E6E6),
    ),
    const AppColors(
      der: Color(0xFF005BB5),
      die: Color(0xFFBE2038),
      das: Color(0xFF197037),
      muted: Color(0xFF5F6B6D),
    ),
  );

  static final ThemeData dark = _build(
    const ColorScheme.dark(
      primary: Color(0xFF71D0D5),
      onPrimary: Color(0xFF031A1E),
      primaryContainer: Color(0xFF183032),
      onPrimaryContainer: Color(0xFFFAFAFA),
      secondary: Color(0xFF71D0D5),
      onSecondary: Color(0xFF031A1E),
      secondaryContainer: Color(0xFF183032),
      onSecondaryContainer: Color(0xFFFAFAFA),
      error: Color(0xFFFD8A8C),
      onError: Color(0xFF3A0509),
      surface: Color(0xFF0C1315),
      onSurface: Color(0xFFFAFAFA),
      onSurfaceVariant: Color(0xFFA9B3B5),
      surfaceContainerLowest: Color(0xFF080D0F),
      surfaceContainerLow: Color(0xFF111A1C),
      surfaceContainer: Color(0xFF141E20),
      surfaceContainerHigh: Color(0xFF1A2527),
      surfaceContainerHighest: Color(0xFF212D30),
      outline: Color(0xFF75838A),
      outlineVariant: Color(0xFF263033),
    ),
    const AppColors(
      der: Color(0xFF80BDFB),
      die: Color(0xFFFD8A8C),
      das: Color(0xFF7CD591),
      muted: Color(0xFFA9B3B5),
    ),
  );

  static ThemeData _build(ColorScheme colors, AppColors words) {
    final shape = RoundedRectangleBorder(borderRadius: BorderRadius.circular(10));
    const buttonSize = Size(64, 48);

    return ThemeData(
      colorScheme: colors,
      extensions: [words],
      scaffoldBackgroundColor: colors.surface,
      appBarTheme: AppBarTheme(
        backgroundColor: colors.surface,
        scrolledUnderElevation: 0,
        centerTitle: false,
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(minimumSize: buttonSize, shape: shape),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          minimumSize: buttonSize,
          shape: shape,
          side: BorderSide(color: colors.outlineVariant),
        ),
      ),
      textButtonTheme: TextButtonThemeData(style: TextButton.styleFrom(shape: shape)),
      inputDecorationTheme: InputDecorationTheme(
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: BorderSide(color: colors.outline),
        ),
      ),
      chipTheme: ChipThemeData(
        labelStyle: TextStyle(color: colors.onSurface, fontWeight: FontWeight.w500),
      ),
      dividerTheme: DividerThemeData(color: colors.outlineVariant, space: 1),
      navigationBarTheme: NavigationBarThemeData(
        backgroundColor: colors.surface,
        indicatorColor: colors.primaryContainer,
      ),
      snackBarTheme: const SnackBarThemeData(behavior: SnackBarBehavior.floating),
    );
  }
}
