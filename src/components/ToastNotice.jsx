import { useEffect } from 'react'
import { createPortal } from 'react-dom'

const DISMISS_MS = 7000

export default function ToastNotice({ notice, onClose }) {
  useEffect(() => {
    if (!notice) return undefined
    const id = window.setTimeout(() => onClose?.(), DISMISS_MS)
    return () => window.clearTimeout(id)
  }, [notice, onClose])

  if (!notice || typeof document === 'undefined') return null

  const kind = notice.type === 'success' ? 'success' : 'error'

  return createPortal(
    <div className="toast-stack" aria-live="polite" aria-relevant="additions">
      <div
        className={`toast-notice toast-notice--${kind}`}
        role={kind === 'error' ? 'alert' : 'status'}
      >
        <span className="toast-notice__bar" aria-hidden="true" />
        <p className="toast-notice__text">{notice.text}</p>
        <button
          type="button"
          className="toast-notice__close"
          onClick={() => onClose?.()}
          aria-label="Close"
        >
          ×
        </button>
      </div>
    </div>,
    document.body,
  )
}
