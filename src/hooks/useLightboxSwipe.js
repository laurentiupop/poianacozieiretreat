import { useCallback, useRef } from 'react'

const SWIPE_MIN_PX = 48
const SWIPE_MAX_VERTICAL_RATIO = 0.75

/**
 * Horizontal swipe / drag handlers for lightbox photo navigation.
 * Swipe left → next, swipe right → previous.
 * Also suppresses the click that usually follows a touch swipe.
 */
export function useLightboxSwipe({ enabled, onNext, onPrev }) {
  const startRef = useRef(null)
  const swipedRef = useRef(false)

  const onTouchStart = useCallback(
    (e) => {
      if (!enabled) return
      const touch = e.changedTouches?.[0]
      if (!touch) return
      swipedRef.current = false
      startRef.current = {
        x: touch.clientX,
        y: touch.clientY,
        id: touch.identifier,
      }
    },
    [enabled],
  )

  const onTouchEnd = useCallback(
    (e) => {
      if (!enabled || !startRef.current) return
      const start = startRef.current
      startRef.current = null
      const touch =
        Array.from(e.changedTouches || []).find((t) => t.identifier === start.id) ||
        e.changedTouches?.[0]
      if (!touch) return

      const dx = touch.clientX - start.x
      const dy = touch.clientY - start.y
      if (Math.abs(dx) < SWIPE_MIN_PX) return
      if (Math.abs(dy) > Math.abs(dx) * SWIPE_MAX_VERTICAL_RATIO) return

      swipedRef.current = true
      e.stopPropagation()
      if (dx < 0) onNext?.()
      else onPrev?.()
    },
    [enabled, onNext, onPrev],
  )

  const onTouchCancel = useCallback(() => {
    startRef.current = null
  }, [])

  const onClickCapture = useCallback((e) => {
    if (!swipedRef.current) return
    swipedRef.current = false
    e.preventDefault()
    e.stopPropagation()
  }, [])

  if (!enabled) return {}

  return {
    onTouchStart,
    onTouchEnd,
    onTouchCancel,
    onClickCapture,
  }
}
