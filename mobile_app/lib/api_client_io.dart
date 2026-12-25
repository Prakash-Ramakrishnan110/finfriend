import 'dart:convert';
import 'dart:io';

Future<Map<String, dynamic>> platformRequest(
  String method,
  String url,
  String? token,
  Map<String, dynamic>? body,
) async {
  final client = HttpClient()..connectionTimeout = const Duration(seconds: 12);
  try {
    final uri = Uri.parse(url);
    final req = await client.openUrl(method, uri);
    req.headers.set('Content-Type', 'application/json; charset=utf-8');
    if (token != null && token.isNotEmpty) {
      req.headers.set('Authorization', 'Bearer $token');
    }
    if (body != null) {
      req.write(jsonEncode(body));
    }
    final resp = await req.close();
    final raw = await resp.transform(utf8.decoder).join();
    final decoded = jsonDecode(raw);
    if (decoded is Map<String, dynamic>) {
      return decoded;
    }
    return {'ok': false, 'error': 'Unexpected server response'};
  } catch (e) {
    return {'ok': false, 'error': 'Network error: $e'};
  } finally {
    client.close();
  }
}
