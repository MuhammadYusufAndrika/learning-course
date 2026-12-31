import 'dart:io';

import 'package:flutter/services.dart';

/// Keterangan perangkat dari kode native.
class DeviceInfo {
  const DeviceInfo({required this.name, this.timezone});

  final String name;
  final String? timezone;

  static const _channel = MethodChannel('german_course/device');

  static String get platform => Platform.isIOS ? 'ios' : 'android';

  static Future<void> openNotificationSettings() => _channel.invokeMethod('openNotificationSettings');

  static Future<DeviceInfo> read() async {
    try {
      final info = await _channel.invokeMapMethod<String, String>('info');

      return DeviceInfo(name: info?['name'] ?? platform, timezone: info?['timezone']);
    } on MissingPluginException {
      return DeviceInfo(name: platform);
    }
  }
}
