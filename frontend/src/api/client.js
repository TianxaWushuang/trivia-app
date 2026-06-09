import axios from 'axios'

const API_URL = import.meta.env.VITE_API_URL || 'http://localhost:8000'

// Create axios instance with base configuration
export const api = axios.create({
  baseURL: `${API_URL}/api`,
  headers: {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
  },
})

// Add request interceptor to include auth token
api.interceptors.request.use(
  (config) => {
    const token = localStorage.getItem('auth_token')
    if (token) {
      config.headers.Authorization = `Bearer ${token}`
    }
    return config
  },
  (error) => Promise.reject(error),
)

// Add response interceptor to handle errors
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('auth_token')
      window.location.href = '/login'
    }
    return Promise.reject(error)
  },
)

// Auth API endpoints
export const authAPI = {
  loginAdmin: (credentials) => api.post('/auth/login-admin', credentials),
  registerPlayer: (data) => api.post('/auth/register-player', data),
  loginPlayer: (credentials) => api.post('/auth/login-player', credentials),
  logout: () => api.post('/auth/logout'),
  me: () => api.get('/auth/me'),
}

// Quiz API endpoints
export const quizAPI = {
  getAll: (params) => api.get('/quizzes', { params }),
  getById: (id) => api.get(`/quizzes/${id}`),
  create: (data) => api.post('/quizzes', data),
  update: (id, data) => api.put(`/quizzes/${id}`, data),
  delete: (id) => api.delete(`/quizzes/${id}`),
  launch: (id) => api.post(`/quizzes/${id}/launch`),
}

// Game API endpoints
export const gameAPI = {
  getGameStatus: (roomCode) => api.get(`/games/status`, { params: { room_code: roomCode } }),
  playerJoin: (roomCode, playerData) => api.post(`/games/join`, { room_code: roomCode, ...playerData }),
  playerLeave: (roomCode) => api.post(`/games/leave`, { room_code: roomCode }),
  buzz: (roomCode) => api.post(`/games/buzz`, { room_code: roomCode }),
  answerQuestion: (roomCode, answerId, correct) => api.post(`/games/answer`, { room_code: roomCode, answer_id: answerId, correct }),
  updateScore: (roomCode, playerId, points) => api.post(`/games/score`, { room_code: roomCode, player_id: playerId, points }),
  nextQuestion: (roomCode) => api.post(`/games/next-question`, { room_code: roomCode }),
  nextRound: (roomCode) => api.post(`/games/next-round`, { room_code: roomCode }),
  endGame: (roomCode) => api.post(`/games/end`, { room_code: roomCode }),
}

// Rooms API endpoints
export const roomAPI = {
  getActiveGames: () => api.get('/rooms/active'),
}

export default api
