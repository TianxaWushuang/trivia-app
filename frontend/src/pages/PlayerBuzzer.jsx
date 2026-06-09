import React, { useState, useEffect } from 'react'
import { useParams, useNavigate } from 'react-router-dom'
import { useGameStore } from '../stores'
import { useGameEvents, usePlayerPrivateEvents } from '../hooks/useEcho'
import { gameAPI } from '../api/client'
import { Volume2, Zap } from 'lucide-react'

export default function PlayerBuzzer() {
  const { roomCode } = useParams()
  const navigate = useNavigate()
  const gameStore = useGameStore()
  const [buzzCooldown, setBuzzCooldown] = useState(false)
  const [statusMessage, setStatusMessage] = useState('Waiting for question...')
  const [animateBuzz, setAnimateBuzz] = useState(false)

  // Game event handlers
  const gameEvents = {
    onQuestionRevealed: (data) => {
      gameStore.setCurrentQuestion(data.question)
      gameStore.setBuzzStatus('active')
      setStatusMessage('Ready to buzz!')
    },
    onPlayerBuzzed: (data) => {
      if (data.player_id === gameStore.myPlayerId) {
        gameStore.setBuzzStatus('buzzed_in')
        setStatusMessage('You buzzed in!')
        setAnimateBuzz(true)
      } else {
        gameStore.setBuzzStatus('locked_out')
        setStatusMessage('Someone else buzzed in!')
      }
    },
    onScoreUpdated: (data) => {
      if (data.player_id === gameStore.myPlayerId) {
        gameStore.setMyScore(data.new_score)
      }
    },
    onRoundStarted: (data) => {
      gameStore.setBuzzStatus(null)
      gameStore.setCurrentQuestion(null)
      setStatusMessage('New round started!')
    },
    onGameEnded: () => {
      navigate(`/player/results/${roomCode}`)
    },
  }

  // Player private event handlers
  const playerEvents = {
    onBuzzActivated: () => {
      gameStore.setBuzzStatus('active')
      setStatusMessage('Ready to buzz!')
    },
    onBuzzLocked: () => {
      gameStore.setBuzzStatus('locked_out')
      setStatusMessage('Buzz locked!')
    },
  }

  useGameEvents(roomCode, gameEvents)
  usePlayerPrivateEvents(gameStore.myPlayerId, roomCode, playerEvents)

  useEffect(() => {
    if (animateBuzz) {
      const timer = setTimeout(() => setAnimateBuzz(false), 600)
      return () => clearTimeout(timer)
    }
  }, [animateBuzz])

  const handleBuzz = async () => {
    if (!gameStore.myPlayerId || gameStore.buzzStatus !== 'active' || buzzCooldown) {
      return
    }

    try {
      setBuzzCooldown(true)
      await gameAPI.buzz(roomCode)
      setAnimateBuzz(true)

      // Reset cooldown after 1 second
      setTimeout(() => setBuzzCooldown(false), 1000)
    } catch (err) {
      console.error('Failed to buzz:', err)
      setBuzzCooldown(false)
    }
  }

  const getBuzzButtonColor = () => {
    switch (gameStore.buzzStatus) {
      case 'active':
        return 'bg-neon-lime hover:bg-neon-lime/80 text-gray-950 border-neon-lime'
      case 'buzzed_in':
        return 'bg-neon-cyan text-gray-950 border-neon-cyan'
      case 'locked_out':
        return 'bg-gray-700 text-gray-400 border-gray-700 cursor-not-allowed'
      default:
        return 'bg-gray-700 text-gray-400 border-gray-700'
    }
  }

  return (
    <div className="min-h-screen w-full bg-gradient-to-br from-gray-950 via-gray-900 to-black flex flex-col">
      {/* Background Effects */}
      <div className="fixed inset-0 overflow-hidden pointer-events-none">
        <div className="absolute top-0 right-0 w-96 h-96 bg-neon-purple/5 rounded-full blur-3xl"></div>
        <div className="absolute bottom-0 left-0 w-96 h-96 bg-neon-cyan/5 rounded-full blur-3xl"></div>
      </div>

      {/* Header */}
      <div className="relative z-10 bg-gray-900/50 border-b border-gray-800 px-6 py-4 flex justify-between items-center">
        <div>
          <h1 className="text-2xl font-bold text-neon-purple">TRIVIA</h1>
          <p className="text-gray-400 text-sm">Room: {roomCode}</p>
        </div>
        <div className="text-right">
          <p className="text-gray-400 text-sm">Your Score</p>
          <p className="text-3xl font-bold text-neon-lime">{gameStore.myScore}</p>
        </div>
      </div>

      {/* Main Content */}
      <div className="relative z-10 flex-1 flex flex-col items-center justify-center p-4">
        {/* Question Display */}
        <div className="max-w-2xl w-full mb-12">
          <div className="card-dark border-2 border-neon-cyan mb-6">
            <p className="text-gray-400 text-sm font-semibold mb-3">Current Question</p>
            <h2 className="text-3xl md:text-4xl font-bold text-neon-cyan leading-tight">
              {gameStore.currentQuestion?.text || 'Waiting for question...'}
            </h2>
            {gameStore.currentQuestion && (
              <div className="mt-6 flex justify-between items-center pt-6 border-t border-gray-700">
                <span className="text-gray-400">Points Available</span>
                <span className="text-3xl font-bold text-neon-lime">
                  {gameStore.currentQuestion.points}
                </span>
              </div>
            )}
          </div>
        </div>

        {/* Buzz Button */}
        <div className="mb-12">
          <button
            onClick={handleBuzz}
            disabled={gameStore.buzzStatus !== 'active' || buzzCooldown}
            className={`
              relative w-64 h-64 rounded-full border-4 font-bold text-2xl flex items-center justify-center
              transition-all duration-150 transform active:scale-95
              ${getBuzzButtonColor()}
              ${animateBuzz ? 'scale-110 ring-4 ring-neon-lime/50' : 'scale-100'}
              ${gameStore.buzzStatus === 'active' ? 'hover:scale-105' : ''}
              disabled:opacity-60 disabled:cursor-not-allowed
            `}
          >
            <div className="flex flex-col items-center gap-3">
              <Zap size={48} />
              <span>BUZZ</span>
            </div>

            {/* Pulse animation for active state */}
            {gameStore.buzzStatus === 'active' && !animateBuzz && (
              <div className="absolute inset-0 rounded-full border-4 border-neon-lime/50 animate-pulse"></div>
            )}
          </button>
        </div>

        {/* Status Message */}
        <div className="text-center">
          <p className="text-2xl font-bold mb-2">
            <span
              className={
                gameStore.buzzStatus === 'active'
                  ? 'text-neon-lime'
                  : gameStore.buzzStatus === 'buzzed_in'
                    ? 'text-neon-cyan'
                    : 'text-gray-400'
              }
            >
              {statusMessage}
            </span>
          </p>
          <p className="text-gray-400 text-sm mt-4">
            {gameStore.buzzStatus === 'locked_out'
              ? 'Wait for the next question'
              : gameStore.buzzStatus === 'active'
                ? 'Tap the button to buzz in!'
                : 'The host will ask the first question soon'}
          </p>
        </div>
      </div>

      {/* Footer Info */}
      <div className="relative z-10 bg-gray-900/50 border-t border-gray-800 px-6 py-4 text-center text-gray-400 text-sm">
        <p>Keep your device upright for best experience</p>
      </div>
    </div>
  )
}
