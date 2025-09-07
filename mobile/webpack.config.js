const createExpoWebpackConfigAsync = require('@expo/webpack-config');

module.exports = async function (env, argv) {
  const config = await createExpoWebpackConfigAsync(env, argv);
  
  // Add aliases for native modules on web
  config.resolve.alias = {
    ...config.resolve.alias,
    'react-native-view-shot': false,
    'react-native-google-mobile-ads': false,
    'expo-sharing': false,
    'expo-media-library': false,
  };
  
  return config;
};