import { useEffect, useRef, useState } from 'react'

export function useInView({ threshold = 0.2, once = true, rootMargin = '0px 0px -8% 0px' } = {}) {
  const ref = useRef(null)
  const [visible, setVisible] = useState(false)

  useEffect(() => {
    const node = ref.current
    if (!node || typeof IntersectionObserver === 'undefined') {
      setVisible(true)
      return undefined
    }

    // Fallback: if observer never fires (some mobile browsers), show content
    const fallback = window.setTimeout(() => setVisible(true), 1200)

    const observer = new IntersectionObserver(
      ([entry]) => {
        if (entry.isIntersecting) {
          setVisible(true)
          window.clearTimeout(fallback)
          if (once) observer.disconnect()
        } else if (!once) {
          setVisible(false)
        }
      },
      { threshold, rootMargin },
    )

    observer.observe(node)
    // Already on screen at mount (common for short viewports)
    const rect = node.getBoundingClientRect()
    if (rect.top < window.innerHeight && rect.bottom > 0) {
      setVisible(true)
      window.clearTimeout(fallback)
      if (once) observer.disconnect()
    }

    return () => {
      window.clearTimeout(fallback)
      observer.disconnect()
    }
  }, [threshold, once, rootMargin])

  return [ref, visible]
}
