import { useEffect, useState } from 'react'
import Logo from './Logo.jsx'

export default function Preloader({ brand }) {
  const [hiding, setHiding] = useState(false)
  const [gone, setGone] = useState(false)

  useEffect(() => {
    const hideTimer = window.setTimeout(() => setHiding(true), 1100)
    const goneTimer = window.setTimeout(() => setGone(true), 1700)
    return () => {
      window.clearTimeout(hideTimer)
      window.clearTimeout(goneTimer)
    }
  }, [])

  if (gone) return null

  return (
    <div className={`preloader${hiding ? ' is-hiding' : ''}`} aria-hidden="true">
      <div className="preloader-ring">
        <Logo className="logo-mark--preloader" title={brand} />
        <span className="preloader-word">{brand.split(' ')[0]}.</span>
      </div>
    </div>
  )
}
