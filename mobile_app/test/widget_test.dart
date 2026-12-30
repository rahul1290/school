import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:gyanoday_parent_app/main.dart';
import 'package:gyanoday_parent_app/services/api_client.dart';
import 'package:gyanoday_parent_app/state/app_controller.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  MockClient buildMockHttp() {
    return MockClient((request) async {
      final path = request.url.path;

      if (path.endsWith('/parent/auth/login-verify')) {
        return http.Response(
          jsonEncode({
            'message': 'Login verified successfully.',
            'data': {
              'token': 'test-sanctum-token',
              'has_pin': true,
              'parent': {
                'id': 1,
                'mobile': '9811122233',
                'parent_name': 'Mahesh Verma',
                'has_pin': true,
              },
              'children': [
                {
                  'id': 10,
                  'name': 'Ananya Verma',
                  'admission_no': 'GVN-501',
                  'roll_no': '05',
                  'class_name': 'Class 4',
                  'session_name': '2026-27',
                  'father_name': 'Mahesh Verma',
                  'mother_name': 'Sunita Verma',
                },
                {
                  'id': 11,
                  'name': 'Rohan Verma',
                  'admission_no': 'GVN-502',
                  'roll_no': '12',
                  'class_name': 'Class 1',
                  'session_name': '2026-27',
                  'father_name': 'Mahesh Verma',
                  'mother_name': 'Sunita Verma',
                },
              ],
            },
          }),
          200,
        );
      }

      if (path.endsWith('/children/10/overview')) {
        return http.Response(
          jsonEncode({
            'data': {
              'student': {
                'id': 10,
                'name': 'Ananya Verma',
                'admission_no': 'GVN-501',
                'roll_no': '05',
                'class_name': 'Class 4',
                'session_name': '2026-27',
              },
              'stats': {
                'published_exams_count': 1,
                'latest_percentage': 94,
                'latest_grade': 'A+',
                'latest_rank': 1,
                'latest_status': 'Pass',
                'best_percentage': 94,
              },
              'latest_exam': {
                'exam_id': 100,
                'exam_name': 'Quarterly Examination',
                'class_name': 'Class 4',
                'total_max_marks': 100,
                'total_obtained_marks': 94,
                'percentage': 94,
                'overall_grade': 'A+',
                'result_status': 'Pass',
                'rank': 1,
              },
              'latest_subjects': [
                {
                  'subject_name': 'Mathematics',
                  'max_marks': 100,
                  'obtained_marks': 94,
                  'attendance_status': 'Present',
                  'grade': 'A+',
                  'passed': true,
                },
              ],
              'progress_trend': [
                {
                  'exam_id': 100,
                  'exam_name': 'Quarterly Examination',
                  'class_name': 'Class 4',
                  'total_max_marks': 100,
                  'total_obtained_marks': 94,
                  'percentage': 94,
                  'result_status': 'Pass',
                },
              ],
            },
          }),
          200,
        );
      }

      if (path.endsWith('/children/10/progress')) {
        return http.Response(
          jsonEncode({
            'data': {
              'student': {'id': 10, 'name': 'Ananya Verma', 'class_name': 'Class 4'},
              'exams': [
                {
                  'exam_id': 100,
                  'exam_name': 'Quarterly Examination',
                  'session_name': '2026-27',
                  'class_name': 'Class 4',
                  'total_max_marks': 100,
                  'total_obtained_marks': 94,
                  'percentage': 94,
                  'overall_grade': 'A+',
                  'result_status': 'Pass',
                  'rank': 1,
                  'subjects': [
                    {
                      'subject_name': 'Mathematics',
                      'max_marks': 100,
                      'obtained_marks': 94,
                      'attendance_status': 'Present',
                      'grade': 'A+',
                      'passed': true,
                    },
                  ],
                },
              ],
            },
          }),
          200,
        );
      }

      if (path.endsWith('/parent/school-hub')) {
        return http.Response(
          jsonEncode({
            'data': {
              'school': {'name': 'Gyanoday Vidya Niketan'},
              'calendars': [
                {
                  'id': 1,
                  'academic_year': '2026-27',
                  'title': 'Annual School Calendar',
                  'description': 'Term & holiday schedule',
                },
              ],
              'academics': [],
              'facilities': [],
              'faculties': [],
            },
          }),
          200,
        );
      }

      if (path.endsWith('/parent/auth/logout')) {
        return http.Response(jsonEncode({'message': 'Logged out'}), 200);
      }

      return http.Response(jsonEncode({'message': 'Not found: $path'}), 404);
    });
  }

  testWidgets('Parent can login via verification, view progress & hub, and logout',
      (WidgetTester tester) async {
    SharedPreferences.setMockInitialValues({});
    final apiClient = ParentApiClient(httpClient: buildMockHttp());
    final controller = AppController(apiClient: apiClient);

    await tester.pumpWidget(GyanodayParentApp(controller: controller));
    await tester.pumpAndSettle();

    // Login screen shown
    expect(find.text('Gyanoday Vidya Niketan'), findsOneWidget);
    expect(find.text('Verify & Sign In'), findsOneWidget);

    // Fill mobile and DOB
    final textFields = find.byType(TextField);
    await tester.enterText(textFields.at(0), '9811122233');
    await tester.enterText(textFields.at(1), '21-08-2018');

    await tester.ensureVisible(find.text('Verify & Sign In'));
    await tester.tap(find.text('Verify & Sign In'));
    await tester.pumpAndSettle();

    // Dashboard rendered with curved header, sibling pill switcher, compact card & action tiles
    expect(find.text('Welcome, Mahesh Verma'), findsOneWidget);
    expect(find.text('ANANYA VERMA'), findsAtLeastNWidgets(2));
    expect(find.text('ROHAN VERMA'), findsOneWidget);
    expect(find.text('(Class 1)'), findsOneWidget);
    // Detailed student bio info belongs in Profile tab, not duplicated on Home
    expect(find.text('Admission No'), findsNothing);

    final verticalScrollable = find.byWidgetPredicate(
      (w) => w is Scrollable && w.axisDirection == AxisDirection.down,
    );
    await tester.scrollUntilVisible(
      find.text('94%'),
      250,
      scrollable: verticalScrollable.first,
    );
    await tester.pumpAndSettle();
    expect(find.textContaining('Quick Login PIN'), findsNothing);
    expect(find.text('94%'), findsAtLeastNWidgets(1));
    expect(find.text('#1'), findsOneWidget);

    await tester.scrollUntilVisible(
      find.text('Mathematics'),
      250,
      scrollable: verticalScrollable.first,
    );
    await tester.pumpAndSettle();
    expect(find.text('Mathematics'), findsAtLeastNWidgets(1));

    // Switch to Progress tab via bottom nav
    await tester.tap(find.byIcon(Icons.bar_chart_rounded));
    await tester.pumpAndSettle();
    expect(find.text('Download PDF'), findsOneWidget);
    expect(find.text('Report Matrix'), findsOneWidget);

    // Switch to School Hub tab via bottom nav
    await tester.tap(find.byIcon(Icons.event_note_rounded));
    await tester.pumpAndSettle();
    expect(find.text('Annual School Calendar'), findsOneWidget);

    // Switch to Profile tab via bottom nav and Sign Out
    await tester.tap(find.byIcon(Icons.person_rounded).last);
    await tester.pumpAndSettle();
    expect(find.text('GVN-501'), findsAtLeastNWidgets(1));

    await tester.scrollUntilVisible(
      find.text('Sign Out'),
      250,
      scrollable: find.byWidgetPredicate(
        (w) => w is Scrollable && w.axisDirection == AxisDirection.down,
      ).last,
    );
    await tester.tap(find.text('Sign Out'));
    await tester.pumpAndSettle();

    expect(find.text('Verify & Sign In'), findsOneWidget);
  });
}
