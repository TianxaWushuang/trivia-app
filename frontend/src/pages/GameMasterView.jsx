import React, { useState, useEffect } from 'react'
import { useParams, useNavigate } from 'react-router-dom'
import { useGameStore } from '../stores'
import { useGameEvents } from '../hooks/useEcho'
import { gameAPI } from '../api/client'
import GameMasterLayout from '../layouts/GameMasterLayout'
import { Volume2, Plus, Minus, Eye, EyeOff } from 'lucide-react'

export default function GameMasterView() {
  const { roomCode } = useParams()
  const navigate = useNavigate()
  const gameStore = useGameStore()
  const [isAnswerRevealed, setIsAnswerRevealed] = useState(false)
  const [loading, setLoading] = useState(true)

  const gameEvents = {
    onRoundStarted: (data) => {
      gameStore.setCurrentRound(data.round)
      gameStore.setThemes(data.themes)
    },
    onQuestionRevealed: (data) => {
      gameStore.setCurrentQuestion(data.question)
      setIsAnswerRevealed(false)
    },
    onPlayerBuzzed: (data) => {
      console.log(`Player ${data.player_name} buzzed in!`)
    },
    onScoreUpdated: (data) => {
      gameStore.updatePlayerScore(data.player_id, data.new_score)
    },
    onPlayerJoined: (data) => {
      // Refresh players list
      const updatedPlayers = [...gameStore.players, data.player]
      gameStore.setPlayers(updatedPlayers)
    },
    onGameEnded: (data) => {
      navigate(`/host/${roomCode}/results`)
    },
  }

  useGameEvents(roomCode, gameEvents)

  useEffect(() => {
    fetchGameStatus()
    setLoading(false)
  }, [roomCode])

  const fetchGameStatus = async () => {
    try {
      const response = await gameAPI.getGameStatus(roomCode)
      gameStore.setGameState({
        currentGame: response.data.game,
        roomCode: roomCode,
        currentRound: response.data.current_round,
        themes: response.data.themes,
        questions: response.data.questions,
        currentQuestion: response.data.current_question,
        scores: response.data.scores,
        players: response.data.players,
        gameStatus: response.data.status,
      })
    } catch (err) {
      console.error('Failed to fetch game status:', err)
    }
  }

  const handleCorrectAnswer = async () => {
    try {
      if (gameStore.currentQuestion?.correct_player_id) {
        await gameAPI.updateScore(
          roomCode,
          gameStore.currentQuestion.correct_player_id,
          gameStore.currentQuestion.points,
        )
      }
    } catch (err) {
      console.error('Failed to mark answer as correct:', err)
    }
  }

  const handleIncorrectAnswer = async () => {
    try {
      if (gameStore.currentQuestion?.correct_player_id) {
        await gameAPI.updateScore(
          roomCode,
          gameStore.currentQuestion.correct_player_id,
          -gameStore.currentQuestion.points,
        )
      }
    } catch (err) {
      console.error('Failed to mark answer as incorrect:', err)
    }
  }

  const handleManualScoreAdjust = async (playerId, adjustment) => {
    try {
      await gameAPI.updateScore(roomCode, playerId, adjustment)
    } catch (err) {
      console.error('Failed to adjust score:', err)
    }
  }

  const handleNextQuestion = async () => {
    try {
      await gameAPI.nextQuestion(roomCode)
    } catch (err) {
      console.error('Failed to advance to next question:', err)
    }
  }

  if (loading) {
    return (
      <GameMasterLayout>
        <div className="flex items-center justify-center h-full">
          <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-neon-purple"></div>
        </div>
      </GameMasterLayout>
    )
  }

  return (
    <GameMasterLayout>
      <div className="max-w-7xl mx-auto">
        <div className="grid grid-cols-3 gap-6">
          {/* Current Question - Main */}
          <div className="col-span-2">
            <div className="card-dark border-2 border-neon-purple">
              <div className="flex justify-between items-start mb-4">
                <div>
                  <p className="text-gray-400 text-sm">
                    Round {gameStore.currentRound?.number} - Question
                  </p>
                  <h2 className="text-2xl font-bold text-neon-lime mt-2">
                    {gameStore.currentQuestion?.text || 'No Question Yet'}
                  </h2>
                </div>
                <div className="text-right">
                  <p className="text-gray-400 text-sm">Points</p>
                  <p className="text-3xl font-bold text-neon-cyan">
                    {gameStore.currentQuestion?.points || 0}
                  </p>
                </div>
              </div>

              {/* Answer Section */}
              <div className="bg-gray-800 rounded-lg p-6 mb-6">
                <div className="flex items-center justify-between mb-3">
                  <p className="text-gray-400 font-semibold">Correct Answer</p>
                  <button
                    onClick={() => setIsAnswerRevealed(!isAnswerRevealed)}
                    className="p-2 hover:bg-gray-700 rounded-lg transition-colors"
                  >
                    {isAnswerRevealed ? (
                      <EyeOff size={20} className="text-neon-cyan" />
                    ) : (
                      <Eye size={20} className="text-gray-500" />
                    )}
                  </button>
                </div>
                <p
                  className={`text-lg font-bold ${
                    isAnswerRevealed ? 'text-neon-lime' : 'text-gray-600'
                  }`}
                >
                  {isAnswerRevealed
                    ? gameStore.currentQuestion?.correct_answer || '---'
                    : '••••••••••'}
                </p>
              </div>

              {/* Action Buttons */}
              <div className="flex gap-4 mb-6">
                <button
                  onClick={handleCorrectAnswer}
                  className="flex-1 btn-neon-lime py-3 text-lg"
                >
                  ✓ Correct Answer
                </button>
                <button
                  onClick={handleIncorrectAnswer}
                  className="flex-1 btn-neon border-neon-pink text-neon-pink hover:bg-neon-pink hover:text-gray-950 py-3 text-lg"
                >
                  ✗ Incorrect Answer
                </button>
              </div>

              <button
                onClick={handleNextQuestion}
                className="w-full btn-neon-cyan py-3 text-lg"
              >
                Next Question →
              </button>
            </div>
          </div>

          {/* Live Players & Scores */}
          <div className="col-span-1">
            <div className="card-dark border-2 border-neon-pink">
              <h3 className="text-xl font-bold text-neon-pink mb-4">Live Scores</h3>
              <div className="space-y-3 max-h-96 overflow-y-auto">
                {gameStore.players.map((player) => (
                  <div
                    key={player.id}
                    className="bg-gray-800 rounded-lg p-4 flex items-center justify-between"
                  >
                    <div>
                      <p className="font-semibold text-neon-cyan">{player.name}</p>
                      <p className="text-3xl font-bold text-neon-lime">
                        {gameStore.scores[player.id] || 0}
                      </p>
                    </div>
                    <div className="flex gap-1">
                      <button
                        onClick={() => handleManualScoreAdjust(player.id, 100)}
                        className="p-2 bg-neon-lime/20 hover:bg-neon-lime/40 rounded text-neon-lime transition-colors"
                      >
                        <Plus size={16} />
                      </button>
                      <button
                        onClick={() => handleManualScoreAdjust(player.id, -100)}
                        className="p-2 bg-neon-pink/20 hover:bg-neon-pink/40 rounded text-neon-pink transition-colors"
                      >
                        <Minus size={16} />
                      </button>
                    </div>
                  </div>
                ))}
              </div>
            </div>
          </div>
        </div>
      </div>
    </GameMasterLayout>
  )
}
