# Trivia Gameshow Frontend

A real-time multiplayer trivia gameshow application built with React, Vite, Tailwind CSS, and Laravel Echo WebSockets.

## Project Structure

```
frontend/
├── src/
│   ├── api/                 # API client and endpoints
│   │   └── client.js       # Axios instance with API routes
│   ├── components/          # Reusable UI components
│   │   ├── Button.jsx
│   │   ├── Card.jsx
│   │   ├── LoadingSpinner.jsx
│   │   └── Notification.jsx
│   ├── hooks/              # Custom React hooks
│   │   └── useEcho.js      # Laravel Echo WebSocket integration
│   ├── layouts/            # Layout components
│   │   ├── AdminLayout.jsx
│   │   └── GameMasterLayout.jsx
│   ├── pages/              # Page components
│   │   ├── AdminLogin.jsx
│   │   ├── AdminDashboard.jsx
│   │   ├── PlayerLobby.jsx
│   │   ├── PlayerBuzzer.jsx
│   │   ├── GameMasterView.jsx
│   │   └── PublicBoard.jsx
│   ├── stores/             # Zustand state management
│   │   └── index.js        # Auth, Game, and UI stores
│   ├── styles/             # CSS files
│   │   └── index.css       # Tailwind directives and custom styles
│   ├── App.jsx             # Main app component with routing
│   └── main.jsx            # React entry point
├── index.html              # HTML template
├── vite.config.js          # Vite configuration
├── tailwind.config.js      # Tailwind CSS configuration
├── postcss.config.js       # PostCSS configuration
├── .eslintrc.cjs          # ESLint configuration
├── .env.example            # Environment variables template
├── package.json            # Project dependencies
└── README.md               # This file
```

## Features

### ✅ Architecture & Authentication
- **Three User Types**: Admin Users, Players, Public Viewers
- **Role-Based Access Control**: Different routes and interfaces for each user type
- **JWT Authentication**: Secure token-based auth with local storage

### ✅ Admin Dashboard (Desktop)
- Quiz management (CRUD operations)
- Quiz statistics display
- "Launch Game" button to start multiplayer session
- Auto-generates room codes

### ✅ Player Experience (Mobile-First)
- Room code-based game joining
- Live score display
- Large, responsive buzzer button
- Three buzzer states:
  - **Active** (ready to buzz) - Green
  - **Buzzed In** (first to buzz) - Cyan
  - **Locked Out** (someone else buzzed) - Grey

### ✅ Game Master / Host Interface (Desktop)
- Live question display with point values
- Hidden/Visible answer reveal toggle
- Connected players list with live scores
- Score management controls:
  - Correct/Incorrect buttons
  - Manual +/- adjustments per player
- Next question navigation

### ✅ Public / Audience View (TV/Projector)
- Read-only leaderboard display
- Game board grid visualization:
  - Rounds as sections
  - Themes as columns (max 4)
  - Questions as tiles (5 per column)
  - Answered questions greyed out
- Real-time score updates
- Passive observation interface

### ✅ Real-Time Features
- Laravel Echo WebSocket integration (Pusher/Reverb)
- Event listeners:
  - `GameStarted` - Game initialization
  - `RoundStarted` - New round begins
  - `QuestionRevealed` - Question displayed
  - `PlayerBuzzed` - Player buzzes in
  - `ScoreUpdated` - Score changes
  - `PlayerJoined/Left` - Player connection changes
  - `GameEnded` - Game completion

### ✅ State Management
- **Zustand Stores**:
  - `useAuthStore` - User authentication state
  - `useGameStore` - Game state (rounds, questions, scores, players)
  - `useUIStore` - UI state (sidebar, theme, notifications)

## Tech Stack

- **React 18** - UI framework
- **Vite** - Build tool and dev server
- **Tailwind CSS** - Utility-first styling with dark mode
- **React Router v6** - Client-side routing
- **Zustand** - Lightweight state management
- **Axios** - HTTP client
- **Laravel Echo** - Real-time WebSocket client
- **Lucide React** - Icon library
- **ESLint** - Code linting

## Installation

### Prerequisites
- Node.js 16+ and npm/yarn
- Backend API running at `http://localhost:8000`
- Laravel Reverb WebSocket server running

### Setup

1. **Install dependencies**:
```bash
cd frontend
npm install
```

2. **Configure environment variables**:
```bash
cp .env.example .env.local
```

Edit `.env.local` with your backend URL and Reverb configuration:
```
VITE_API_URL=http://localhost:8000
VITE_REVERB_HOST=localhost
VITE_REVERB_PORT=8080
VITE_REVERB_SCHEME=http
```

3. **Start development server**:
```bash
npm run dev
```

The app will be available at `http://localhost:5173`

## Development

### Available Scripts

```bash
# Start development server with hot reload
npm run dev

# Build for production
npm run build

# Preview production build
npm run preview

# Run ESLint
npm run lint
```

## Routing Map

### Admin Routes
- `GET /admin/login` - Admin login page
- `GET /admin/dashboard` - Quiz management dashboard
- `POST /api/auth/login-admin` - Admin login
- `GET /api/quizzes` - Fetch all quizzes
- `POST /api/quizzes` - Create quiz
- `PUT /api/quizzes/:id` - Update quiz
- `DELETE /api/quizzes/:id` - Delete quiz
- `POST /api/quizzes/:id/launch` - Launch game

### Host Routes
- `GET /host/:roomCode` - Game master control panel
- `POST /api/games/score` - Update player score
- `POST /api/games/next-question` - Advance question
- `POST /api/games/next-round` - Advance round
- `POST /api/games/end` - End game

### Player Routes
- `GET /player/lobby` - Room code entry
- `POST /api/auth/register-player` - Player registration
- `POST /api/auth/login-player` - Player login
- `GET /player/buzz/:roomCode` - In-game buzzer interface
- `POST /api/games/join` - Join game
- `POST /api/games/buzz` - Submit buzz
- `POST /api/games/leave` - Leave game

### Public Routes
- `GET /public/board/:roomCode` - Audience/TV view
- Polling or WebSocket for real-time updates

## Component Hierarchy

```
App (Router)
├── AdminLogin
├── AdminDashboard
│   └── AdminLayout
├── GameMasterView
│   └── GameMasterLayout
├── PlayerLobby
├── PlayerBuzzer
└── PublicBoard
```

## State Management Flow

### Game Store Flow
```
PlayerJoins → GameStarted → RoundStarted 
→ QuestionRevealed → PlayerBuzzed → ScoreUpdated 
→ NextQuestion → RoundEnded → GameEnded
```

### Buzzer States
```
null (waiting) → active (question ready) → buzzed_in or locked_out
```

## WebSocket Events

### Channel: `game.{roomCode}`
```javascript
// Broadcast events (all users)
channel.listen('GameStarted', (data) => {...})
channel.listen('RoundStarted', (data) => {...})
channel.listen('QuestionRevealed', (data) => {...})
channel.listen('PlayerBuzzed', (data) => {...})
channel.listen('ScoreUpdated', (data) => {...})
channel.listen('PlayerJoined', (data) => {...})
channel.listen('PlayerLeft', (data) => {...})
channel.listen('RoundEnded', (data) => {...})
channel.listen('GameEnded', (data) => {...})
```

### Channel: `player.{roomCode}.{playerId}`
```javascript
// Private events (specific player)
channel.listen('BuzzActivated', (data) => {...})
channel.listen('BuzzLocked', (data) => {...})
```

## Styling & Theme

### Color Palette (Neon Gamified Aesthetic)
- **Primary**: `#B026FF` (Neon Purple)
- **Secondary**: `#FF006E` (Neon Pink)
- **Accent 1**: `#00D9FF` (Neon Cyan)
- **Accent 2**: `#76FF00` (Neon Lime)
- **Accent 3**: `#FF6B00` (Neon Orange)

### Dark Mode
- Base: `#030712` (Gray-950)
- Surface: `#111827` (Gray-900)
- Border: `#1F2937` (Gray-800)

## Responsive Design

### Breakpoints
- Mobile-First: Base styles for mobile
- `md`: 768px - Tablet layouts
- `lg`: 1024px - Desktop layouts
- `xl`: 1280px - Large desktop layouts

### Mobile Optimizations
- Player Buzzer: Full-screen, landscape-ready
- Large touch targets (64px+ buttons)
- Vertical scrolling on smaller screens

## API Client Usage

### Example: Fetch Quizzes
```javascript
import { quizAPI } from './api/client'

const response = await quizAPI.getAll()
const quizzes = response.data.data
```

### Example: Join Game
```javascript
import { gameAPI } from './api/client'

const response = await gameAPI.playerJoin(roomCode, {
  name: 'Player Name'
})
const playerId = response.data.player_id
```

## Future Enhancements

- [ ] Quiz editing interface
- [ ] Game results/leaderboard view
- [ ] Player statistics tracking
- [ ] Team mode support
- [ ] Custom question bank management
- [ ] Mobile app (React Native)
- [ ] Audio/visual effects
- [ ] Accessibility improvements (WCAG)

## Troubleshooting

### WebSocket Connection Issues
- Verify Reverb is running on the configured port
- Check VITE_REVERB_HOST and VITE_REVERB_PORT in .env
- Ensure CORS is properly configured

### Auth Token Not Persisting
- Check browser local storage is enabled
- Verify token is being set: `localStorage.getItem('auth_token')`

### API Requests Failing
- Check VITE_API_URL points to correct backend
- Verify backend is running on the specified port
- Check browser network tab for request details

## License

Proprietary - All rights reserved
