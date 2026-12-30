import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../config/app_config.dart';
import '../../state/app_controller.dart';
import '../../widgets/brand_widgets.dart';

class ProfileTab extends StatelessWidget {
  final AppController controller;

  const ProfileTab({super.key, required this.controller});

  Future<void> _changePinDialog(BuildContext context) async {
    final pinCtrl = TextEditingController();
    final confirmCtrl = TextEditingController();

    await showDialog<void>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(controller.hasPin ? 'Change Login PIN' : 'Set Login PIN'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(
              controller: pinCtrl,
              keyboardType: TextInputType.number,
              obscureText: true,
              maxLength: 6,
              decoration: const InputDecoration(
                labelText: 'New PIN (4–6 digits)',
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
            child: const Text('Cancel'),
          ),
          ElevatedButton(
            onPressed: () async {
              if (pinCtrl.text.length < 4 || pinCtrl.text != confirmCtrl.text) {
                ScaffoldMessenger.of(ctx).showSnackBar(
                  const SnackBar(
                    content: Text('PINs must match and be 4–6 digits.'),
                  ),
                );
                return;
              }
              final ok = await controller.setPin(
                pin: pinCtrl.text.trim(),
                pinConfirmation: confirmCtrl.text.trim(),
              );
              if (ctx.mounted && ok) {
                Navigator.pop(ctx);
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(content: Text('Security PIN saved!')),
                );
              }
            },
            child: const Text('Save'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final child = controller.selectedChild;
    final parent = controller.parent;

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        if (child != null)
          Card(
            shape:
                RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      StudentAvatar(student: child, size: 54),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              child.name,
                              style: const TextStyle(
                                fontSize: 17,
                                fontWeight: FontWeight.w800,
                              ),
                            ),
                            Text(
                              'Class ${child.className}${child.rollNo != null ? ' • Roll #${child.rollNo}' : ''}',
                              style: const TextStyle(
                                  fontSize: 12, color: Colors.black54),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const Divider(height: 24),
                  _InfoRow('Admission No', child.admissionNo ?? '-'),
                  _InfoRow('Academic Session', child.sessionName ?? '-'),
                  _InfoRow('Date of Birth', child.dob ?? '-'),
                  _InfoRow('Gender', child.gender ?? '-'),
                  _InfoRow('Blood Group', child.bloodGroup ?? '-'),
                  _InfoRow('Father Name', child.fatherName ?? '-'),
                  _InfoRow('Mother Name', child.motherName ?? '-'),
                  _InfoRow('Address', child.address ?? '-'),
                ],
              ),
            ),
          ),

        const SizedBox(height: 12),

        Card(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
          child: Column(
            children: [
              ListTile(
                leading: const Icon(Icons.lock_outline, color: BrandColors.indigo),
                title: Text(controller.hasPin
                    ? 'Change Quick Login PIN'
                    : 'Set Quick Login PIN'),
                subtitle: Text('Registered Mobile: ${parent?.mobile ?? '-'}'),
                trailing: const Icon(Icons.chevron_right),
                onTap: () => _changePinDialog(context),
              ),
              const Divider(height: 1),
              ListTile(
                leading: const Icon(Icons.public, color: BrandColors.orange),
                title: const Text('Visit School Website'),
                subtitle: const Text(AppConfig.defaultWebsiteUrl),
                trailing: const Icon(Icons.open_in_new, size: 18),
                onTap: () async {
                  final uri = Uri.parse(AppConfig.defaultWebsiteUrl);
                  await launchUrl(uri, mode: LaunchMode.externalApplication);
                },
              ),
              const Divider(height: 1),
              ListTile(
                leading: Icon(Icons.logout, color: Colors.red.shade700),
                title: Text(
                  'Sign Out',
                  style: TextStyle(
                    fontWeight: FontWeight.w700,
                    color: Colors.red.shade700,
                  ),
                ),
                onTap: controller.logout,
              ),
            ],
          ),
        ),
      ],
    );
  }
}

class _InfoRow extends StatelessWidget {
  final String label;
  final String value;
  const _InfoRow(this.label, this.value);

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 125,
            child: Text(
              label,
              style: const TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w600,
                color: Colors.black54,
              ),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: const TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w700,
                color: BrandColors.slateDark,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
