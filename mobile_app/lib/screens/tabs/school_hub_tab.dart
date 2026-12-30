import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../models/parent_models.dart';
import '../../state/app_controller.dart';
import '../../widgets/brand_widgets.dart';

class SchoolHubTab extends StatefulWidget {
  final AppController controller;

  const SchoolHubTab({super.key, required this.controller});

  @override
  State<SchoolHubTab> createState() => _SchoolHubTabState();
}

class _SchoolHubTabState extends State<SchoolHubTab> {
  int _sectionIndex = 0;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        widget.controller.loadSchoolHub();
      }
    });
  }

  Future<void> _openExternalUrl(String? rawUrl) async {
    if (rawUrl == null || rawUrl.isEmpty) return;
    final uri = Uri.tryParse(rawUrl);
    if (uri != null) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  @override
  Widget build(BuildContext context) {
    final hub = widget.controller.schoolHub;

    if (widget.controller.loadingSchoolHub && hub == null) {
      return const Center(child: CircularProgressIndicator());
    }

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
          child: SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: SegmentedButton<int>(
              segments: const [
                ButtonSegment(value: 0, label: Text('Calendars')),
                ButtonSegment(value: 1, label: Text('Academics')),
                ButtonSegment(value: 2, label: Text('Facilities')),
                ButtonSegment(value: 3, label: Text('Faculty')),
              ],
              selected: {_sectionIndex},
              onSelectionChanged: (sel) =>
                  setState(() => _sectionIndex = sel.first),
            ),
          ),
        ),
        Expanded(
          child: RefreshIndicator(
            onRefresh: () => widget.controller.loadSchoolHub(force: true),
            child: hub == null
                ? ListView(
                    children: const [
                      SizedBox(height: 80),
                      Center(child: Text('Pull down to load school updates.')),
                    ],
                  )
                : _buildSectionBody(hub),
          ),
        ),
      ],
    );
  }

  Widget _buildSectionBody(SchoolHubModel hub) {
    if (_sectionIndex == 0) {
      if (hub.calendars.isEmpty) {
        return ListView(
          children: const [
            SizedBox(height: 80),
            Center(child: Text('No academic calendars published yet.')),
          ],
        );
      }
      return ListView.separated(
        padding: const EdgeInsets.all(16),
        itemCount: hub.calendars.length,
        separatorBuilder: (_, _) => const SizedBox(height: 10),
        itemBuilder: (_, i) {
          final cal = hub.calendars[i];
          return Card(
            shape:
                RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
            child: ListTile(
              contentPadding: const EdgeInsets.all(14),
              leading: CircleAvatar(
                backgroundColor: Colors.indigo.shade50,
                child: const Icon(Icons.calendar_month,
                    color: BrandColors.indigoDark),
              ),
              title: Text(
                cal.title,
                style: const TextStyle(fontWeight: FontWeight.w800),
              ),
              subtitle: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('Session: ${cal.academicYear}',
                      style: const TextStyle(
                          fontSize: 12,
                          color: BrandColors.indigo,
                          fontWeight: FontWeight.w700)),
                  if (cal.description != null)
                    Padding(
                      padding: const EdgeInsets.only(top: 4),
                      child: Text(cal.description!,
                          style: const TextStyle(fontSize: 12)),
                    ),
                ],
              ),
              trailing: cal.downloadUrl != null || cal.documentUrl != null
                  ? IconButton(
                      tooltip: 'View / Download Calendar',
                      icon: const Icon(Icons.open_in_new,
                          color: BrandColors.orange),
                      onPressed: () => _openExternalUrl(
                          cal.downloadUrl ?? cal.documentUrl),
                    )
                  : null,
            ),
          );
        },
      );
    }

    if (_sectionIndex == 1 || _sectionIndex == 2) {
      final list = _sectionIndex == 1 ? hub.academics : hub.facilities;
      if (list.isEmpty) {
        return ListView(
          children: const [
            SizedBox(height: 80),
            Center(child: Text('No entries found.')),
          ],
        );
      }
      return ListView.separated(
        padding: const EdgeInsets.all(16),
        itemCount: list.length,
        separatorBuilder: (_, _) => const SizedBox(height: 10),
        itemBuilder: (_, i) {
          final item = list[i];
          return Card(
            shape:
                RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
            child: ExpansionTile(
              initiallyExpanded: i == 0,
              title: Text(
                item.title,
                style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15),
              ),
              childrenPadding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
              children: [
                if (item.descriptionPlain.isNotEmpty)
                  Align(
                    alignment: Alignment.centerLeft,
                    child: Text(
                      item.descriptionPlain,
                      style: const TextStyle(
                          fontSize: 13, height: 1.5, color: Color(0xFF334155)),
                    ),
                  ),
                if (item.bulletPoints.isNotEmpty) ...[
                  const SizedBox(height: 10),
                  if (item.bulletTitle != null)
                    Align(
                      alignment: Alignment.centerLeft,
                      child: Padding(
                        padding: const EdgeInsets.only(bottom: 6),
                        child: Text(
                          item.bulletTitle!,
                          style: const TextStyle(
                            fontWeight: FontWeight.w700,
                            fontSize: 13,
                            color: BrandColors.indigoDark,
                          ),
                        ),
                      ),
                    ),
                  ...item.bulletPoints.map(
                    (pt) => Padding(
                      padding: const EdgeInsets.only(bottom: 4),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text('• ',
                              style: TextStyle(
                                  color: BrandColors.orange,
                                  fontWeight: FontWeight.w900)),
                          Expanded(
                            child: Text(pt, style: const TextStyle(fontSize: 13)),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              ],
            ),
          );
        },
      );
    }

    // Faculty list
    if (hub.faculties.isEmpty) {
      return ListView(
        children: const [
          SizedBox(height: 80),
          Center(child: Text('Faculty directory will be updated soon.')),
        ],
      );
    }

    return GridView.builder(
      padding: const EdgeInsets.all(16),
      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 2,
        crossAxisSpacing: 12,
        mainAxisSpacing: 12,
        childAspectRatio: 0.82,
      ),
      itemCount: hub.faculties.length,
      itemBuilder: (_, i) {
        final member = hub.faculties[i];
        return Card(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
          child: Padding(
            padding: const EdgeInsets.all(12),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                CircleAvatar(
                  radius: 34,
                  backgroundColor: Colors.indigo.shade50,
                  backgroundImage:
                      member.photoUrl != null && member.photoUrl!.isNotEmpty
                          ? NetworkImage(member.photoUrl!)
                          : null,
                  child: member.photoUrl == null || member.photoUrl!.isEmpty
                      ? Text(
                          member.name.isNotEmpty
                              ? member.name[0].toUpperCase()
                              : 'F',
                          style: const TextStyle(
                            fontSize: 24,
                            fontWeight: FontWeight.w800,
                            color: BrandColors.indigoDark,
                          ),
                        )
                      : null,
                ),
                const SizedBox(height: 10),
                Text(
                  member.name,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                      fontWeight: FontWeight.w800, fontSize: 13),
                ),
                if (member.qualification != null)
                  Padding(
                    padding: const EdgeInsets.only(top: 3),
                    child: Text(
                      member.qualification!,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      textAlign: TextAlign.center,
                      style: const TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                        color: BrandColors.indigo,
                      ),
                    ),
                  ),
                if (member.designation != null)
                  Padding(
                    padding: const EdgeInsets.only(top: 2),
                    child: Text(
                      member.designation!,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 10, color: Colors.black54),
                    ),
                  ),
              ],
            ),
          ),
        );
      },
    );
  }
}
