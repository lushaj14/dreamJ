# DreamJournal Mobile (React Native + Expo)

A comprehensive dream journaling mobile application with AI analysis, community features, and offline-first architecture.

## 📱 Features

### Core Functionality
- ✅ **Dream Recording**: Text and voice input with speech-to-text conversion
- ✅ **AI Analysis**: Dream theme, symbol, and emotion analysis (stubbed)
- ✅ **Dream Journal**: Chronological dream history with search and filtering
- ✅ **Community**: Anonymous dream sharing and similar experience matching
- ✅ **Insights**: Monthly and yearly dream pattern reports
- ✅ **Profile**: Settings, theme switching, and account management

### Technical Features
- ✅ **Offline-First**: Dreams cached locally until sync
- ✅ **Accessibility**: WCAG 2.1 AA compliant with screen reader support
- ✅ **Internationalization**: Turkish (tr-TR) base with English support
- ✅ **Ads Integration**: Placement stubs with remote configuration
- ✅ **State Management**: Zustand for UI state, React Query for server state
- ✅ **Type Safety**: Strict TypeScript with Zod validation
- ✅ **Testing**: Unit, integration, and E2E test scaffolding

## 🚀 Quick Start

### Prerequisites
- Node.js 18+
- Expo CLI (`npm install -g @expo/cli`)
- iOS Simulator (Mac) or Android Emulator

### Installation
```bash
cd mobile
npm install
cp .env.example .env
npx expo start
```

### Development Commands
```bash
# Start development server
npm start
npm run ios          # iOS simulator
npm run android      # Android emulator

# Testing
npm test             # Unit tests
npm run test:watch   # Watch mode
npm run test:coverage # Coverage report
npm run test:e2e     # E2E tests (requires built app)

# Code Quality
npm run lint         # ESLint
npm run type-check   # TypeScript
npm run format       # Prettier

# Building
npm run build:ios    # iOS build
npm run build:android # Android build
```

## 📂 Project Structure

```
mobile/
├── app/                     # Expo Router navigation
│   ├── _layout.tsx          # Root layout with providers
│   └── (tabs)/              # Tab navigation
│       ├── _layout.tsx      # Tab layout
│       ├── index.tsx        # Home/Record screen
│       ├── journal.tsx      # Journal list screen
│       ├── community.tsx    # Community screen
│       ├── insights.tsx     # Insights screen
│       └── profile.tsx      # Profile screen
├── src/
│   ├── api/                 # API layer
│   │   ├── client.ts        # Axios configuration
│   │   └── schemas.ts       # Zod schemas & types
│   ├── features/            # Feature modules
│   │   ├── journal/         # Dream journal feature
│   │   │   ├── components/  # Feature components
│   │   │   ├── screens/     # Screen components
│   │   │   ├── api/         # API queries/mutations
│   │   │   ├── model/       # Types & interfaces
│   │   │   └── store/       # Zustand store slice
│   │   ├── auth/            # Authentication
│   │   ├── community/       # Community features
│   │   ├── insights/        # Analytics & reports
│   │   ├── profile/         # User profile & settings
│   │   └── ads/             # Ad integration stubs
│   └── shared/              # Shared utilities
│       ├── components/      # Reusable UI components
│       ├── hooks/           # Custom React hooks
│       ├── lib/             # Utilities & configurations
│       ├── styles/          # Design tokens & themes
│       └── types/           # Global TypeScript types
├── tests/                   # Test files
│   ├── unit/                # Unit tests
│   ├── integration/         # Integration tests
│   └── e2e/                 # End-to-end tests
└── assets/                  # Static assets
```

## 🎨 Design System

### Colors & Themes
- **Light Theme**: Primary purple (#6C5CE7), clean whites and grays
- **Dark Theme**: Adjusted colors for dark mode compatibility
- **Dream Themes**: Specialized colors for mystical, emotional, adventure, peaceful categories

### Typography
- **Primary Font**: Inter (Regular, Medium, SemiBold, Bold)
- **Scale**: h1-h4 headings, body text, captions with consistent line heights
- **Accessibility**: Dynamic font scaling support

### Spacing & Layout
- **Spacing Scale**: 4px base unit (xs: 4, sm: 8, md: 16, lg: 24, xl: 32, xxl: 48)
- **Border Radius**: Consistent rounding (sm: 4, md: 8, lg: 12, xl: 16)
- **Shadows**: Three-level elevation system

## 🔧 Configuration

### Environment Variables
```bash
# Required
EXPO_PUBLIC_API_URL=http://localhost:8080/api/v1

# Optional
EXPO_PUBLIC_ADS_ENABLED=true
EXPO_PUBLIC_ANALYTICS_ENABLED=true
EXPO_PUBLIC_DEBUG_LOGS=true
```

### Feature Flags
- **ADS_ENABLED**: Toggle ad placement stubs
- **ANALYTICS_ENABLED**: Enable event tracking
- **AI_ENABLED**: Toggle AI analysis features

## 📱 Platform Support

### iOS
- **Minimum Version**: iOS 13+
- **Device Support**: iPhone and iPad
- **Permissions**: Microphone (voice recording), Camera (photos), Photo Library

### Android
- **Minimum SDK**: API 23 (Android 6.0)
- **Permissions**: Record Audio, Camera, Storage, Internet, Billing

## 🧪 Testing Strategy

### Unit Tests
- Component rendering and interactions
- Store state management logic
- Utility function behavior
- **Coverage Target**: >80%

### Integration Tests
- API query/mutation flows
- Cross-component interactions
- Navigation behavior

### E2E Tests
- Critical user journeys
- Tab navigation
- Dream recording flow
- Basic accessibility checks

### Testing Libraries
- **Jest**: Test runner and assertions
- **React Native Testing Library**: Component testing
- **Detox**: End-to-end testing

## 📦 Key Dependencies

### Core
- **React Native**: 0.73.0
- **Expo**: ~50.0.0
- **Expo Router**: ~3.4.0 (file-based routing)

### State & Data
- **Zustand**: 4.4.0 (UI state management)
- **TanStack Query**: 5.0.0 (server state management)
- **Zod**: 3.22.0 (runtime type validation)

### Storage & Offline
- **MMKV**: 2.11.0 (high-performance key-value storage)
- **AsyncStorage**: 1.21.0 (React Native async storage)

### UI & Navigation
- **React Navigation**: 6.1.0 (navigation library)
- **React Native Reanimated**: 3.6.0 (animations)
- **React Native Gesture Handler**: 2.14.0 (gesture handling)
- **Expo Image**: 1.10.0 (optimized image component)

### Development
- **TypeScript**: 5.2.0 (strict mode enabled)
- **ESLint**: 8.50.0 (linting)
- **Prettier**: 3.0.0 (formatting)

## 🔒 Security & Privacy

### Data Protection
- **Encryption**: MMKV encryption for sensitive local data
- **Network**: TLS/HTTPS for all API communication
- **Tokens**: Secure storage for authentication tokens

### Privacy Features
- **Anonymous Community**: User identity protection in community features
- **Data Export**: User data export functionality
- **Data Deletion**: Complete account and data removal

### GDPR/CCPA Compliance
- **Consent Management**: Ad tracking consent flows
- **Data Minimization**: Only collect necessary data
- **User Rights**: Access, modify, delete personal data

## 📊 Performance Optimizations

### Rendering
- **FlatList**: Virtualized lists for large datasets
- **React.memo**: Prevent unnecessary re-renders
- **useMemo/useCallback**: Expensive computation caching

### Storage
- **MMKV**: High-performance key-value storage
- **Query Caching**: React Query with persistence
- **Image Optimization**: Expo Image with caching

### Network
- **Request Deduplication**: React Query prevents duplicate requests
- **Offline Support**: Graceful degradation when offline
- **Background Sync**: Sync pending dreams when online

## 🚀 Deployment

### EAS Build
```bash
# iOS
eas build -p ios --profile production

# Android
eas build -p android --profile production

# Both platforms
eas build --platform all --profile production
```

### App Store Submission
```bash
# iOS App Store
eas submit -p ios

# Google Play Store
eas submit -p android
```

### Build Profiles
- **Development**: Debug builds with dev tools
- **Preview**: Internal testing builds
- **Production**: App store release builds

## 🐛 Debugging

### Development Tools
- **Flipper**: React Native debugging (network, storage, layout)
- **Reactotron**: State inspection and API monitoring
- **React Native Debugger**: Chrome DevTools integration

### Error Tracking
- **Sentry**: Production error monitoring and crash reporting
- **Console Logging**: Development logging with environment controls

### Performance Monitoring
- **React Native Performance**: Built-in performance monitoring
- **Custom Metrics**: App-specific performance tracking

## 🔄 State Management

### UI State (Zustand)
- **Journal Store**: Recording, filters, selected dreams
- **Theme Store**: Dark/light mode preferences
- **Localization Store**: Language and region settings

### Server State (TanStack Query)
- **Dreams**: CRUD operations with caching
- **Community**: Posts and interactions
- **Insights**: Reports and analytics
- **Auth**: User authentication state

### Offline State (MMKV)
- **Pending Dreams**: Dreams waiting to sync
- **Cache**: API responses and images
- **Settings**: User preferences and configuration

## 🌍 Internationalization

### Supported Languages
- **Turkish (tr-TR)**: Primary language
- **English (en-US)**: Secondary language

### Implementation
- **React Intl**: Message formatting and localization
- **Date/Time**: Locale-aware formatting
- **Number Formatting**: Currency and decimal formatting

### Adding Languages
1. Add translations to `src/lib/i18n/messages.ts`
2. Update `SupportedLocale` type
3. Test with different locale settings

## 🎯 Accessibility

### WCAG 2.1 AA Compliance
- **Color Contrast**: >4.5:1 for normal text, >3:1 for large text
- **Focus Management**: Proper focus order and indicators
- **Screen Readers**: VoiceOver (iOS) and TalkBack (Android) support

### Implementation
- **Accessibility Labels**: Descriptive labels for all interactive elements
- **Accessibility Hints**: Contextual help for complex interactions
- **Semantic Roles**: Proper ARIA roles for custom components
- **Dynamic Font Sizing**: Support for system font size preferences

### Testing
- **Manual Testing**: Screen reader navigation testing
- **Automated Testing**: Accessibility linting and testing
- **User Testing**: Testing with users who rely on assistive technologies

## 🚨 Known Issues & Limitations

### Development Phase
- **AI Analysis**: Currently stubbed, requires backend integration
- **Voice Recording**: Speech-to-text conversion is mocked
- **Community**: Basic UI only, backend integration needed
- **Ads**: Placeholder components, real ad SDK integration pending

### Platform Limitations
- **iOS**: Requires physical device for audio recording testing
- **Android**: Some features require Google Play Services
- **Web**: Limited functionality due to native dependencies

## 🤝 Contributing

### Development Workflow
1. **Fork** the repository
2. **Create** a feature branch (`git checkout -b feature/amazing-feature`)
3. **Commit** your changes (`git commit -m 'Add amazing feature'`)
4. **Push** to the branch (`git push origin feature/amazing-feature`)
5. **Open** a Pull Request

### Code Standards
- **TypeScript**: Strict mode enabled, no `any` types
- **ESLint**: Must pass all linting rules
- **Testing**: New features require tests
- **Documentation**: Update README for new features

### Pull Request Requirements
- **Tests**: All tests must pass
- **Type Checking**: No TypeScript errors
- **Linting**: Code must be properly formatted
- **Documentation**: README updates if needed

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🆘 Support

### Getting Help
- **Issues**: Open a GitHub issue for bugs or feature requests
- **Discussions**: Use GitHub Discussions for questions
- **Email**: Contact the development team

### Troubleshooting
- **Clear Cache**: `expo start -c` for development issues
- **Reset Metro**: `npx react-native reset-cache` for bundler issues
- **Clean Install**: Delete `node_modules` and reinstall for dependency issues

---

**Built with ❤️ using React Native, Expo, and TypeScript**