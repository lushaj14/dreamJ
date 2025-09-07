import React, { useEffect } from 'react';
import { Text } from 'react-native';
import { NavigationContainer } from '@react-navigation/native';
import { createBottomTabNavigator } from '@react-navigation/bottom-tabs';
import { createStackNavigator } from '@react-navigation/stack';
import { StatusBar } from 'expo-status-bar';
import { AuthProvider, useAuth } from './context/AuthContext';
import { PremiumProvider } from './context/PremiumContext';
import { AdProvider } from './context/AdContext';
import NotificationService from './services/NotificationService';
import HomeScreen from './screens/HomeScreen';
import JournalScreen from './screens/JournalScreen';
import DreamsScreen from './screens/DreamsScreen';
import CommunityScreen from './screens/CommunityScreen';
import InsightsScreen from './screens/InsightsScreen';
import ProfileScreen from './screens/ProfileScreen';
import LoginScreen from './screens/LoginScreen';
import RegisterScreen from './screens/RegisterScreen';

const Tab = createBottomTabNavigator();
const Stack = createStackNavigator();

function TabNavigator() {
  return (
    <Tab.Navigator
      screenOptions={{
        headerShown: false,
        tabBarStyle: {
          backgroundColor: '#1a0f2e',
          borderTopWidth: 1,
          borderTopColor: '#2d1f4e',
          paddingBottom: 20,
          paddingTop: 8,
          height: 80,
        },
        tabBarActiveTintColor: '#8b7fdf',
        tabBarInactiveTintColor: '#6b6b6b',
        tabBarLabelStyle: {
          fontSize: 10,
          marginTop: 4,
        },
      }}
    >
      <Tab.Screen 
        name="Journal" 
        component={JournalScreen}
        options={{
          tabBarLabel: 'Kaydet',
          tabBarIcon: ({ focused }) => (
            <Text style={{ fontSize: 24 }}>{focused ? '✏️' : '✏️'}</Text>
          ),
        }}
      />
      <Tab.Screen 
        name="Dreams" 
        component={DreamsScreen}
        options={{
          tabBarLabel: 'Günlük',
          tabBarIcon: ({ focused }) => (
            <Text style={{ fontSize: 24 }}>{focused ? '📖' : '📖'}</Text>
          ),
        }}
      />
      <Tab.Screen 
        name="Community" 
        component={CommunityScreen}
        options={{
          tabBarLabel: 'Topluluk',
          tabBarIcon: ({ focused }) => (
            <Text style={{ fontSize: 24 }}>{focused ? '🌍' : '🌍'}</Text>
          ),
        }}
      />
      <Tab.Screen 
        name="Insights" 
        component={InsightsScreen}
        options={{
          tabBarLabel: 'Analizler',
          tabBarIcon: ({ focused }) => (
            <Text style={{ fontSize: 24 }}>{focused ? '💡' : '💡'}</Text>
          ),
        }}
      />
      <Tab.Screen 
        name="Profile" 
        component={ProfileScreen}
        options={{
          tabBarLabel: 'Profil',
          tabBarIcon: ({ focused }) => (
            <Text style={{ fontSize: 24 }}>{focused ? '👤' : '👤'}</Text>
          ),
        }}
      />
    </Tab.Navigator>
  );
}

function AuthNavigator() {
  return (
    <Stack.Navigator screenOptions={{ headerShown: false }}>
      <Stack.Screen name="Login" component={LoginScreen} />
      <Stack.Screen name="Register" component={RegisterScreen} />
    </Stack.Navigator>
  );
}

function RootNavigator() {
  const { user, loading } = useAuth();

  useEffect(() => {
    // Initialize notifications when user is logged in
    if (user) {
      NotificationService.registerForPushNotifications();
      NotificationService.scheduleDreamReminder();
      NotificationService.scheduleEveningReflection();
      NotificationService.scheduleWeeklyInsights();
    }
  }, [user]);

  if (loading) {
    return null; // Loading spinner gösterilebilir
  }

  return user ? <TabNavigator /> : <AuthNavigator />;
}

export default function App() {
  return (
    <AuthProvider>
      <PremiumProvider>
        <AdProvider>
          <NavigationContainer>
            <StatusBar style="light" />
            <RootNavigator />
          </NavigationContainer>
        </AdProvider>
      </PremiumProvider>
    </AuthProvider>
  );
}