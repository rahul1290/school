import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../models/parent_models.dart';
import '../../state/app_controller.dart';
import '../../widgets/brand_widgets.dart';

class ProgressTab extends StatelessWidget {
  final AppController controller;

  const ProgressTab({super.key, required this.controller});

  Future<void> _openPdfMarksheet(
      BuildContext context, ExamSummaryModel exam) async {
    try {
      String? url = exam.pdfDownloadUrl;
      if (url == null || url.isEmpty) {
        await controller.fetchMarksheet(exam.examId);
      }
      final uri = url != null && url.isNotEmpty ? Uri.tryParse(url) : null;
      if (uri == null) {
        throw Exception('PDF download link is not available yet.');
      }
      final launched =
          await launchUrl(uri, mode: LaunchMode.externalApplication);
      if (!launched && context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Could not open marksheet PDF.')),
        );
      }
    } catch (e) {
      if (!context.mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(e.toString()),
          backgroundColor: Colors.red.shade700,
        ),
      );
    }
  }

  Future<void> _openConsolidatedPreview(
      BuildContext context, ExamSummaryModel exam) async {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
      ),
      builder: (ctx) => FutureBuilder<ConsolidatedMarksheetModel>(
        future: controller.fetchMarksheet(exam.examId),
        builder: (ctx, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const SizedBox(
              height: 280,
              child: Center(child: CircularProgressIndicator()),
            );
          }
          if (snapshot.hasError || !snapshot.hasData) {
            return SizedBox(
              height: 220,
              child: Center(
                child: Padding(
                  padding: const EdgeInsets.all(20),
                  child: Text(snapshot.error?.toString() ??
                      'Unable to load marksheet.'),
                ),
              ),
            );
          }

          final sheet = snapshot.data!;
          return DraggableScrollableSheet(
            expand: false,
            initialChildSize: 0.8,
            maxChildSize: 0.94,
            builder: (_, scrollCtrl) => Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text(
                            'Consolidated Marksheet',
                            style: TextStyle(
                              fontSize: 18,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                          Text(
                            'Session ${sheet.sessionName} • Class ${sheet.className}',
                            style: const TextStyle(
                                fontSize: 12, color: Colors.black54),
                          ),
                        ],
                      ),
                      ElevatedButton.icon(
                        onPressed: () {
                          Navigator.pop(ctx);
                          _openPdfMarksheet(context, exam);
                        },
                        icon: const Icon(Icons.picture_as_pdf, size: 16),
                        label: const Text('PDF / Print'),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: BrandColors.orange,
                          foregroundColor: Colors.white,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  Expanded(
                    child: SingleChildScrollView(
                      controller: scrollCtrl,
                      scrollDirection: Axis.vertical,
                      child: SingleChildScrollView(
                        scrollDirection: Axis.horizontal,
                        child: DataTable(
                          headingRowColor: WidgetStateProperty.all(
                              const Color(0xFFF1F5F9)),
                          columns: [
                            const DataColumn(
                              label: Text('Subject',
                                  style:
                                      TextStyle(fontWeight: FontWeight.w800)),
                            ),
                            ...sheet.columns.map(
                              (col) => DataColumn(
                                label: Text(
                                  col.label,
                                  style: const TextStyle(
                                      fontWeight: FontWeight.w800),
                                ),
                              ),
                            ),
                          ],
                          rows: [
                            ...sheet.subjects.map(
                              (row) => DataRow(
                                cells: [
                                  DataCell(Text(row.subjectName,
                                      style: const TextStyle(
                                          fontWeight: FontWeight.w600))),
                                  ...row.cells.map(
                                    (cell) => DataCell(
                                      Text(
                                        cell.obtainedDisplay != null
                                            ? '${cell.obtainedDisplay}/${cell.maxMarks?.toStringAsFixed(0) ?? '-'}'
                                            : '-',
                                        style: TextStyle(
                                          fontWeight: FontWeight.w700,
                                          color: cell.isFailed
                                              ? Colors.red.shade700
                                              : BrandColors.slateDark,
                                        ),
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            DataRow(
                              color: WidgetStateProperty.all(
                                  const Color(0xFFFFF7ED)),
                              cells: [
                                const DataCell(Text('Total (%)',
                                    style: TextStyle(
                                        fontWeight: FontWeight.w800))),
                                ...sheet.columns.map(
                                  (col) => DataCell(
                                    Text(
                                      col.hasMarks
                                          ? '${col.obtainedTotal.toStringAsFixed(0)} (${col.percentage ?? 0}%)'
                                          : '--',
                                      style: const TextStyle(
                                        fontWeight: FontWeight.w800,
                                        color: BrandColors.indigoDark,
                                      ),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final exams = controller.progressExams;

    if (controller.loadingChildData && exams.isEmpty) {
      return const Center(child: CircularProgressIndicator());
    }

    if (exams.isEmpty) {
      return RefreshIndicator(
        onRefresh: controller.loadSelectedChildData,
        child: ListView(
          children: const [
            SizedBox(height: 120),
            Center(
              child: Padding(
                padding: EdgeInsets.all(24),
                child: Column(
                  children: [
                    Icon(Icons.fact_check_outlined,
                        size: 52, color: Colors.black38),
                    SizedBox(height: 12),
                    Text(
                      'No Published Examination Records Found',
                      style:
                          TextStyle(fontWeight: FontWeight.w700, fontSize: 16),
                    ),
                    SizedBox(height: 6),
                    Text(
                      'Once teachers publish Quarterly, Half-Yearly, or Annual marks, complete subject breakdowns and downloadable PDF marksheets will appear here.',
                      textAlign: TextAlign.center,
                      style: TextStyle(fontSize: 13, color: Colors.black54),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: controller.loadSelectedChildData,
      child: ListView.separated(
        padding: const EdgeInsets.all(16),
        itemCount: exams.length,
        separatorBuilder: (_, _) => const SizedBox(height: 14),
        itemBuilder: (context, index) {
          final exam = exams[index];
          return Card(
            shape:
                RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
            child: ExpansionTile(
              initiallyExpanded: index == 0,
              tilePadding:
                  const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              childrenPadding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
              title: Text(
                exam.examName,
                style: const TextStyle(
                  fontWeight: FontWeight.w800,
                  fontSize: 16,
                  color: BrandColors.slateDark,
                ),
              ),
              subtitle: Padding(
                padding: const EdgeInsets.only(top: 4),
                child: Wrap(
                  spacing: 8,
                  runSpacing: 4,
                  children: [
                    if (exam.sessionName != null)
                      _Pill(exam.sessionName!, Colors.indigo.shade50,
                          BrandColors.indigoDark),
                    if (exam.percentage != null)
                      _Pill('${formatCompactNumber(exam.percentage!)}%', Colors.orange.shade50,
                          Colors.deepOrange.shade800),
                    if (exam.overallGrade != null)
                      _Pill('Grade ${exam.overallGrade}', Colors.teal.shade50,
                          Colors.teal.shade800),
                    if (exam.rank != null)
                      _Pill('Rank #${exam.rank}', Colors.amber.shade100,
                          Colors.brown.shade800),
                  ],
                ),
              ),
              children: [
                const Divider(),
                ...exam.subjects.map(
                  (sub) => Padding(
                    padding: const EdgeInsets.symmetric(vertical: 6),
                    child: Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                sub.subjectName,
                                style: const TextStyle(
                                    fontWeight: FontWeight.w700, fontSize: 14),
                              ),
                              if (sub.remarks != null)
                                Text(
                                  sub.remarks!,
                                  style: const TextStyle(
                                      fontSize: 11, color: Colors.black54),
                                ),
                            ],
                          ),
                        ),
                        Text(
                          '${sub.scoreLabel} / ${sub.maxMarks.toStringAsFixed(0)}',
                          style: TextStyle(
                            fontWeight: FontWeight.w800,
                            color: sub.passed == false
                                ? Colors.red.shade700
                                : BrandColors.slateDark,
                          ),
                        ),
                        if (sub.grade != null) ...[
                          const SizedBox(width: 8),
                          Text(
                            sub.grade!,
                            style: const TextStyle(
                              fontWeight: FontWeight.w700,
                              color: BrandColors.indigo,
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () =>
                            _openConsolidatedPreview(context, exam),
                        icon: const Icon(Icons.table_chart_outlined, size: 18),
                        label: const Text('Report Matrix'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: ElevatedButton.icon(
                        onPressed: () => _openPdfMarksheet(context, exam),
                        icon: const Icon(Icons.download, size: 18),
                        label: const Text('Download PDF'),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: BrandColors.orange,
                          foregroundColor: Colors.white,
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          );
        },
      ),
    );
  }
}

class _Pill extends StatelessWidget {
  final String text;
  final Color bg;
  final Color fg;

  const _Pill(this.text, this.bg, this.fg);

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration:
          BoxDecoration(color: bg, borderRadius: BorderRadius.circular(12)),
      child: Text(
        text,
        style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: fg),
      ),
    );
  }
}
