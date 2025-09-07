import 'dotenv/config';

export default {
  expo: {
    name: "DreamJournal",
    slug: "dreamjournal",
    version: "1.0.0",
    orientation: "portrait",
    icon: "./assets/images/icon.png",
    scheme: "dreamjournal",
    userInterfaceStyle: "automatic",
    splash: {
      image: "./assets/images/splash.png",
      resizeMode: "contain",
      backgroundColor: "#1a1a2e"
    },
    assetBundlePatterns: [
      "**/*"
    ],
    ios: {
      supportsTablet: true,
      bundleIdentifier: "com.dreamjournal.app",
      buildNumber: "1",
      infoPlist: {
        NSMicrophoneUsageDescription: "This app uses the microphone to record voice dreams",
        NSCameraUsageDescription: "This app uses the camera to take photos for your dreams",
        NSPhotoLibraryUsageDescription: "This app accesses your photo library to save and share dream cards"
      },
      config: {
        usesNonExemptEncryption: false
      }
    },
    android: {
      adaptiveIcon: {
        foregroundImage: "./assets/images/adaptive-icon.png",
        backgroundColor: "#1a1a2e"
      },
      package: "com.dreamjournal.app",
      versionCode: 1,
      permissions: [
        "android.permission.RECORD_AUDIO",
        "android.permission.CAMERA",
        "android.permission.READ_EXTERNAL_STORAGE",
        "android.permission.WRITE_EXTERNAL_STORAGE",
        "android.permission.INTERNET",
        "android.permission.ACCESS_NETWORK_STATE",
        "com.android.vending.BILLING"
      ]
    },
    web: {
      bundler: "metro",
      output: "static",
      favicon: "./assets/images/favicon.png"
    },
    plugins: [
      "expo-router",
      "expo-secure-store",
      "expo-notifications",
      [
        "expo-image-picker",
        {
          photosPermission: "The app accesses your photos to let you add images to your dreams.",
          cameraPermission: "The app accesses your camera to let you take photos for your dreams."
        }
      ],
      [
        "expo-av",
        {
          microphonePermission: "Allow DreamJournal to access your microphone to record voice dreams."
        }
      ]
    ],
    experiments: {
      typedRoutes: true
    },
    extra: {
      apiUrl: process.env.EXPO_PUBLIC_API_URL || 'http://localhost:8080/api/v1',
      eas: {
        projectId: "dreamjournal-project-id"
      }
    }
  }
};