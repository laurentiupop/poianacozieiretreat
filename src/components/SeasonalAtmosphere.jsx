import { useEffect, useRef } from 'react'

/** Full-page falling snow (winter) and drifting leaves (autumn) — light canvas particles. */

const COUNTS = {
  christmas: 20,
  autumn: 12,
}

const MOBILE_COUNTS = {
  christmas: 8,
  autumn: 5,
}

function rand(min, max) {
  return min + Math.random() * (max - min)
}

function makeParticle(theme, w, h) {
  if (theme === 'christmas') {
    return {
      x: rand(0, w),
      y: rand(-h * 0.2, h),
      r: rand(2.4, 5.5),
      vy: rand(0.28, 0.85),
      vx: rand(-0.22, 0.22),
      o: rand(0.6, 0.95),
      wobble: rand(0, Math.PI * 2),
      wobbleSpeed: rand(0.008, 0.022),
      spin: rand(0, Math.PI * 2),
    }
  }
  return {
    x: rand(0, w),
    y: rand(-h * 0.15, h),
    s: rand(12, 22),
    vy: rand(0.35, 1.0),
    vx: rand(-0.95, -0.18),
    rot: rand(0, Math.PI * 2),
    vr: rand(-0.045, 0.045),
    hue: rand(14, 40),
    o: rand(0.58, 0.92),
    // Mix of simple oval leaves and maple-ish lobes
    kind: Math.random() < 0.45 ? 'maple' : 'oval',
  }
}

function drawSnowflake(ctx, p) {
  const { x, y, r, o } = p
  ctx.save()
  ctx.translate(x, y)
  ctx.rotate(p.spin + p.wobble * 0.12)

  // Soft glow
  ctx.beginPath()
  ctx.arc(0, 0, r * 2.1, 0, Math.PI * 2)
  ctx.fillStyle = `rgba(210, 230, 255, ${o * 0.18})`
  ctx.fill()

  ctx.strokeStyle = `rgba(255, 255, 255, ${o})`
  ctx.fillStyle = `rgba(255, 255, 255, ${o * 0.9})`
  ctx.lineWidth = Math.max(0.75, r * 0.26)
  ctx.lineCap = 'round'
  ctx.lineJoin = 'round'

  const arm = r * 2.15
  for (let i = 0; i < 6; i += 1) {
    ctx.rotate(Math.PI / 3)
    // Main arm
    ctx.beginPath()
    ctx.moveTo(0, 0)
    ctx.lineTo(0, -arm)
    ctx.stroke()
    // Side crystals
    ctx.beginPath()
    ctx.moveTo(0, -arm * 0.4)
    ctx.lineTo(-r * 0.65, -arm * 0.62)
    ctx.moveTo(0, -arm * 0.4)
    ctx.lineTo(r * 0.65, -arm * 0.62)
    ctx.moveTo(0, -arm * 0.68)
    ctx.lineTo(-r * 0.45, -arm * 0.88)
    ctx.moveTo(0, -arm * 0.68)
    ctx.lineTo(r * 0.45, -arm * 0.88)
    ctx.stroke()
  }

  // Center knot
  ctx.beginPath()
  ctx.arc(0, 0, Math.max(1.1, r * 0.42), 0, Math.PI * 2)
  ctx.fill()

  ctx.restore()
}

function drawOvalLeaf(ctx, s, hue, o) {
  ctx.beginPath()
  ctx.moveTo(0, -s * 0.7)
  ctx.bezierCurveTo(s * 0.58, -s * 0.4, s * 0.58, s * 0.28, 0, s * 0.72)
  ctx.bezierCurveTo(-s * 0.58, s * 0.28, -s * 0.58, -s * 0.4, 0, -s * 0.7)
  ctx.closePath()
  ctx.fillStyle = `hsla(${hue}, 72%, 40%, ${o})`
  ctx.fill()

  // Specular lobe
  ctx.beginPath()
  ctx.moveTo(-s * 0.05, -s * 0.45)
  ctx.bezierCurveTo(s * 0.22, -s * 0.3, s * 0.25, s * 0.05, s * 0.02, s * 0.28)
  ctx.bezierCurveTo(s * 0.08, s * 0.02, s * 0.06, -s * 0.22, -s * 0.05, -s * 0.45)
  ctx.fillStyle = `hsla(${hue}, 68%, 54%, ${o * 0.4})`
  ctx.fill()

  ctx.strokeStyle = `hsla(${hue}, 50%, 26%, ${o * 0.6})`
  ctx.lineWidth = Math.max(0.6, s * 0.045)
  ctx.lineCap = 'round'
  // Midrib
  ctx.beginPath()
  ctx.moveTo(0, -s * 0.55)
  ctx.quadraticCurveTo(s * 0.02, 0, 0, s * 0.58)
  ctx.stroke()
  // Side veins
  for (const side of [-1, 1]) {
    ctx.beginPath()
    ctx.moveTo(0, -s * 0.2)
    ctx.quadraticCurveTo(side * s * 0.22, -s * 0.05, side * s * 0.38, s * 0.08)
    ctx.moveTo(0, s * 0.12)
    ctx.quadraticCurveTo(side * s * 0.2, s * 0.22, side * s * 0.34, s * 0.36)
    ctx.stroke()
  }
  // Stem
  ctx.beginPath()
  ctx.moveTo(0, s * 0.68)
  ctx.lineTo(0, s * 0.92)
  ctx.strokeStyle = `hsla(${hue + 8}, 42%, 28%, ${o * 0.75})`
  ctx.lineWidth = Math.max(0.85, s * 0.07)
  ctx.stroke()
}

function drawMapleLeaf(ctx, s, hue, o) {
  ctx.beginPath()
  ctx.moveTo(0, s * 0.55)
  // Right lower lobe
  ctx.bezierCurveTo(s * 0.35, s * 0.45, s * 0.55, s * 0.15, s * 0.48, -s * 0.05)
  ctx.bezierCurveTo(s * 0.72, -s * 0.05, s * 0.7, -s * 0.35, s * 0.42, -s * 0.32)
  // Right upper / tip
  ctx.bezierCurveTo(s * 0.38, -s * 0.55, s * 0.18, -s * 0.7, 0, -s * 0.78)
  // Left upper
  ctx.bezierCurveTo(-s * 0.18, -s * 0.7, -s * 0.38, -s * 0.55, -s * 0.42, -s * 0.32)
  ctx.bezierCurveTo(-s * 0.7, -s * 0.35, -s * 0.72, -s * 0.05, -s * 0.48, -s * 0.05)
  // Left lower
  ctx.bezierCurveTo(-s * 0.55, s * 0.15, -s * 0.35, s * 0.45, 0, s * 0.55)
  ctx.closePath()
  ctx.fillStyle = `hsla(${hue}, 74%, 38%, ${o})`
  ctx.fill()

  ctx.beginPath()
  ctx.moveTo(0, -s * 0.15)
  ctx.bezierCurveTo(s * 0.2, -s * 0.25, s * 0.22, -s * 0.45, 0.02, -s * 0.62)
  ctx.bezierCurveTo(-s * 0.05, -s * 0.4, -s * 0.08, -s * 0.22, 0, -s * 0.15)
  ctx.fillStyle = `hsla(${hue}, 65%, 52%, ${o * 0.35})`
  ctx.fill()

  ctx.strokeStyle = `hsla(${hue}, 48%, 24%, ${o * 0.55})`
  ctx.lineWidth = Math.max(0.55, s * 0.04)
  ctx.lineCap = 'round'
  ctx.beginPath()
  ctx.moveTo(0, -s * 0.65)
  ctx.lineTo(0, s * 0.48)
  ctx.moveTo(0, -s * 0.15)
  ctx.lineTo(s * 0.32, -s * 0.28)
  ctx.moveTo(0, -s * 0.15)
  ctx.lineTo(-s * 0.32, -s * 0.28)
  ctx.moveTo(0, s * 0.1)
  ctx.lineTo(s * 0.28, s * 0.22)
  ctx.moveTo(0, s * 0.1)
  ctx.lineTo(-s * 0.28, s * 0.22)
  ctx.stroke()

  ctx.beginPath()
  ctx.moveTo(0, s * 0.5)
  ctx.lineTo(0, s * 0.78)
  ctx.strokeStyle = `hsla(${hue + 6}, 40%, 26%, ${o * 0.7})`
  ctx.lineWidth = Math.max(0.8, s * 0.065)
  ctx.stroke()
}

function drawLeaf(ctx, p) {
  ctx.save()
  ctx.translate(p.x, p.y)
  ctx.rotate(p.rot)
  if (p.kind === 'maple') drawMapleLeaf(ctx, p.s, p.hue, p.o)
  else drawOvalLeaf(ctx, p.s, p.hue, p.o)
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
    // Avoid desynchronized: it can leave an opaque backing store that muddies
    // light text on dark bands (cabin-cta / footer) under the fixed overlay.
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
      if (reduced) return Math.max(3, Math.floor((COUNTS[theme] || 10) / 4))
      if (narrow) return MOBILE_COUNTS[theme] || 7
      return COUNTS[theme] || 10
    }

    const resize = () => {
      narrow = isNarrowViewport()
      w = window.innerWidth
      h = window.innerHeight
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
      // ~30fps — detailed shapes stay affordable
      if (t % 2 === 0) {
        rafRef.current = window.requestAnimationFrame(tick)
        return
      }

      ctx.clearRect(0, 0, w, h)

      if (theme === 'christmas') {
        for (const p of particles) {
          p.wobble += p.wobbleSpeed
          p.spin += p.wobbleSpeed * 0.35
          p.y += p.vy
          p.x += p.vx + Math.sin(p.wobble) * 0.35
          if (p.y > h + 12) {
            p.y = -12
            p.x = rand(0, w)
          }
          if (p.x < -12) p.x = w + 12
          if (p.x > w + 12) p.x = -12
          drawSnowflake(ctx, p)
        }
      } else {
        for (const p of particles) {
          p.y += p.vy
          p.x += p.vx + Math.sin(t * 0.02 + p.rot) * 0.4
          p.rot += p.vr
          if (p.y > h + 28 || p.x < -40) {
            p.y = rand(-50, -12)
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
