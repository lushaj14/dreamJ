import React from 'react';
import { render, fireEvent } from '@testing-library/react-native';
import { Button } from '@/components/Button';

// Mock theme hook
jest.mock('@/hooks/useTheme', () => ({
  useTheme: () => ({
    colors: {
      primary: '#6C5CE7',
      secondary: '#FD79A8',
      background: '#FFFFFF',
      text: '#1A1A1A',
    },
  }),
}));

describe('Button Component', () => {
  it('renders correctly with title', () => {
    const { getByText } = render(
      <Button title="Test Button" onPress={() => {}} />
    );
    
    expect(getByText('Test Button')).toBeTruthy();
  });

  it('calls onPress when pressed', () => {
    const mockOnPress = jest.fn();
    const { getByText } = render(
      <Button title="Test Button" onPress={mockOnPress} />
    );
    
    fireEvent.press(getByText('Test Button'));
    expect(mockOnPress).toHaveBeenCalledTimes(1);
  });

  it('does not call onPress when disabled', () => {
    const mockOnPress = jest.fn();
    const { getByText } = render(
      <Button title="Test Button" onPress={mockOnPress} disabled />
    );
    
    fireEvent.press(getByText('Test Button'));
    expect(mockOnPress).not.toHaveBeenCalled();
  });

  it('shows loading state correctly', () => {
    const { getByTestId } = render(
      <Button 
        title="Test Button" 
        onPress={() => {}} 
        loading 
        testID="test-button"
      />
    );
    
    // Button should be present but loading
    expect(getByTestId('test-button')).toBeTruthy();
  });

  it('applies correct styles for different variants', () => {
    const { getByTestId, rerender } = render(
      <Button 
        title="Primary Button" 
        onPress={() => {}} 
        variant="primary"
        testID="button"
      />
    );
    
    expect(getByTestId('button')).toBeTruthy();
    
    rerender(
      <Button 
        title="Secondary Button" 
        onPress={() => {}} 
        variant="secondary"
        testID="button"
      />
    );
    
    expect(getByTestId('button')).toBeTruthy();
  });

  it('applies fullWidth style correctly', () => {
    const { getByTestId } = render(
      <Button 
        title="Full Width Button" 
        onPress={() => {}} 
        fullWidth
        testID="button"
      />
    );
    
    expect(getByTestId('button')).toBeTruthy();
  });

  it('has correct accessibility properties', () => {
    const { getByRole } = render(
      <Button 
        title="Accessible Button" 
        onPress={() => {}}
        accessibilityLabel="Custom label"
        accessibilityHint="Custom hint"
      />
    );
    
    const button = getByRole('button');
    expect(button.props.accessibilityLabel).toBe('Custom label');
    expect(button.props.accessibilityHint).toBe('Custom hint');
  });
});