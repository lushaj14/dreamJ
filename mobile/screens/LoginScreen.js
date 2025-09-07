import React, { useState, useEffect, useRef } from 'react';
import { 
  StyleSheet, 
  Text, 
  View, 
  TextInput, 
  TouchableOpacity, 
  SafeAreaView,
  KeyboardAvoidingView,
  Platform,
  Alert,
  Switch,
  ActivityIndicator,
  TouchableWithoutFeedback,
  Keyboard,
  Animated
} from 'react-native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { StatusBar } from 'expo-status-bar';
import { useAuth } from '../context/AuthContext';

export default function LoginScreen({ navigation }) {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [loading, setLoading] = useState(false);
  const [rememberMe, setRememberMe] = useState(false);
  const [showPassword, setShowPassword] = useState(false);
  const [emailError, setEmailError] = useState('');
  const passwordRef = useRef(null);
  const fadeAnim = useRef(new Animated.Value(0)).current;
  const slideAnim = useRef(new Animated.Value(50)).current;
  const { login } = useAuth();

  // Email validation
  const validateEmail = (email) => {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
  };

  const handleEmailChange = (text) => {
    setEmail(text);
    if (text.length > 0 && !validateEmail(text)) {
      setEmailError('Geçerli bir email adresi girin');
    } else {
      setEmailError('');
    }
  };

  // Kaydedilmiş bilgileri yükle ve auto-login kontrolü
  useEffect(() => {
    loadSavedCredentials();
    checkAutoLogin();
    
    // Sayfa yüklendiğinde animasyonları başlat
    Animated.parallel([
      Animated.timing(fadeAnim, {
        toValue: 1,
        duration: 800,
        useNativeDriver: true,
      }),
      Animated.timing(slideAnim, {
        toValue: 0,
        duration: 600,
        useNativeDriver: true,
      }),
    ]).start();
  }, []);

  const checkAutoLogin = async () => {
    try {
      const token = await AsyncStorage.getItem('auth_token');
      const lastLoginTime = await AsyncStorage.getItem('last_login_time');
      
      if (token && lastLoginTime) {
        // 7 gün içinde giriş yapılmışsa otomatik giriş yap
        const daysSinceLogin = (Date.now() - parseInt(lastLoginTime)) / (1000 * 60 * 60 * 24);
        if (daysSinceLogin < 7) {
          // Token hala geçerliyse otomatik giriş
          // AuthContext'in checkAuthState fonksiyonu çağrılabilir
          console.log('Auto-login available');
        }
      }
    } catch (error) {
      console.error('Auto-login check failed:', error);
    }
  };

  const loadSavedCredentials = async () => {
    try {
      const savedEmail = await AsyncStorage.getItem('remembered_email');
      const savedRememberMe = await AsyncStorage.getItem('remember_me');
      if (savedEmail && savedRememberMe === 'true') {
        setEmail(savedEmail);
        setRememberMe(true);
      }
    } catch (error) {
      console.error('Error loading saved credentials:', error);
    }
  };

  const saveCredentials = async () => {
    try {
      if (rememberMe) {
        await AsyncStorage.setItem('remembered_email', email);
        await AsyncStorage.setItem('remember_me', 'true');
      } else {
        await AsyncStorage.removeItem('remembered_email');
        await AsyncStorage.removeItem('remember_me');
      }
    } catch (error) {
      console.error('Error saving credentials:', error);
    }
  };

  const handleLogin = async () => {
    console.log('LOGIN ATTEMPT:', { email, password: password ? '***' : '' });
    
    if (!email || !password) {
      Alert.alert('Hata', 'Email ve şifre gereklidir');
      return;
    }

    setLoading(true);
    try {
      const result = await login(email, password);
      if (result.success) {
        await saveCredentials();
        // Auto-login için son giriş zamanını kaydet
        await AsyncStorage.setItem('last_login_time', Date.now().toString());
        // Navigation otomatik olarak AuthContext'ten gelecek
      } else {
        Alert.alert('Hata', result.error || 'Giriş yapılamadı');
      }
    } catch (error) {
      Alert.alert('Hata', 'Giriş yapılamadı');
    } finally {
      setLoading(false);
    }
  };

  const handleForgotPassword = () => {
    Alert.alert(
      'Şifremi Unuttum',
      'Şifre sıfırlama özelliği yakında aktif olacak.',
      [{ text: 'Tamam' }]
    );
  };

  const handleRegister = () => {
    navigation.navigate('Register');
  };

  return (
    <TouchableWithoutFeedback onPress={Keyboard.dismiss}>
      <SafeAreaView style={styles.container}>
        <StatusBar style="light" />
      <KeyboardAvoidingView 
        behavior={Platform.OS === 'ios' ? 'padding' : 'height'} 
        style={styles.keyboardView}
      >
        <View style={styles.content}>
          {/* Logo Area */}
          <View style={styles.logoArea}>
          </View>

          {/* Form Area */}
          <Animated.View 
            style={[
              styles.formArea,
              {
                opacity: fadeAnim,
                transform: [{ translateY: slideAnim }],
              },
            ]}
          >
            <View style={styles.header}>
              <Text style={styles.title}>DreamJournal</Text>
              <Text style={styles.subtitle}>Rüyalarınızı Keşfedin</Text>
            </View>
            <View style={styles.form}>
            <View>
              <TextInput
                style={[
                  styles.input,
                  emailError ? styles.inputError : null
                ]}
                placeholder="Email"
                placeholderTextColor="#6b6b6b"
                value={email}
                onChangeText={handleEmailChange}
                autoCapitalize="none"
                keyboardType="email-address"
                autoComplete="email"
                returnKeyType="next"
                onSubmitEditing={() => passwordRef.current?.focus()}
              />
              {emailError ? (
                <Text style={styles.errorText}>{emailError}</Text>
              ) : null}
            </View>
            
            <View style={styles.passwordWrapper}>
              <TextInput
                ref={passwordRef}
                style={[styles.input, styles.passwordInput]}
                placeholder="Şifre"
                placeholderTextColor="#6b6b6b"
                value={password}
                onChangeText={setPassword}
                secureTextEntry={!showPassword}
                autoComplete="password"
                returnKeyType="go"
                onSubmitEditing={handleLogin}
              />
              <TouchableOpacity
                style={styles.eyeButton}
                onPress={() => setShowPassword(!showPassword)}
              >
                <Text style={styles.eyeText}>
                  {showPassword ? 'Gizle' : 'Göster'}
                </Text>
              </TouchableOpacity>
            </View>

            {/* Beni Hatırla ve Şifremi Unuttum aynı satırda */}
            <View style={styles.rowContainer}>
              <View style={styles.rememberContainer}>
                <Switch
                  value={rememberMe}
                  onValueChange={setRememberMe}
                  trackColor={{ false: '#2d1f4e', true: '#6b5dd3' }}
                  thumbColor={rememberMe ? '#fff' : '#8b7fdf'}
                  style={styles.switch}
                />
                <Text style={styles.rememberText}>Beni Hatırla</Text>
              </View>
              
              <TouchableOpacity onPress={handleForgotPassword}>
                <Text style={styles.forgotPasswordText}>Şifremi Unuttum</Text>
              </TouchableOpacity>
            </View>

            <TouchableOpacity 
              style={[styles.button, loading && styles.buttonDisabled]} 
              onPress={handleLogin}
              disabled={loading}
            >
              {loading ? (
                <View style={styles.loadingContainer}>
                  <ActivityIndicator size="small" color="#fff" />
                  <Text style={[styles.buttonText, { marginLeft: 8 }]}>Giriş yapılıyor...</Text>
                </View>
              ) : (
                <Text style={styles.buttonText}>Giriş Yap</Text>
              )}
            </TouchableOpacity>

            {/* Sosyal Giriş Ayracı */}
            <View style={styles.dividerContainer}>
              <View style={styles.dividerLine} />
              <Text style={styles.dividerText}>veya</Text>
              <View style={styles.dividerLine} />
            </View>

            {/* Sosyal Giriş Butonları */}
            <View style={styles.socialContainer}>
              <TouchableOpacity 
                style={[styles.socialButton, styles.googleButton]}
                onPress={() => console.log('Google login')}
              >
                <Text style={[styles.socialIcon, styles.googleIcon]}>G</Text>
              </TouchableOpacity>

              {Platform.OS === 'ios' && (
                <TouchableOpacity 
                  style={[styles.socialButton, styles.icloudButton]}
                  onPress={() => console.log('iCloud login')}
                >
                  <Text style={[styles.socialIcon, styles.icloudIcon]}></Text>
                </TouchableOpacity>
              )}

              <TouchableOpacity 
                style={[styles.socialButton, styles.twitterButton]}
                onPress={() => console.log('Twitter login')}
              >
                <Text style={[styles.socialIcon, styles.twitterIcon]}>𝕏</Text>
              </TouchableOpacity>

              <TouchableOpacity 
                style={[styles.socialButton, styles.facebookButton]}
                onPress={() => console.log('Facebook login')}
              >
                <Text style={[styles.socialIcon, styles.facebookIcon]}>f</Text>
              </TouchableOpacity>
            </View>
            </View>
          </Animated.View>

          {/* Register Area */}
          <View style={styles.registerArea}>
            <TouchableOpacity style={styles.linkButton} onPress={handleRegister}>
              <Text style={styles.linkText}>
                Hesabınız yok mu? <Text style={styles.linkTextBold}>Hesap oluşturun</Text>
              </Text>
            </TouchableOpacity>
          </View>
        </View>
        </KeyboardAvoidingView>
      </SafeAreaView>
    </TouchableWithoutFeedback>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#0a0118',
  },
  keyboardView: {
    flex: 1,
  },
  content: {
    flex: 1,
    padding: 20,
  },
  logoArea: {
    flex: 0.35,
    justifyContent: 'flex-end',
  },
  formArea: {
    flex: 1.15,
    justifyContent: 'flex-start',
    paddingTop: 20,
  },
  registerArea: {
    flex: 0.15,
    justifyContent: 'center',
    paddingBottom: 10,
  },
  header: {
    alignItems: 'center',
    marginBottom: 30,
    marginTop: 10,
  },
  title: {
    fontSize: 36,
    fontWeight: 'bold',
    color: '#fff',
    marginBottom: 8,
  },
  subtitle: {
    fontSize: 16,
    color: '#8b7fdf',
  },
  form: {
    gap: 16,
  },
  input: {
    backgroundColor: '#1a0f2e',
    borderWidth: 1,
    borderColor: '#2d1f4e',
    borderRadius: 16,
    padding: 18,
    color: '#fff',
    fontSize: 16,
  },
  inputError: {
    borderColor: '#ff6b6b',
    borderWidth: 2,
  },
  errorText: {
    color: '#ff6b6b',
    fontSize: 12,
    marginTop: 5,
    marginLeft: 18,
  },
  passwordWrapper: {
    position: 'relative',
  },
  passwordInput: {
    paddingRight: 50,
  },
  eyeButton: {
    position: 'absolute',
    right: 15,
    top: 15,
    padding: 6,
    zIndex: 1,
  },
  eyeText: {
    fontSize: 12,
    color: '#8b7fdf',
    fontWeight: '500',
  },
  rowContainer: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginTop: 0,
    marginBottom: 4,
    paddingHorizontal: 4,
  },
  rememberContainer: {
    flexDirection: 'row',
    alignItems: 'center',
    flex: 1,
  },
  switch: {
    transform: [{ scaleX: 0.8 }, { scaleY: 0.8 }],
  },
  rememberText: {
    marginLeft: 8,
    color: '#8b7fdf',
    fontSize: 14,
  },
  forgotPasswordText: {
    color: '#8b7fdf',
    fontSize: 14,
    textDecorationLine: 'underline',
  },
  button: {
    backgroundColor: '#6b5dd3',
    borderRadius: 16,
    padding: 18,
    alignItems: 'center',
    marginTop: 4,
  },
  buttonDisabled: {
    backgroundColor: '#4a4458',
  },
  buttonText: {
    color: '#fff',
    fontSize: 16,
    fontWeight: '600',
  },
  loadingContainer: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
  },
  linkButton: {
    alignItems: 'center',
  },
  linkText: {
    color: '#8b7fdf',
    fontSize: 14,
  },
  linkTextBold: {
    fontWeight: 'bold',
    color: '#fff',
  },
  dividerContainer: {
    flexDirection: 'row',
    alignItems: 'center',
    marginVertical: 20,
  },
  dividerLine: {
    flex: 1,
    height: 1,
    backgroundColor: '#2d1f4e',
  },
  dividerText: {
    marginHorizontal: 15,
    color: '#8b7fdf',
    fontSize: 14,
  },
  socialContainer: {
    flexDirection: 'row',
    justifyContent: 'center',
    gap: 16,
    marginBottom: 10,
  },
  socialButton: {
    width: 50,
    height: 50,
    borderRadius: 25,
    alignItems: 'center',
    justifyContent: 'center',
    borderWidth: 1,
    borderColor: '#2d1f4e',
  },
  googleButton: {
    backgroundColor: '#fff',
  },
  icloudButton: {
    backgroundColor: '#007AFF',
    borderColor: '#007AFF',
  },
  twitterButton: {
    backgroundColor: '#000',
    borderColor: '#000',
  },
  facebookButton: {
    backgroundColor: '#1877f2',
    borderColor: '#1877f2',
  },
  socialIcon: {
    fontSize: 20,
    fontWeight: 'bold',
    textAlign: 'center',
  },
  icloudIcon: {
    fontSize: 22,
    color: '#fff',
  },
  twitterIcon: {
    fontSize: 16,
    color: '#fff',
  },
  googleIcon: {
    color: '#4285f4',
    fontSize: 22,
  },
  facebookIcon: {
    color: '#fff',
    fontSize: 18,
  },
});