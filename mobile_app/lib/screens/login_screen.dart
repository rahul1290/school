import 'package:flutter/material.dart';

import '../config/app_config.dart';
import '../state/app_controller.dart';
import '../widgets/brand_widgets.dart';

class LoginScreen extends StatefulWidget {
  final AppController controller;

  const LoginScreen({super.key, required this.controller});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen>
    with SingleTickerProviderStateMixin {
  late final TabController _tabController;
  final _mobileCtrl = TextEditingController();
  final _verifyValueCtrl = TextEditingController();
  final _pinCtrl = TextEditingController();
  String _verificationType = 'dob';

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 2, vsync: this);
  }

  @override
  void dispose() {
    _tabController.dispose();
    _mobileCtrl.dispose();
    _verifyValueCtrl.dispose();
    _pinCtrl.dispose();
    super.dispose();
  }

  Future<void> _pickDob() async {
    final now = DateTime.now();
    final picked = await showDatePicker(
      context: context,
      initialDate: DateTime(now.year - 8, 1, 1),
      firstDate: DateTime(2000),
      lastDate: now,
    );
    if (picked != null) {
      final dd = picked.day.toString().padLeft(2, '0');
      final mm = picked.month.toString().padLeft(2, '0');
      _verifyValueCtrl.text = '$dd-$mm-${picked.year}';
    }
  }

  Future<void> _openServerSettingsDialog() async {
    final urlCtrl = TextEditingController(text: widget.controller.api.baseUrl);
    await showDialog<void>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Server API URL'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Default live website URL is configured automatically. Change only for local emulator/LAN testing.',
              style: TextStyle(fontSize: 12, color: Colors.black54),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: urlCtrl,
              decoration: const InputDecoration(
                labelText: 'API Base URL',
                border: OutlineInputBorder(),
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () {
              urlCtrl.text = AppConfig.defaultApiBaseUrl;
            },
            child: const Text('Reset Default'),
          ),
          ElevatedButton(
            onPressed: () async {
              await widget.controller.updateServerUrl(urlCtrl.text);
              if (ctx.mounted) Navigator.pop(ctx);
            },
            child: const Text('Save'),
          ),
        ],
      ),
    );
  }

  Future<void> _submitVerifyLogin() async {
    final mobile = _mobileCtrl.text.trim();
    final val = _verifyValueCtrl.text.trim();
    if (mobile.isEmpty || val.isEmpty) {
      _showSnack('Please enter both Mobile Number and Verification Detail.');
      return;
    }

    final ok = await widget.controller.verifyLogin(
      mobile: mobile,
      verificationType: _verificationType,
      verificationValue: val,
    );
    if (!ok && mounted && widget.controller.errorMessage != null) {
      _showSnack(widget.controller.errorMessage!);
    }
  }

  Future<void> _submitPinLogin() async {
    final mobile = _mobileCtrl.text.trim();
    final pin = _pinCtrl.text.trim();
    if (mobile.isEmpty || pin.length < 4) {
      _showSnack('Please enter Mobile Number and 4–6 digit PIN.');
      return;
    }

    final ok = await widget.controller.pinLogin(mobile: mobile, pin: pin);
    if (!ok && mounted && widget.controller.errorMessage != null) {
      _showSnack(widget.controller.errorMessage!);
    }
  }

  void _showSnack(String msg) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(msg), backgroundColor: Colors.red.shade700),
    );
  }

  @override
  Widget build(BuildContext context) {
    final isLoading = widget.controller.loadingAuth;

    return Scaffold(
      backgroundColor: BrandColors.surfaceBg,
      body: SafeArea(
        child: SingleChildScrollView(
          child: Column(
            children: [
              // Signature Blue Curved School Banner
              ClipPath(
                clipper: CurvedHeaderClipper(),
                child: Container(
                  width: double.infinity,
                  padding: const EdgeInsets.fromLTRB(20, 14, 20, 38),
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
                  child: Stack(
                    children: [
                      Positioned(
                        right: 0,
                        bottom: 0,
                        width: 220,
                        height: 110,
                        child: IgnorePointer(
                          child: CustomPaint(
                            painter: SchoolBuildingWatermarkPainter(),
                          ),
                        ),
                      ),
                      Column(
                        children: [
                          Align(
                            alignment: Alignment.topRight,
                            child: IconButton(
                              tooltip: 'Server Settings',
                              icon: const Icon(Icons.settings,
                                  color: Colors.white70),
                              onPressed: _openServerSettingsDialog,
                            ),
                          ),
                          Image.asset(
                            'assets/images/logo.png',
                            height: 64,
                            width: 64,
                            errorBuilder: (_, _, _) => const Icon(
                              Icons.school,
                              size: 48,
                              color: Colors.white,
                            ),
                          ),
                          const SizedBox(height: 12),
                          const Text(
                            AppConfig.schoolName,
                            textAlign: TextAlign.center,
                            style: TextStyle(
                              color: Colors.white,
                              fontSize: 22,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                          const SizedBox(height: 4),
                          const Text(
                            AppConfig.schoolLocation,
                            style:
                                TextStyle(color: Colors.white70, fontSize: 13),
                          ),
                          const SizedBox(height: 10),
                          Container(
                            padding: const EdgeInsets.symmetric(
                                horizontal: 14, vertical: 5),
                            decoration: BoxDecoration(
                              color: BrandColors.amber.withValues(alpha: 0.2),
                              borderRadius: BorderRadius.circular(20),
                              border: Border.all(
                                  color:
                                      BrandColors.amber.withValues(alpha: 0.5)),
                            ),
                            child: const Text(
                              'Parent Portal App',
                              style: TextStyle(
                                color: Color(0xFFFDE68A),
                                fontWeight: FontWeight.w700,
                                fontSize: 12,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
              ),

              Padding(
                padding: const EdgeInsets.all(20),
                child: Card(
                  elevation: 3,
                  shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(20)),
                  child: Padding(
                    padding: const EdgeInsets.all(20),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Container(
                          decoration: BoxDecoration(
                            color: const Color(0xFFF1F5F9),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: TabBar(
                            controller: _tabController,
                            indicator: BoxDecoration(
                              color: BrandColors.indigo,
                              borderRadius: BorderRadius.circular(10),
                            ),
                            labelColor: Colors.white,
                            unselectedLabelColor: const Color(0xFF475569),
                            indicatorSize: TabBarIndicatorSize.tab,
                            dividerColor: Colors.transparent,
                            labelStyle: const TextStyle(
                              fontWeight: FontWeight.w700,
                              fontSize: 13,
                            ),
                            tabs: const [
                              Tab(text: 'First-Time / Verify'),
                              Tab(text: 'Quick PIN Login'),
                            ],
                          ),
                        ),
                        const SizedBox(height: 20),

                        TextField(
                          controller: _mobileCtrl,
                          keyboardType: TextInputType.phone,
                          decoration: const InputDecoration(
                            labelText: 'Registered Parent Mobile Number',
                            hintText: 'e.g. 9876543210',
                            prefixIcon: Icon(Icons.phone_android),
                            border: OutlineInputBorder(),
                          ),
                        ),
                        const SizedBox(height: 16),

                        SizedBox(
                          height: 230,
                          child: TabBarView(
                            controller: _tabController,
                            children: [
                              // Tab 1: Verify Mobile + DOB or Admission No
                              Column(
                                crossAxisAlignment: CrossAxisAlignment.stretch,
                                children: [
                                  SegmentedButton<String>(
                                    segments: const [
                                      ButtonSegment(
                                        value: 'dob',
                                        label: Text('Child DOB'),
                                        icon: Icon(Icons.cake_outlined, size: 16),
                                      ),
                                      ButtonSegment(
                                        value: 'admission_no',
                                        label: Text('Admission No'),
                                        icon: Icon(Icons.badge_outlined, size: 16),
                                      ),
                                    ],
                                    selected: {_verificationType},
                                    onSelectionChanged: (sel) {
                                      setState(() {
                                        _verificationType = sel.first;
                                        _verifyValueCtrl.clear();
                                      });
                                    },
                                  ),
                                  const SizedBox(height: 14),
                                  TextField(
                                    controller: _verifyValueCtrl,
                                    keyboardType: _verificationType == 'dob'
                                        ? TextInputType.datetime
                                        : TextInputType.text,
                                    decoration: InputDecoration(
                                      labelText: _verificationType == 'dob'
                                          ? 'Date of Birth (DD-MM-YYYY)'
                                          : 'Student Admission No',
                                      hintText: _verificationType == 'dob'
                                          ? 'e.g. 14-05-2018'
                                          : 'e.g. GVN-501',
                                      prefixIcon: Icon(
                                        _verificationType == 'dob'
                                            ? Icons.calendar_today
                                            : Icons.confirmation_number_outlined,
                                      ),
                                      suffixIcon: _verificationType == 'dob'
                                          ? IconButton(
                                              icon: const Icon(Icons.date_range),
                                              onPressed: _pickDob,
                                            )
                                          : null,
                                      border: const OutlineInputBorder(),
                                    ),
                                  ),
                                  const Spacer(),
                                  SizedBox(
                                    height: 48,
                                    child: ElevatedButton(
                                      onPressed:
                                          isLoading ? null : _submitVerifyLogin,
                                      style: ElevatedButton.styleFrom(
                                        backgroundColor: BrandColors.orange,
                                        foregroundColor: Colors.white,
                                        shape: RoundedRectangleBorder(
                                          borderRadius:
                                              BorderRadius.circular(12),
                                        ),
                                      ),
                                      child: isLoading
                                          ? const SizedBox(
                                              width: 22,
                                              height: 22,
                                              child: CircularProgressIndicator(
                                                strokeWidth: 2.5,
                                                color: Colors.white,
                                              ),
                                            )
                                          : const Text(
                                              'Verify & Sign In',
                                              style: TextStyle(
                                                fontWeight: FontWeight.w700,
                                                fontSize: 15,
                                              ),
                                            ),
                                    ),
                                  ),
                                ],
                              ),

                              // Tab 2: Returning PIN Login
                              Column(
                                crossAxisAlignment: CrossAxisAlignment.stretch,
                                children: [
                                  const Text(
                                    'Sign in faster with the 4–6 digit PIN you created inside the app.',
                                    style: TextStyle(
                                        fontSize: 12, color: Colors.black54),
                                  ),
                                  const SizedBox(height: 14),
                                  TextField(
                                    controller: _pinCtrl,
                                    obscureText: true,
                                    keyboardType: TextInputType.number,
                                    maxLength: 6,
                                    decoration: const InputDecoration(
                                      labelText: 'Security PIN (4–6 digits)',
                                      prefixIcon: Icon(Icons.lock_outline),
                                      border: OutlineInputBorder(),
                                      counterText: '',
                                    ),
                                  ),
                                  const Spacer(),
                                  SizedBox(
                                    height: 48,
                                    child: ElevatedButton(
                                      onPressed:
                                          isLoading ? null : _submitPinLogin,
                                      style: ElevatedButton.styleFrom(
                                        backgroundColor: BrandColors.indigo,
                                        foregroundColor: Colors.white,
                                        shape: RoundedRectangleBorder(
                                          borderRadius:
                                              BorderRadius.circular(12),
                                        ),
                                      ),
                                      child: isLoading
                                          ? const SizedBox(
                                              width: 22,
                                              height: 22,
                                              child: CircularProgressIndicator(
                                                strokeWidth: 2.5,
                                                color: Colors.white,
                                              ),
                                            )
                                          : const Text(
                                              'Sign In with PIN',
                                              style: TextStyle(
                                                fontWeight: FontWeight.w700,
                                                fontSize: 15,
                                              ),
                                            ),
                                    ),
                                  ),
                                ],
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
