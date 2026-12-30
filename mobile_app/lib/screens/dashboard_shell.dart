import 'package:flutter/material.dart';

import '../state/app_controller.dart';
import '../widgets/brand_widgets.dart';
import 'tabs/overview_tab.dart';
import 'tabs/profile_tab.dart';
import 'tabs/progress_tab.dart';
import 'tabs/school_hub_tab.dart';

class DashboardShell extends StatefulWidget {
  final AppController controller;

  const DashboardShell({super.key, required this.controller});

  @override
  State<DashboardShell> createState() => _DashboardShellState();
}

class _DashboardShellState extends State<DashboardShell> {
  int _tabIndex = 0;
  bool _promptedSetPin = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _maybePromptPinSetup();
    });
  }

  Future<void> _maybePromptPinSetup() async {
    if (_promptedSetPin || widget.controller.hasPin || !mounted) return;
    _promptedSetPin = true;
    await showPinDialog(context, widget.controller, isFirstTimePrompt: true);
  }

  static Future<void> showPinDialog(
    BuildContext context,
    AppController controller, {
    bool isFirstTimePrompt = false,
  }) async {
    final pinCtrl = TextEditingController();
    final confirmCtrl = TextEditingController();

    await showDialog<void>(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        title: Text(
          isFirstTimePrompt
              ? 'Set Quick Login PIN?'
              : (controller.hasPin
                  ? 'Change Quick Login PIN'
                  : 'Set Quick Login PIN'),
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              isFirstTimePrompt
                  ? 'Create a 4–6 digit PIN so you do not have to enter your child’s Date of Birth next time.'
                  : 'Enter a new 4–6 digit PIN for fast parent login.',
              style: const TextStyle(fontSize: 13, color: Colors.black54),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: pinCtrl,
              keyboardType: TextInputType.number,
              obscureText: true,
              maxLength: 6,
              decoration: const InputDecoration(
                labelText: 'Enter PIN (4–6 digits)',
                border: OutlineInputBorder(),
                counterText: '',
              ),
            ),
            const SizedBox(height: 10),
            TextField(
              controller: confirmCtrl,
              keyboardType: TextInputType.number,
              obscureText: true,
              maxLength: 6,
              decoration: const InputDecoration(
                labelText: 'Confirm PIN',
                border: OutlineInputBorder(),
                counterText: '',
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: Text(isFirstTimePrompt ? 'Later' : 'Cancel'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: BrandColors.bluePrimary,
              foregroundColor: Colors.white,
            ),
            onPressed: () async {
              if (pinCtrl.text.length < 4 || pinCtrl.text != confirmCtrl.text) {
                ScaffoldMessenger.of(ctx).showSnackBar(
                  const SnackBar(
                    content: Text('PINs must match and be 4–6 digits.'),
                  ),
                );
                return;
              }
              final messenger = ScaffoldMessenger.of(context);
              final ok = await controller.setPin(
                pin: pinCtrl.text.trim(),
                pinConfirmation: confirmCtrl.text.trim(),
              );
              if (ctx.mounted && ok) {
                Navigator.pop(ctx);
                messenger.showSnackBar(
                  const SnackBar(content: Text('Quick Login PIN saved!')),
                );
              }
            },
            child: const Text('Save PIN'),
          ),
        ],
      ),
    );
  }

  void _openNotificationsSheet(BuildContext context) {
    final exams = widget.controller.progressExams;
    final calendars = widget.controller.schoolHub?.calendars ?? const [];

    showModalBottomSheet<void>(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) => Padding(
        padding: const EdgeInsets.fromLTRB(20, 18, 20, 24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Recent Academic Updates',
              style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.w800,
                color: BrandColors.slateDark,
              ),
            ),
            const SizedBox(height: 12),
            if (exams.isEmpty && calendars.isEmpty)
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 16),
                child: Text(
                  'No new published exam results or calendar notices right now.',
                  style: TextStyle(color: Colors.black54),
                ),
              ),
            ...exams.take(3).map(
                  (e) => ListTile(
                    contentPadding: EdgeInsets.zero,
                    leading: CircleAvatar(
                      backgroundColor: Colors.orange.shade50,
                      child: const Icon(Icons.assignment_turned_in,
                          color: BrandColors.orange),
                    ),
                    title: Text('${e.examName} Results Published',
                        style: const TextStyle(fontWeight: FontWeight.w700)),
                    subtitle: Text(
                        '${e.percentage != null ? '${e.percentage}% • ' : ''}${e.resultStatus}'),
                    onTap: () {
                      Navigator.pop(ctx);
                      setState(() => _tabIndex = 1);
                    },
                  ),
                ),
            ...calendars.take(2).map(
                  (c) => ListTile(
                    contentPadding: EdgeInsets.zero,
                    leading: CircleAvatar(
                      backgroundColor: Colors.indigo.shade50,
                      child: const Icon(Icons.calendar_month,
                          color: BrandColors.bluePrimary),
                    ),
                    title: Text(c.title,
                        style: const TextStyle(fontWeight: FontWeight.w700)),
                    subtitle: Text('Academic Calendar • ${c.academicYear}'),
                    onTap: () {
                      Navigator.pop(ctx);
                      setState(() => _tabIndex = 2);
                      widget.controller.loadSchoolHub();
                    },
                  ),
                ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final ctrl = widget.controller;
    final parentName = ctrl.parent?.parentName ?? 'Parent';
    final badgeCount =
        (ctrl.overview?.publishedExamsCount ?? ctrl.progressExams.length) +
            (ctrl.schoolHub?.calendars.length ?? 0);

    final pages = [
      OverviewTab(
        controller: ctrl,
        onOpenTab: (idx) {
          setState(() => _tabIndex = idx);
          if (idx == 2) {
            ctrl.loadSchoolHub();
          }
        },
      ),
      ProgressTab(controller: ctrl),
      SchoolHubTab(controller: ctrl),
      ProfileTab(controller: ctrl),
    ];

    return Scaffold(
      backgroundColor: BrandColors.surfaceBg,
      body: Stack(
        children: [
          // Soft bottom atmospheric waves
          Positioned(
            left: 0,
            right: 0,
            bottom: 0,
            height: 150,
            child: IgnorePointer(
              child: CustomPaint(painter: BottomSkyWavePainter()),
            ),
          ),

          Column(
            children: [
              // Signature Curved Header Banner matching reference screenshot
              ClipPath(
                clipper: CurvedHeaderClipper(),
                child: Container(
                  decoration: const BoxDecoration(
                    gradient: LinearGradient(
                      colors: [
                        BrandColors.bluePrimary,
                        BrandColors.indigoDark,
                        BrandColors.navyDeep,
                      ],
                      begin: Alignment.topLeft,
                      end: Alignment.bottomRight,
                    ),
                  ),
                  child: SafeArea(
                    bottom: false,
                    child: Stack(
                      children: [
                        // Subtle translucent school campus artwork on right
                        Positioned(
                          right: 0,
                          bottom: 0,
                          width: 210,
                          height: 84,
                          child: IgnorePointer(
                            child: CustomPaint(
                              painter: SchoolBuildingWatermarkPainter(),
                            ),
                          ),
                        ),
                        Padding(
                          padding: const EdgeInsets.fromLTRB(14, 10, 10, 26),
                          child: Row(
                            children: [
                              Image.asset(
                                'assets/images/logo.png',
                                width: 44,
                                height: 44,
                                errorBuilder: (_, _, _) => Container(
                                  width: 44,
                                  height: 44,
                                  decoration: const BoxDecoration(
                                    color: Colors.white24,
                                    shape: BoxShape.circle,
                                  ),
                                  child: const Icon(Icons.school,
                                      color: Colors.white, size: 24),
                                ),
                              ),
                              const SizedBox(width: 11),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    const Text(
                                      'Gyanoday Vidya Niketan',
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: TextStyle(
                                        color: Colors.white,
                                        fontSize: 17.5,
                                        fontWeight: FontWeight.w800,
                                        letterSpacing: 0.1,
                                      ),
                                    ),
                                    const SizedBox(height: 1),
                                    Text(
                                      'Welcome, $parentName',
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: TextStyle(
                                        color:
                                            Colors.white.withValues(alpha: 0.9),
                                        fontSize: 12.5,
                                        fontStyle: FontStyle.italic,
                                        fontWeight: FontWeight.w500,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              // Notification Bell with Red Counter Badge
                              IconButton(
                                tooltip: 'Updates',
                                onPressed: () =>
                                    _openNotificationsSheet(context),
                                icon: Stack(
                                  clipBehavior: Clip.none,
                                  children: [
                                    const Icon(
                                      Icons.notifications,
                                      color: Colors.white,
                                      size: 24,
                                    ),
                                    if (badgeCount > 0)
                                      Positioned(
                                        right: -5,
                                        top: -5,
                                        child: Container(
                                          padding: const EdgeInsets.symmetric(
                                              horizontal: 5, vertical: 1.5),
                                          decoration: const BoxDecoration(
                                            color: BrandColors.redOrange,
                                            shape: BoxShape.circle,
                                          ),
                                          child: Text(
                                            '$badgeCount',
                                            style: const TextStyle(
                                              color: Colors.white,
                                              fontSize: 10,
                                              fontWeight: FontWeight.w800,
                                            ),
                                          ),
                                        ),
                                      ),
                                  ],
                                ),
                              ),
                              IconButton(
                                tooltip: 'Refresh Data',
                                icon: const Icon(Icons.refresh,
                                    color: Colors.white, size: 24),
                                onPressed: () {
                                  ctrl.loadSelectedChildData();
                                  if (_tabIndex == 2) {
                                    ctrl.loadSchoolHub(force: true);
                                  }
                                },
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),

              // Sibling Switcher Pill Cards
              ChildSwitcherBar(
                children: ctrl.children,
                selectedChild: ctrl.selectedChild,
                onSelect: ctrl.selectChild,
              ),

              Expanded(
                child: IndexedStack(
                  index: _tabIndex,
                  children: pages,
                ),
              ),
            ],
          ),
        ],
      ),
      bottomNavigationBar: Container(
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: const BorderRadius.vertical(top: Radius.circular(20)),
          boxShadow: [
            BoxShadow(
              color: BrandColors.indigoDark.withValues(alpha: 0.08),
              blurRadius: 16,
              offset: const Offset(0, -4),
            ),
          ],
        ),
        child: SafeArea(
          top: false,
          child: SizedBox(
            height: 66,
            child: Row(
              children: [
                _BottomNavItem(
                  icon: Icons.home_rounded,
                  label: 'Home',
                  selected: _tabIndex == 0,
                  onTap: () => setState(() => _tabIndex = 0),
                ),
                _BottomNavItem(
                  icon: Icons.bar_chart_rounded,
                  label: 'Progress',
                  selected: _tabIndex == 1,
                  onTap: () => setState(() => _tabIndex = 1),
                ),
                _BottomNavItem(
                  icon: Icons.event_note_rounded,
                  label: 'School Hub',
                  selected: _tabIndex == 2,
                  onTap: () {
                    setState(() => _tabIndex = 2);
                    ctrl.loadSchoolHub();
                  },
                ),
                _BottomNavItem(
                  icon: Icons.person_rounded,
                  label: 'Profile',
                  selected: _tabIndex == 3,
                  onTap: () => setState(() => _tabIndex = 3),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _BottomNavItem extends StatelessWidget {
  final IconData icon;
  final String label;
  final bool selected;
  final VoidCallback onTap;

  const _BottomNavItem({
    required this.icon,
    required this.label,
    required this.selected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final activeColor = BrandColors.bluePrimary;
    final inactiveColor = const Color(0xFF334155);

    return Expanded(
      child: InkWell(
        onTap: onTap,
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              icon,
              size: 24,
              color: selected ? activeColor : inactiveColor,
            ),
            const SizedBox(height: 3),
            Text(
              label,
              style: TextStyle(
                fontSize: 12,
                fontWeight: selected ? FontWeight.w700 : FontWeight.w600,
                color: selected ? activeColor : inactiveColor,
              ),
            ),
            const SizedBox(height: 3),
            AnimatedContainer(
              duration: const Duration(milliseconds: 200),
              height: 2.5,
              width: selected ? 44 : 0,
              decoration: BoxDecoration(
                color: activeColor,
                borderRadius: BorderRadius.circular(2),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
