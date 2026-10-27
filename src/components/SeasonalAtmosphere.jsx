import { useEffect, useRef } from 'react'

/** Full-page falling snow (winter) and drifting leaves (autumn). */

const COUNTS = {
  christmas: 36,
  autumn: 24,
}

const MOBILE_COUNTS = {
  christmas: 14,
  autumn: 10,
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

function isNarrowViewport() {
  try {
    return window.matchMedia('(max-width: 820px)').matches
  } catch {
    return window.innerWidth <= 820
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
    const ctx = canvas.getContext('2d', { alpha: true })
    if (!ctx) return undefined

    let w = 0
    let h = 0
    let particles = []
    let reduced = false
    let narrow = false
    let running = true
    try {
      reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches
    } catch {
      reduced = false
    }

    const particleCount = () => {
      if (reduced) return Math.max(4, Math.floor((COUNTS[theme] || 12) / 4))
      if (narrow) return MOBILE_COUNTS[theme] || 10
      return COUNTS[theme] || 12
    }

    const resize = () => {
      narrow = isNarrowViewport()
      w = window.innerWidth
      h = window.innerHeight
      // Cap DPR harder on phones — full retina canvas is expensive
      const dprCap = narrow ? 1.25 : 2
      const dpr = Math.min(window.devicePixelRatio || 1, dprCap)
      canvas.width = Math.floor(w * dpr)
      canvas.height = Math.floor(h * dpr)
      canvas.style.width = `${w}px`
      canvas.style.height = `${h}px`
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0)
      particles = Array.from({ length: particleCount() }, () => makeParticle(theme, w, h))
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
      if (!running) return
      // Skip frames while backgrounded
      if (document.hidden) {
        rafRef.current = window.requestAnimationFrame(tick)
        return
      }
      t += 1
      // On mobile, paint every other frame to ease main-thread load
      if (narrow && t % 2 === 0) {
        rafRef.current = window.requestAnimationFrame(tick)
        return
      }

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
            // Keep respawns inside the viewport so nothing expands layout
            p.x = rand(0, w)
          }
          drawLeaf(ctx, p)
        }
      }

      rafRef.current = window.requestAnimationFrame(tick)
    }

    rafRef.current = window.requestAnimationFrame(tick)
    return () => {
      running = false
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
