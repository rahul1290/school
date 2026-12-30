import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../config/app_config.dart';
import '../models/parent_models.dart';
import '../services/api_client.dart';

class AppController extends ChangeNotifier {
  static const _kTokenKey = 'gvn_parent_token';
  static const _kBaseUrlKey = 'gvn_api_base_url';
  static const _kSelectedChildKey = 'gvn_selected_child_id';

  final ParentApiClient api;

  bool initialized = false;
  bool loadingAuth = false;
  bool loadingChildData = false;
  bool loadingSchoolHub = false;
  String? errorMessage;

  ParentAccountModel? parent;
  List<StudentModel> children = [];
  StudentModel? selectedChild;
  bool hasPin = false;

  ChildOverviewModel? overview;
  List<ExamSummaryModel> progressExams = [];
  SchoolHubModel? schoolHub;

  AppController({ParentApiClient? apiClient})
      : api = apiClient ?? ParentApiClient();

  bool get isAuthenticated => parent != null && api.token != null;

  Future<void> bootstrap() async {
    final prefs = await SharedPreferences.getInstance();
    final savedUrl = prefs.getString(_kBaseUrlKey);
    final savedToken = prefs.getString(_kTokenKey);
    final savedChildId = prefs.getInt(_kSelectedChildKey);

    api.updateConfig(
      baseUrl: savedUrl ?? AppConfig.defaultApiBaseUrl,
      token: savedToken,
    );

    if (savedToken != null && savedToken.isNotEmpty) {
      try {
        final session = await api.getMe();
        _applySession(session, preferredChildId: savedChildId);
        await loadSelectedChildData();
      } catch (_) {
        await _clearStoredToken();
      }
    }

    initialized = true;
    notifyListeners();
  }

  Future<void> updateServerUrl(String url) async {
    final cleaned = url.trim();
    if (cleaned.isEmpty) return;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_kBaseUrlKey, cleaned);
    api.updateConfig(baseUrl: cleaned, token: api.token);
    notifyListeners();
  }

  Future<bool> verifyLogin({
    required String mobile,
    required String verificationType,
    required String verificationValue,
  }) async {
    loadingAuth = true;
    errorMessage = null;
    notifyListeners();

    try {
      final session = await api.loginVerify(
        mobile: mobile,
        verificationType: verificationType,
        verificationValue: verificationValue,
      );
      await _persistToken(session.token);
      _applySession(session);
      loadingAuth = false;
      notifyListeners();
      await loadSelectedChildData();
      return true;
    } catch (e) {
      errorMessage = e.toString();
      loadingAuth = false;
      notifyListeners();
      return false;
    }
  }

  Future<bool> pinLogin({
    required String mobile,
    required String pin,
  }) async {
    loadingAuth = true;
    errorMessage = null;
    notifyListeners();

    try {
      final session = await api.loginWithPin(mobile: mobile, pin: pin);
      await _persistToken(session.token);
      _applySession(session);
      loadingAuth = false;
      notifyListeners();
      await loadSelectedChildData();
      return true;
    } catch (e) {
      errorMessage = e.toString();
      loadingAuth = false;
      notifyListeners();
      return false;
    }
  }

  Future<bool> setPin({
    required String pin,
    required String pinConfirmation,
  }) async {
    errorMessage = null;
    try {
      await api.setPin(pin: pin, pinConfirmation: pinConfirmation);
      hasPin = true;
      notifyListeners();
      return true;
    } catch (e) {
      errorMessage = e.toString();
      notifyListeners();
      return false;
    }
  }

  Future<void> selectChild(StudentModel child) async {
    if (selectedChild?.id == child.id) return;
    selectedChild = child;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setInt(_kSelectedChildKey, child.id);
    notifyListeners();
    await loadSelectedChildData();
  }

  Future<void> loadSelectedChildData() async {
    final child = selectedChild;
    if (child == null || !isAuthenticated) return;

    loadingChildData = true;
    errorMessage = null;
    notifyListeners();

    try {
      final results = await Future.wait([
        api.getChildOverview(child.id),
        api.getChildProgress(child.id),
      ]);
      overview = results[0] as ChildOverviewModel;
      progressExams = results[1] as List<ExamSummaryModel>;
    } catch (e) {
      errorMessage = e.toString();
    } finally {
      loadingChildData = false;
      notifyListeners();
    }
  }

  Future<void> loadSchoolHub({bool force = false}) async {
    if (schoolHub != null && !force) return;

    loadingSchoolHub = true;
    notifyListeners();
    try {
      schoolHub = await api.getSchoolHub();
    } catch (e) {
      errorMessage = e.toString();
    } finally {
      loadingSchoolHub = false;
      notifyListeners();
    }
  }

  Future<ConsolidatedMarksheetModel> fetchMarksheet(int examId) {
    final child = selectedChild;
    if (child == null) {
      throw ApiException('No child selected.');
    }
    return api.getConsolidatedMarksheet(child.id, examId);
  }

  Future<Uint8List> downloadMarksheetPdf(int examId) {
    final child = selectedChild;
    if (child == null) {
      throw ApiException('No child selected.');
    }
    return api.downloadMarksheetPdf(child.id, examId);
  }

  Future<void> logout() async {
    await api.logout();
    await _clearStoredToken();
    parent = null;
    children = [];
    selectedChild = null;
    overview = null;
    progressExams = [];
    schoolHub = null;
    hasPin = false;
    errorMessage = null;
    notifyListeners();
  }

  void _applySession(AuthSessionPayload session, {int? preferredChildId}) {
    api.updateConfig(token: session.token);
    parent = session.parent;
    hasPin = session.hasPin;
    children = session.children;
    if (children.isEmpty) {
      selectedChild = null;
    } else if (preferredChildId != null) {
      selectedChild = children.firstWhere(
        (c) => c.id == preferredChildId,
        orElse: () => children.first,
      );
    } else {
      selectedChild = children.first;
    }
  }

  Future<void> _persistToken(String token) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_kTokenKey, token);
  }

  Future<void> _clearStoredToken() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_kTokenKey);
    await prefs.remove(_kSelectedChildKey);
    api.updateConfig(token: null);
  }
}
