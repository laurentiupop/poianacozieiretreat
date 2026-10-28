import { useEffect, useRef } from 'react'

/** Full-page falling snow (winter) and drifting leaves (autumn) — kept deliberately light. */

const COUNTS = {
  christmas: 22,
  autumn: 14,
}

const MOBILE_COUNTS = {
  christmas: 14,
  autumn: 9,
}

function rand(min, max) {
  return min + Math.random() * (max - min)
}

function makeParticle(theme, w, h) {
  if (theme === 'christmas') {
    return {
      x: rand(0, w),
      y: rand(-h * 0.2, h),
      r: rand(1.8, 4.2),
      vy: rand(0.28, 0.9),
      vx: rand(-0.22, 0.22),
      o: rand(0.55, 0.9),
      wobble: rand(0, Math.PI * 2),
      wobbleSpeed: rand(0.008, 0.025),
    }
  }
  return {
    x: rand(0, w),
    y: rand(-h * 0.15, h),
    s: rand(10, 18),
    vy: rand(0.38, 1.05),
    vx: rand(-0.95, -0.2),
    rot: rand(0, Math.PI * 2),
    vr: rand(-0.04, 0.04),
    hue: rand(16, 38),
    o: rand(0.55, 0.88),
  }
}

function drawSnowflake(ctx, p) {
  // Soft halo + core — two fills, still cheap vs path snowflakes
  ctx.beginPath()
  ctx.arc(p.x, p.y, p.r * 1.65, 0, Math.PI * 2)
  ctx.fillStyle = `rgba(255,255,255,${p.o * 0.28})`
  ctx.fill()
  ctx.beginPath()
  ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2)
  ctx.fillStyle = `rgba(255,255,255,${p.o})`
  ctx.fill()
}

function drawLeaf(ctx, p) {
  // Elongated diamond — no save/restore; rotate via axis swap math
  const c = Math.cos(p.rot)
  const s = Math.sin(p.rot)
  const hx = p.s * 0.55
  const hy = p.s * 0.38
  const tipX = (dx, dy) => p.x + dx * c - dy * s
  const tipY = (dx, dy) => p.y + dx * s + dy * c
  ctx.beginPath()
  ctx.moveTo(tipX(0, -hx), tipY(0, -hx))
  ctx.lineTo(tipX(hy, 0), tipY(hy, 0))
  ctx.lineTo(tipX(0, hx), tipY(0, hx))
  ctx.lineTo(tipX(-hy, 0), tipY(-hy, 0))
  ctx.closePath()
  ctx.fillStyle = `hsla(${p.hue}, 72%, 42%, ${p.o})`
  ctx.fill()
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
    const ctx = canvas.getContext('2d', { alpha: true, desynchronized: true })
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
      if (reduced) return Math.max(3, Math.floor((COUNTS[theme] || 10) / 4))
      if (narrow) return MOBILE_COUNTS[theme] || 7
      return COUNTS[theme] || 10
    }

    const resize = () => {
      narrow = isNarrowViewport()
      w = window.innerWidth
      h = window.innerHeight
      // Cap DPR — full retina full-screen canvas is expensive on desktop too
      const dpr = Math.min(window.devicePixelRatio || 1, 1.25)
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
      if (document.hidden) {
        rafRef.current = window.requestAnimationFrame(tick)
        return
      }
      t += 1
      // Paint ~30fps everywhere — enough for soft particles, half the cost
      if (t % 2 === 0) {
        rafRef.current = window.requestAnimationFrame(tick)
        return
      }

      ctx.clearRect(0, 0, w, h)

      if (theme === 'christmas') {
        for (const p of particles) {
          p.wobble += p.wobbleSpeed
          p.y += p.vy
          p.x += p.vx + Math.sin(p.wobble) * 0.35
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
          p.x += p.vx + Math.sin(t * 0.02 + p.rot) * 0.35
          p.rot += p.vr
          if (p.y > h + 20 || p.x < -30) {
            p.y = rand(-40, -10)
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
