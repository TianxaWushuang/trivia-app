import React from 'react'
import { AlertCircle, CheckCircle, Info, X } from 'lucide-react'

export default function Notification({ type = 'info', title, message, onClose }) {
  const bgColors = {
    info: 'bg-neon-cyan/20 border-neon-cyan',
    success: 'bg-neon-lime/20 border-neon-lime',
    warning: 'bg-orange-500/20 border-orange-500',
    error: 'bg-neon-pink/20 border-neon-pink',
  }

  const textColors = {
    info: 'text-neon-cyan',
    success: 'text-neon-lime',
    warning: 'text-orange-500',
    error: 'text-neon-pink',
  }

  const icons = {
    info: <Info size={20} />,
    success: <CheckCircle size={20} />,
    warning: <AlertCircle size={20} />,
    error: <AlertCircle size={20} />,
  }

  return (
    <div className={`border-2 rounded-lg p-4 flex items-start gap-3 ${bgColors[type]}`}>
      <div className={textColors[type]}>{icons[type]}</div>
      <div className="flex-1">
        {title && <p className={`font-bold ${textColors[type]}`}>{title}</p>}
        <p className="text-gray-300 text-sm">{message}</p>
      </div>
      {onClose && (
        <button
          onClick={onClose}
          className={`p-1 hover:bg-black/20 rounded transition-colors ${textColors[type]}`}
        >
          <X size={16} />
        </button>
      )}
    </div>
  )
}
