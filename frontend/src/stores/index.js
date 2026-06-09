import { create } from 'zustand'

// Auth Store
export const useAuthStore = create((set) => ({
  user: null,
  token: localStorage.getItem('auth_token') || null,
  isAuthenticated: !!localStorage.getItem('auth_token'),
  userType: localStorage.getItem('user_type') || null, // 'admin' | 'player' | null

  setUser: (user) => set({ user }),
  setToken: (token) => {
    if (token) {
      localStorage.setItem('auth_token', token)
    } else {
      localStorage.removeItem('auth_token')
    }
    set({ token, isAuthenticated: !!token })
  },
  setUserType: (type) => {
    localStorage.setItem('user_type', type)
    set({ userType: type })
  },
  logout: () => {
    localStorage.removeItem('auth_token')
    localStorage.removeItem('user_type')
    set({ user: null, token: null, isAuthenticated: false, userType: null })
  },
}))

// Game Store
export const useGameStore = create((set) => ({
  // Game state
  currentGame: null,
  roomCode: null,
  currentRound: null,
  themes: [],
  questions: [],
  currentQuestion: null,
  scores: {}, // { playerId: score }
  players: [], // Array of player objects
  gameStatus: null, // 'not_started' | 'in_progress' | 'round_complete' | 'ended'

  // Player-specific state
  myPlayerId: null,
  myScore: 0,
  buzzStatus: null, // null | 'active' | 'buzzed_in' | 'locked_out'

  // Host-specific state
  selectedQuestion: null,
  isAnswerRevealed: false,

  // Actions
  setGameState: (state) => set(state),
  setCurrentGame: (game) => set({ currentGame: game }),
  setRoomCode: (code) => set({ roomCode: code }),
  setCurrentRound: (round) => set({ currentRound: round }),
  setThemes: (themes) => set({ themes }),
  setQuestions: (questions) => set({ questions }),
  setCurrentQuestion: (question) => set({ currentQuestion: question }),
  setScores: (scores) => set({ scores }),
  setPlayers: (players) => set({ players }),
  setGameStatus: (status) => set({ gameStatus: status }),
  setMyPlayerId: (id) => set({ myPlayerId: id }),
  setMyScore: (score) => set({ myScore: score }),
  setBuzzStatus: (status) => set({ buzzStatus: status }),
  setSelectedQuestion: (question) => set({ selectedQuestion: question }),
  setIsAnswerRevealed: (revealed) => set({ isAnswerRevealed: revealed }),

  // Update individual player score
  updatePlayerScore: (playerId, score) => set((state) => ({
    scores: { ...state.scores, [playerId]: score },
    myScore: playerId === state.myPlayerId ? score : state.myScore,
  })),

  // Reset game
  resetGame: () => set({
    currentGame: null,
    roomCode: null,
    currentRound: null,
    themes: [],
    questions: [],
    currentQuestion: null,
    scores: {},
    players: [],
    gameStatus: null,
    myPlayerId: null,
    myScore: 0,
    buzzStatus: null,
    selectedQuestion: null,
    isAnswerRevealed: false,
  }),
}))

// UI Store
export const useUIStore = create((set) => ({
  sidebarOpen: false,
  theme: 'dark',
  notifications: [],

  setSidebarOpen: (open) => set({ sidebarOpen: open }),
  setTheme: (theme) => set({ theme }),
  addNotification: (notification) => set((state) => ({
    notifications: [...state.notifications, { ...notification, id: Date.now() }],
  })),
  removeNotification: (id) => set((state) => ({
    notifications: state.notifications.filter((n) => n.id !== id),
  })),
}))
