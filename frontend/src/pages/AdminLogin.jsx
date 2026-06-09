import React, { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { authAPI } from '../api/client'
import { useAuthStore } from '../stores'
import { LogIn } from 'lucide-react'

export default function AdminLogin() {
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState(null)
  const navigate = useNavigate()
  const { setToken, setUser, setUserType } = useAuthStore()

  const handleSubmit = async (e) => {
    e.preventDefault()

    if (!email || !password) {
      setError('Please fill in all fields')
      return
    }

    try {
      setLoading(true)
      setError(null)

      const response = await authAPI.loginAdmin({
        email,
        password,
      })

      const { token, user } = response.data

      setToken(token)
      setUser(user)
      setUserType('admin')

      navigate('/admin/dashboard')
    } catch (err) {
      console.error('Login failed:', err)
      setError(
        err.response?.data?.message || 'Invalid email or password',
      )
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="min-h-screen bg-gradient-to-br from-gray-950 via-gray-900 to-black flex items-center justify-center p-4">
      {/* Background Effects */}
      <div className="fixed inset-0 overflow-hidden pointer-events-none">
        <div className="absolute top-0 left-1/4 w-96 h-96 bg-neon-purple/10 rounded-full blur-3xl"></div>
        <div className="absolute bottom-0 right-1/4 w-96 h-96 bg-neon-cyan/10 rounded-full blur-3xl"></div>
      </div>

      <div className="relative z-10 w-full max-w-md">
        {/* Header */}
        <div className="text-center mb-8">
          <h1 className="text-5xl font-bold text-neon-purple mb-2 animate-glow">TRIVIA</h1>
          <p className="text-neon-cyan text-lg">Admin Panel</p>
        </div>

        {/* Login Card */}
        <div className="card-dark border-2 border-neon-purple glow-purple">
          <form onSubmit={handleSubmit}>
            <div className="mb-6">
              <label className="block text-neon-cyan font-bold mb-2">Email</label>
              <input
                type="email"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                placeholder="admin@trivia.com"
                className="w-full bg-gray-800 border-2 border-gray-700 rounded-lg px-4 py-3 text-white focus:outline-none focus:border-neon-cyan transition-colors placeholder-gray-600"
                disabled={loading}
              />
            </div>

            <div className="mb-6">
              <label className="block text-neon-cyan font-bold mb-2">Password</label>
              <input
                type="password"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                placeholder="••••••••"
                className="w-full bg-gray-800 border-2 border-gray-700 rounded-lg px-4 py-3 text-white focus:outline-none focus:border-neon-cyan transition-colors placeholder-gray-600"
                disabled={loading}
              />
            </div>

            {error && (
              <div className="bg-neon-pink/20 border-2 border-neon-pink rounded-lg p-3 mb-6 text-neon-pink text-sm">
                {error}
              </div>
            )}

            <button
              type="submit"
              disabled={loading}
              className="w-full btn-neon-lime py-4 text-lg font-bold disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
            >
              {loading ? (
                <>
                  <div className="animate-spin rounded-full h-5 w-5 border-b-2 border-gray-950"></div>
                  Logging in...
                </>
              ) : (
                <>
                  <LogIn size={20} />
                  Login
                </>
              )}
            </button>
          </form>

          <div className="mt-6 pt-6 border-t border-gray-700">
            <p className="text-gray-400 text-sm text-center mb-3">
              Demo Credentials
            </p>
            <div className="text-xs text-gray-500 space-y-1">
              <p>Email: admin@example.com</p>
              <p>Password: password</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}
