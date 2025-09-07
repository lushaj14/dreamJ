import React, { useState } from 'react';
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
  ScrollView,
  Switch
} from 'react-native';
import { StatusBar } from 'expo-status-bar';
import { useAuth } from '../context/AuthContext';

export default function RegisterScreen({ navigation }) {
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [privacyAccepted, setPrivacyAccepted] = useState(false);
  const [loading, setLoading] = useState(false);
  const [errorMessage, setErrorMessage] = useState('');
  const { register } = useAuth();

  const handleRegister = async () => {
    if (!name || !email || !password || !confirmPassword) {
      Alert.alert('Hata', 'Tüm alanları doldurunuz');
      return;
    }

    if (password !== confirmPassword) {
      Alert.alert('Hata', 'Şifreler eşleşmiyor');
      return;
    }

    if (password.length < 6) {
      Alert.alert('Hata', 'Şifre en az 6 karakter olmalı');
      return;
    }

    if (!privacyAccepted) {
      Alert.alert('Hata', 'Gizlilik politikasını kabul etmelisiniz');
      return;
    }

    setLoading(true);
    setErrorMessage('');
    try {
      const result = await register(name, email, password, privacyAccepted);
      if (result.success) {
        // Navigation otomatik olarak AuthContext'ten gelecek
      } else {
        const errorMsg = result.error || 'Kayıt olunamadı';
        setErrorMessage(errorMsg);
        Alert.alert('Hata', errorMsg);
      }
    } catch (error) {
      const errorMsg = 'Kayıt olunamadı. Lütfen tekrar deneyin.';
      setErrorMessage(errorMsg);
      Alert.alert('Hata', errorMsg);
    } finally {
      setLoading(false);
    }
  };

  const handleLogin = () => {
    navigation.navigate('Login');
  };

  return (
    <SafeAreaView style={styles.container}>
      <StatusBar style="light" />
      <KeyboardAvoidingView 
        behavior={Platform.OS === 'ios' ? 'padding' : 'height'} 
        style={styles.keyboardView}
      >
        <ScrollView contentContainerStyle={styles.scrollContent}>
          <View style={styles.content}>
            {/* Header */}
            <View style={styles.header}>
              <Text style={styles.title}>Hesap Oluştur</Text>
              <Text style={styles.subtitle}>Rüya yolculuğunuza başlayın</Text>
            </View>

            {/* Form */}
            <View style={styles.form}>
              <TextInput
                style={styles.input}
                placeholder="Ad Soyad"
                placeholderTextColor="#6b6b6b"
                value={name}
                onChangeText={setName}
                autoComplete="name"
              />

              <TextInput
                style={styles.input}
                placeholder="Email"
                placeholderTextColor="#6b6b6b"
                value={email}
                onChangeText={setEmail}
                autoCapitalize="none"
                keyboardType="email-address"
                autoComplete="email"
              />
              
              <TextInput
                style={styles.input}
                placeholder="Şifre (min 6 karakter)"
                placeholderTextColor="#6b6b6b"
                value={password}
                onChangeText={setPassword}
                secureTextEntry
                autoComplete="new-password"
              />

              <TextInput
                style={styles.input}
                placeholder="Şifre Tekrar"
                placeholderTextColor="#6b6b6b"
                value={confirmPassword}
                onChangeText={setConfirmPassword}
                secureTextEntry
                autoComplete="new-password"
              />

              {/* Privacy Consent */}
              <View style={styles.privacyContainer}>
                <Switch
                  value={privacyAccepted}
                  onValueChange={setPrivacyAccepted}
                  trackColor={{ false: '#2d1f4e', true: '#6b5dd3' }}
                  thumbColor={privacyAccepted ? '#fff' : '#8b7fdf'}
                />
                <Text style={styles.privacyText}>
                  Gizlilik politikasını ve kullanım şartlarını okudum, kabul ediyorum
                </Text>
              </View>

              {/* Error Message */}
              {errorMessage ? (
                <View style={styles.errorContainer}>
                  <Text style={styles.errorText}>{errorMessage}</Text>
                </View>
              ) : null}

              <TouchableOpacity 
                style={[styles.button, loading && styles.buttonDisabled]} 
                onPress={handleRegister}
                disabled={loading}
              >
                <Text style={styles.buttonText}>
                  {loading ? 'Kayıt olunuyor...' : 'Kayıt Ol'}
                </Text>
              </TouchableOpacity>

              <TouchableOpacity style={styles.linkButton} onPress={handleLogin}>
                <Text style={styles.linkText}>
                  Zaten hesabınız var mı? <Text style={styles.linkTextBold}>Giriş yapın</Text>
                </Text>
              </TouchableOpacity>
            </View>
          </View>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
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
  scrollContent: {
    flexGrow: 1,
    justifyContent: 'center',
  },
  content: {
    flex: 1,
    justifyContent: 'center',
    padding: 20,
    minHeight: 600,
  },
  header: {
    alignItems: 'center',
    marginBottom: 40,
  },
  title: {
    fontSize: 32,
    fontWeight: 'bold',
    color: '#fff',
    marginBottom: 8,
  },
  subtitle: {
    fontSize: 16,
    color: '#8b7fdf',
    textAlign: 'center',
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
  button: {
    backgroundColor: '#6b5dd3',
    borderRadius: 16,
    padding: 18,
    alignItems: 'center',
    marginTop: 16,
  },
  buttonDisabled: {
    backgroundColor: '#4a4458',
  },
  buttonText: {
    color: '#fff',
    fontSize: 16,
    fontWeight: '600',
  },
  linkButton: {
    alignItems: 'center',
    marginTop: 20,
  },
  linkText: {
    color: '#8b7fdf',
    fontSize: 14,
  },
  linkTextBold: {
    fontWeight: 'bold',
    color: '#fff',
  },
  privacyContainer: {
    flexDirection: 'row',
    alignItems: 'center',
    marginTop: 8,
    paddingHorizontal: 4,
  },
  privacyText: {
    flex: 1,
    marginLeft: 12,
    color: '#8b7fdf',
    fontSize: 14,
  },
  errorContainer: {
    backgroundColor: 'rgba(255, 59, 48, 0.1)',
    borderWidth: 1,
    borderColor: 'rgba(255, 59, 48, 0.3)',
    borderRadius: 12,
    padding: 12,
    marginTop: 8,
  },
  errorText: {
    color: '#ff3b30',
    fontSize: 14,
    textAlign: 'center',
  },
});