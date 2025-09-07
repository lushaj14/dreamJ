import React, { useState } from 'react';
import { 
  StyleSheet, 
  Text, 
  View, 
  SafeAreaView, 
  ScrollView,
  TextInput,
  TouchableOpacity,
  Alert,
  KeyboardAvoidingView,
  Platform,
  Image
} from 'react-native';
import DateTimePicker from '@react-native-community/datetimepicker';
import * as ImagePicker from 'expo-image-picker';
import { Audio } from 'expo-av';
import { Ionicons } from '@expo/vector-icons';
import { useAuth } from '../context/AuthContext';
import { dreamsAPI, offlineStorage } from '../services/api';
import NotificationService from '../services/NotificationService';

export default function JournalScreen() {
  const { user } = useAuth();
  const [title, setTitle] = useState('');
  const [content, setContent] = useState('');
  const [mood, setMood] = useState('');
  const [tags, setTags] = useState('');
  const [loading, setLoading] = useState(false);
  
  // Yeni özellikler için state'ler
  const [dreamDate, setDreamDate] = useState(new Date());
  const [showDatePicker, setShowDatePicker] = useState(false);
  const [dreamType, setDreamType] = useState('');
  const [sleepQuality, setSleepQuality] = useState(3);
  const [selectedImage, setSelectedImage] = useState(null);
  const [recording, setRecording] = useState(null);
  const [isRecording, setIsRecording] = useState(false);
  const [recordingUri, setRecordingUri] = useState(null);

  const moods = [
    { emoji: '😊', label: 'Mutlu', value: 'happy' },
    { emoji: '😔', label: 'Üzgün', value: 'sad' },
    { emoji: '😨', label: 'Korkulu', value: 'scared' },
    { emoji: '😡', label: 'Kızgın', value: 'angry' },
    { emoji: '😴', label: 'Sakin', value: 'calm' },
    { emoji: '🤔', label: 'Karışık', value: 'confused' },
    { emoji: '😍', label: 'Aşık', value: 'love' },
    { emoji: '😎', label: 'Güçlü', value: 'confident' }
  ];

  const dreamTypes = [
    { label: 'Normal', value: 'normal', icon: '🌙' },
    { label: 'Lucid', value: 'lucid', icon: '✨' },
    { label: 'Kabus', value: 'nightmare', icon: '😱' },
    { label: 'Tekrarlayan', value: 'recurring', icon: '🔄' },
    { label: 'Kehanet', value: 'prophetic', icon: '🔮' },
    { label: 'Gündüz', value: 'daydream', icon: '☀️' }
  ];

  // Görsel seçme fonksiyonu
  const pickImage = async () => {
    const { status } = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (status !== 'granted') {
      Alert.alert('Hata', 'Galeri erişimi için izin gerekli');
      return;
    }

    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ImagePicker.MediaTypeOptions.Images,
      allowsEditing: true,
      aspect: [4, 3],
      quality: 1,
    });

    if (!result.canceled) {
      setSelectedImage(result.assets[0].uri);
    }
  };

  // Ses kayıt fonksiyonları
  const startRecording = async () => {
    try {
      const { status } = await Audio.requestPermissionsAsync();
      if (status !== 'granted') {
        Alert.alert('Hata', 'Mikrofon erişimi için izin gerekli');
        return;
      }

      await Audio.setAudioModeAsync({
        allowsRecordingIOS: true,
        playsInSilentModeIOS: true,
      });

      const { recording } = await Audio.Recording.createAsync(
        Audio.RecordingOptionsPresets.HIGH_QUALITY
      );
      setRecording(recording);
      setIsRecording(true);
    } catch (err) {
      console.error('Kayıt başlatılamadı', err);
      Alert.alert('Hata', 'Ses kaydı başlatılamadı');
    }
  };

  const stopRecording = async () => {
    if (!recording) return;
    
    setIsRecording(false);
    await recording.stopAndUnloadAsync();
    const uri = recording.getURI();
    setRecording(null);
    setRecordingUri(uri);
  };

  const handleSaveDream = async () => {
    if (!title.trim() || !content.trim()) {
      Alert.alert('Hata', 'Başlık ve içerik zorunludur');
      return;
    }

    setLoading(true);
    try {
      const dreamData = {
        content: title.trim() ? `${title.trim()}\n\n${content.trim()}` : content.trim(),
        mood: mood || 'calm',
        tags: tags.split(',').map(tag => tag.trim()).filter(tag => tag),
        date: dreamDate.toISOString(),
        dream_type: dreamType || 'normal', 
        sleep_quality: sleepQuality,
        image_uri: selectedImage,
        voice_recording_uri: recordingUri,
        user_id: user?.id
      };

      // Try to save to backend
      try {
        const result = await dreamsAPI.createDream(dreamData);
        console.log('Dream saved to server:', result);
        
        // Send notification
        await NotificationService.notifyDreamSaved();
        
        Alert.alert('Başarılı', 'Rüyanız kaydedildi ve analiz ediliyor!', [
          { 
            text: 'Tamam', 
            onPress: async () => {
              // Request AI analysis
              try {
                await dreamsAPI.analyzeDream(result.id);
              } catch (analysisError) {
                console.log('Analysis request failed:', analysisError);
              }
              
              // Clear form
              setTitle('');
              setContent('');
              setMood('');
              setTags('');
              setDreamType('');
              setSleepQuality(3);
              setSelectedImage(null);
              setRecordingUri(null);
              setDreamDate(new Date());
            }
          }
        ]);
      } catch (apiError) {
        console.log('API error, saving locally:', apiError);
        
        // If API fails, save locally
        const saved = await offlineStorage.saveDreamLocally(dreamData);
        
        if (saved) {
          Alert.alert(
            'Çevrimdışı Kayıt', 
            'İnternet bağlantısı yok. Rüyanız yerel olarak kaydedildi ve bağlantı kurulduğunda senkronize edilecek.',
            [
              { 
                text: 'Tamam', 
                onPress: () => {
                  // Clear form
                  setTitle('');
                  setContent('');
                  setMood('');
                  setTags('');
                  setDreamType('');
                  setSleepQuality(3);
                  setSelectedImage(null);
                  setRecordingUri(null);
                  setDreamDate(new Date());
                }
              }
            ]
          );
        } else {
          Alert.alert('Hata', 'Rüya kaydedilemedi');
        }
      }
    } catch (error) {
      console.error('Save dream error:', error);
      Alert.alert('Hata', 'Beklenmeyen bir hata oluştu');
    } finally {
      setLoading(false);
    }
  };

  return (
    <SafeAreaView style={styles.container}>
      <KeyboardAvoidingView 
        behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
        style={styles.keyboardView}
      >
        <ScrollView contentContainerStyle={styles.scrollContent}>
          <View style={styles.header}>
            <Text style={styles.title}>Rüya Günlüğü</Text>
            <Text style={styles.subtitle}>Rüyanızı kaydedin</Text>
          </View>

          <View style={styles.form}>
            {/* Date/Time Selector */}
            <View style={styles.inputGroup}>
              <Text style={styles.label}>Rüya Tarihi ve Saati</Text>
              <TouchableOpacity
                style={styles.dateButton}
                onPress={() => setShowDatePicker(true)}
              >
                <Ionicons name="calendar" size={20} color="#8b7fdf" />
                <Text style={styles.dateButtonText}>
                  {dreamDate.toLocaleDateString('tr-TR')} - {dreamDate.toLocaleTimeString('tr-TR', { hour: '2-digit', minute: '2-digit' })}
                </Text>
              </TouchableOpacity>
              {showDatePicker && (
                <DateTimePicker
                  value={dreamDate}
                  mode="datetime"
                  display="default"
                  onChange={(event, selectedDate) => {
                    setShowDatePicker(false);
                    if (selectedDate) {
                      setDreamDate(selectedDate);
                    }
                  }}
                />
              )}
            </View>

            {/* Dream Type Selector */}
            <View style={styles.inputGroup}>
              <Text style={styles.label}>Rüya Türü</Text>
              <ScrollView 
                horizontal 
                showsHorizontalScrollIndicator={false}
                style={styles.typeContainer}
              >
                {dreamTypes.map((type) => (
                  <TouchableOpacity
                    key={type.value}
                    style={[
                      styles.typeButton,
                      dreamType === type.value && styles.typeButtonActive
                    ]}
                    onPress={() => setDreamType(type.value)}
                  >
                    <Text style={styles.typeIcon}>{type.icon}</Text>
                    <Text style={[
                      styles.typeLabel,
                      dreamType === type.value && styles.typeLabelActive
                    ]}>{type.label}</Text>
                  </TouchableOpacity>
                ))}
              </ScrollView>
            </View>

            {/* Title Input */}
            <View style={styles.inputGroup}>
              <Text style={styles.label}>Başlık</Text>
              <TextInput
                style={styles.input}
                placeholder="Rüyanıza bir başlık verin..."
                placeholderTextColor="#6b6b6b"
                value={title}
                onChangeText={setTitle}
                maxLength={100}
              />
            </View>

            {/* Mood Selector */}
            <View style={styles.inputGroup}>
              <Text style={styles.label}>Rüya Hissi</Text>
              <ScrollView 
                horizontal 
                showsHorizontalScrollIndicator={false}
                style={styles.moodContainer}
              >
                {moods.map((moodItem) => (
                  <TouchableOpacity
                    key={moodItem.value}
                    style={[
                      styles.moodButton,
                      mood === moodItem.value && styles.moodButtonActive
                    ]}
                    onPress={() => setMood(moodItem.value)}
                  >
                    <Text style={styles.moodEmoji}>{moodItem.emoji}</Text>
                    <Text style={[
                      styles.moodLabel,
                      mood === moodItem.value && styles.moodLabelActive
                    ]}>{moodItem.label}</Text>
                  </TouchableOpacity>
                ))}
              </ScrollView>
            </View>

            {/* Content Input */}
            <View style={styles.inputGroup}>
              <Text style={styles.label}>Rüya İçeriği</Text>
              <TextInput
                style={[styles.input, styles.textArea]}
                placeholder="Rüyanızı detaylı bir şekilde anlatın..."
                placeholderTextColor="#6b6b6b"
                value={content}
                onChangeText={setContent}
                multiline
                numberOfLines={8}
                textAlignVertical="top"
              />
            </View>

            {/* Tags Input */}
            <View style={styles.inputGroup}>
              <Text style={styles.label}>Etiketler (virgülle ayırın)</Text>
              <TextInput
                style={styles.input}
                placeholder="örn: uçmak, deniz, aile"
                placeholderTextColor="#6b6b6b"
                value={tags}
                onChangeText={setTags}
              />
            </View>

            {/* Sleep Quality */}
            <View style={styles.inputGroup}>
              <Text style={styles.label}>Uyku Kalitesi: {sleepQuality}/5</Text>
              <View style={styles.qualityContainer}>
                {[1, 2, 3, 4, 5].map((num) => (
                  <TouchableOpacity
                    key={num}
                    onPress={() => setSleepQuality(num)}
                    style={styles.qualityButton}
                  >
                    <Ionicons
                      name={num <= sleepQuality ? "star" : "star-outline"}
                      size={30}
                      color={num <= sleepQuality ? "#ffd700" : "#6b6b6b"}
                    />
                  </TouchableOpacity>
                ))}
              </View>
            </View>

            {/* Voice Recording */}
            <View style={styles.inputGroup}>
              <Text style={styles.label}>Sesli Not</Text>
              <View style={styles.recordingContainer}>
                {!recordingUri ? (
                  <TouchableOpacity
                    style={[
                      styles.recordButton,
                      isRecording && styles.recordButtonActive
                    ]}
                    onPress={isRecording ? stopRecording : startRecording}
                  >
                    <Ionicons
                      name={isRecording ? "stop-circle" : "mic"}
                      size={30}
                      color={isRecording ? "#ff4444" : "#8b7fdf"}
                    />
                    <Text style={styles.recordButtonText}>
                      {isRecording ? 'Kaydı Durdur' : 'Ses Kaydı Başlat'}
                    </Text>
                  </TouchableOpacity>
                ) : (
                  <View style={styles.recordingDone}>
                    <Ionicons name="checkmark-circle" size={24} color="#4caf50" />
                    <Text style={styles.recordingDoneText}>Ses kaydı eklendi</Text>
                    <TouchableOpacity
                      onPress={() => setRecordingUri(null)}
                      style={styles.removeButton}
                    >
                      <Ionicons name="close-circle" size={24} color="#ff4444" />
                    </TouchableOpacity>
                  </View>
                )}
              </View>
            </View>

            {/* Image Attachment */}
            <View style={styles.inputGroup}>
              <Text style={styles.label}>Görsel Ekle</Text>
              {selectedImage ? (
                <View style={styles.imageContainer}>
                  <Image source={{ uri: selectedImage }} style={styles.selectedImage} />
                  <TouchableOpacity
                    style={styles.removeImageButton}
                    onPress={() => setSelectedImage(null)}
                  >
                    <Ionicons name="close-circle" size={30} color="#ff4444" />
                  </TouchableOpacity>
                </View>
              ) : (
                <TouchableOpacity style={styles.imageButton} onPress={pickImage}>
                  <Ionicons name="image" size={30} color="#8b7fdf" />
                  <Text style={styles.imageButtonText}>Galeri'den Seç</Text>
                </TouchableOpacity>
              )}
            </View>

            {/* Save Button */}
            <TouchableOpacity 
              style={[styles.saveButton, loading && styles.saveButtonDisabled]}
              onPress={handleSaveDream}
              disabled={loading}
            >
              <Text style={styles.saveButtonText}>
                {loading ? 'Kaydediliyor...' : 'Rüyayı Kaydet'}
              </Text>
            </TouchableOpacity>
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
    paddingBottom: 20,
  },
  header: {
    alignItems: 'center',
    paddingTop: Platform.OS === 'ios' ? 10 : 20,
    paddingBottom: 20,
    paddingHorizontal: 20,
  },
  title: {
    fontSize: 28,
    fontWeight: 'bold',
    color: '#fff',
    marginBottom: 8,
  },
  subtitle: {
    fontSize: 16,
    color: '#8b7fdf',
  },
  form: {
    padding: 20,
  },
  inputGroup: {
    marginBottom: 24,
  },
  label: {
    fontSize: 14,
    color: '#8b7fdf',
    marginBottom: 8,
    fontWeight: '600',
  },
  input: {
    backgroundColor: '#1a0f2e',
    borderWidth: 1,
    borderColor: '#2d1f4e',
    borderRadius: 12,
    padding: 16,
    color: '#fff',
    fontSize: 16,
  },
  textArea: {
    minHeight: 150,
    paddingTop: 16,
  },
  moodContainer: {
    flexDirection: 'row',
    marginTop: 8,
  },
  moodButton: {
    alignItems: 'center',
    justifyContent: 'center',
    padding: 12,
    marginRight: 12,
    borderRadius: 12,
    backgroundColor: '#1a0f2e',
    borderWidth: 1,
    borderColor: '#2d1f4e',
    minWidth: 70,
  },
  moodButtonActive: {
    backgroundColor: '#6b5dd3',
    borderColor: '#6b5dd3',
  },
  moodEmoji: {
    fontSize: 24,
    marginBottom: 4,
  },
  moodLabel: {
    fontSize: 12,
    color: '#6b6b6b',
  },
  moodLabelActive: {
    color: '#fff',
  },
  saveButton: {
    backgroundColor: '#6b5dd3',
    borderRadius: 16,
    padding: 18,
    alignItems: 'center',
    marginTop: 20,
  },
  saveButtonDisabled: {
    backgroundColor: '#4a4458',
  },
  saveButtonText: {
    color: '#fff',
    fontSize: 16,
    fontWeight: '600',
  },
  dateButton: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#1a0f2e',
    borderWidth: 1,
    borderColor: '#2d1f4e',
    borderRadius: 12,
    padding: 16,
    gap: 12,
  },
  dateButtonText: {
    color: '#fff',
    fontSize: 16,
  },
  typeContainer: {
    flexDirection: 'row',
    marginTop: 8,
  },
  typeButton: {
    alignItems: 'center',
    justifyContent: 'center',
    padding: 12,
    marginRight: 12,
    borderRadius: 12,
    backgroundColor: '#1a0f2e',
    borderWidth: 1,
    borderColor: '#2d1f4e',
    minWidth: 80,
  },
  typeButtonActive: {
    backgroundColor: '#6b5dd3',
    borderColor: '#6b5dd3',
  },
  typeIcon: {
    fontSize: 24,
    marginBottom: 4,
  },
  typeLabel: {
    fontSize: 12,
    color: '#6b6b6b',
  },
  typeLabelActive: {
    color: '#fff',
  },
  qualityContainer: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    marginTop: 8,
  },
  qualityButton: {
    padding: 8,
  },
  recordingContainer: {
    marginTop: 8,
  },
  recordButton: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: '#1a0f2e',
    borderWidth: 1,
    borderColor: '#2d1f4e',
    borderRadius: 12,
    padding: 16,
    gap: 12,
  },
  recordButtonActive: {
    backgroundColor: '#2a1f3e',
    borderColor: '#ff4444',
  },
  recordButtonText: {
    color: '#8b7fdf',
    fontSize: 16,
  },
  recordingDone: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#1a0f2e',
    borderWidth: 1,
    borderColor: '#4caf50',
    borderRadius: 12,
    padding: 16,
    gap: 12,
  },
  recordingDoneText: {
    flex: 1,
    color: '#4caf50',
    fontSize: 16,
  },
  removeButton: {
    padding: 4,
  },
  imageButton: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: '#1a0f2e',
    borderWidth: 2,
    borderColor: '#2d1f4e',
    borderStyle: 'dashed',
    borderRadius: 12,
    padding: 32,
    gap: 12,
  },
  imageButtonText: {
    color: '#8b7fdf',
    fontSize: 16,
  },
  imageContainer: {
    position: 'relative',
    marginTop: 8,
  },
  selectedImage: {
    width: '100%',
    height: 200,
    borderRadius: 12,
    resizeMode: 'cover',
  },
  removeImageButton: {
    position: 'absolute',
    top: 8,
    right: 8,
    backgroundColor: 'rgba(0,0,0,0.5)',
    borderRadius: 15,
  },
});