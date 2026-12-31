import 'dart:convert';
import 'dart:io';

import 'package:crypto/crypto.dart';
import 'package:path_provider/path_provider.dart';

import '../json.dart';

/// Salinan jawaban server untuk dibaca tanpa koneksi, misalnya lesson yang sudah pernah dibuka.
abstract interface class ResponseCache {
  Future<Json?> read(String key);

  Future<void> write(String key, Json body);

  Future<void> clear();
}

class FileResponseCache implements ResponseCache {
  Future<Directory> get _folder async =>
      Directory('${(await getApplicationSupportDirectory()).path}/responses');

  Future<File> _file(String key) async =>
      File('${(await _folder).path}/${sha256.convert(utf8.encode(key))}.json');

  @override
  Future<Json?> read(String key) async {
    try {
      return Json.from(jsonDecode(await (await _file(key)).readAsString()) as Map);
    } on Exception {
      // Belum pernah disimpan, atau berkasnya rusak.
      return null;
    }
  }

  @override
  Future<void> write(String key, Json body) async {
    try {
      final file = await _file(key);
      await file.parent.create(recursive: true);
      await file.writeAsString(jsonEncode(body));
    } on FileSystemException {
      // Penyimpanan penuh tidak boleh menghalangi halaman yang sudah termuat.
    }
  }

  @override
  Future<void> clear() async {
    final folder = await _folder;

    if (await folder.exists()) {
      await folder.delete(recursive: true);
    }
  }
}
