import 'dart:convert';
import 'dart:typed_data';

import 'package:http/http.dart' as http;

import '../config/app_config.dart';
import '../models/parent_models.dart';

class ApiException implements Exception {
  final String message;
  final int? statusCode;

  ApiException(this.message, {this.statusCode});

  @override
  String toString() => message;
}

class ParentApiClient {
  final http.Client _http;
  String _baseUrl;
  String? _token;

  ParentApiClient({
    http.Client? httpClient,
    String? baseUrl,
    String? token,
  })  : _http = httpClient ?? http.Client(),
        _baseUrl = _normalizeBaseUrl(baseUrl ?? AppConfig.defaultApiBaseUrl),
        _token = token;

  String get baseUrl => _baseUrl;
  String? get token => _token;

  void updateConfig({String? baseUrl, String? token}) {
    if (baseUrl != null && baseUrl.trim().isNotEmpty) {
      _baseUrl = _normalizeBaseUrl(baseUrl);
    }
    _token = token;
  }

  static String _normalizeBaseUrl(String raw) {
    var trimmed = raw.trim();
    while (trimmed.endsWith('/')) {
      trimmed = trimmed.substring(0, trimmed.length - 1);
    }
    return trimmed;
  }

  Map<String, String> _headers({bool authenticated = true}) {
    final headers = <String, String>{
      'Accept': 'application/json',
      'Content-Type': 'application/json',
    };
    if (authenticated && _token != null && _token!.isNotEmpty) {
      headers['Authorization'] = 'Bearer $_token';
    }
    return headers;
  }

  Uri _uri(String path) => Uri.parse('$_baseUrl$path');

  Future<AuthSessionPayload> loginVerify({
    required String mobile,
    required String verificationType,
    required String verificationValue,
  }) async {
    final response = await _post('/parent/auth/login-verify', {
      'mobile': mobile,
      'verification_type': verificationType,
      'verification_value': verificationValue,
      'device_name': 'Gyanoday Parent Flutter App',
    }, authenticated: false);

    return AuthSessionPayload.fromJson(
        (response['data'] as Map<String, dynamic>?) ?? const {});
  }

  Future<AuthSessionPayload> loginWithPin({
    required String mobile,
    required String pin,
  }) async {
    final response = await _post('/parent/auth/login', {
      'mobile': mobile,
      'pin': pin,
      'device_name': 'Gyanoday Parent Flutter App',
    }, authenticated: false);

    return AuthSessionPayload.fromJson(
        (response['data'] as Map<String, dynamic>?) ?? const {});
  }

  Future<void> setPin({
    required String pin,
    required String pinConfirmation,
  }) async {
    await _post('/parent/auth/set-pin', {
      'pin': pin,
      'pin_confirmation': pinConfirmation,
    });
  }

  Future<AuthSessionPayload> getMe() async {
    final response = await _get('/parent/me');
    final data = (response['data'] as Map<String, dynamic>?) ?? const {};
    return AuthSessionPayload.fromJson({
      'token': _token ?? '',
      'has_pin': data['has_pin'] == true,
      'parent': data['parent'],
      'children': data['children'],
    });
  }

  Future<void> logout() async {
    try {
      await _post('/parent/auth/logout', {});
    } catch (_) {
      // Clear local session even if server token already expired
    }
  }

  Future<ChildOverviewModel> getChildOverview(int studentId) async {
    final response = await _get('/parent/children/$studentId/overview');
    return ChildOverviewModel.fromJson(
        (response['data'] as Map<String, dynamic>?) ?? const {});
  }

  Future<List<ExamSummaryModel>> getChildProgress(int studentId) async {
    final response = await _get('/parent/children/$studentId/progress');
    final data = (response['data'] as Map<String, dynamic>?) ?? const {};
    final rawExams = data['exams'] is List ? data['exams'] as List : const [];
    return rawExams
        .whereType<Map<String, dynamic>>()
        .map(ExamSummaryModel.fromJson)
        .toList();
  }

  Future<ConsolidatedMarksheetModel> getConsolidatedMarksheet(
      int studentId, int examId) async {
    final response =
        await _get('/parent/children/$studentId/marksheet/$examId?mode=consolidated');
    return ConsolidatedMarksheetModel.fromJson(
        (response['data'] as Map<String, dynamic>?) ?? const {});
  }

  Future<Uint8List> downloadMarksheetPdf(int studentId, int examId) async {
    final res = await _http.get(
      _uri('/parent/children/$studentId/marksheet/$examId/pdf?mode=consolidated'),
      headers: {
        'Accept': 'application/pdf',
        if (_token != null && _token!.isNotEmpty) 'Authorization': 'Bearer $_token',
      },
    );
    if (res.statusCode < 200 || res.statusCode >= 300) {
      throw ApiException('Unable to download marksheet PDF (${res.statusCode})',
          statusCode: res.statusCode);
    }
    return res.bodyBytes;
  }

  Future<SchoolHubModel> getSchoolHub() async {
    final response = await _get('/parent/school-hub');
    return SchoolHubModel.fromJson(
        (response['data'] as Map<String, dynamic>?) ?? const {});
  }

  Future<Map<String, dynamic>> _get(String path) async {
    try {
      final res = await _http.get(_uri(path), headers: _headers());
      return _decodeJson(res);
    } catch (e) {
      if (e is ApiException) rethrow;
      throw ApiException('Network error: Unable to connect to server.');
    }
  }

  Future<Map<String, dynamic>> _post(
    String path,
    Map<String, dynamic> body, {
    bool authenticated = true,
  }) async {
    try {
      final res = await _http.post(
        _uri(path),
        headers: _headers(authenticated: authenticated),
        body: jsonEncode(body),
      );
      return _decodeJson(res);
    } catch (e) {
      if (e is ApiException) rethrow;
      throw ApiException('Network error: Unable to connect to server.');
    }
  }

  Map<String, dynamic> _decodeJson(http.Response res) {
    Map<String, dynamic> body = {};
    if (res.body.isNotEmpty) {
      try {
        final parsed = jsonDecode(res.body);
        if (parsed is Map<String, dynamic>) {
          body = parsed;
        }
      } catch (_) {}
    }

    if (res.statusCode >= 200 && res.statusCode < 300) {
      return body;
    }

    String msg = (body['message'] ?? '').toString();
    if (body['errors'] is Map) {
      final errors = body['errors'] as Map;
      if (errors.isNotEmpty) {
        final first = errors.values.first;
        if (first is List && first.isNotEmpty) {
          msg = first.first.toString();
        }
      }
    }
    if (msg.isEmpty) {
      msg = 'Request failed with status ${res.statusCode}';
    }

    throw ApiException(msg, statusCode: res.statusCode);
  }
}
