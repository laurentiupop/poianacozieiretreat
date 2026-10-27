import { useEffect, useRef } from 'react'

const COUNTS = {
  christmas: 28,
  autumn: 18,
  easter: 10,
  summer: 1,
}

function rand(min, max) {
  return min + Math.random() * (max - min)
}

function makeParticle(theme, w, h) {
  if (theme === 'christmas') {
    return {
      x: rand(0, w),
      y: rand(-h * 0.2, h),
      r: rand(1.2, 3.4),
      vy: rand(0.25, 0.85),
      vx: rand(-0.25, 0.25),
      o: rand(0.25, 0.55),
      wobble: rand(0, Math.PI * 2),
      wobbleSpeed: rand(0.01, 0.03),
    }
  }
  if (theme === 'autumn') {
    return {
      x: rand(0, w),
      y: rand(-h * 0.15, h),
      s: rand(7, 14),
      vy: rand(0.35, 1.05),
      vx: rand(-0.9, -0.15),
      rot: rand(0, Math.PI * 2),
      vr: rand(-0.03, 0.03),
      hue: rand(18, 42),
      o: rand(0.28, 0.5),
    }
  }
  if (theme === 'easter') {
    const kind = Math.random() > 0.55 ? 'egg' : 'bunny'
    return {
      kind,
      x: rand(0, w),
      y: rand(h * 0.55, h * 0.92),
      s: kind === 'egg' ? rand(10, 16) : rand(14, 20),
      bob: rand(0, Math.PI * 2),
      bobSpeed: rand(0.008, 0.018),
      o: rand(0.22, 0.4),
      hue: rand(320, 360),
      drift: rand(-0.08, 0.08),
    }
  }
  return {
    x: w - rand(48, 110),
    y: rand(36, 90),
    pulse: rand(0, Math.PI * 2),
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
  ctx.fillStyle = `hsla(${p.hue}, 65%, 48%, ${p.o})`
  ctx.fill()
  ctx.restore()
}

function drawEgg(ctx, p, t) {
  const y = p.y + Math.sin(t + p.bob) * 4
  ctx.save()
  ctx.translate(p.x, y)
  ctx.globalAlpha = p.o
  ctx.beginPath()
  ctx.ellipse(0, 0, p.s * 0.42, p.s * 0.58, 0, 0, Math.PI * 2)
  ctx.fillStyle = `hsl(${p.hue}, 55%, 72%)`
  ctx.fill()
  ctx.beginPath()
  ctx.ellipse(0, -p.s * 0.08, p.s * 0.28, p.s * 0.12, 0, 0, Math.PI * 2)
  ctx.fillStyle = `hsla(${(p.hue + 40) % 360}, 60%, 62%, 0.85)`
  ctx.fill()
  ctx.restore()
}

function drawBunny(ctx, p, t) {
  const y = p.y + Math.sin(t + p.bob) * 3
  ctx.save()
  ctx.translate(p.x, y)
  ctx.globalAlpha = p.o
  ctx.fillStyle = 'rgba(250, 246, 240, 0.95)'
  // ears
  ctx.beginPath()
  ctx.ellipse(-p.s * 0.22, -p.s * 0.55, p.s * 0.12, p.s * 0.32, -0.2, 0, Math.PI * 2)
  ctx.ellipse(p.s * 0.22, -p.s * 0.55, p.s * 0.12, p.s * 0.32, 0.2, 0, Math.PI * 2)
  ctx.fill()
  // head
  ctx.beginPath()
  ctx.arc(0, -p.s * 0.12, p.s * 0.32, 0, Math.PI * 2)
  ctx.fill()
  // body
  ctx.beginPath()
  ctx.ellipse(0, p.s * 0.28, p.s * 0.34, p.s * 0.3, 0, 0, Math.PI * 2)
  ctx.fill()
  ctx.fillStyle = 'rgba(40, 36, 32, 0.55)'
  ctx.beginPath()
  ctx.arc(-p.s * 0.1, -p.s * 0.14, 1.2, 0, Math.PI * 2)
  ctx.arc(p.s * 0.1, -p.s * 0.14, 1.2, 0, Math.PI * 2)
  ctx.fill()
  ctx.restore()
}

function drawSun(ctx, p, t) {
  const pulse = 0.85 + Math.sin(t * 0.9 + p.pulse) * 0.08
  const r = 22 * pulse
  ctx.save()
  ctx.translate(p.x, p.y)
  ctx.globalAlpha = 0.35
  const grad = ctx.createRadialGradient(0, 0, 2, 0, 0, r * 2.4)
  grad.addColorStop(0, 'rgba(255, 220, 120, 0.85)')
  grad.addColorStop(0.45, 'rgba(255, 190, 70, 0.35)')
  grad.addColorStop(1, 'rgba(255, 180, 60, 0)')
  ctx.fillStyle = grad
  ctx.beginPath()
  ctx.arc(0, 0, r * 2.4, 0, Math.PI * 2)
  ctx.fill()
  ctx.globalAlpha = 0.55
  ctx.fillStyle = 'rgba(255, 214, 100, 0.9)'
  ctx.beginPath()
  ctx.arc(0, 0, r * 0.55, 0, Math.PI * 2)
  ctx.fill()
  ctx.restore()
}

export default function SeasonalAtmosphere({ theme }) {
  const canvasRef = useRef(null)
  const rafRef = useRef(0)

  useEffect(() => {
    if (!theme || !COUNTS[theme]) return undefined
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
      // Static soft frame once
      ctx.clearRect(0, 0, w, h)
      for (const p of particles) {
        if (theme === 'christmas') drawSnowflake(ctx, p)
        else if (theme === 'autumn') drawLeaf(ctx, p)
        else if (theme === 'easter') {
          if (p.kind === 'egg') drawEgg(ctx, p, 0)
          else drawBunny(ctx, p, 0)
        } else if (theme === 'summer') drawSun(ctx, p, 0)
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
          p.x += p.vx + Math.sin(p.wobble) * 0.35
          if (p.y > h + 8) {
            p.y = -8
            p.x = rand(0, w)
          }
          if (p.x < -8) p.x = w + 8
          if (p.x > w + 8) p.x = -8
          drawSnowflake(ctx, p)
        }
      } else if (theme === 'autumn') {
        for (const p of particles) {
          p.y += p.vy
          p.x += p.vx + Math.sin(t * 0.02 + p.rot) * 0.4
          p.rot += p.vr
          if (p.y > h + 20 || p.x < -30) {
            p.y = rand(-40, -10)
            p.x = rand(w * 0.2, w + 40)
          }
          drawLeaf(ctx, p)
        }
      } else if (theme === 'easter') {
        for (const p of particles) {
          p.x += p.drift
          if (p.x < -20) p.x = w + 20
          if (p.x > w + 20) p.x = -20
          if (p.kind === 'egg') drawEgg(ctx, p, t * 0.04)
          else drawBunny(ctx, p, t * 0.04)
        }
      } else if (theme === 'summer') {
        drawSun(ctx, particles[0], t * 0.03)
      }

      rafRef.current = window.requestAnimationFrame(tick)
    }

    rafRef.current = window.requestAnimationFrame(tick)

    return () => {
      window.cancelAnimationFrame(rafRef.current)
      window.removeEventListener('resize', resize)
    }
  }, [theme])

  if (!theme) return null

  return (
    <canvas
      ref={canvasRef}
      className={`seasonal-fx seasonal-fx--${theme}`}
      aria-hidden="true"
    />
  )
}
