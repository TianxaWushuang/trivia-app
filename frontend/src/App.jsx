import React, { useEffect } from 'react'
import {
  BrowserRouter as Router,
  Routes,
  Route,
  Navigate,
  useLocation,
} from 'react-router-dom'
import { useAuthStore } from './stores'

// Pages
import AdminLogin from './pages/AdminLogin'
import AdminDashboard from './pages/AdminDashboard'
import PlayerLobby from './pages/PlayerLobby'
import PlayerBuzzer from './pages/PlayerBuzzer'
import GameMasterView from './pages/GameMasterView'
import PublicBoard from './pages/PublicBoard'

// Layout guard components
const AdminRoute = ({ children }) => {
  const { isAuthenticated, userType } = useAuthStore()

  if (!isAuthenticated || userType !== 'admin') {
    return <Navigate to="/admin/login" replace />
  }

  return children
}

const PlayerRoute = ({ children }) => {
  const { isAuthenticated, userType } = useAuthStore()

  if (!isAuthenticated || userType !== 'player') {
    return <Navigate to="/player/lobby" replace />
  }

  return children
}

const PublicRoute = ({ children }) => {
  // Public routes don't require authentication
  return children
}

function AppContent() {
  const location = useLocation()

  // Log route changes for debugging
  useEffect(() => {
    console.log('Route changed:', location.pathname)
  }, [location])

  return (
    <Routes>
      {/* Public Routes */}
      <Route path="/" element={<Navigate to="/admin/login" replace />} />

      {/* Admin Routes */}
      <Route path="/admin/login" element={<AdminLogin />} />
      <Route
        path="/admin/dashboard"
        element={
          <AdminRoute>
            <AdminDashboard />
          </AdminRoute>
        }
      />

      {/* Game Master Routes */}
      <Route
        path="/host/:roomCode"
        element={
          <AdminRoute>
            <GameMasterView />
          </AdminRoute>
        }
      />

      {/* Player Routes */}
      <Route path="/player/lobby" element={<PlayerLobby />} />
      <Route
        path="/player/buzz/:roomCode"
        element={
          <PlayerRoute>
            <PlayerBuzzer />
          </PlayerRoute>
        }
      />

      {/* Public/Audience Routes */}
      <Route path="/public/board/:roomCode" element={<PublicBoard />} />

      {/* Catch-all */}
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  )
}

export default function App() {
  return (
    <Router>
      <AppContent />
    </Router>
  )
}
