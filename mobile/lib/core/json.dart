typedef Json = Map<String, dynamic>;

/// Membaca objek dari jawaban server. PHP mengirim objek kosong sebagai `[]`.
Json objectOf(Object? value) => value is Map ? Json.from(value) : {};

/// Membaca daftar objek dari jawaban server.
List<T> listOf<T>(Object? value, T Function(Json) read) => [
  for (final item in value as List? ?? const []) read(Json.from(item as Map)),
];

List<String> stringsOf(Object? value) => [for (final item in value as List? ?? const []) '$item'];

T? maybe<T>(Object? value, T Function(Json) read) => value is Map ? read(Json.from(value)) : null;

DateTime? dateOf(Object? value) => value is String ? DateTime.parse(value).toLocal() : null;

/// Satu halaman dari daftar panjang.
class Paged<T> {
  const Paged(this.items, this.nextCursor);

  factory Paged.fromBody(Json body, T Function(Json) read) =>
      Paged(listOf(body['data'], read), (body['meta'] as Map?)?['next_cursor'] as String?);

  final List<T> items;
  final String? nextCursor;

  Paged<T> followedBy(Paged<T> next) => Paged([...items, ...next.items], next.nextCursor);
}
