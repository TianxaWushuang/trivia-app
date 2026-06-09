# Frontend Architecture Overview

## System Architecture Diagram

```
┌─────────────────────────────────────────────────────────────────┐
│                        Frontend (React/Vite)                     │
├─────────────────────────────────────────────────────────────────┤
│                                                                   │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │                   React Router (App.jsx)                 │  │
│  ├──────────────────────────────────────────────────────────┤  │
│  │  ┌─────────────────┬──────────────┬──────────────────┐   │  │
│  │  │ Admin Routes    │ Host Routes  │ Player Routes    │   │  │
│  │  ├─────────────────┼──────────────┼──────────────────┤   │  │
│  │  │ • Login         │ • Dashboard  │ • Lobby          │   │  │
│  │  │ • Dashboard     │ • Game Host  │ • Buzzer         │   │  │
│  │  │ • Quiz Mgmt     │              │ • Results        │   │  │
│  │  └─────────────────┴──────────────┴──────────────────┘   │  │
│  │                                                           │  │
│  │  ┌────────────────────────────────────────────────────┐  │  │
│  │  │ Public Routes (No Auth Required)                   │  │  │
│  │  ├────────────────────────────────────────────────────┤  │  │
│  │  │ • Public Board (/public/board/:roomCode)           │  │  │
│  │  └────────────────────────────────────────────────────┘  │  │
│  └──────────────────────────────────────────────────────────┘  │
│                                                                   │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │              Zustand Store Management                    │  │
│  ├──────────────────────────────────────────────────────────┤  │
│  │  ┌─────────────┐ ┌──────────────┐ ┌────────────────┐   │  │
│  │  │ useAuthStore│ │ useGameStore │ │ useUIStore     │   │  │
│  │  ├─────────────┤ ├──────────────┤ ├────────────────┤   │  │
│  │  │ • user      │ │ • players    │ │ • sidebarOpen  │   │  │
│  │  │ • token     │ │ • scores     │ │ • theme        │   │  │
│  │  │ • userType  │ │ • gameStatus │ │ • notifications│   │  │
│  │  │ • isAuth    │ │ • roomCode   │ └────────────────┘   │  │
│  │  │             │ │ • buzzerStatus                      │  │  │
│  │  └─────────────┘ └──────────────┘                      │  │  │
│  └──────────────────────────────────────────────────────────┘  │
│                                                                   │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │           Real-Time Communication Layer                  │  │
│  ├──────────────────────────────────────────────────────────┤  │
│  │  ┌──────────────────────────────────────────────────┐   │  │
│  │  │ Laravel Echo (WebSocket via Pusher/Reverb)      │   │  │
│  │  ├──────────────────────────────────────────────────┤   │  │
│  │  │ Channels:                                        │   │  │
│  │  │ • game.{roomCode} (Broadcast events)            │   │  │
│  │  │ • player.{roomCode}.{playerId} (Private)        │   │  │
│  │  ├──────────────────────────────────────────────────┤   │  │
│  │  │ Events:                                          │   │  │
│  │  │ ⚡ GameStarted      → Initialize game           │   │  │
│  │  │ ⚡ RoundStarted     → New round themes          │   │  │
│  │  │ ⚡ QuestionRevealed → Display question          │   │  │
│  │  │ ⚡ PlayerBuzzed     → Buzz registration         │   │  │
│  │  │ ⚡ ScoreUpdated     → Update leaderboard        │   │  │
│  │  │ ⚡ PlayerJoined     → Add to player list        │   │  │
│  │  │ ⚡ PlayerLeft       → Remove from player list   │   │  │
│  │  │ ⚡ GameEnded        → Show results              │   │  │
│  │  └──────────────────────────────────────────────────┘   │  │
│  └──────────────────────────────────────────────────────────┘  │
│                                                                   │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │              API Communication Layer (Axios)             │  │
│  ├──────────────────────────────────────────────────────────┤  │
│  │  ┌─────────────────────────────────────────────────┐    │  │
│  │  │ Auth Endpoints                                  │    │  │
│  │  │ • POST /api/auth/login-admin                   │    │  │
│  │  │ • POST /api/auth/register-player               │    │  │
│  │  │ • POST /api/auth/logout                        │    │  │
│  │  └─────────────────────────────────────────────────┘    │  │
│  │  ┌─────────────────────────────────────────────────┐    │  │
│  │  │ Quiz Management Endpoints                       │    │  │
│  │  │ • GET  /api/quizzes                             │    │  │
│  │  │ • POST /api/quizzes                             │    │  │
│  │  │ • PUT  /api/quizzes/:id                         │    │  │
│  │  │ • DELETE /api/quizzes/:id                       │    │  │
│  │  │ • POST /api/quizzes/:id/launch                  │    │  │
│  │  └─────────────────────────────────────────────────┘    │  │
│  │  ┌─────────────────────────────────────────────────┐    │  │
│  │  │ Game Control Endpoints                          │    │  │
│  │  │ • GET  /api/games/status                        │    │  │
│  │  │ • POST /api/games/join                          │    │  │
│  │  │ • POST /api/games/buzz                          │    │  │
│  │  │ • POST /api/games/score                         │    │  │
│  │  │ • POST /api/games/next-question                 │    │  │
│  │  │ • POST /api/games/end                           │    │  │
│  │  └─────────────────────────────────────────────────┘    │  │
│  └──────────────────────────────────────────────────────────┘  │
│                                                                   │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │          Component Hierarchy & Layouts                   │  │
│  ├──────────────────────────────────────────────────────────┤  │
│  │                                                           │  │
│  │  AdminLayout          GameMasterLayout                   │  │
│  │  ├─ Sidebar           ├─ Header                          │  │
│  │  ├─ Header            └─ Content                         │  │
│  │  └─ Content                                              │  │
│  │                                                           │  │
│  │  Components (Reusable):                                  │  │
│  │  • Button             • Card                             │  │
│  │  • LoadingSpinner     • Notification                     │  │
│  │                                                           │  │
│  └──────────────────────────────────────────────────────────┘  │
│                                                                   │
└─────────────────────────────────────────────────────────────────┘
                              │
                    Vite Dev Server (5173)
                              │
        ┌─────────────────────┴─────────────────────┐
        │                                           │
┌───────▼────────────┐               ┌──────────────▼──────┐
│   Backend API      │               │  Laravel Reverb     │
│   (Port 8000)      │               │  WebSocket Server   │
│                    │               │  (Port 8080)        │
│ • Laravel 13       │               │                     │
│ • Eloquent ORM     │               │ • Pusher/Reverb     │
│ • Sanctum Auth     │               │ • Real-time events  │
└────────────────────┘               └─────────────────────┘
```

## Data Flow Architecture

### Authentication Flow
```
User Input (Login Form)
    ↓
useAuthStore.setToken() / setUser()
    ↓
localStorage → auth_token, user_type
    ↓
Axios Interceptor (adds Bearer token)
    ↓
Protected Routes Check
    ↓
Component Access Granted/Denied
```

### Game State Flow
```
Quiz Launch
    ↓
Generate room_code
    ↓
useGameStore.setRoomCode()
    ↓
WebSocket: Connect to game.{roomCode} channel
    ↓
Listen for GameStarted event
    ↓
useGameStore.setCurrentRound()
useGameStore.setThemes()
useGameStore.setQuestions()
    ↓
Components re-render with new data
    ↓
Listen for QuestionRevealed
    ↓
useGameStore.setCurrentQuestion()
useGameStore.setBuzzStatus('active')
    ↓
Player can buzz → POST /api/games/buzz
    ↓
Listen for PlayerBuzzed
    ↓
useGameStore.setBuzzStatus('buzzed_in' or 'locked_out')
    ↓
Host marks correct/incorrect
    ↓
Listen for ScoreUpdated
    ↓
useGameStore.updatePlayerScore()
    ↓
Leaderboard updates
```

## User Type Roles & Permissions

### Admin User
- **Authentication**: Email + Password
- **Routes**: `/admin/login`, `/admin/dashboard`, `/host/:roomCode`
- **Permissions**:
  - Create/Edit/Delete quizzes
  - View quiz statistics
  - Launch games
  - Host game sessions
  - Manage scores
  - Control game flow

### Player
- **Authentication**: Room Code + Name (simplified)
- **Routes**: `/player/lobby`, `/player/buzz/:roomCode`
- **Permissions**:
  - Join games with room code
  - Buzz during questions
  - View personal score
  - Leave game

### Public Viewer
- **Authentication**: None required
- **Routes**: `/public/board/:roomCode`
- **Permissions**: 
  - View leaderboard (read-only)
  - View game board (read-only)
  - No interactive buttons

## Integration Point Summary

### Backend API (Laravel 13)
- **Auth**: POST /api/auth/login-admin, /api/auth/register-player
- **Quizzes**: GET/POST/PUT/DELETE /api/quizzes
- **Games**: All game state management endpoints

### WebSocket Server (Laravel Reverb)
- **Host**: Configured in .env (VITE_REVERB_HOST, VITE_REVERB_PORT)
- **Channels**: game.{roomCode} and player.{roomCode}.{playerId}
- **Events**: GameStarted, RoundStarted, QuestionRevealed, etc.

### External Libraries
- **Axios**: HTTP requests with interceptors
- **Laravel Echo**: WebSocket client
- **Zustand**: State management
- **React Router**: Client-side routing
- **Tailwind CSS**: Styling with dark mode
