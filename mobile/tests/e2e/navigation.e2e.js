describe('App Navigation', () => {
  beforeAll(async () => {
    await device.launchApp();
  });

  beforeEach(async () => {
    await device.reloadReactNative();
  });

  it('should display home screen by default', async () => {
    await expect(element(by.id('tab-home'))).toBeVisible();
  });

  it('should navigate between tabs', async () => {
    // Navigate to Journal tab
    await element(by.id('tab-journal')).tap();
    await expect(element(by.text('Rüya Günlüğün'))).toBeVisible();

    // Navigate to Community tab
    await element(by.id('tab-community')).tap();
    await expect(element(by.text('Topluluk'))).toBeVisible();

    // Navigate to Insights tab
    await element(by.id('tab-insights')).tap();
    await expect(element(by.text('İçgörüler'))).toBeVisible();

    // Navigate to Profile tab
    await element(by.id('tab-profile')).tap();
    await expect(element(by.text('Profil'))).toBeVisible();

    // Navigate back to Home tab
    await element(by.id('tab-home')).tap();
    await expect(element(by.text('Rüyanı Kaydet'))).toBeVisible();
  });

  it('should allow dream text input', async () => {
    await expect(element(by.id('dream-text-input'))).toBeVisible();
    
    await element(by.id('dream-text-input')).typeText('I had a dream about flying through clouds');
    
    await expect(element(by.text('I had a dream about flying through clouds'))).toBeVisible();
  });

  it('should enable analyze button when text is entered', async () => {
    await element(by.id('dream-text-input')).typeText('This is a test dream about running');
    
    await expect(element(by.id('analyze-button'))).toBeVisible();
    await element(by.id('analyze-button')).tap();
  });

  it('should show voice recording interface', async () => {
    await expect(element(by.id('voice-record-button'))).toBeVisible();
  });
});