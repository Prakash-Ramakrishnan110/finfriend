// ignore: avoid_web_libraries_in_flutter
import 'dart:html' as html;

class NativeLauncher {
  static Future<bool> openUrl(String url) async {
    try {
      if (url.startsWith('tel:') || url.startsWith('mailto:')) {
        html.window.location.href = url;
      } else {
        html.window.open(url, '_blank');
      }
      return true;
    } catch (_) {
      return false;
    }
  }
}
