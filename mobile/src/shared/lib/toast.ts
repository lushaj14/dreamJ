import { BaseToast, ErrorToast, SuccessToast } from 'react-native-toast-message';
import { Colors, Typography } from '@/styles';

export const toastConfig = {
  success: (props: any) => (
    <SuccessToast
      {...props}
      style={{
        borderLeftColor: Colors.light.success,
      }}
      contentContainerStyle={{
        paddingHorizontal: 15,
      }}
      text1Style={{
        ...Typography.label,
        color: Colors.light.text,
      }}
      text2Style={{
        ...Typography.bodySmall,
        color: Colors.light.textSecondary,
      }}
    />
  ),
  error: (props: any) => (
    <ErrorToast
      {...props}
      style={{
        borderLeftColor: Colors.light.error,
      }}
      contentContainerStyle={{
        paddingHorizontal: 15,
      }}
      text1Style={{
        ...Typography.label,
        color: Colors.light.text,
      }}
      text2Style={{
        ...Typography.bodySmall,
        color: Colors.light.textSecondary,
      }}
    />
  ),
  info: (props: any) => (
    <BaseToast
      {...props}
      style={{
        borderLeftColor: Colors.light.info,
      }}
      contentContainerStyle={{
        paddingHorizontal: 15,
      }}
      text1Style={{
        ...Typography.label,
        color: Colors.light.text,
      }}
      text2Style={{
        ...Typography.bodySmall,
        color: Colors.light.textSecondary,
      }}
    />
  ),
};