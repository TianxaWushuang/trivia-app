import React from 'react'

export default function LoadingSpinner({ size = 'md', text = 'Loading...' }) {
  const sizes = {
    sm: 'h-8 w-8',
    md: 'h-12 w-12',
    lg: 'h-16 w-16',
  }

  return (
    <div className="flex flex-col items-center justify-center gap-4">
      <div className={`${sizes[size]} animate-spin rounded-full border-4 border-gray-700 border-b-neon-purple`}></div>
      {text && <p className="text-gray-400 text-sm">{text}</p>}
    </div>
  )
}
