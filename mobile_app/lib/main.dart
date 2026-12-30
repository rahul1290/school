import 'package:flutter/material.dart';

import 'screens/dashboard_shell.dart';
import 'screens/login_screen.dart';
import 'state/app_controller.dart';
import 'widgets/brand_widgets.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(const GyanodayParentApp());
}

class GyanodayParentApp extends StatefulWidget {
  final AppController? controller;

  const GyanodayParentApp({super.key, this.controller});

  @override
  State<GyanodayParentApp> createState() => _GyanodayParentAppState();
}

class _GyanodayParentAppState extends State<GyanodayParentApp> {
  late final AppController _controller;

  @override
  void initState() {
    super.initState();
    _controller = widget.controller ?? AppController();
    if (!_controller.initialized) {
      _controller.bootstrap();
    }
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _controller,
      builder: (context, _) {
        return MaterialApp(
          title: 'Gyanoday Vidya Niketan Parent',
          debugShowCheckedModeBanner: false,
          theme: ThemeData(
            useMaterial3: true,
            colorScheme: ColorScheme.fromSeed(
              seedColor: BrandColors.indigo,
              primary: BrandColors.indigo,
              secondary: BrandColors.orange,
            ),
            scaffoldBackgroundColor: BrandColors.surfaceBg,
          ),
          home: !_controller.initialized
              ? const _SplashView()
              : _controller.isAuthenticated
                  ? DashboardShell(controller: _controller)
                  : LoginScreen(controller: _controller),
        );
      },
    );
  }
}

class _SplashView extends StatelessWidget {
  const _SplashView();

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: BrandColors.indigoDark,
      body: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              padding: const EdgeInsets.all(8),
              decoration: const BoxDecoration(
                color: Colors.white,
                shape: BoxShape.circle,
              ),
              child: Image.asset(
                'assets/images/logo.png',
                height: 72,
                width: 72,
                errorBuilder: (_, _, _) => const Icon(
                  Icons.school,
                  size: 56,
                  color: BrandColors.indigoDark,
                ),
              ),
            ),
            const SizedBox(height: 16),
            const Text(
              'Gyanoday Vidya Niketan',
              style: TextStyle(
                color: Colors.white,
                fontSize: 20,
                fontWeight: FontWeight.w800,
              ),
            ),
            const SizedBox(height: 16),
            const CircularProgressIndicator(color: BrandColors.amber),
          ],
        ),
      ),
    );
  }
}
