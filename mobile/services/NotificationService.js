import * as Notifications from 'expo-notifications';
import * as Device from 'expo-device';
import Constants from 'expo-constants';
import { Platform } from 'react-native';
import AsyncStorage from '@react-native-async-storage/async-storage';

// Configure notification handler only if supported
if (Platform.OS !== 'web' && Constants.appOwnership !== 'expo') {
  Notifications.setNotificationHandler({
    handleNotification: async () => ({
      shouldShowAlert: true,
      shouldPlaySound: true,
      shouldSetBadge: true,
    }),
  });
} else {
  console.log('Notification handler not configured - unsupported platform');
}

class NotificationService {
  constructor() {
    this.notificationListener = null;
    this.responseListener = null;
  }

  // Register for push notifications
  async registerForPushNotifications() {
    // Skip notifications on web and Expo Go (SDK 53+)
    if (Platform.OS === 'web' || Constants.appOwnership === 'expo') {
      console.log('Notifications not supported on web/Expo Go');
      return null;
    }
    
    let token;
    
    if (Platform.OS === 'android') {
      await Notifications.setNotificationChannelAsync('default', {
        name: 'default',
        importance: Notifications.AndroidImportance.MAX,
        vibrationPattern: [0, 250, 250, 250],
        lightColor: '#FF231F7C',
      });
    }

    if (Device.isDevice) {
      const { status: existingStatus } = await Notifications.getPermissionsAsync();
      let finalStatus = existingStatus;
      
      if (existingStatus !== 'granted') {
        const { status } = await Notifications.requestPermissionsAsync();
        finalStatus = status;
      }
      
      if (finalStatus !== 'granted') {
        console.log('Failed to get push token for push notification!');
        return;
      }
      
      token = (await Notifications.getExpoPushTokenAsync({
        projectId: Constants.expoConfig?.extra?.eas?.projectId,
      })).data;
      
      console.log('Push notification token:', token);
      
      // Save token to AsyncStorage
      await AsyncStorage.setItem('pushToken', token);
      
      // TODO: Send token to backend
      // await api.updatePushToken(token);
      
    } else {
      console.log('Must use physical device for Push Notifications');
    }

    return token;
  }

  // Schedule local notifications
  async scheduleDreamReminder(time = { hour: 8, minute: 0 }) {
    if (Platform.OS === 'web') {
      console.log('Dream reminder scheduled for web (mock)');
      return;
    }
    
    await Notifications.scheduleNotificationAsync({
      content: {
        title: "Günaydın! 🌅",
        body: "Bugün nasıl bir rüya gördün? Unutmadan kaydet!",
        data: { type: 'morning_reminder' },
      },
      trigger: {
        hour: time.hour,
        minute: time.minute,
        repeats: true,
      },
    });
  }

  async scheduleEveningReflection(time = { hour: 22, minute: 0 }) {
    if (Platform.OS === 'web') {
      console.log('Evening reminder scheduled for web (mock)');
      return;
    }
    
    await Notifications.scheduleNotificationAsync({
      content: {
        title: "İyi Geceler 🌙",
        body: "Yarın güzel rüyalar görmek için bugünkü rüyanı kaydetmeyi unutma!",
        data: { type: 'evening_reminder' },
      },
      trigger: {
        hour: time.hour,
        minute: time.minute,
        repeats: true,
      },
    });
  }

  async scheduleWeeklyInsights() {
    if (Platform.OS === 'web') {
      console.log('Weekly insights scheduled for web (mock)');
      return;
    }
    
    await Notifications.scheduleNotificationAsync({
      content: {
        title: "Haftalık Rüya Özetin Hazır! 📊",
        body: "Bu hafta kaç rüya gördün? Hemen incele!",
        data: { type: 'weekly_insights' },
      },
      trigger: {
        weekday: 1, // Monday
        hour: 10,
        minute: 0,
        repeats: true,
      },
    });
  }

  // Cancel all notifications
  async cancelAllNotifications() {
    await Notifications.cancelAllScheduledNotificationsAsync();
  }

  // Get scheduled notifications
  async getScheduledNotifications() {
    return await Notifications.getAllScheduledNotificationsAsync();
  }

  // Handle notification received
  setupNotificationListeners(navigation) {
    // Notification received while app is in foreground
    this.notificationListener = Notifications.addNotificationReceivedListener(notification => {
      console.log('Notification received:', notification);
    });

    // User interacted with notification
    this.responseListener = Notifications.addNotificationResponseReceivedListener(response => {
      const data = response.notification.request.content.data;
      
      // Navigate based on notification type
      if (data.type === 'morning_reminder' || data.type === 'evening_reminder') {
        navigation?.navigate('Journal');
      } else if (data.type === 'weekly_insights') {
        navigation?.navigate('Insights');
      } else if (data.dreamId) {
        navigation?.navigate('Dreams', { dreamId: data.dreamId });
      }
    });
  }

  // Clean up listeners
  removeNotificationListeners() {
    if (this.notificationListener) {
      Notifications.removeNotificationSubscription(this.notificationListener);
    }
    if (this.responseListener) {
      Notifications.removeNotificationSubscription(this.responseListener);
    }
  }

  // Send local notification
  async sendLocalNotification(title, body, data = {}) {
    await Notifications.scheduleNotificationAsync({
      content: {
        title,
        body,
        data,
      },
      trigger: null, // Send immediately
    });
  }

  // Notification templates
  async notifyDreamSaved() {
    await this.sendLocalNotification(
      "Rüya Kaydedildi! ✨",
      "Rüyan güvenle saklandı. İstediğin zaman tekrar okuyabilirsin.",
      { type: 'dream_saved' }
    );
  }

  async notifyAnalysisReady(dreamId) {
    await this.sendLocalNotification(
      "AI Analizi Hazır! 🤖",
      "Rüyanın analizi tamamlandı. Hemen incele!",
      { type: 'analysis_ready', dreamId }
    );
  }

  async notifyCommunityInteraction(interactionType, dreamTitle) {
    const messages = {
      like: `Birisi "${dreamTitle}" rüyanı beğendi! ❤️`,
      comment: `"${dreamTitle}" rüyana yeni bir yorum var! 💬`,
      follow: `Yeni bir takipçin var! 👥`,
    };

    await this.sendLocalNotification(
      "Topluluk Bildirimi",
      messages[interactionType] || "Yeni bir etkileşim var!",
      { type: 'community_interaction', interactionType }
    );
  }

  async notifyPremiumExpiring(daysLeft) {
    await this.sendLocalNotification(
      "Premium Üyeliğin Bitiyor ⏰",
      `Premium üyeliğinin bitimine ${daysLeft} gün kaldı. Yenilemeyi unutma!`,
      { type: 'premium_expiring' }
    );
  }

  // Check and request notification permissions
  async checkPermissions() {
    const { status } = await Notifications.getPermissionsAsync();
    return status === 'granted';
  }

  async requestPermissions() {
    const { status } = await Notifications.requestPermissionsAsync();
    return status === 'granted';
  }

  // Update notification settings
  async updateNotificationSettings(settings) {
    await AsyncStorage.setItem('notificationSettings', JSON.stringify(settings));
    
    // Cancel all and reschedule based on new settings
    await this.cancelAllNotifications();
    
    if (settings.morningReminder) {
      await this.scheduleDreamReminder(settings.morningTime);
    }
    
    if (settings.eveningReminder) {
      await this.scheduleEveningReflection(settings.eveningTime);
    }
    
    if (settings.weeklyInsights) {
      await this.scheduleWeeklyInsights();
    }
  }

  // Get notification settings
  async getNotificationSettings() {
    const settings = await AsyncStorage.getItem('notificationSettings');
    return settings ? JSON.parse(settings) : {
      morningReminder: true,
      morningTime: { hour: 8, minute: 0 },
      eveningReminder: true,
      eveningTime: { hour: 22, minute: 0 },
      weeklyInsights: true,
      communityNotifications: true,
      analysisNotifications: true,
    };
  }
}

export default new NotificationService();