import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../../app/l10n.dart';
import '../../../app/theme.dart';
import '../../../core/widgets/mascot.dart';
import '../../../core/widgets/press.dart';
import '../data/course.dart';

/// Enam level sebagai anak tangga. Maskotnya melompat ke level yang dipilih.
class LevelStairs extends StatelessWidget {
  const LevelStairs({super.key, required this.levels, required this.selected, required this.onSelected});

  final List<Level> levels;
  final String selected;
  final ValueChanged<String> onSelected;

  static const _mascot = 58.0;
  static const _gap = 6.0;

  static double _heightOf(int index) => 54 + index * 13;

  @override
  Widget build(BuildContext context) {
    final position = levels.indexWhere((level) => level.code == selected).clamp(0, levels.length - 1);

    return LayoutBuilder(
      builder: (context, box) {
        final width = (box.maxWidth - _gap * (levels.length - 1)) / levels.length;

        return SizedBox(
          height: _heightOf(levels.length - 1) + _mascot,
          child: Stack(
            clipBehavior: Clip.none,
            children: [
              Positioned.fill(
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  spacing: _gap,
                  children: [
                    for (final (i, level) in levels.indexed)
                      Expanded(
                        child: SizedBox(
                          height: _heightOf(i),
                          child: Semantics(
                            button: true,
                            selected: i == position,
                            label: context.t('Level :level', {
                              'level': [level.code, level.name].join(', '),
                            }),
                            excludeSemantics: true,
                            onTap: () => onSelected(level.code),
                            child: PressCard(
                              color: i == position ? ink : Colors.white,
                              padding: EdgeInsets.zero,
                              radius: 14,
                              onTap: () {
                                HapticFeedback.selectionClick();
                                onSelected(level.code);
                              },
                              child: Center(
                                child: MediaQuery.withNoTextScaling(
                                  child: Text(
                                    level.code,
                                    style: context.texts.titleMedium?.copyWith(
                                      color: i == position ? Colors.white : ink,
                                    ),
                                  ),
                                ),
                              ),
                            ),
                          ),
                        ),
                      ),
                  ],
                ),
              ),
              AnimatedPositioned(
                duration: Duration(milliseconds: context.hasMotion ? 420 : 0),
                curve: Curves.easeOutBack,
                left: position * (width + _gap) + (width - _mascot) / 2,
                bottom: _heightOf(position) - 6,
                child: const Mascot(size: _mascot),
              ),
            ],
          ),
        );
      },
    );
  }
}
