import axios from 'axios';

const api = axios.create({
  baseURL: 'http://localhost:8000',
  headers: {
    'Content-Type': 'application/json',
  },
});


api.interceptors.request.use(config => {
  const token = localStorage.getItem('token');
  if (token) {
    config.headers = config.headers ?? {};
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

interface RegisterData {
  username: string;
  password: string;
}

interface LoginData {
  username: string;
  password: string;
}

interface LoginResponse {
  token: string;
}

export interface UserDTO {
  id: number;
  username: string;
  role: string;
}

export interface Address {
  id: number;
  street: string;
  postalCode: string;
  city: string;
  country: string;
  creationDate?: string | null;
  updatedDate?: string | null;
  userId?: number; // Optional, as it may not be set during creation
}

const apiClient = {
  /**
   * Create a new user
   * @param data - username & password
   */
  register: async (data: RegisterData): Promise<UserDTO> => {
    const response = await api.post<UserDTO>('/register', data);
    return response.data;
  },

  /**
   * Authenticate a user & return a JWT token
   * @param data - username & password
   */
  login: async (data: LoginData): Promise<LoginResponse> => {
    const response = await api.post<LoginResponse>('/authenticate', data);
    return response.data;
  },

  getUsers: async (): Promise<UserDTO[]> => {
    const response = await api.get<UserDTO[]>('/user');
    return response.data;
  },
  getMe: async (): Promise<UserDTO> => {
    const response = await api.get<UserDTO>('/me');
    return response.data;
  },
  getUserAddresses: async (userId: number): Promise<Address[]> => {
    const response = await api.get<Address[]>(`/address/user/${userId}`);
    return response.data;
  },
updateUser: async (userId: number, data: { username: string; password?: string }): Promise<UserDTO> => {
  const response = await api.put<UserDTO>(`/user/${userId}`, data)
  return response.data
},
createAddress: async (address: Omit<Address, 'id'>): Promise<Address> => {
  const response = await api.post<Address>(`/address`, address)
  return response.data
},
updateAddress: async (addressId: number, address: Address): Promise<Address> => {
  const response = await api.put<Address>(`/address/${addressId}`, address)
  return response.data
},
deleteAddress: async (addressId: number): Promise<void> => {
  await api.delete(`/address/${addressId}`)
},
deleteUser: async (userId: number): Promise<void> => {
  await api.delete(`/user/${userId}`)
},
};

export default apiClient;