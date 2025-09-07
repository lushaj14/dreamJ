import React, { createContext, useContext, useState, useEffect } from 'react';

const AuthContext = createContext({});

export const AuthProvider = ({ children }) => {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    // TODO: Check if user is logged in (AsyncStorage, etc.)
    // For now, simulate loading
    setTimeout(() => {
      setLoading(false);
    }, 1000);
  }, []);

  const login = async (email, password) => {
    try {
      // TODO: API call to backend
      // For now, simulate successful login
      const mockUser = {
        id: 1,
        name: 'Test User',
        email: email,
      };
      setUser(mockUser);
      return { success: true, user: mockUser };
    } catch (error) {
      return { success: false, error: 'Login failed' };
    }
  };

  const register = async (name, email, password) => {
    try {
      // TODO: API call to backend
      // For now, simulate successful registration
      const mockUser = {
        id: 1,
        name: name,
        email: email,
      };
      setUser(mockUser);
      return { success: true, user: mockUser };
    } catch (error) {
      return { success: false, error: 'Registration failed' };
    }
  };

  const logout = async () => {
    try {
      // TODO: API call to backend if needed
      setUser(null);
      return { success: true };
    } catch (error) {
      return { success: false, error: 'Logout failed' };
    }
  };

  const value = {
    user,
    loading,
    login,
    register,
    logout,
  };

  return (
    <AuthContext.Provider value={value}>
      {children}
    </AuthContext.Provider>
  );
};

export const useAuth = () => {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error('useAuth must be used within an AuthProvider');
  }
  return context;
};