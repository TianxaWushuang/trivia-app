import React, { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useAuthStore, useGameStore } from '../stores'
import { gameAPI } from '../api/client'
import { LogOut } from 'lucide-react'

export default function PlayerLobby() {
  const [roomCode, setRoomCode] = useState('')
  const [playerName, setPlayerName] = useState('')
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState(null)
  const navigate = useNavigate()
  const { logout } = useAuthStore()
  const gameStore = useGameStore()

  const handleJoinGame = async (e) => {
    e.preventDefault()
    if (!roomCode.trim() || !playerName.trim()) {
      setError('Please enter room code and player name')
      return
    }

    try {
      setLoading(true)
      setError(null)
      const response = await gameAPI.playerJoin(roomCode.toUpperCase(), {
        name: playerName,
      })

      gameStore.setRoomCode(roomCode.toUpperCase())
      gameStore.setMyPlayerId(response.data.player_id)
      gameStore.setMyScore(response.data.initial_score || 0)

      navigate(`/player/buzz/${roomCode.toUpperCase()}`)
    } catch (err) {
      console.error('Failed to join game:', err)
      setError(err.response?.data?.message || 'Failed to join game. Check room code.')
    } finally {
      setLoading(false)
    }
  }

  const handleLogout = () => {
    logout()
    navigate('/login')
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
          <p className="text-neon-cyan text-lg">Join the Game</p>
        </div>

        {/* Main Card */}
        <div className="card-dark border-2 border-neon-purple glow-purple">
          <form onSubmit={handleJoinGame}>
            <div className="mb-6">
              <label className="block text-neon-cyan font-bold mb-2">Room Code</label>
              <input
                type="text"
                value={roomCode}
                onChange={(e) => setRoomCode(e.target.value.toUpperCase())}
                placeholder="E.g., GAME123"
                className="w-full bg-gray-800 border-2 border-gray-700 rounded-lg px-4 py-3 text-white text-center text-2xl font-bold uppercase tracking-widest focus:outline-none focus:border-neon-cyan transition-colors placeholder-gray-600"
                maxLength={6}
                disabled={loading}
              />
            </div>

            <div className="mb-6">
              <label className="block text-neon-cyan font-bold mb-2">Your Name</label>
              <input
                type="text"
                value={playerName}
                onChange={(e) => setPlayerName(e.target.value)}
                placeholder="Enter your name"
                className="w-full bg-gray-800 border-2 border-gray-700 rounded-lg px-4 py-3 text-white focus:outline-none focus:border-neon-lime transition-colors placeholder-gray-600"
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
                  Joining...
                </>
              ) : (
                'Join Game'
              )}
            </button>
          </form>

          <button
            onClick={handleLogout}
            className="w-full mt-4 flex items-center justify-center gap-2 px-4 py-3 border-2 border-gray-700 text-gray-400 rounded-lg hover:border-neon-pink hover:text-neon-pink transition-colors"
          >
            <LogOut size={18} />
            Back to Menu
          </button>
        </div>

        {/* Info */}
        <div className="mt-8 text-center text-gray-400 text-sm">
          <p>Ask the game host for the room code</p>
        </div>
      </div>
    </div>
  )
}
