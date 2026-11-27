import { useState } from 'react'

export default function Logo({ className = '', variant = 'full' }) {
  const [failed, setFailed] = useState(false)

  const isIcon = variant === 'icon'
  const image = isIcon ? '/nutriml.png' : '/nutriml1.png'

  if (failed) {
    return (
      <span className={`logo-fallback ${className}`}>
        <span className="logo-mark">N</span>
        {!isIcon && (
          <span className="logo-text">NutriML</span>
        )}
      </span>
    )
  }

  return (
    <img
      src={image}
      alt={isIcon ? 'NutriML icon' : 'NutriML'}
      className={`logo-img ${className}`}
      onError={() => setFailed(true)}
    />
  )
}
