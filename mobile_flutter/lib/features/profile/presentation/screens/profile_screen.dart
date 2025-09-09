import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../providers/auth_provider.dart';
import '../../../../providers/dream_provider.dart';
import '../widgets/profile_header.dart';
import '../widgets/profile_stats_card.dart';
import '../widgets/profile_menu_section.dart';
import '../widgets/settings_dialog.dart';

class ProfileScreen extends StatefulWidget {
  const ProfileScreen({super.key});

  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      context.read<DreamProvider>().loadDreams();
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: _buildAppBar(),
      body: Consumer2<AuthProvider, DreamProvider>(
        builder: (context, authProvider, dreamProvider, child) {
          final user = authProvider.user;
          
          return RefreshIndicator(
            onRefresh: () async {
              await dreamProvider.loadDreams();
            },
            child: SingleChildScrollView(
              physics: const AlwaysScrollableScrollPhysics(),
              child: Column(
                children: [
                  ProfileHeader(
                    user: user,
                    onEditProfile: _handleEditProfile,
                  ),
                  const SizedBox(height: 24),
                  
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    child: ProfileStatsCard(
                      totalDreams: dreamProvider.dreams.length,
                      lucidDreams: dreamProvider.dreams
                          .where((d) => d.isLucid)
                          .length,
                      recurringDreams: dreamProvider.dreams
                          .where((d) => d.isRecurring)
                          .length,
                      nightmares: dreamProvider.dreams
                          .where((d) => d.isNightmare)
                          .length,
                      averageClarity: _calculateAverageClarity(dreamProvider),
                      mostCommonMood: _getMostCommonMood(dreamProvider),
                    ),
                  ),
                  
                  const SizedBox(height: 24),
                  
                  ProfileMenuSection(
                    onSettingsTap: _showSettingsDialog,
                    onPrivacyTap: _navigateToPrivacy,
                    onNotificationsTap: _navigateToNotifications,
                    onHelpTap: _navigateToHelp,
                    onAboutTap: _navigateToAbout,
                    onLogoutTap: () => _showLogoutDialog(context),
                  ),
                  
                  const SizedBox(height: 32),
                ],
              ),
            ),
          );
        },
      ),
    );
  }

  AppBar _buildAppBar() {
    return AppBar(
      title: const Text('Profil'),
      actions: [
        IconButton(
          icon: const Icon(Icons.share),
          onPressed: _shareProfile,
          tooltip: 'Profili Paylaş',
        ),
        IconButton(
          icon: const Icon(Icons.settings),
          onPressed: _showSettingsDialog,
          tooltip: 'Ayarlar',
        ),
      ],
    );
  }

  double _calculateAverageClarity(DreamProvider provider) {
    if (provider.dreams.isEmpty) return 0;
    final total = provider.dreams.fold<int>(
      0,
      (sum, dream) => sum + dream.clarity,
    );
    return total / provider.dreams.length;
  }

  String _getMostCommonMood(DreamProvider provider) {
    if (provider.dreams.isEmpty) return 'Belirsiz';
    
    final moodCounts = <String, int>{};
    for (final dream in provider.dreams) {
      if (dream.mood != null) {
        moodCounts[dream.mood!] = (moodCounts[dream.mood!] ?? 0) + 1;
      }
    }
    
    if (moodCounts.isEmpty) return 'Belirsiz';
    
    var mostCommon = moodCounts.entries.first;
    for (final entry in moodCounts.entries) {
      if (entry.value > mostCommon.value) {
        mostCommon = entry;
      }
    }
    
    return mostCommon.key;
  }

  void _handleEditProfile() {
    // TODO: Navigate to edit profile screen
  }

  void _showSettingsDialog() {
    showDialog(
      context: context,
      builder: (context) => SettingsDialog(
        onThemeChanged: (isDark) {
          // Theme change will be handled by ThemeProvider
        },
        onLanguageChanged: (language) {
          // TODO: Implement language change
        },
        onNotificationsChanged: (enabled) {
          // TODO: Implement notification settings
        },
      ),
    );
  }

  void _navigateToPrivacy() {
    // TODO: Navigate to privacy screen
  }

  void _navigateToNotifications() {
    // TODO: Navigate to notifications settings
  }

  void _navigateToHelp() {
    // TODO: Navigate to help screen
  }

  void _navigateToAbout() {
    // TODO: Navigate to about screen
  }

  void _shareProfile() {
    // TODO: Implement profile sharing
  }

  void _showLogoutDialog(BuildContext context) {
    showDialog(
      context: context,
      builder: (BuildContext context) {
        return AlertDialog(
          title: const Text('Çıkış'),
          content: const Text('Çıkış yapmak istediğinize emin misiniz?'),
          actions: [
            TextButton(
              child: const Text('İptal'),
              onPressed: () {
                Navigator.of(context).pop();
              },
            ),
            TextButton(
              child: const Text(
                'Çıkış',
                style: TextStyle(color: Colors.red),
              ),
              onPressed: () {
                Navigator.of(context).pop();
                context.read<AuthProvider>().logout();
              },
            ),
          ],
        );
      },
    );
  }
}