import 'api_client_io.dart' if (dart.library.html) 'api_client_web.dart';

class ApiClient {
  static String baseUrl = const String.fromEnvironment(
    'DEVASENA_API_BASE',
    defaultValue: 'https://devasena.fusionengine.in/api/v1',
  );
  static String? token;

  static Future<Map<String, dynamic>> get(String path) async {
    return platformRequest('GET', '$baseUrl/$path', token, null);
  }

  static Future<Map<String, dynamic>> post(String path, Map<String, dynamic> body) async {
    return platformRequest('POST', '$baseUrl/$path', token, body);
  }
}
