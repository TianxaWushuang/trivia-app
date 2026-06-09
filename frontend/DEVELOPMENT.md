# Frontend Development Guide

This guide covers common development tasks and patterns for the Trivia Gameshow frontend.

## Getting Started

### 1. Install Dependencies
```bash
cd frontend
npm install
```

### 2. Set Up Environment
```bash
cp .env.example .env.local
```

Edit `.env.local`:
```env
VITE_API_URL=http://localhost:8000
VITE_APP_NAME="Trivia Gameshow"
VITE_REVERB_HOST=localhost
VITE_REVERB_PORT=8080
VITE_REVERB_SCHEME=http
```

### 3. Start Development Server
```bash
npm run dev
```

Navigate to `http://localhost:5173`

## Development Workflows

### Adding a New Page

1. Create a new file in `src/pages/YourPage.jsx`
2. Add the route in `src/App.jsx`
3. Use existing layouts or create a new one in `src/layouts/`

Example:
```javascript
// src/pages/YourPage.jsx
import React from 'react'

export default function YourPage() {
  return (
    <div className="card-dark">
      <h1 className="text-2xl font-bold text-neon-purple">Your Page</h1>
    </div>
  )
}
```

### Using State with Zustand

```javascript
import { useGameStore } from '../stores'

export default function MyComponent() {
  const { currentQuestion, setCurrentQuestion } = useGameStore()
  
  return (
    <div>
      <p>{currentQuestion?.text}</p>
    </div>
  )
}
```

### Making API Calls

```javascript
import { quizAPI, gameAPI } from '../api/client'

export default function MyComponent() {
  const handleFetch = async () => {
    try {
      const response = await quizAPI.getAll()
      console.log(response.data)
    } catch (error) {
      console.error('Error:', error.response?.data?.message)
    }
  }
  
  return (
    <button onClick={handleFetch}>Fetch Quizzes</button>
  )
}
```

### Listening to WebSocket Events

```javascript
import { useGameEvents } from '../hooks/useEcho'

export default function MyComponent() {
  const roomCode = 'GAME123'
  
  useGameEvents(roomCode, {
    onQuestionRevealed: (data) => {
      console.log('Question revealed:', data)
    },
    onPlayerBuzzed: (data) => {
      console.log('Player buzzed:', data)
    },
    onScoreUpdated: (data) => {
      console.log('Score updated:', data)
    },
  })
  
  return <div>Event listener registered</div>
}
```

### Creating Reusable Components

Store shared components in `src/components/`:

```javascript
// src/components/ScoreDisplay.jsx
import React from 'react'

export default function ScoreDisplay({ playerId, score }) {
  return (
    <div className="bg-gray-800 rounded-lg p-4">
      <p className="text-gray-400">Score</p>
      <p className="text-3xl font-bold text-neon-lime">{score}</p>
    </div>
  )
}
```

Then use it:
```javascript
import ScoreDisplay from '../components/ScoreDisplay'

export default function PlayerBuzzer() {
  return <ScoreDisplay playerId="123" score={1000} />
}
```

## Common Patterns

### Loading State
```javascript
const [loading, setLoading] = useState(false)

useEffect(() => {
  const fetch = async () => {
    setLoading(true)
    try {
      // API call
    } finally {
      setLoading(false)
    }
  }
  fetch()
}, [])

if (loading) return <LoadingSpinner />
```

### Error Handling
```javascript
const [error, setError] = useState(null)

try {
  await apiCall()
} catch (err) {
  setError(err.response?.data?.message || 'An error occurred')
}

{error && <Notification type="error" message={error} />}
```

### Protected Routes
```javascript
// Already set up in App.jsx
<Route path="/admin/dashboard" element={<AdminRoute><AdminDashboard /></AdminRoute>} />
```

### Responsive Classes
```jsx
<div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
  {/* Mobile: 1 column, Tablet: 2 columns, Desktop: 3 columns */}
</div>
```

## Styling Guidelines

### Using Tailwind Classes

Neon color utilities (defined in tailwind.config.js):
```jsx
<div className="text-neon-purple">Purple text</div>
<div className="bg-neon-cyan">Cyan background</div>
<div className="border-neon-lime">Lime border</div>
<div className="glow-purple">Glowing effect</div>
```

Custom button styles:
```jsx
<button className="btn-neon-purple">Purple Button</button>
<button className="btn-neon-cyan">Cyan Button</button>
<button className="btn-neon-lime">Lime Button</button>
<button className="btn-neon-pink">Pink Button</button>
```

Card component:
```jsx
<div className="card-dark">Content</div>
<div className="card-dark-hover">Hover effect</div>
```

### Dark Mode
App uses dark mode by default (configured in tailwind.config.js and index.html).

## Testing Locally

### Admin Workflow
1. Go to `http://localhost:5173/admin/login`
2. Use demo credentials from login form
3. Dashboard shows quizzes
4. Click "Launch" to start a game
5. Game Master interface opens with room code

### Player Workflow
1. Go to `http://localhost:5173/player/lobby`
2. Enter room code from host
3. Enter player name
4. Join game
5. Buzzer interface loads

### Public Viewer Workflow
1. Go to `http://localhost:5173/public/board/GAME123` (replace GAME123 with actual room code)
2. See leaderboard and game board
3. Refreshes automatically or updates via WebSocket

## Performance Optimization

### Lazy Loading Routes (Future)
```javascript
import { lazy, Suspense } from 'react'
const AdminDashboard = lazy(() => import('./pages/AdminDashboard'))

<Suspense fallback={<LoadingSpinner />}>
  <AdminDashboard />
</Suspense>
```

### Memoization
```javascript
import { memo } from 'react'

export default memo(function ScoreCard({ score }) {
  return <div>{score}</div>
})
```

## Debugging

### Browser DevTools
1. Open DevTools (F12)
2. **Network tab**: Monitor API calls and WebSocket connections
3. **Console tab**: Check for errors and log messages
4. **Application tab**: Inspect localStorage (auth token, etc.)

### LocalStorage Inspection
```javascript
// In browser console
localStorage.getItem('auth_token')
localStorage.getItem('user_type')
```

### Store Inspection
```javascript
// In browser console, after importing store
import { useAuthStore, useGameStore } from './stores'
const authStore = useAuthStore.getState()
console.log(authStore) // View entire auth state
```

### API Testing
```javascript
// In browser console
import { quizAPI } from './api/client'
const quizzes = await quizAPI.getAll()
console.log(quizzes)
```

## Build & Deployment

### Build for Production
```bash
npm run build
```

This creates an optimized `dist/` folder ready for deployment.

### Preview Production Build
```bash
npm run preview
```

### Environment-Specific Builds
Create separate .env files:
- `.env.local` - Local development
- `.env.staging` - Staging deployment
- `.env.production` - Production deployment

Then build with:
```bash
npm run build -- --mode production
```

## Common Issues & Solutions

### "Cannot find module" errors
- Run `npm install` again
- Clear node_modules: `rm -rf node_modules && npm install`

### WebSocket not connecting
- Check VITE_REVERB_* env variables
- Verify backend Reverb is running
- Check browser console for connection errors

### Auth token not persisting
- Check localStorage: `localStorage.getItem('auth_token')`
- Verify token is being set in useAuthStore

### Styles not applying
- Clear browser cache (Ctrl+Shift+Delete)
- Check class names are correct in tailwind.config.js
- Verify CSS is imported in src/main.jsx

### Slow page loads
- Check Network tab for large assets
- Minify images in public/ folder
- Consider code splitting for large components

## Next Steps for Full Implementation

1. **Complete Admin Quiz Editor** - Add `/admin/quizzes/new` and `/admin/quizzes/:id/edit` pages
2. **Implement Results View** - Create game results and final leaderboard page
3. **Add Error Boundary** - Global error handling component
4. **Polish Mobile UI** - Fine-tune Player Buzzer responsiveness
5. **Add Sound Effects** - Audio feedback for buzz events
6. **Implement Chat** - Real-time chat for players
7. **Analytics Dashboard** - Game statistics and player history
8. **Mobile App** - React Native version for players

## Resources

- [React Documentation](https://react.dev)
- [Tailwind CSS](https://tailwindcss.com)
- [React Router](https://reactrouter.com)
- [Zustand](https://github.com/pmndrs/zustand)
- [Axios](https://axios-http.com)
- [Laravel Echo](https://laravel.com/docs/broadcasting#client-side-installation)
