import React, { useState } from 'react';
import {
  View,
  Text,
  TextInput,
  StyleSheet,
  ScrollView,
  KeyboardAvoidingView,
  Platform,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { FormattedMessage } from 'react-intl';
import Toast from 'react-native-toast-message';

import { Colors, Typography, Spacing, BorderRadius } from '@/styles';
import { useTheme } from '@/hooks/useTheme';
import { Button } from '@/components/Button';
import { LoadingSpinner } from '@/components/LoadingSpinner';
import { useJournalStore } from '../store/slice';
import { VoiceRecorder } from '../components/VoiceRecorder';
import { useDreamMutation } from '../api/queries';

export function HomeScreen() {
  const { colors } = useTheme();
  const [dreamText, setDreamText] = useState('');
  
  const {
    isRecording,
    isAnalyzing,
    currentDreamText,
    setCurrentDreamText,
    clearCurrentDream,
  } = useJournalStore();

  const createDreamMutation = useDreamMutation();

  const handleAnalyze = async () => {
    if (!dreamText.trim() && !currentDreamText.trim()) {
      Toast.show({
        type: 'error',
        text1: 'Rüya metni boş',
        text2: 'Lütfen rüyanızı yazın veya ses kaydı yapın',
      });
      return;
    }

    const content = dreamText.trim() || currentDreamText.trim();
    
    try {
      await createDreamMutation.mutateAsync({
        content,
        isPrivate: false,
      });
      
      Toast.show({
        type: 'success',
        text1: 'Rüya kaydedildi',
        text2: 'Analiz sonuçlarını görmek için günlüğe bakın',
      });
      
      // Clear form
      setDreamText('');
      clearCurrentDream();
      
    } catch (error) {
      Toast.show({
        type: 'error',
        text1: 'Hata',
        text2: 'Rüya kaydedilirken bir hata oluştu',
      });
    }
  };

  return (
    <SafeAreaView style={[styles.container, { backgroundColor: colors.background }]}>
      <KeyboardAvoidingView
        style={styles.keyboardView}
        behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
      >
        <ScrollView 
          style={styles.scrollView}
          contentContainerStyle={styles.scrollContent}
          showsVerticalScrollIndicator={false}
        >
          {/* Header */}
          <View style={styles.header}>
            <Text style={[styles.title, { color: colors.text }]}>
              <FormattedMessage id="dream.record.title" />
            </Text>
            <Text style={[styles.subtitle, { color: colors.textSecondary }]}>
              Rüyanızı metin ile yazın ya da ses kaydı yapın
            </Text>
          </View>

          {/* Text Input */}
          <View style={[styles.inputContainer, { backgroundColor: colors.surface }]}>
            <TextInput
              style={[styles.textInput, { color: colors.text }]}
              placeholder="Rüyanı buraya yaz..."
              placeholderTextColor={colors.textTertiary}
              value={dreamText}
              onChangeText={setDreamText}
              multiline
              textAlignVertical="top"
              maxLength={5000}
              testID="dream-text-input"
              accessibilityLabel="Rüya metin girişi"
              accessibilityHint="Rüyanızı buraya yazabilirsiniz"
            />
            <Text style={[styles.characterCount, { color: colors.textTertiary }]}>
              {dreamText.length}/5000
            </Text>
          </View>

          {/* Voice Recorder */}
          <VoiceRecorder />

          {/* Current Dream Preview */}
          {currentDreamText.length > 0 && (
            <View style={[styles.previewContainer, { backgroundColor: colors.backgroundSecondary }]}>
              <Text style={[styles.previewLabel, { color: colors.textSecondary }]}>
                Ses kaydı metni:
              </Text>
              <Text style={[styles.previewText, { color: colors.text }]}>
                {currentDreamText}
              </Text>
            </View>
          )}

          {/* Action Buttons */}
          <View style={styles.actions}>
            {isAnalyzing ? (
              <LoadingSpinner 
                message="Rüya analiz ediliyor..."
                testID="analyzing-spinner"
              />
            ) : (
              <Button
                title="Analiz Et ve Kaydet"
                onPress={handleAnalyze}
                variant="primary"
                fullWidth
                disabled={!dreamText.trim() && !currentDreamText.trim()}
                loading={createDreamMutation.isPending}
                testID="analyze-button"
                accessibilityLabel="Rüyayı analiz et ve kaydet"
                accessibilityHint="Rüyanızı kaydeder ve AI analizi başlatır"
              />
            )}
          </View>

          {/* Quick Tips */}
          <View style={styles.tips}>
            <Text style={[styles.tipsTitle, { color: colors.text }]}>
              💡 İpuçları
            </Text>
            <Text style={[styles.tipText, { color: colors.textSecondary }]}>
              • Rüyanızı mümkün olduğunca detaylı anlatın
            </Text>
            <Text style={[styles.tipText, { color: colors.textSecondary }]}>
              • Gördüğünüz renkler, sesler ve hisleri ekleyin
            </Text>
            <Text style={[styles.tipText, { color: colors.textSecondary }]}>
              • Rüyada tanıdığınız kişileri belirtin
            </Text>
          </View>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
  },
  keyboardView: {
    flex: 1,
  },
  scrollView: {
    flex: 1,
  },
  scrollContent: {
    flexGrow: 1,
    padding: Spacing.lg,
  },
  header: {
    marginBottom: Spacing.xl,
  },
  title: {
    ...Typography.h1,
    marginBottom: Spacing.sm,
  },
  subtitle: {
    ...Typography.body,
  },
  inputContainer: {
    borderRadius: BorderRadius.lg,
    padding: Spacing.md,
    marginBottom: Spacing.lg,
    minHeight: 200,
  },
  textInput: {
    ...Typography.body,
    flex: 1,
    textAlignVertical: 'top',
    minHeight: 160,
  },
  characterCount: {
    ...Typography.caption,
    textAlign: 'right',
    marginTop: Spacing.sm,
  },
  previewContainer: {
    padding: Spacing.md,
    borderRadius: BorderRadius.md,
    marginBottom: Spacing.lg,
  },
  previewLabel: {
    ...Typography.label,
    marginBottom: Spacing.sm,
  },
  previewText: {
    ...Typography.body,
  },
  actions: {
    marginBottom: Spacing.xl,
  },
  tips: {
    marginTop: Spacing.md,
  },
  tipsTitle: {
    ...Typography.h4,
    marginBottom: Spacing.md,
  },
  tipText: {
    ...Typography.bodySmall,
    marginBottom: Spacing.sm,
  },
});