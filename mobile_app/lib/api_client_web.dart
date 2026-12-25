// ignore: avoid_web_libraries_in_flutter
import 'dart:html' as html;
import 'dart:convert';

Future<Map<String, dynamic>> platformRequest(
  String method,
  String url,
  String? token,
  Map<String, dynamic>? body,
) async {
  try {
    final headers = <String, String>{
      'Content-Type': 'application/json; charset=utf-8',
    };
    if (token != null && token.isNotEmpty) {
      headers['Authorization'] = 'Bearer $token';
    }
    final req = await html.HttpRequest.request(
      url,
      method: method,
      requestHeaders: headers,
      sendData: body != null ? jsonEncode(body) : null,
    );
    final decoded = jsonDecode(req.responseText ?? '');
    if (decoded is Map<String, dynamic>) {
      return decoded;
    }
    return {'ok': false, 'error': 'Unexpected server response'};
  } catch (e) {
    return {'ok': false, 'error': 'Network error: $e'};
  }
}
