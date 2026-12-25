import 'package:flutter/services.dart';

class NativeLauncher {
  static const _ch = MethodChannel('devasena/launcher');
  static Future<bool> openUrl(String url) async {
    try {
      final res = await _ch.invokeMethod<bool>('openUrl', {'url': url});
      return res ?? false;
    } catch (_) {
      return false;
    }
  }
}
