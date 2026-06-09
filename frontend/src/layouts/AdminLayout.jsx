import React from 'react'
import { useAuthStore } from '../stores'
import { useNavigate } from 'react-router-dom'
import { LogOut, Menu } from 'lucide-react'

export default function AdminLayout({ children }) {
  const { logout } = useAuthStore()
  const navigate = useNavigate()
  const [sidebarOpen, setSidebarOpen] = React.useState(true)

  const handleLogout = () => {
    logout()
    navigate('/admin/login')
  }

  return (
    <div className="flex h-screen bg-gray-950">
      {/* Sidebar */}
      <div
        className={`${
          sidebarOpen ? 'w-64' : 'w-0'
        } bg-gray-900 border-r border-gray-800 overflow-hidden transition-all duration-200`}
      >
        <div className="p-6">
          <h1 className="text-2xl font-bold text-neon-purple glow-purple">TRIVIA</h1>
          <p className="text-gray-400 text-sm mt-1">Admin Panel</p>
        </div>

        <nav className="mt-8 space-y-4 px-4">
          <a
            href="/admin/dashboard"
            className="block px-4 py-3 rounded-lg text-neon-cyan hover:bg-gray-800 transition-colors"
          >
            Dashboard
          </a>
          <a
            href="/admin/quizzes"
            className="block px-4 py-3 rounded-lg text-neon-cyan hover:bg-gray-800 transition-colors"
          >
            Quizzes
          </a>
        </nav>

        <div className="absolute bottom-6 left-4 right-4">
          <button
            onClick={handleLogout}
            className="w-full flex items-center justify-center gap-2 px-4 py-3 bg-neon-pink text-gray-950 rounded-lg font-bold hover:bg-neon-pink/80 transition-colors"
          >
            <LogOut size={20} />
            Logout
          </button>
        </div>
      </div>

      {/* Main Content */}
      <div className="flex-1 flex flex-col">
        {/* Header */}
        <div className="bg-gray-900 border-b border-gray-800 px-6 py-4 flex items-center justify-between">
          <button
            onClick={() => setSidebarOpen(!sidebarOpen)}
            className="p-2 hover:bg-gray-800 rounded-lg transition-colors"
          >
            <Menu size={24} className="text-neon-purple" />
          </button>
          <div className="text-sm text-gray-400">Admin Dashboard</div>
        </div>

        {/* Content */}
        <div className="flex-1 overflow-auto">
          <div className="p-8">{children}</div>
        </div>
      </div>
    </div>
  )
}
