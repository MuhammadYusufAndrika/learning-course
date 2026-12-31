import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/json.dart';
import '../../../core/providers.dart';
import '../../subscription/data/subscription.dart';
import 'conversation.dart';

class ConversationRepository {
  const ConversationRepository(this._api);

  final ApiClient _api;

  Future<List<Tutor>> tutors() async => listOf((await _api.get('ai/tutors'))['data'], Tutor.fromJson);

  Future<List<Scenario>> scenarios() async =>
      listOf((await _api.get('ai/scenarios'))['data'], Scenario.fromJson);

  /// Sisa kuota, dan id percakapan yang masih terbuka jika ada.
  Future<({Quota quota, String? runningId})> quota() async {
    final data = _data(await _api.get('ai/quota'));

    return (quota: Quota.fromJson(data), runningId: data['running_session_id'] as String?);
  }

  Future<Consent> consent() async => _consent(await _api.get('ai/consent'));

  Future<Consent> saveConsent(Consent consent) async =>
      _consent(await _api.put('ai/consent', {'voice': consent.voice, 'transcript': consent.transcript}));

  Future<Paged<Conversation>> history({String? cursor}) async =>
      Paged.fromBody(await _api.get('ai/sessions', query: {'cursor': cursor}), Conversation.fromJson);

  Future<Conversation> create({
    required String tutorId,
    required String level,
    required String mode,
    String? scenarioId,
  }) async => Conversation.fromJson(
    _data(
      await _api.post('ai/sessions', {
        'tutor_id': tutorId,
        'level': level,
        'mode': mode,
        'scenario_id': scenarioId,
      }),
    ),
  );

  Future<Conversation> conversation(String id) async =>
      Conversation.fromJson(_data(await _api.get('ai/sessions/$id')));

  Future<void> delete(String id) => _api.delete('ai/sessions/$id');

  /// Menahan kuota dan menyambungkan suara lewat server.
  Future<({String answer, int maxSeconds})> connect(String id, String offer) async {
    final data = _data(await _api.post('ai/sessions/$id/initialize', {'sdp_offer': offer}));

    return (answer: data['sdp_answer'] as String, maxSeconds: data['max_seconds'] as int);
  }

  /// Transcript sejauh ini, sekaligus tanda bahwa perangkat masih tersambung. Mengembalikan status di server.
  Future<String> report(String id, List<Line> lines) async =>
      _data(await _api.put('ai/sessions/$id/transcript', {'messages': _lines(lines)}))['status'] as String;

  Future<Conversation> complete(
    String id, {
    List<Line> lines = const [],
    bool connectionFailed = false,
  }) async => Conversation.fromJson(
    _data(
      await _api.post('ai/sessions/$id/complete', {
        'messages': _lines(lines),
        'connection_failed': connectionFailed,
      }),
    ),
  );

  Future<void> retryEvaluation(String id) => _api.post('ai/sessions/$id/evaluation');

  List<Json> _lines(List<Line> lines) => [for (final line in lines) line.toJson()];

  Json _data(Json body) => Json.from(body['data'] as Map);

  Consent _consent(Json body) {
    final data = _data(body);

    return (voice: data['voice'] as bool, transcript: data['transcript'] as bool);
  }
}

final conversationRepositoryProvider = Provider((ref) => ConversationRepository(ref.watch(apiProvider)));
