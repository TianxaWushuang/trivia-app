import React, { useState, useEffect } from 'react'
import { useNavigate } from 'react-router-dom'
import { quizAPI } from '../api/client'
import AdminLayout from '../layouts/AdminLayout'
import { Plus, Edit2, Trash2, Play } from 'lucide-react'

export default function AdminDashboard() {
  const navigate = useNavigate()
  const [quizzes, setQuizzes] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState(null)

  useEffect(() => {
    fetchQuizzes()
  }, [])

  const fetchQuizzes = async () => {
    try {
      setLoading(true)
      const response = await quizAPI.getAll()
      setQuizzes(response.data.data || [])
      setError(null)
    } catch (err) {
      console.error('Failed to fetch quizzes:', err)
      setError('Failed to load quizzes')
    } finally {
      setLoading(false)
    }
  }

  const handleLaunchGame = async (quizId) => {
    try {
      const response = await quizAPI.launch(quizId)
      const roomCode = response.data.room_code
      navigate(`/host/${roomCode}`)
    } catch (err) {
      console.error('Failed to launch game:', err)
      setError('Failed to launch game')
    }
  }

  const handleDeleteQuiz = async (quizId) => {
    if (!window.confirm('Are you sure you want to delete this quiz?')) return

    try {
      await quizAPI.delete(quizId)
      fetchQuizzes()
    } catch (err) {
      console.error('Failed to delete quiz:', err)
      setError('Failed to delete quiz')
    }
  }

  return (
    <AdminLayout>
      <div className="max-w-7xl mx-auto">
        {/* Header */}
        <div className="flex justify-between items-center mb-8">
          <div>
            <h1 className="text-4xl font-bold text-neon-cyan mb-2">Quiz Management</h1>
            <p className="text-gray-400">Manage your quizzes and launch games</p>
          </div>
          <button
            onClick={() => navigate('/admin/quizzes/new')}
            className="btn-neon-lime flex items-center gap-2"
          >
            <Plus size={20} />
            New Quiz
          </button>
        </div>

        {error && (
          <div className="bg-neon-pink/20 border border-neon-pink rounded-lg p-4 mb-6 text-neon-pink">
            {error}
          </div>
        )}

        {loading ? (
          <div className="text-center py-12">
            <div className="inline-block">
              <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-neon-cyan"></div>
            </div>
          </div>
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            {quizzes.map((quiz) => (
              <div
                key={quiz.id}
                className="card-dark-hover border-2 border-gray-800 hover:border-neon-purple"
              >
                <h3 className="text-xl font-bold text-neon-purple mb-2">{quiz.title}</h3>
                <p className="text-gray-400 text-sm mb-4">{quiz.description}</p>
                <div className="flex flex-wrap gap-2 mb-4">
                  <span className="text-xs bg-neon-purple/20 text-neon-purple px-3 py-1 rounded">
                    {quiz.rounds_count} Rounds
                  </span>
                  <span className="text-xs bg-neon-cyan/20 text-neon-cyan px-3 py-1 rounded">
                    {quiz.questions_count} Questions
                  </span>
                </div>

                <div className="flex gap-2">
                  <button
                    onClick={() => handleLaunchGame(quiz.id)}
                    className="flex-1 btn-neon-lime flex items-center justify-center gap-2 py-2 text-sm"
                  >
                    <Play size={16} />
                    Launch
                  </button>
                  <button
                    onClick={() => navigate(`/admin/quizzes/${quiz.id}/edit`)}
                    className="flex-1 btn-neon-cyan flex items-center justify-center gap-2 py-2 text-sm"
                  >
                    <Edit2 size={16} />
                    Edit
                  </button>
                  <button
                    onClick={() => handleDeleteQuiz(quiz.id)}
                    className="btn-neon border-neon-pink text-neon-pink hover:bg-neon-pink hover:text-gray-950 py-2 px-3"
                  >
                    <Trash2 size={16} />
                  </button>
                </div>
              </div>
            ))}
          </div>
        )}

        {!loading && quizzes.length === 0 && (
          <div className="card-dark text-center py-12 border-2 border-dashed border-gray-700">
            <p className="text-gray-400 mb-4">No quizzes yet. Create one to get started!</p>
            <button
              onClick={() => navigate('/admin/quizzes/new')}
              className="btn-neon-purple"
            >
              Create First Quiz
            </button>
          </div>
        )}
      </div>
    </AdminLayout>
  )
}
