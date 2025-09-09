import 'package:flutter/material.dart';
import '../features/journal/journal.dart';
import '../features/dreams/dreams.dart';
import 'community/community_screen.dart';
import 'insights/insights_screen.dart';
import '../features/profile/profile.dart';

class MainNavigation extends StatefulWidget {
  const MainNavigation({super.key});

  @override
  State<MainNavigation> createState() => _MainNavigationState();
}

class _MainNavigationState extends State<MainNavigation> {
  int _currentIndex = 0;
  
  final List<Widget> _screens = [
    const JournalScreen(),
    const DreamsScreen(),
    const CommunityScreen(),
    const InsightsScreen(),
    const ProfileScreen(),
  ];

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: IndexedStack(
        index: _currentIndex,
        children: _screens,
      ),
      bottomNavigationBar: BottomNavigationBar(
        type: BottomNavigationBarType.fixed,
        currentIndex: _currentIndex,
        onTap: (index) {
          setState(() {
            _currentIndex = index;
          });
        },
        items: const [
          BottomNavigationBarItem(
            icon: Icon(Icons.create),
            label: 'Kaydet',
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.auto_stories),
            label: 'Günlük',
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.people),
            label: 'Topluluk',
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.analytics),
            label: 'Analizler',
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.person),
            label: 'Profil',
          ),
        ],
      ),
    );
  }
}