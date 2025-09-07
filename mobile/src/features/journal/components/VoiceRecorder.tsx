import React, { useState, useEffect } from 'react';
import { View, Text, StyleSheet, TouchableOpacity } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { Audio } from 'expo-av';
import * as Haptics from 'expo-haptics';

import { Colors, Typography, Spacing, BorderRadius } from '@/styles';
import { useTheme } from '@/hooks/useTheme';
import { useJournalStore } from '../store/slice';

export function VoiceRecorder() {
  const { colors } = useTheme();
  const [recording, setRecording] = useState<Audio.Recording | null>(null);
  const [recordingStatus, setRecordingStatus] = useState<string>('');
  
  const {
    isRecording,
    recordingDuration,
    setRecording: setIsRecording,
    setRecordingDuration,
    setCurrentDreamText,
  } = useJournalStore();

  useEffect(() => {
    let interval: NodeJS.Timeout;
    
    if (isRecording) {
      interval = setInterval(() => {
        setRecordingDuration(recordingDuration + 1);
      }, 1000);
    }
    
    return () => {
      if (interval) clearInterval(interval);
    };
  }, [isRecording, recordingDuration, setRecordingDuration]);

  const startRecording = async () => {
    try {
      const permission = await Audio.requestPermissionsAsync();
      
      if (permission.status !== 'granted') {
        setRecordingStatus('Mikrofon izni gerekli');
        return;
      }

      await Audio.setAudioModeAsync({
        allowsRecordingIOS: true,
        playsInSilentModeIOS: true,
      });

      const { recording: newRecording } = await Audio.Recording.createAsync(
        Audio.RecordingOptionsPresets.HIGH_QUALITY
      );
      
      setRecording(newRecording);
      setIsRecording(true);
      setRecordingDuration(0);
      setRecordingStatus('Kayıt başladı...');
      
      await Haptics.impactAsync(Haptics.ImpactFeedbackStyle.Medium);
      
    } catch (err) {
      console.error('Failed to start recording', err);
      setRecordingStatus('Kayıt başlatılamadı');
    }
  };

  const stopRecording = async () => {
    if (!recording) return;
    
    try {
      setRecordingStatus('Kayıt durduruluyor...');
      await recording.stopAndUnloadAsync();
      await Audio.setAudioModeAsync({
        allowsRecordingIOS: false,
      });
      
      const uri = recording.getURI();
      setRecording(null);
      setIsRecording(false);
      setRecordingStatus('Kayıt tamamlandı');
      
      await Haptics.impactAsync(Haptics.ImpactFeedbackStyle.Light);
      
      // Simulate speech-to-text conversion
      // In real app, this would call a speech recognition service
      setTimeout(() => {
        setCurrentDreamText('Bu bir örnek ses kaydı metnidir. Gerçek uygulamada ses-metin çevirisi burada yapılacak.');
        setRecordingStatus('');
      }, 2000);
      
    } catch (err) {
      console.error('Failed to stop recording', err);
      setRecordingStatus('Kayıt durdurulamadı');
    }
  };

  const formatDuration = (seconds: number): string => {
    const mins = Math.floor(seconds / 60);
    const secs = seconds % 60;
    return `${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
  };

  return (
    <View style={[styles.container, { backgroundColor: colors.surface }]}>
      <Text style={[styles.title, { color: colors.text }]}>
        Ses Kaydı
      </Text>
      
      <View style={styles.recorder}>
        <TouchableOpacity
          style={[
            styles.recordButton,
            {
              backgroundColor: isRecording ? colors.error : colors.primary,
            },
          ]}
          onPress={isRecording ? stopRecording : startRecording}
          disabled={!!recordingStatus && recordingStatus !== 'Kayıt tamamlandı'}
          testID="voice-record-button"
          accessibilityLabel={isRecording ? 'Kaydı durdur' : 'Ses kaydı başlat'}
          accessibilityHint={isRecording ? 'Ses kaydını durdurmak için dokun' : 'Ses kaydı başlatmak için dokun'}
        >
          <Ionicons
            name={isRecording ? 'stop' : 'mic'}
            size={32}
            color="#FFFFFF"
          />
        </TouchableOpacity>
        
        <View style={styles.status}>
          {isRecording && (
            <Text style={[styles.duration, { color: colors.error }]}>
              {formatDuration(recordingDuration)}
            </Text>
          )}
          
          {recordingStatus && (
            <Text style={[styles.statusText, { color: colors.textSecondary }]}>
              {recordingStatus}
            </Text>
          )}
        </View>
      </View>
      
      <Text style={[styles.hint, { color: colors.textTertiary }]}>
        Ses kaydınız otomatik olarak metne çevrilecek
      </Text>
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    padding: Spacing.lg,
    borderRadius: BorderRadius.lg,
    marginBottom: Spacing.lg,
    alignItems: 'center',
  },
  title: {
    ...Typography.h4,
    marginBottom: Spacing.lg,
  },
  recorder: {
    alignItems: 'center',
    marginBottom: Spacing.md,
  },
  recordButton: {
    width: 80,
    height: 80,
    borderRadius: 40,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: Spacing.md,
  },
  status: {
    alignItems: 'center',
    minHeight: 40,
    justifyContent: 'center',
  },
  duration: {
    ...Typography.h3,
    fontFamily: 'mono',
    marginBottom: Spacing.sm,
  },
  statusText: {
    ...Typography.bodySmall,
    textAlign: 'center',
  },
  hint: {
    ...Typography.caption,
    textAlign: 'center',
  },
});