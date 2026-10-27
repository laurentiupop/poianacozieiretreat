import { useEffect, useRef } from 'react'

/** Full-page falling snow (winter) and drifting leaves (autumn). */

const COUNTS = {
  christmas: 36,
  autumn: 24,
}

function rand(min, max) {
  return min + Math.random() * (max - min)
}

function makeParticle(theme, w, h) {
  if (theme === 'christmas') {
    return {
      x: rand(0, w),
      y: rand(-h * 0.2, h),
      r: rand(1.4, 3.8),
      vy: rand(0.28, 0.95),
      vx: rand(-0.28, 0.28),
      o: rand(0.35, 0.7),
      wobble: rand(0, Math.PI * 2),
      wobbleSpeed: rand(0.01, 0.035),
    }
  }
  return {
    x: rand(0, w),
    y: rand(-h * 0.15, h),
    s: rand(8, 16),
    vy: rand(0.4, 1.15),
    vx: rand(-1.05, -0.2),
    rot: rand(0, Math.PI * 2),
    vr: rand(-0.04, 0.04),
    hue: rand(18, 42),
    o: rand(0.4, 0.72),
  }
}

function drawSnowflake(ctx, p) {
  ctx.beginPath()
  ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2)
  ctx.fillStyle = `rgba(255,255,255,${p.o})`
  ctx.fill()
}

function drawLeaf(ctx, p) {
  ctx.save()
  ctx.translate(p.x, p.y)
  ctx.rotate(p.rot)
  ctx.beginPath()
  ctx.moveTo(0, -p.s * 0.55)
  ctx.quadraticCurveTo(p.s * 0.55, 0, 0, p.s * 0.55)
  ctx.quadraticCurveTo(-p.s * 0.55, 0, 0, -p.s * 0.55)
  ctx.fillStyle = `hsla(${p.hue}, 70%, 46%, ${p.o})`
  ctx.fill()
  ctx.restore()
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
      const n = reduced ? Math.max(4, Math.floor(COUNTS[theme] / 3)) : COUNTS[theme]
      particles = Array.from({ length: n }, () => makeParticle(theme, w, h))
    }

    resize()
    window.addEventListener('resize', resize)

    if (reduced) {
      ctx.clearRect(0, 0, w, h)
      for (const p of particles) {
        if (theme === 'christmas') drawSnowflake(ctx, p)
        else drawLeaf(ctx, p)
      }
      return () => window.removeEventListener('resize', resize)
    }

    let t = 0
    const tick = () => {
      t += 1
      ctx.clearRect(0, 0, w, h)

      if (theme === 'christmas') {
        for (const p of particles) {
          p.wobble += p.wobbleSpeed
          p.y += p.vy
          p.x += p.vx + Math.sin(p.wobble) * 0.4
          if (p.y > h + 8) {
            p.y = -8
            p.x = rand(0, w)
          }
          if (p.x < -8) p.x = w + 8
          if (p.x > w + 8) p.x = -8
          drawSnowflake(ctx, p)
        }
      } else {
        for (const p of particles) {
          p.y += p.vy
          p.x += p.vx + Math.sin(t * 0.02 + p.rot) * 0.45
          p.rot += p.vr
          if (p.y > h + 20 || p.x < -30) {
            p.y = rand(-40, -10)
            p.x = rand(w * 0.15, w + 50)
          }
          drawLeaf(ctx, p)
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
