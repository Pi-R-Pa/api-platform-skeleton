import { createContext, useContext, useState, useEffect, ReactNode, useCallback } from 'react';
import { getMe, login as apiLogin, register as apiRegister, refreshToken } from './auth';

interface User {
  uuid: string;
  email: string;
  emailVerified: boolean;
}

interface AuthContextType {
  user: User | null;
  token: string | null;
  isLoading: boolean;
  login: (email: string, password: string) => Promise<void>;
  register: (email: string, password: string) => Promise<void>;
  logout: () => void;
  setTokens: (token: string, refresh?: string) => void;
}

const AuthContext = createContext<AuthContextType | undefined>(undefined);

const TOKEN_KEY = 'auth_token';
const REFRESH_KEY = 'auth_refresh';

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<User | null>(null);
  const [token, setToken] = useState<string | null>(null);
  const [isLoading, setIsLoading] = useState(true);

  const setTokens = useCallback((newToken: string, newRefresh?: string) => {
    setToken(newToken);
    localStorage.setItem(TOKEN_KEY, newToken);
    if (newRefresh) {
      localStorage.setItem(REFRESH_KEY, newRefresh);
    }
  }, []);

  const logout = useCallback(() => {
    setUser(null);
    setToken(null);
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(REFRESH_KEY);
  }, []);

  const fetchUser = useCallback(async (accessToken: string) => {
    try {
      const me = await getMe(accessToken);
      setUser({ uuid: me.uuid, email: me.email, emailVerified: me.emailVerified });
    } catch {
      // Token expired, try refresh
      const refresh = localStorage.getItem(REFRESH_KEY);
      if (refresh) {
        try {
          const tokens = await refreshToken(refresh);
          setTokens(tokens.token, tokens.refreshToken);
          const me = await getMe(tokens.token);
          setUser({ uuid: me.uuid, email: me.email, emailVerified: me.emailVerified });
        } catch {
          logout();
        }
      } else {
        logout();
      }
    }
  }, [setTokens, logout]);

  useEffect(() => {
    const storedToken = localStorage.getItem(TOKEN_KEY);
    if (storedToken) {
      setToken(storedToken);
      fetchUser(storedToken).finally(() => setIsLoading(false));
    } else {
      setIsLoading(false);
    }
  }, [fetchUser]);

  const login = async (email: string, password: string) => {
    const tokens = await apiLogin(email, password);
    setTokens(tokens.token, tokens.refreshToken);
    await fetchUser(tokens.token);
  };

  const register = async (email: string, password: string) => {
    await apiRegister(email, password);
  };

  return (
    <AuthContext.Provider value={{ user, token, isLoading, login, register, logout, setTokens }}>
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth(): AuthContextType {
  const context = useContext(AuthContext);
  if (context === undefined) {
    throw new Error('useAuth must be used within an AuthProvider');
  }
  return context;
}
