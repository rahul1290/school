import 'package:flutter/material.dart';

import '../models/parent_models.dart';

class BrandColors {
  static const Color bluePrimary = Color(0xFF1D4ED8);
  static const Color indigoDark = Color(0xFF173679);
  static const Color navyDeep = Color(0xFF0F265C);
  static const Color indigo = Color(0xFF2563EB);
  static const Color slateDark = Color(0xFF1E293B);
  static const Color slateMuted = Color(0xFF64748B);
  static const Color orange = Color(0xFFF57C1F);
  static const Color redOrange = Color(0xFFEF4444);
  static const Color amber = Color(0xFFF59E0B);
  static const Color surfaceBg = Color(0xFFF1F6FF);
  static const Color skyWave = Color(0xFFDCEAFE);
}

String formatClassSubtitle(StudentModel student) {
  final cls = student.className.trim();
  final classLabel =
      cls.toLowerCase().startsWith('class') ? cls : 'Class $cls';
  if (student.rollNo != null && student.rollNo!.isNotEmpty) {
    return '$classLabel • Roll #${student.rollNo}';
  }
  return classLabel;
}

class StudentAvatar extends StatelessWidget {
  final StudentModel student;
  final double size;

  const StudentAvatar({
    super.key,
    required this.student,
    this.size = 64,
  });

  @override
  Widget build(BuildContext context) {
    final url = student.photoUrl;
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: const Color(0xFFE7EEFF),
        border: Border.all(color: Colors.white, width: 3),
        boxShadow: [
          BoxShadow(
            color: BrandColors.indigoDark.withValues(alpha: 0.14),
            blurRadius: 12,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: ClipOval(
        child: url != null && url.isNotEmpty
            ? Image.network(
                url,
                fit: BoxFit.cover,
                errorBuilder: (_, _, _) => _InitialsFallback(
                  initials: student.initials,
                  size: size,
                ),
              )
            : _InitialsFallback(initials: student.initials, size: size),
      ),
    );
  }
}

class _InitialsFallback extends StatelessWidget {
  final String initials;
  final double size;

  const _InitialsFallback({required this.initials, required this.size});

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        border: Border.all(
          color: const Color(0xFFC7D7FE),
          width: 1.5,
        ),
      ),
      child: Center(
        child: Text(
          initials,
          style: TextStyle(
            fontSize: size * 0.42,
            fontWeight: FontWeight.w800,
            color: BrandColors.indigoDark,
          ),
        ),
      ),
    );
  }
}

class ChildSwitcherBar extends StatelessWidget {
  final List<StudentModel> children;
  final StudentModel? selectedChild;
  final ValueChanged<StudentModel> onSelect;

  const ChildSwitcherBar({
    super.key,
    required this.children,
    required this.selectedChild,
    required this.onSelect,
  });

  @override
  Widget build(BuildContext context) {
    if (children.length <= 1) return const SizedBox.shrink();

    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 4, 16, 8),
      child: children.length == 2
          ? Row(
              children: [
                Expanded(
                  child: _ChildPillCard(
                    child: children[0],
                    selected: selectedChild?.id == children[0].id,
                    onTap: () => onSelect(children[0]),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: _ChildPillCard(
                    child: children[1],
                    selected: selectedChild?.id == children[1].id,
                    onTap: () => onSelect(children[1]),
                  ),
                ),
              ],
            )
          : SizedBox(
              height: 54,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                itemCount: children.length,
                separatorBuilder: (_, _) => const SizedBox(width: 10),
                itemBuilder: (_, index) {
                  final child = children[index];
                  return SizedBox(
                    width: 180,
                    child: _ChildPillCard(
                      child: child,
                      selected: selectedChild?.id == child.id,
                      onTap: () => onSelect(child),
                    ),
                  );
                },
              ),
            ),
    );
  }
}

class _ChildPillCard extends StatelessWidget {
  final StudentModel child;
  final bool selected;
  final VoidCallback onTap;

  const _ChildPillCard({
    required this.child,
    required this.selected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Material(
      color: selected ? BrandColors.orange : Colors.white,
      elevation: selected ? 3 : 1,
      shadowColor: selected
          ? BrandColors.orange.withValues(alpha: 0.35)
          : Colors.black.withValues(alpha: 0.08),
      borderRadius: BorderRadius.circular(14),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(14),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(14),
            border: Border.all(
              color: selected ? BrandColors.orange : const Color(0xFFD5DFEF),
              width: 1.2,
            ),
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              if (selected) ...[
                const Icon(Icons.check, color: Colors.white, size: 17),
                const SizedBox(width: 6),
              ],
              Flexible(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      child.name.toUpperCase(),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w800,
                        letterSpacing: 0.2,
                        color: selected ? Colors.white : BrandColors.slateDark,
                      ),
                    ),
                    const SizedBox(height: 1),
                    Text(
                      '(${child.className})',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        fontSize: 11.5,
                        fontWeight: FontWeight.w700,
                        color: selected
                            ? Colors.white.withValues(alpha: 0.95)
                            : BrandColors.slateDark,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class CurvedHeaderClipper extends CustomClipper<Path> {
  @override
  Path getClip(Size size) {
    final path = Path();
    path.lineTo(0, size.height - 20);
    path.quadraticBezierTo(
      size.width * 0.25,
      size.height,
      size.width * 0.55,
      size.height - 14,
    );
    path.quadraticBezierTo(
      size.width * 0.82,
      size.height - 26,
      size.width,
      size.height - 8,
    );
    path.lineTo(size.width, 0);
    path.close();
    return path;
  }

  @override
  bool shouldReclip(covariant CustomClipper<Path> oldClipper) => false;
}

class SchoolBuildingWatermarkPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final fill = Paint()
      ..color = Colors.white.withValues(alpha: 0.11)
      ..style = PaintingStyle.fill;
    final windowFill = Paint()
      ..color = const Color(0xFF173679).withValues(alpha: 0.35)
      ..style = PaintingStyle.fill;

    // Main central school block
    final centerRect = Rect.fromLTWH(
      size.width * 0.28,
      size.height * 0.24,
      size.width * 0.44,
      size.height * 0.76,
    );
    canvas.drawRect(centerRect, fill);

    // Pediment roof
    final roof = Path()
      ..moveTo(size.width * 0.24, size.height * 0.24)
      ..lineTo(size.width * 0.50, size.height * 0.06)
      ..lineTo(size.width * 0.76, size.height * 0.24)
      ..close();
    canvas.drawPath(roof, fill);

    // Side wings
    canvas.drawRect(
      Rect.fromLTWH(0, size.height * 0.42, size.width * 0.28, size.height * 0.58),
      fill,
    );
    canvas.drawRect(
      Rect.fromLTWH(
          size.width * 0.72, size.height * 0.42, size.width * 0.28, size.height * 0.58),
      fill,
    );

    // Subtle window grid
    for (var row = 0; row < 2; row++) {
      for (var col = 0; col < 6; col++) {
        canvas.drawRect(
          Rect.fromLTWH(
            size.width * (0.06 + col * 0.155),
            size.height * (0.50 + row * 0.20),
            size.width * 0.07,
            size.height * 0.11,
          ),
          windowFill,
        );
      }
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

class BottomSkyWavePainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final wave1 = Paint()
      ..color = const Color(0xFFDCEAFE).withValues(alpha: 0.75)
      ..style = PaintingStyle.fill;

    final p1 = Path()
      ..moveTo(0, size.height * 0.52)
      ..quadraticBezierTo(
        size.width * 0.25,
        size.height * 0.25,
        size.width * 0.58,
        size.height * 0.55,
      )
      ..quadraticBezierTo(
        size.width * 0.85,
        size.height * 0.78,
        size.width,
        size.height * 0.35,
      )
      ..lineTo(size.width, size.height)
      ..lineTo(0, size.height)
      ..close();
    canvas.drawPath(p1, wave1);

    final wave2 = Paint()
      ..color = const Color(0xFFC7DFFE).withValues(alpha: 0.55)
      ..style = PaintingStyle.fill;
    final p2 = Path()
      ..moveTo(0, size.height * 0.78)
      ..quadraticBezierTo(
        size.width * 0.38,
        size.height * 0.95,
        size.width * 0.72,
        size.height * 0.68,
      )
      ..quadraticBezierTo(
        size.width * 0.88,
        size.height * 0.56,
        size.width,
        size.height * 0.72,
      )
      ..lineTo(size.width, size.height)
      ..lineTo(0, size.height)
      ..close();
    canvas.drawPath(p2, wave2);
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

class BooksAndPencilsIllustration extends StatelessWidget {
  const BooksAndPencilsIllustration({super.key});

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: 148,
      height: 102,
      child: CustomPaint(painter: _BooksIllustrationPainter()),
    );
  }
}

class _BooksIllustrationPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    // Leaf silhouettes
    final leafPaint = Paint()..color = const Color(0xFFBFDBFE);
    final leafPath = Path()
      ..moveTo(18, 92)
      ..quadraticBezierTo(2, 55, 22, 24)
      ..quadraticBezierTo(44, 52, 28, 92)
      ..close();
    canvas.drawPath(leafPath, leafPaint);

    // Pencil holder cup
    final cupRect = RRect.fromRectAndRadius(
      const Rect.fromLTWH(34, 42, 22, 26),
      const Radius.circular(4),
    );
    canvas.drawRRect(cupRect, Paint()..color = const Color(0xFF2563EB));

    // Pencils inside cup
    final pencilColors = [
      const Color(0xFFF59E0B),
      const Color(0xFFF97316),
      const Color(0xFF1E3A8A),
    ];
    for (var i = 0; i < 3; i++) {
      final px = 38.0 + i * 6.0;
      canvas.drawRect(
        Rect.fromLTWH(px, 22.0 + (i % 2) * 3, 3.5, 20),
        Paint()..color = pencilColors[i],
      );
    }

    // Bottom thick navy book
    canvas.drawRRect(
      RRect.fromRectAndRadius(
        const Rect.fromLTWH(30, 74, 108, 22),
        const Radius.circular(5),
      ),
      Paint()..color = const Color(0xFF1E293B),
    );
    canvas.drawRRect(
      RRect.fromRectAndRadius(
        const Rect.fromLTWH(36, 78, 98, 13),
        const Radius.circular(3),
      ),
      Paint()..color = const Color(0xFFF1F5F9),
    );

    // Middle orange book
    canvas.drawRRect(
      RRect.fromRectAndRadius(
        const Rect.fromLTWH(46, 56, 84, 18),
        const Radius.circular(4),
      ),
      Paint()..color = const Color(0xFFF97316),
    );
    canvas.drawRRect(
      RRect.fromRectAndRadius(
        const Rect.fromLTWH(52, 60, 74, 9),
        const Radius.circular(2),
      ),
      Paint()..color = const Color(0xFFFFEDD5),
    );

    // Top blue book
    canvas.drawRRect(
      RRect.fromRectAndRadius(
        const Rect.fromLTWH(58, 38, 68, 18),
        const Radius.circular(4),
      ),
      Paint()..color = const Color(0xFF2563EB),
    );
    canvas.drawRRect(
      RRect.fromRectAndRadius(
        const Rect.fromLTWH(64, 42, 58, 9),
        const Radius.circular(2),
      ),
      Paint()..color = const Color(0xFFDBEAFE),
    );
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

class ProgressTrendChart extends StatelessWidget {
  final List<ExamSummaryModel> exams;

  const ProgressTrendChart({super.key, required this.exams});

  @override
  Widget build(BuildContext context) {
    final evaluated = exams.where((e) => e.percentage != null).toList();
    if (evaluated.isEmpty) {
      return const Padding(
        padding: EdgeInsets.symmetric(vertical: 16),
        child: Center(
          child: Text(
            'Exam percentage chart will appear after marks are published.',
            style: TextStyle(color: Colors.black54, fontSize: 13),
          ),
        ),
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SizedBox(
          height: 150,
          width: double.infinity,
          child: CustomPaint(
            painter: _TrendBarPainter(evaluated),
          ),
        ),
        const SizedBox(height: 8),
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceAround,
          children: evaluated.map((ex) {
            final shortName = ex.examName
                .replaceAll(' Examination', '')
                .replaceAll(' Test', '');
            return Flexible(
              child: Text(
                shortName,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.w600,
                  color: Color(0xFF475569),
                ),
              ),
            );
          }).toList(),
        ),
      ],
    );
  }
}

class _TrendBarPainter extends CustomPainter {
  final List<ExamSummaryModel> exams;

  _TrendBarPainter(this.exams);

  @override
  void paint(Canvas canvas, Size size) {
    final gridPaint = Paint()
      ..color = const Color(0xFFE2E8F0)
      ..strokeWidth = 1;

    for (var i = 0; i <= 4; i++) {
      final y = size.height * (i / 4);
      canvas.drawLine(Offset(0, y), Offset(size.width, y), gridPaint);
    }

    final slotWidth = size.width / exams.length;
    final barWidth = slotWidth.clamp(22.0, 44.0) * 0.55;

    for (var i = 0; i < exams.length; i++) {
      final pct = (exams[i].percentage ?? 0).clamp(0.0, 100.0);
      final barHeight = ((size.height - 24) * pct) / 100.0;
      final left = (slotWidth * i) + (slotWidth - barWidth) / 2;
      final top = (size.height - 4) - barHeight;
      final rect = RRect.fromRectAndRadius(
        Rect.fromLTWH(left, top, barWidth, barHeight),
        const Radius.circular(8),
      );

      final barPaint = Paint()
        ..shader = const LinearGradient(
          begin: Alignment.bottomCenter,
          end: Alignment.topCenter,
          colors: [BrandColors.bluePrimary, BrandColors.orange],
        ).createShader(rect.outerRect);

      canvas.drawRRect(rect, barPaint);

      final tp = TextPainter(
        text: TextSpan(
          text: '${pct.toStringAsFixed(pct == pct.roundToDouble() ? 0 : 1)}%',
          style: const TextStyle(
            fontSize: 11,
            fontWeight: FontWeight.w800,
            color: BrandColors.slateDark,
          ),
        ),
        textDirection: TextDirection.ltr,
      )..layout();
      tp.paint(
        canvas,
        Offset(
            left + (barWidth - tp.width) / 2, (top - 18).clamp(0.0, size.height)),
      );
    }
  }

  @override
  bool shouldRepaint(covariant _TrendBarPainter oldDelegate) =>
      oldDelegate.exams != exams;
}
