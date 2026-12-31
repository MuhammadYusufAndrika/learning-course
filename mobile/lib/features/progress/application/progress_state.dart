import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/json.dart';
import '../../../core/providers.dart';
import '../../learning/application/learning_state.dart';
import '../data/progress.dart';

final progressProvider = FutureProvider.autoDispose<Progress>((ref) async {
  ref.watch(studyVersionProvider);
  final api = ref.watch(apiProvider);
  final [progress, achievements] = await Future.wait([
    api.getSaved('learning/progress'),
    api.getSaved('achievements'),
  ]);

  return Progress.fromJson(Json.from(progress['data'] as Map), Json.from(achievements['data'] as Map));
});

/// Rentang yang dipilih siswa. Null berarti pilihan server.
class AnalyticsRange extends Notifier<int?> {
  @override
  int? build() => null;

  void choose(int days) => state = days;
}

final analyticsRangeProvider = NotifierProvider.autoDispose<AnalyticsRange, int?>(AnalyticsRange.new);

final analyticsProvider = FutureProvider.autoDispose<Analytics>((ref) async {
  ref.watch(studyVersionProvider);
  final days = ref.watch(analyticsRangeProvider);
  final body = await ref.watch(apiProvider).getSaved(['learning/analytics', ?days].join('?days='));

  return Analytics.fromJson(Json.from(body['data'] as Map));
});
