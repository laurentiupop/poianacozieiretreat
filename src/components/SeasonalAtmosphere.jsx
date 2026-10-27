import { useEffect, useRef } from 'react'

/** Soft full-page particles only for winter snow & autumn leaves (no Easter figures). */

const COUNTS = {
  christmas: 22,
  autumn: 14,
}

function rand(min, max) {
  return min + Math.random() * (max - min)
}

function makeParticle(theme, w, h) {
  if (theme === 'christmas') {
    return {
      x: rand(0, w),
      y: rand(-h * 0.2, h),
      r: rand(1.1, 3.2),
      vy: rand(0.22, 0.75),
      vx: rand(-0.22, 0.22),
      o: rand(0.22, 0.48),
      wobble: rand(0, Math.PI * 2),
      wobbleSpeed: rand(0.01, 0.03),
    }
  }
  return {
    x: rand(0, w),
    y: rand(-h * 0.15, h),
    s: rand(6, 12),
    vy: rand(0.3, 0.95),
    vx: rand(-0.85, -0.12),
    rot: rand(0, Math.PI * 2),
    vr: rand(-0.03, 0.03),
    hue: rand(18, 42),
    o: rand(0.22, 0.42),
  }
}

export default function SeasonalAtmosphere({ theme }) {
  const canvasRef = useRef(null)
  const rafRef = useRef(0)
  const active = theme === 'christmas' || theme === 'autumn'

  useEffect(() => {
    if (!active) return undefined
    const canvas = canvasRef.current
    if (!canvas) return undefined
    const ctx = canvas.getContext('2d')
    if (!ctx) return undefined

    let w = 0
    let h = 0
    let particles = []
    let reduced = false
    try {
      reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches
    } catch {
      reduced = false
    }

    const resize = () => {
      w = window.innerWidth
      h = window.innerHeight
      const dpr = Math.min(window.devicePixelRatio || 1, 2)
      canvas.width = Math.floor(w * dpr)
      canvas.height = Math.floor(h * dpr)
      canvas.style.width = `${w}px`
      canvas.style.height = `${h}px`
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0)
      const n = reduced ? Math.max(1, Math.floor(COUNTS[theme] / 3)) : COUNTS[theme]
      particles = Array.from({ length: n }, () => makeParticle(theme, w, h))
    }

    resize()
    window.addEventListener('resize', resize)

    if (reduced) {
      return () => window.removeEventListener('resize', resize)
    }

    const tick = () => {
      ctx.clearRect(0, 0, w, h)
      if (theme === 'christmas') {
        for (const p of particles) {
          p.wobble += p.wobbleSpeed
          p.y += p.vy
          p.x += p.vx + Math.sin(p.wobble) * 0.3
          if (p.y > h + 8) {
            p.y = -8
            p.x = rand(0, w)
          }
          ctx.beginPath()
          ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2)
          ctx.fillStyle = `rgba(255,255,255,${p.o})`
          ctx.fill()
        }
      } else {
        for (const p of particles) {
          p.y += p.vy
          p.x += p.vx + Math.sin(p.rot) * 0.35
          p.rot += p.vr
          if (p.y > h + 20 || p.x < -30) {
            p.y = rand(-40, -10)
            p.x = rand(w * 0.2, w + 40)
          }
          ctx.save()
          ctx.translate(p.x, p.y)
          ctx.rotate(p.rot)
          ctx.beginPath()
          ctx.moveTo(0, -p.s * 0.55)
          ctx.quadraticCurveTo(p.s * 0.55, 0, 0, p.s * 0.55)
          ctx.quadraticCurveTo(-p.s * 0.55, 0, 0, -p.s * 0.55)
          ctx.fillStyle = `hsla(${p.hue}, 65%, 48%, ${p.o})`
          ctx.fill()
          ctx.restore()
        }
      }
      rafRef.current = window.requestAnimationFrame(tick)
    }

    rafRef.current = window.requestAnimationFrame(tick)
    return () => {
      window.cancelAnimationFrame(rafRef.current)
      window.removeEventListener('resize', resize)
    }
  }, [theme, active])

  if (!active) return null

  return (
    <canvas
      ref={canvasRef}
      className={`seasonal-fx seasonal-fx--${theme}`}
      aria-hidden="true"
    />
  )
}
