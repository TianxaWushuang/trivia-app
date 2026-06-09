import { useEffect, useRef } from 'react'
import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

// Initialize Laravel Echo for WebSocket communication
export const useEcho = () => {
  const echoRef = useRef(null)

  useEffect(() => {
    if (!echoRef.current) {
      window.Pusher = Pusher

      echoRef.current = new Echo({
        broadcaster: 'pusher',
        key: import.meta.env.VITE_REVERB_APP_KEY || 'app-key',
        wsHost: import.meta.env.VITE_REVERB_HOST || 'localhost',
        wsPort: import.meta.env.VITE_REVERB_PORT || 8080,
        wssPort: import.meta.env.VITE_REVERB_PORT || 8080,
        forceTLS: import.meta.env.VITE_REVERB_SCHEME === 'https',
        enabledTransports: ['ws', 'wss'],
        cluster: 'mt1',
      })
    }

    return () => {
      // Keep Echo connection alive
    }
  }, [])

  return echoRef.current
}

// Hook to listen to game events via Laravel Echo
export const useGameEvents = (roomCode, callbacks = {}) => {
  const echo = useEcho()

  useEffect(() => {
    if (!echo || !roomCode) return

    const channel = echo.channel(`game.${roomCode}`)

    // Listen to game events
    channel.listen('GameStarted', (data) => {
      console.log('GameStarted:', data)
      callbacks.onGameStarted?.(data)
    })

    channel.listen('RoundStarted', (data) => {
      console.log('RoundStarted:', data)
      callbacks.onRoundStarted?.(data)
    })

    channel.listen('QuestionRevealed', (data) => {
      console.log('QuestionRevealed:', data)
      callbacks.onQuestionRevealed?.(data)
    })

    channel.listen('PlayerBuzzed', (data) => {
      console.log('PlayerBuzzed:', data)
      callbacks.onPlayerBuzzed?.(data)
    })

    channel.listen('ScoreUpdated', (data) => {
      console.log('ScoreUpdated:', data)
      callbacks.onScoreUpdated?.(data)
    })

    channel.listen('PlayerJoined', (data) => {
      console.log('PlayerJoined:', data)
      callbacks.onPlayerJoined?.(data)
    })

    channel.listen('PlayerLeft', (data) => {
      console.log('PlayerLeft:', data)
      callbacks.onPlayerLeft?.(data)
    })

    channel.listen('RoundEnded', (data) => {
      console.log('RoundEnded:', data)
      callbacks.onRoundEnded?.(data)
    })

    channel.listen('GameEnded', (data) => {
      console.log('GameEnded:', data)
      callbacks.onGameEnded?.(data)
    })

    return () => {
      echo.leaveChannel(`game.${roomCode}`)
    }
  }, [echo, roomCode, callbacks])
}

// Hook for private player channels
export const usePlayerPrivateEvents = (playerId, roomCode, callbacks = {}) => {
  const echo = useEcho()

  useEffect(() => {
    if (!echo || !playerId || !roomCode) return

    const channel = echo.private(`player.${roomCode}.${playerId}`)

    channel.listen('BuzzActivated', (data) => {
      console.log('BuzzActivated:', data)
      callbacks.onBuzzActivated?.(data)
    })

    channel.listen('BuzzLocked', (data) => {
      console.log('BuzzLocked:', data)
      callbacks.onBuzzLocked?.(data)
    })

    return () => {
      echo.leaveChannel(`player.${roomCode}.${playerId}`)
    }
  }, [echo, playerId, roomCode, callbacks])
}
