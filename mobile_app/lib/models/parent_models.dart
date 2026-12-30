class ParentAccountModel {
  final int id;
  final String mobile;
  final String parentName;
  final bool hasPin;

  ParentAccountModel({
    required this.id,
    required this.mobile,
    required this.parentName,
    required this.hasPin,
  });

  factory ParentAccountModel.fromJson(Map<String, dynamic> json) {
    return ParentAccountModel(
      id: _asInt(json['id']) ?? 0,
      mobile: (json['mobile'] ?? '').toString(),
      parentName: (json['parent_name'] ?? 'Parent / Guardian').toString(),
      hasPin: json['has_pin'] == true,
    );
  }
}

class StudentModel {
  final int id;
  final String name;
  final String? admissionNo;
  final String? rollNo;
  final String className;
  final String? sessionName;
  final String? dob;
  final String? dobWords;
  final String? gender;
  final String? bloodGroup;
  final String? category;
  final String? fatherName;
  final String? fatherMobile;
  final String? motherName;
  final String? motherMobile;
  final String? address;
  final String? photoUrl;

  StudentModel({
    required this.id,
    required this.name,
    this.admissionNo,
    this.rollNo,
    required this.className,
    this.sessionName,
    this.dob,
    this.dobWords,
    this.gender,
    this.bloodGroup,
    this.category,
    this.fatherName,
    this.fatherMobile,
    this.motherName,
    this.motherMobile,
    this.address,
    this.photoUrl,
  });

  factory StudentModel.fromJson(Map<String, dynamic> json) {
    return StudentModel(
      id: _asInt(json['id']) ?? 0,
      name: (json['name'] ?? '').toString(),
      admissionNo: _nullableString(json['admission_no']),
      rollNo: _nullableString(json['roll_no']),
      className: (json['class_name'] ?? '').toString(),
      sessionName: _nullableString(json['session_name']),
      dob: _nullableString(json['dob']),
      dobWords: _nullableString(json['dob_words']),
      gender: _nullableString(json['gender']),
      bloodGroup: _nullableString(json['blood_group']),
      category: _nullableString(json['category']),
      fatherName: _nullableString(json['father_name']),
      fatherMobile: _nullableString(json['father_mobile']),
      motherName: _nullableString(json['mother_name']),
      motherMobile: _nullableString(json['mother_mobile']),
      address: _nullableString(json['address']),
      photoUrl: _nullableString(json['photo_url']),
    );
  }

  String get initials {
    final trimmed = name.trim();
    if (trimmed.isEmpty) return 'S';
    return trimmed[0].toUpperCase();
  }
}

class SubjectMarkModel {
  final String subjectName;
  final String? subjectCode;
  final double maxMarks;
  final double? passMarks;
  final double? obtainedMarks;
  final String? attendanceStatus;
  final String? grade;
  final bool? passed;
  final String? remarks;

  SubjectMarkModel({
    required this.subjectName,
    this.subjectCode,
    required this.maxMarks,
    this.passMarks,
    this.obtainedMarks,
    this.attendanceStatus,
    this.grade,
    this.passed,
    this.remarks,
  });

  factory SubjectMarkModel.fromJson(Map<String, dynamic> json) {
    return SubjectMarkModel(
      subjectName: (json['subject_name'] ?? 'Subject').toString(),
      subjectCode: _nullableString(json['subject_code']),
      maxMarks: _asDouble(json['max_marks']) ?? 0,
      passMarks: _asDouble(json['pass_marks']),
      obtainedMarks: _asDouble(json['obtained_marks']),
      attendanceStatus: _nullableString(json['attendance_status']),
      grade: _nullableString(json['grade']),
      passed: json['passed'] is bool ? json['passed'] as bool : null,
      remarks: _nullableString(json['remarks']),
    );
  }

  String get scoreLabel {
    if (attendanceStatus == 'Exempt') return 'EX';
    if (attendanceStatus == 'Absent') return 'AB';
    if (attendanceStatus == 'Medical') return 'ML';
    if (obtainedMarks == null) return '-';
    return _formatNumber(obtainedMarks!);
  }
}

class ExamSummaryModel {
  final int examId;
  final String examName;
  final String? examType;
  final String? sessionName;
  final String className;
  final String? startDate;
  final int evaluatedSubjects;
  final int totalSubjects;
  final double totalMaxMarks;
  final double totalObtainedMarks;
  final double? percentage;
  final String? overallGrade;
  final String? overallGradeDescription;
  final String resultStatus;
  final int? rank;
  final String? pdfDownloadUrl;
  final List<SubjectMarkModel> subjects;

  ExamSummaryModel({
    required this.examId,
    required this.examName,
    this.examType,
    this.sessionName,
    required this.className,
    this.startDate,
    required this.evaluatedSubjects,
    required this.totalSubjects,
    required this.totalMaxMarks,
    required this.totalObtainedMarks,
    this.percentage,
    this.overallGrade,
    this.overallGradeDescription,
    required this.resultStatus,
    this.rank,
    this.pdfDownloadUrl,
    required this.subjects,
  });

  factory ExamSummaryModel.fromJson(Map<String, dynamic> json) {
    final rawSubjects = json['subjects'] is List ? json['subjects'] as List : const [];
    return ExamSummaryModel(
      examId: _asInt(json['exam_id']) ?? 0,
      examName: (json['exam_name'] ?? '').toString(),
      examType: _nullableString(json['exam_type']),
      sessionName: _nullableString(json['session_name']),
      className: (json['class_name'] ?? '').toString(),
      startDate: _nullableString(json['start_date']),
      evaluatedSubjects: _asInt(json['evaluated_subjects']) ?? 0,
      totalSubjects: _asInt(json['total_subjects']) ?? 0,
      totalMaxMarks: _asDouble(json['total_max_marks']) ?? 0,
      totalObtainedMarks: _asDouble(json['total_obtained_marks']) ?? 0,
      percentage: _asDouble(json['percentage']),
      overallGrade: _nullableString(json['overall_grade']),
      overallGradeDescription: _nullableString(json['overall_grade_description']),
      resultStatus: (json['result_status'] ?? 'Pending').toString(),
      rank: _asInt(json['rank']),
      pdfDownloadUrl: _nullableString(json['pdf_download_url']),
      subjects: rawSubjects
          .whereType<Map<String, dynamic>>()
          .map(SubjectMarkModel.fromJson)
          .toList(),
    );
  }
}

class ChildOverviewModel {
  final StudentModel student;
  final int publishedExamsCount;
  final double? latestPercentage;
  final String? latestGrade;
  final int? latestRank;
  final String? latestStatus;
  final double? bestPercentage;
  final ExamSummaryModel? latestExam;
  final List<SubjectMarkModel> latestSubjects;
  final List<ExamSummaryModel> progressTrend;

  ChildOverviewModel({
    required this.student,
    required this.publishedExamsCount,
    this.latestPercentage,
    this.latestGrade,
    this.latestRank,
    this.latestStatus,
    this.bestPercentage,
    this.latestExam,
    required this.latestSubjects,
    required this.progressTrend,
  });

  factory ChildOverviewModel.fromJson(Map<String, dynamic> json) {
    final stats = json['stats'] is Map<String, dynamic>
        ? json['stats'] as Map<String, dynamic>
        : const <String, dynamic>{};
    final rawLatestSubjects =
        json['latest_subjects'] is List ? json['latest_subjects'] as List : const [];
    final rawTrend =
        json['progress_trend'] is List ? json['progress_trend'] as List : const [];

    return ChildOverviewModel(
      student: StudentModel.fromJson(
          (json['student'] as Map<String, dynamic>?) ?? const {}),
      publishedExamsCount: _asInt(stats['published_exams_count']) ?? 0,
      latestPercentage: _asDouble(stats['latest_percentage']),
      latestGrade: _nullableString(stats['latest_grade']),
      latestRank: _asInt(stats['latest_rank']),
      latestStatus: _nullableString(stats['latest_status']),
      bestPercentage: _asDouble(stats['best_percentage']),
      latestExam: json['latest_exam'] is Map<String, dynamic>
          ? ExamSummaryModel.fromJson(json['latest_exam'] as Map<String, dynamic>)
          : null,
      latestSubjects: rawLatestSubjects
          .whereType<Map<String, dynamic>>()
          .map(SubjectMarkModel.fromJson)
          .toList(),
      progressTrend: rawTrend
          .whereType<Map<String, dynamic>>()
          .map(ExamSummaryModel.fromJson)
          .toList(),
    );
  }
}

class CalendarDocModel {
  final int id;
  final String academicYear;
  final String title;
  final String? description;
  final String? documentType;
  final String? documentUrl;
  final String? downloadUrl;

  CalendarDocModel({
    required this.id,
    required this.academicYear,
    required this.title,
    this.description,
    this.documentType,
    this.documentUrl,
    this.downloadUrl,
  });

  factory CalendarDocModel.fromJson(Map<String, dynamic> json) {
    return CalendarDocModel(
      id: _asInt(json['id']) ?? 0,
      academicYear: (json['academic_year'] ?? '').toString(),
      title: (json['title'] ?? '').toString(),
      description: _nullableString(json['description']),
      documentType: _nullableString(json['document_type']),
      documentUrl: _nullableString(json['document_url']),
      downloadUrl: _nullableString(json['download_url']),
    );
  }
}

class TopicSectionModel {
  final int id;
  final String title;
  final String descriptionPlain;
  final String? bulletTitle;
  final List<String> bulletPoints;

  TopicSectionModel({
    required this.id,
    required this.title,
    required this.descriptionPlain,
    this.bulletTitle,
    required this.bulletPoints,
  });

  factory TopicSectionModel.fromJson(Map<String, dynamic> json) {
    final rawHtml = (json['description'] ?? '').toString();
    final plain = rawHtml
        .replaceAll(RegExp(r'<br\s*/?>', caseSensitive: false), '\n')
        .replaceAll(RegExp(r'</p>', caseSensitive: false), '\n\n')
        .replaceAll(RegExp(r'<[^>]*>'), '')
        .replaceAll('&amp;', '&')
        .replaceAll('&nbsp;', ' ')
        .trim();

    final pts = json['bullet_points'] is List
        ? (json['bullet_points'] as List).map((e) => e.toString()).toList()
        : <String>[];

    return TopicSectionModel(
      id: _asInt(json['id']) ?? 0,
      title: (json['title'] ?? '').toString(),
      descriptionPlain: plain,
      bulletTitle: _nullableString(json['bullet_title']),
      bulletPoints: pts,
    );
  }
}

class FacultyMemberModel {
  final int id;
  final String name;
  final String? qualification;
  final String? designation;
  final String? photoUrl;

  FacultyMemberModel({
    required this.id,
    required this.name,
    this.qualification,
    this.designation,
    this.photoUrl,
  });

  factory FacultyMemberModel.fromJson(Map<String, dynamic> json) {
    return FacultyMemberModel(
      id: _asInt(json['id']) ?? 0,
      name: (json['name'] ?? '').toString(),
      qualification: _nullableString(json['qualification']),
      designation: _nullableString(json['designation']),
      photoUrl: _nullableString(json['photo_url']),
    );
  }
}

class SchoolHubModel {
  final List<CalendarDocModel> calendars;
  final List<TopicSectionModel> academics;
  final List<TopicSectionModel> facilities;
  final List<FacultyMemberModel> faculties;

  SchoolHubModel({
    required this.calendars,
    required this.academics,
    required this.facilities,
    required this.faculties,
  });

  factory SchoolHubModel.fromJson(Map<String, dynamic> json) {
    return SchoolHubModel(
      calendars: (json['calendars'] is List ? json['calendars'] as List : const [])
          .whereType<Map<String, dynamic>>()
          .map(CalendarDocModel.fromJson)
          .toList(),
      academics: (json['academics'] is List ? json['academics'] as List : const [])
          .whereType<Map<String, dynamic>>()
          .map(TopicSectionModel.fromJson)
          .toList(),
      facilities: (json['facilities'] is List ? json['facilities'] as List : const [])
          .whereType<Map<String, dynamic>>()
          .map(TopicSectionModel.fromJson)
          .toList(),
      faculties: (json['faculties'] is List ? json['faculties'] as List : const [])
          .whereType<Map<String, dynamic>>()
          .map(FacultyMemberModel.fromJson)
          .toList(),
    );
  }
}

class AuthSessionPayload {
  final String token;
  final bool hasPin;
  final ParentAccountModel parent;
  final List<StudentModel> children;

  AuthSessionPayload({
    required this.token,
    required this.hasPin,
    required this.parent,
    required this.children,
  });

  factory AuthSessionPayload.fromJson(Map<String, dynamic> json) {
    final rawChildren = json['children'] is List ? json['children'] as List : const [];
    return AuthSessionPayload(
      token: (json['token'] ?? '').toString(),
      hasPin: json['has_pin'] == true,
      parent: ParentAccountModel.fromJson(
          (json['parent'] as Map<String, dynamic>?) ?? const {}),
      children: rawChildren
          .whereType<Map<String, dynamic>>()
          .map(StudentModel.fromJson)
          .toList(),
    );
  }
}

class ConsolidatedMarksheetModel {
  final String sessionName;
  final String className;
  final String? rollNo;
  final List<MarksheetColumnModel> columns;
  final List<MarksheetRowModel> subjects;

  ConsolidatedMarksheetModel({
    required this.sessionName,
    required this.className,
    this.rollNo,
    required this.columns,
    required this.subjects,
  });

  factory ConsolidatedMarksheetModel.fromJson(Map<String, dynamic> json) {
    return ConsolidatedMarksheetModel(
      sessionName: (json['session_name'] ?? '').toString(),
      className: (json['class_name'] ?? '').toString(),
      rollNo: _nullableString(json['roll_no']),
      columns: (json['columns'] is List ? json['columns'] as List : const [])
          .whereType<Map<String, dynamic>>()
          .map(MarksheetColumnModel.fromJson)
          .toList(),
      subjects: (json['subjects'] is List ? json['subjects'] as List : const [])
          .whereType<Map<String, dynamic>>()
          .map(MarksheetRowModel.fromJson)
          .toList(),
    );
  }
}

class MarksheetColumnModel {
  final String label;
  final int? examId;
  final double configuredMax;
  final double obtainedTotal;
  final bool hasMarks;
  final double? percentage;
  final String? grade;

  MarksheetColumnModel({
    required this.label,
    this.examId,
    required this.configuredMax,
    required this.obtainedTotal,
    required this.hasMarks,
    this.percentage,
    this.grade,
  });

  factory MarksheetColumnModel.fromJson(Map<String, dynamic> json) {
    return MarksheetColumnModel(
      label: (json['label'] ?? '').toString(),
      examId: _asInt(json['exam_id']),
      configuredMax: _asDouble(json['configured_max']) ?? 0,
      obtainedTotal: _asDouble(json['obtained_total']) ?? 0,
      hasMarks: json['has_marks'] == true,
      percentage: _asDouble(json['percentage']),
      grade: _nullableString(json['grade']),
    );
  }
}

class MarksheetRowModel {
  final String subjectName;
  final List<MarksheetCellModel> cells;

  MarksheetRowModel({
    required this.subjectName,
    required this.cells,
  });

  factory MarksheetRowModel.fromJson(Map<String, dynamic> json) {
    return MarksheetRowModel(
      subjectName: (json['subject_name'] ?? 'Subject').toString(),
      cells: (json['cells'] is List ? json['cells'] as List : const [])
          .whereType<Map<String, dynamic>>()
          .map(MarksheetCellModel.fromJson)
          .toList(),
    );
  }
}

class MarksheetCellModel {
  final double? maxMarks;
  final String? obtainedDisplay;
  final bool isFailed;

  MarksheetCellModel({
    this.maxMarks,
    this.obtainedDisplay,
    required this.isFailed,
  });

  factory MarksheetCellModel.fromJson(Map<String, dynamic> json) {
    final rawObt = json['obtained_display'];
    return MarksheetCellModel(
      maxMarks: _asDouble(json['max_marks']),
      obtainedDisplay: rawObt?.toString(),
      isFailed: json['is_failed'] == true,
    );
  }
}

int? _asInt(dynamic v) {
  if (v == null) return null;
  if (v is int) return v;
  if (v is num) return v.toInt();
  return int.tryParse(v.toString());
}

double? _asDouble(dynamic v) {
  if (v == null) return null;
  if (v is double) return v;
  if (v is num) return v.toDouble();
  return double.tryParse(v.toString());
}

String? _nullableString(dynamic v) {
  if (v == null) return null;
  final s = v.toString().trim();
  return s.isEmpty ? null : s;
}

String _formatNumber(double val) => formatCompactNumber(val);

String formatCompactNumber(double val) {
  if (val == val.roundToDouble()) {
    return val.toInt().toString();
  }
  return val.toStringAsFixed(2);
}
