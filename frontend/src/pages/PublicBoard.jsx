import React, { useEffect } from 'react'
import { useParams } from 'react-router-dom'
import { useGameStore } from '../stores'
import { useGameEvents } from '../hooks/useEcho'
import { gameAPI } from '../api/client'

export default function PublicBoard() {
  const { roomCode } = useParams()
  const gameStore = useGameStore()

  const gameEvents = {
    onRoundStarted: (data) => {
      gameStore.setCurrentRound(data.round)
      gameStore.setThemes(data.themes)
    },
    onQuestionRevealed: (data) => {
      gameStore.setCurrentQuestion(data.question)
    },
    onScoreUpdated: (data) => {
      gameStore.updatePlayerScore(data.player_id, data.new_score)
    },
    onPlayerJoined: (data) => {
      const updatedPlayers = [...gameStore.players, data.player]
      gameStore.setPlayers(updatedPlayers)
    },
  }

  useGameEvents(roomCode, gameEvents)

  useEffect(() => {
    fetchGameStatus()
    const interval = setInterval(fetchGameStatus, 2000)
    return () => clearInterval(interval)
  }, [roomCode])

  const fetchGameStatus = async () => {
    try {
      const response = await gameAPI.getGameStatus(roomCode)
      gameStore.setGameState({
        currentRound: response.data.current_round,
        themes: response.data.themes,
        questions: response.data.questions,
        scores: response.data.scores,
        players: response.data.players,
        gameStatus: response.data.status,
      })
    } catch (err) {
      console.error('Failed to fetch game status:', err)
    }
  }

  return (
    <div className="min-h-screen w-full bg-gradient-to-br from-gray-950 via-gray-900 to-black">
      {/* Background Effects */}
      <div className="fixed inset-0 overflow-hidden pointer-events-none">
        <div className="absolute top-0 left-1/3 w-96 h-96 bg-neon-purple/10 rounded-full blur-3xl"></div>
        <div className="absolute bottom-0 right-1/3 w-96 h-96 bg-neon-cyan/10 rounded-full blur-3xl"></div>
      </div>

      <div className="relative z-10 p-8">
        {/* Header */}
        <div className="mb-12">
          <h1 className="text-6xl font-black text-neon-lime mb-2">TRIVIA GAMESHOW</h1>
          <p className="text-neon-purple text-xl font-bold">Room: {roomCode}</p>
        </div>

        <div className="grid grid-cols-3 gap-8">
          {/* Leaderboard */}
          <div className="col-span-1">
            <div className="card-dark border-2 border-neon-pink">
              <h2 className="text-2xl font-bold text-neon-pink mb-6">Leaderboard</h2>

              <div className="space-y-3">
                {gameStore.players
                  .sort(
                    (a, b) =>
                      (gameStore.scores[b.id] || 0) - (gameStore.scores[a.id] || 0),
                  )
                  .map((player, index) => (
                    <div
                      key={player.id}
                      className="bg-gray-800 rounded-lg p-4 flex items-center gap-4 border-l-4"
                      style={{
                        borderColor:
                          index === 0
                            ? '#76FF00'
                            : index === 1
                              ? '#00D9FF'
                              : '#B026FF',
                      }}
                    >
                      <div className="text-2xl font-bold w-8 text-center">
                        {index + 1}
                      </div>
                      <div className="flex-1">
                        <p className="font-bold text-neon-cyan">{player.name}</p>
                      </div>
                      <div className="text-3xl font-bold text-neon-lime">
                        {gameStore.scores[player.id] || 0}
                      </div>
                    </div>
                  ))}
              </div>
            </div>
          </div>

          {/* Game Board */}
          <div className="col-span-2">
            <div className="card-dark border-2 border-neon-cyan">
              <div className="mb-8">
                <p className="text-gray-400 text-sm font-bold mb-2">
                  Round {gameStore.currentRound?.number}
                </p>
                <h2 className="text-4xl font-black text-neon-cyan">
                  {gameStore.currentRound?.name || 'Waiting to Start...'}
                </h2>
              </div>

              {/* Themes Grid */}
              <div className="grid grid-cols-4 gap-4">
                {gameStore.themes.map((theme) => (
                  <div key={theme.id} className="space-y-3">
                    {/* Theme Header */}
                    <div className="bg-neon-purple/30 rounded-lg p-4 text-center border-2 border-neon-purple">
                      <p className="font-bold text-neon-purple text-sm">
                        {theme.name}
                      </p>
                    </div>

                    {/* Questions Grid */}
                    <div className="space-y-2">
                      {Array.from({ length: 5 }).map((_, index) => {
                        const points = (index + 1) * 100
                        const question = gameStore.questions.find(
                          (q) =>
                            q.theme_id === theme.id && q.points === points,
                        )
                        const isAnswered = question?.is_answered || false

                        return (
                          <div
                            key={`${theme.id}-${points}`}
                            className={`
                              rounded-lg p-4 text-center font-bold text-xl
                              border-2 transition-all
                              ${
                                isAnswered
                                  ? 'bg-gray-700 border-gray-600 text-gray-500 opacity-50'
                                  : 'bg-neon-lime text-gray-950 border-neon-lime'
                              }
                            `}
                          >
                            {isAnswered ? '✓' : points}
                          </div>
                        )
                      })}
                    </div>
                  </div>
                ))}
              </div>

              {/* Current Question Display */}
              {gameStore.currentQuestion && (
                <div className="mt-8 pt-8 border-t border-gray-700">
                  <p className="text-gray-400 text-sm font-bold mb-2">
                    Current Question
                  </p>
                  <p className="text-2xl font-bold text-neon-lime">
                    {gameStore.currentQuestion.text}
                  </p>
                </div>
              )}
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}
