class AppConfig {
  static const String schoolName = 'Gyanoday Vidya Niketan';
  static const String schoolTagline = 'A WAY OF SALVATION';
  static const String schoolLocation = 'Deorbija, Bemetara (C.G.)';
  static const String defaultWebsiteUrl = 'http://gyanodayvidyaniketan.com/school';

  static const String defaultApiBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://gyanodayvidyaniketan.com/school/api/v1',
  );
}
