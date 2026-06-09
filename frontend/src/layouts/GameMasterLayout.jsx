import React from 'react'
import { useAuthStore } from '../stores'
import { useNavigate } from 'react-router-dom'
import { LogOut } from 'lucide-react'

export default function GameMasterLayout({ children }) {
  const { logout } = useAuthStore()
  const navigate = useNavigate()

  const handleLogout = () => {
    logout()
    navigate('/admin/login')
  }

  return (
    <div className="flex flex-col h-screen bg-gray-950">
      {/* Header */}
      <div className="bg-gray-900 border-b border-neon-purple border-b-2 px-6 py-4 flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-neon-purple">GAME MASTER</h1>
          <p className="text-gray-400 text-sm">Host Control Panel</p>
        </div>
        <button
          onClick={handleLogout}
          className="flex items-center gap-2 px-4 py-2 bg-neon-pink text-gray-950 rounded-lg font-bold hover:bg-neon-pink/80 transition-colors"
        >
          <LogOut size={18} />
          Exit Game
        </button>
      </div>

      {/* Content */}
      <div className="flex-1 overflow-auto">
        <div className="p-6">{children}</div>
      </div>
    </div>
  )
}
