module.exports = function(api) {
  api.cache(true);
  return {
    presets: ['babel-preset-expo'],
    plugins: [
      [
        'module-resolver',
        {
          root: ['./src'],
          extensions: ['.ios.js', '.android.js', '.js', '.ts', '.tsx', '.json'],
          alias: {
            '@': './src',
            '@/components': './src/shared/components',
            '@/hooks': './src/shared/hooks',
            '@/lib': './src/shared/lib',
            '@/styles': './src/shared/styles',
            '@/types': './src/shared/types',
            '@/features': './src/features',
            '@/api': './src/api',
          },
        },
      ],
      'react-native-reanimated/plugin',
    ],
  };
};