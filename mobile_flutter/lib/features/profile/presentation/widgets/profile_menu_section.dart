import 'package:flutter/material.dart';

class ProfileMenuSection extends StatelessWidget {
  final VoidCallback onSettingsTap;
  final VoidCallback onPrivacyTap;
  final VoidCallback onNotificationsTap;
  final VoidCallback onHelpTap;
  final VoidCallback onAboutTap;
  final VoidCallback onLogoutTap;

  const ProfileMenuSection({
    super.key,
    required this.onSettingsTap,
    required this.onPrivacyTap,
    required this.onNotificationsTap,
    required this.onHelpTap,
    required this.onAboutTap,
    required this.onLogoutTap,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        _buildSectionTitle('Hesap'),
        _buildMenuItem(
          icon: Icons.person_outline,
          title: 'Profil Bilgileri',
          subtitle: 'Adınızı ve fotoğrafınızı düzenleyin',
          onTap: onSettingsTap,
        ),
        _buildMenuItem(
          icon: Icons.lock_outline,
          title: 'Gizlilik',
          subtitle: 'Gizlilik tercihlerinizi yönetin',
          onTap: onPrivacyTap,
        ),
        _buildMenuItem(
          icon: Icons.notifications_outlined,
          title: 'Bildirimler',
          subtitle: 'Bildirim ayarlarını düzenleyin',
          onTap: onNotificationsTap,
        ),
        
        const SizedBox(height: 16),
        _buildSectionTitle('Destek'),
        
        _buildMenuItem(
          icon: Icons.help_outline,
          title: 'Yardım ve Destek',
          subtitle: 'SSS ve destek merkezi',
          onTap: onHelpTap,
        ),
        _buildMenuItem(
          icon: Icons.info_outline,
          title: 'Hakkında',
          subtitle: 'Versiyon ve yasal bilgiler',
          onTap: onAboutTap,
        ),
        
        const SizedBox(height: 16),
        _buildSectionTitle('Diğer'),
        
        _buildMenuItem(
          icon: Icons.share_outlined,
          title: 'Arkadaşlarını Davet Et',
          subtitle: 'Dream Journal\'ı paylaş',
          onTap: () {
            // TODO: Implement share
          },
        ),
        _buildMenuItem(
          icon: Icons.star_outline,
          title: 'Uygulamayı Değerlendir',
          subtitle: 'App Store\'da değerlendir',
          onTap: () {
            // TODO: Open app store
          },
        ),
        
        const SizedBox(height: 16),
        
        _buildMenuItem(
          icon: Icons.logout,
          title: 'Çıkış Yap',
          subtitle: 'Hesabınızdan güvenli çıkış yapın',
          onTap: onLogoutTap,
          isDestructive: true,
        ),
      ],
    );
  }

  Widget _buildSectionTitle(String title) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      child: Row(
        children: [
          Text(
            title,
            style: const TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.bold,
              color: Colors.white60,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildMenuItem({
    required IconData icon,
    required String title,
    required String subtitle,
    required VoidCallback onTap,
    bool isDestructive = false,
  }) {
    return ListTile(
      leading: Container(
        padding: const EdgeInsets.all(8),
        decoration: BoxDecoration(
          color: isDestructive
              ? Colors.red.withAlpha(26)
              : const Color(0xFF8B7FDF).withAlpha(26),
          borderRadius: BorderRadius.circular(8),
        ),
        child: Icon(
          icon,
          color: isDestructive ? Colors.red : const Color(0xFF8B7FDF),
          size: 24,
        ),
      ),
      title: Text(
        title,
        style: TextStyle(
          fontSize: 16,
          fontWeight: FontWeight.w500,
          color: isDestructive ? Colors.red : null,
        ),
      ),
      subtitle: Text(
        subtitle,
        style: const TextStyle(
          fontSize: 13,
          color: Colors.white60,
        ),
      ),
      trailing: Icon(
        Icons.chevron_right,
        color: Colors.white.withAlpha(77),
      ),
      onTap: onTap,
    );
  }
}