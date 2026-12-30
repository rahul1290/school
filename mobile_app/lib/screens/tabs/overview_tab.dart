import 'package:flutter/material.dart';

import '../../models/parent_models.dart';
import '../../state/app_controller.dart';
import '../../widgets/brand_widgets.dart';

class OverviewTab extends StatelessWidget {
  final AppController controller;
  final ValueChanged<int> onOpenTab;

  const OverviewTab({
    super.key,
    required this.controller,
    required this.onOpenTab,
  });

  @override
  Widget build(BuildContext context) {
    final child = controller.selectedChild;
    final overview = controller.overview;

    if (child == null) {
      return const Center(child: Text('No student linked to this account.'));
    }

    if (controller.loadingChildData && overview == null) {
      return const Center(child: CircularProgressIndicator());
    }

    return RefreshIndicator(
      onRefresh: controller.loadSelectedChildData,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 6, 16, 24),
        children: [
          // Compact Student Banner Card (full bio details live in Profile tab)
          Container(
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(22),
              border: Border.all(color: const Color(0xFFE5EEFC)),
              boxShadow: [
                BoxShadow(
                  color: BrandColors.indigoDark.withValues(alpha: 0.08),
                  blurRadius: 18,
                  offset: const Offset(0, 6),
                ),
              ],
            ),
            child: Stack(
              children: [
                Positioned(
                  right: 16,
                  top: 12,
                  child: IgnorePointer(
                    child: Icon(
                      Icons.menu_book_rounded,
                      size: 56,
                      color: BrandColors.bluePrimary.withValues(alpha: 0.06),
                    ),
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.all(16),
                  child: Row(
                    children: [
                      StudentAvatar(student: child, size: 60),
                      const SizedBox(width: 14),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              child.name.toUpperCase(),
                              style: const TextStyle(
                                color: BrandColors.slateDark,
                                fontSize: 18,
                                fontWeight: FontWeight.w800,
                                letterSpacing: 0.2,
                              ),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              formatClassSubtitle(child),
                              style: const TextStyle(
                                color: BrandColors.slateMuted,
                                fontSize: 13.5,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),

          const SizedBox(height: 14),

          // Quick Action Grid (3 cards: Progress, School Hub, Profile)
          Row(
            children: [
              Expanded(
                child: _QuickActionCard(
                  icon: Icons.menu_book_rounded,
                  badgeBg: const Color(0xFFD1FAE5),
                  iconColor: const Color(0xFF059669),
                  isCircleBadge: true,
                  title: 'Progress',
                  onTap: () => onOpenTab(1),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: _QuickActionCard(
                  icon: Icons.school_rounded,
                  badgeBg: const Color(0xFFFFEDD5),
                  iconColor: const Color(0xFFEA580C),
                  isCircleBadge: true,
                  title: 'School Hub',
                  onTap: () => onOpenTab(2),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: _QuickActionCard(
                  icon: Icons.person_rounded,
                  badgeBg: const Color(0xFFFFE4E6),
                  iconColor: const Color(0xFFE11D48),
                  isCircleBadge: true,
                  title: 'Profile',
                  onTap: () => onOpenTab(3),
                ),
              ),
            ],
          ),

          const SizedBox(height: 8),

          const Align(
            alignment: Alignment.centerRight,
            child: BooksAndPencilsIllustration(),
          ),

          const SizedBox(height: 16),

          // Key Academic Metrics & Progress Trend (available on scroll)
          Row(
            children: [
              Expanded(
                child: _MetricCard(
                  label: 'Latest Score',
                  value: overview?.latestPercentage != null
                      ? '${formatCompactNumber(overview!.latestPercentage!)}%'
                      : '--',
                  sub: overview?.latestGrade != null
                      ? 'Grade ${overview!.latestGrade}'
                      : 'No exam yet',
                  accent: BrandColors.orange,
                  icon: Icons.trending_up,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: _MetricCard(
                  label: 'Class Rank',
                  value: overview?.latestRank != null
                      ? '#${overview!.latestRank}'
                      : '--',
                  sub: '${overview?.publishedExamsCount ?? 0} exam(s)',
                  accent: BrandColors.bluePrimary,
                  icon: Icons.emoji_events_outlined,
                ),
              ),
            ],
          ),

          const SizedBox(height: 14),

          Card(
            color: Colors.white,
            elevation: 1,
            shape:
                RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const Text(
                        'Academic Progress Trend',
                        style: TextStyle(
                          fontSize: 15.5,
                          fontWeight: FontWeight.w800,
                          color: BrandColors.slateDark,
                        ),
                      ),
                      TextButton(
                        onPressed: () => onOpenTab(1),
                        child: const Text('Full Report →'),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  ProgressTrendChart(
                    exams: overview?.progressTrend ?? const [],
                  ),
                ],
              ),
            ),
          ),

          if (overview?.latestExam != null) ...[
            const SizedBox(height: 14),
            Card(
              color: Colors.white,
              elevation: 1,
              shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(20)),
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                overview!.latestExam!.examName,
                                style: const TextStyle(
                                  fontSize: 15.5,
                                  fontWeight: FontWeight.w800,
                                  color: BrandColors.slateDark,
                                ),
                              ),
                              Text(
                                'Total: ${overview.latestExam!.totalObtainedMarks.toStringAsFixed(0)} / ${overview.latestExam!.totalMaxMarks.toStringAsFixed(0)}',
                                style: const TextStyle(
                                  fontSize: 12,
                                  color: Colors.black54,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ],
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(
                              horizontal: 10, vertical: 4),
                          decoration: BoxDecoration(
                            color: overview.latestExam!.resultStatus == 'Pass'
                                ? Colors.green.shade50
                                : Colors.red.shade50,
                            borderRadius: BorderRadius.circular(20),
                          ),
                          child: Text(
                            overview.latestExam!.resultStatus,
                            style: TextStyle(
                              fontWeight: FontWeight.w800,
                              fontSize: 12,
                              color: overview.latestExam!.resultStatus == 'Pass'
                                  ? Colors.green.shade700
                                  : Colors.red.shade700,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const Divider(height: 20),
                    ...overview.latestSubjects.map(
                      (sub) => _SubjectRowTile(subject: sub),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }
}

class _QuickActionCard extends StatelessWidget {
  final IconData icon;
  final Color badgeBg;
  final Color iconColor;
  final bool isCircleBadge;
  final String title;
  final VoidCallback onTap;

  const _QuickActionCard({
    required this.icon,
    required this.badgeBg,
    required this.iconColor,
    required this.isCircleBadge,
    required this.title,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.white,
      elevation: 1.5,
      shadowColor: BrandColors.indigoDark.withValues(alpha: 0.08),
      borderRadius: BorderRadius.circular(18),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(18),
        child: Container(
          height: 102,
          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 12),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(18),
            border: Border.all(color: const Color(0xFFE7EEF9)),
          ),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: badgeBg,
                  shape: isCircleBadge ? BoxShape.circle : BoxShape.rectangle,
                  borderRadius:
                      isCircleBadge ? null : BorderRadius.circular(12),
                ),
                child: Icon(icon, color: iconColor, size: 22),
              ),
              const SizedBox(height: 8),
              Text(
                title,
                textAlign: TextAlign.center,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(
                  fontSize: 11.5,
                  fontWeight: FontWeight.w700,
                  color: BrandColors.slateDark,
                  height: 1.2,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _MetricCard extends StatelessWidget {
  final String label;
  final String value;
  final String sub;
  final Color accent;
  final IconData icon;

  const _MetricCard({
    required this.label,
    required this.value,
    required this.sub,
    required this.accent,
    required this.icon,
  });

  @override
  Widget build(BuildContext context) {
    return Card(
      color: Colors.white,
      elevation: 1,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
      child: Padding(
        padding: const EdgeInsets.all(15),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  label,
                  style: const TextStyle(
                    fontSize: 12,
                    color: Colors.black54,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                Icon(icon, size: 18, color: accent),
              ],
            ),
            const SizedBox(height: 8),
            Text(
              value,
              style: TextStyle(
                fontSize: 23,
                fontWeight: FontWeight.w900,
                color: accent,
              ),
            ),
            const SizedBox(height: 2),
            Text(
              sub,
              style: const TextStyle(
                fontSize: 12,
                color: Color(0xFF475569),
                fontWeight: FontWeight.w600,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _SubjectRowTile extends StatelessWidget {
  final SubjectMarkModel subject;

  const _SubjectRowTile({required this.subject});

  @override
  Widget build(BuildContext context) {
    final ratio = subject.maxMarks > 0 && subject.obtainedMarks != null
        ? (subject.obtainedMarks! / subject.maxMarks).clamp(0.0, 1.0)
        : 0.0;

    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Expanded(
                child: Text(
                  subject.subjectName,
                  style: const TextStyle(
                    fontWeight: FontWeight.w700,
                    fontSize: 13,
                  ),
                ),
              ),
              Text(
                '${subject.scoreLabel} / ${subject.maxMarks.toStringAsFixed(0)}',
                style: TextStyle(
                  fontWeight: FontWeight.w800,
                  fontSize: 13,
                  color: subject.passed == false
                      ? Colors.red.shade700
                      : BrandColors.indigoDark,
                ),
              ),
              if (subject.grade != null) ...[
                const SizedBox(width: 8),
                Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                  decoration: BoxDecoration(
                    color: Colors.indigo.shade50,
                    borderRadius: BorderRadius.circular(6),
                  ),
                  child: Text(
                    subject.grade!,
                    style: const TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w800,
                      color: BrandColors.indigoDark,
                    ),
                  ),
                ),
              ],
            ],
          ),
          const SizedBox(height: 5),
          ClipRRect(
            borderRadius: BorderRadius.circular(6),
            child: LinearProgressIndicator(
              value: ratio,
              minHeight: 6,
              backgroundColor: const Color(0xFFE2E8F0),
              valueColor: AlwaysStoppedAnimation<Color>(
                subject.passed == false ? Colors.red : BrandColors.orange,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
