import 'dart:convert';
import 'dart:io';

class ApiClient {
  static String baseUrl = 'https://finfriend.fusionengine.in/api/v1';
  static String? token;

  static Future<Map<String, dynamic>> get(String path) async {
    return _request('GET', path, null);
  }

  static Future<Map<String, dynamic>> post(String path, Map<String, dynamic> body) async {
    return _request('POST', path, body);
  }

  static Future<Map<String, dynamic>> _request(String method, String path, Map<String, dynamic>? body) async {
    final client = HttpClient()..connectionTimeout = const Duration(seconds: 12);
    try {
      final uri = Uri.parse('$baseUrl/$path');
      final req = await client.openUrl(method, uri);
      req.headers.set('Content-Type', 'application/json; charset=utf-8');
      if (token != null && token!.isNotEmpty) {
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
}
