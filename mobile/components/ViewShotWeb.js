// Mock ViewShot component for web
import React from 'react';
import { View } from 'react-native';

const ViewShot = React.forwardRef(({ children, ...props }, ref) => {
  return <View ref={ref} {...props}>{children}</View>;
});

ViewShot.displayName = 'ViewShot';

export default ViewShot;