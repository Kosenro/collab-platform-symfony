import React, { createContext, useContext, useState, useEffect, type ReactNode } from 'react';
import apiClient from "@/api/api";
type User = {
  username: string;
  token: string;
  role?: string;
};

type AuthContextType = {
  user: User | null;
  login: (data: { username: string; password: string }) => Promise<void>;
  logout: () => void;
};

const AuthContext = createContext<AuthContextType | undefined>(undefined);

export const AuthProvider = ({ children }: { children: ReactNode }) => {
  
  const [user, setUser] = useState<User | null>(null);

   useEffect(() => {
    const token = localStorage.getItem("token");
    const username = localStorage.getItem("username");
    if (token && username) {
      setUser({ username, token });

      apiClient.getMe()
      .then((userData) => {
        console.log("User data fetched:", userData);
        setUser({ ...userData, token });
      })
      .catch(() => {
        logout(); 
      });
    }
  }, []);
  
  const login = async ({ username, password }: { username: string; password: string }) => {
    const res = await apiClient.login({ username, password });
    const token = res.token;

    localStorage.setItem("token", token);
    localStorage.setItem("username", username);
      try {
    const userData = await apiClient.getMe();
    setUser({ ...userData, token });
  } catch (error) {
    setUser({ username, token });
    console.error("Failed to fetch user data:", error);}
  };

  const logout = () => {
    localStorage.removeItem("token");
    localStorage.removeItem("username");
    setUser(null);
  };

  return (
    <AuthContext.Provider value={{ user, login, logout }}>
      {children}
    </AuthContext.Provider>
  );
};

export const useAuth = () => {
  const context = useContext(AuthContext);
  if (!context) throw new Error('useAuth must be used within AuthProvider');
  return context;
};
