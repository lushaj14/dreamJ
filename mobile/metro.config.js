const { getDefaultConfig } = require('expo/metro-config');

const config = getDefaultConfig(__dirname);

// Add support for TypeScript paths
config.resolver.alias = {
  '@': './src',
  '@/components': './src/shared/components',
  '@/hooks': './src/shared/hooks', 
  '@/lib': './src/shared/lib',
  '@/styles': './src/shared/styles',
  '@/types': './src/shared/types',
  '@/features': './src/features',
  '@/api': './src/api',
};

module.exports = config;