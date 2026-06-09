import React from 'react'

export default function Card({ children, className = '', hover = true }) {
  return (
    <div
      className={`
        bg-gray-900 border border-gray-800 rounded-lg p-6
        ${hover ? 'hover:border-neon-purple hover:shadow-lg hover:shadow-neon-purple/20' : ''}
        transition-all duration-200
        ${className}
      `}
    >
      {children}
    </div>
  )
}
