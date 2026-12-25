'use client'

import { useEffect, useRef, useState } from 'react'
import { AD_SLOTS, ADS_ENABLED, type AdVariant } from '@/lib/ads/config'

type AdSlotProps = {
  slotId: string
  className?: string
}

let adScriptQueue: Promise<void> = Promise.resolve()

function waitForScript(script: HTMLScriptElement, signal: AbortSignal) {
  return new Promise<void>((resolve) => {
    const finish = () => {
      window.clearTimeout(timeout)
      script.removeEventListener('load', finish)
      script.removeEventListener('error', finish)
      signal.removeEventListener('abort', finish)
      resolve()
    }

    const timeout = window.setTimeout(finish, 3000)
    script.addEventListener('load', finish, { once: true })
    script.addEventListener('error', finish, { once: true })
    signal.addEventListener('abort', finish, { once: true })
  })
}

async function appendAdScript(
  container: Node,
  sourceNode: HTMLScriptElement,
  signal: AbortSignal,
): Promise<void> {
  if (signal.aborted) return

  const script = document.createElement('script')
  const source = sourceNode.getAttribute('src')
  const type = sourceNode.getAttribute('type')
  const cfasync = sourceNode.getAttribute('data-cfasync')

  if (source !== null) script.setAttribute('src', source)
  if (type !== null) script.setAttribute('type', type)
  script.async = sourceNode.async
  if (cfasync !== null) script.setAttribute('data-cfasync', cfasync)
  script.textContent = sourceNode.textContent

  const loaded = source ? waitForScript(script, signal) : undefined
  container.appendChild(script)
  if (loaded) await loaded
}

function waitForAdFill(container: HTMLDivElement, signal: AbortSignal) {
  return new Promise<void>((resolve) => {
    const timers: { interval?: number; timeout?: number } = {}
    const finish = () => {
      if (timers.interval !== undefined) window.clearInterval(timers.interval)
      if (timers.timeout !== undefined) window.clearTimeout(timers.timeout)
      signal.removeEventListener('abort', finish)
      resolve()
    }
    const check = () => {
      if (container.querySelector('iframe, img')) finish()
    }

    if (signal.aborted) {
      resolve()
      return
    }

    timers.interval = window.setInterval(check, 200)
    timers.timeout = window.setTimeout(finish, 4000)
    signal.addEventListener('abort', finish, { once: true })
    check()
  })
}

function enqueueAdCode(
  container: HTMLDivElement,
  code: string,
  signal: AbortSignal,
) {
  const task = adScriptQueue.then(async () => {
    if (signal.aborted) return

    const parsed = new DOMParser().parseFromString(code, 'text/html')
    const scripts = Array.from(parsed.body.querySelectorAll('script'))
    scripts.forEach((script) => script.remove())

    container.append(...Array.from(parsed.body.childNodes))
    for (const script of scripts) {
      await appendAdScript(container, script, signal)
    }
    if (!signal.aborted) await waitForAdFill(container, signal)
  })
  adScriptQueue = task.then(() => undefined, () => undefined)
  return task
}

function AdBody({ variant }: { variant: AdVariant | null }) {
  const bodyRef = useRef<HTMLDivElement>(null)
  const [shouldLoad, setShouldLoad] = useState(false)

  useEffect(() => {
    const body = bodyRef.current
    if (!body || !variant?.code) return

    const observer = new IntersectionObserver(
      ([entry]) => {
        if (entry.isIntersecting) {
          setShouldLoad(true)
          observer.disconnect()
        }
      },
      { rootMargin: '400px' },
    )

    observer.observe(body)
    return () => observer.disconnect()
  }, [variant])

  useEffect(() => {
    const body = bodyRef.current
    if (!shouldLoad || !body || !variant?.code) return

    const controller = new AbortController()
    void enqueueAdCode(body, variant.code, controller.signal).catch((error: unknown) => {
      if (!controller.signal.aborted) {
        console.error('Failed to inject ad slot code:', error)
      }
    })

    return () => {
      controller.abort()
      body.replaceChildren()
    }
  }, [shouldLoad, variant])

  return (
    <div ref={bodyRef} data-ad-content />
  )
}

export default function AdSlot({ slotId, className }: AdSlotProps) {
  const slot = AD_SLOTS[slotId]
  const [variant, setVariant] = useState<AdVariant | null>(null)

  useEffect(() => {
    if (
      !ADS_ENABLED ||
      !slot ||
      slot.variants.every(({ code }) => code.length === 0)
    ) {
      return
    }

    let timeout: ReturnType<typeof setTimeout> | undefined
    const updateVariant = () => {
      const width = window.innerWidth
      const nextVariant = slot.variants.reduce<AdVariant | null>(
        (selected, candidate) =>
          candidate.minWidth <= width &&
          (!selected || candidate.minWidth > selected.minWidth)
            ? candidate
            : selected,
        null,
      )
      setVariant((current) => current === nextVariant ? current : nextVariant)
    }
    const scheduleUpdate = () => {
      if (timeout) clearTimeout(timeout)
      timeout = setTimeout(updateVariant, 300)
    }
    const mediaQueries = [...new Set(slot.variants.map(({ minWidth }) => minWidth))]
      .filter((minWidth) => minWidth > 0)
      .map((minWidth) => window.matchMedia(`(min-width: ${minWidth}px)`))

    updateVariant()
    mediaQueries.forEach((mediaQuery) =>
      mediaQuery.addEventListener('change', scheduleUpdate),
    )
    window.addEventListener('resize', scheduleUpdate)

    return () => {
      if (timeout) clearTimeout(timeout)
      mediaQueries.forEach((mediaQuery) =>
        mediaQuery.removeEventListener('change', scheduleUpdate),
      )
      window.removeEventListener('resize', scheduleUpdate)
    }
  }, [slot])

  const reservationStyles = slot && [...slot.variants]
    .sort((left, right) => left.minWidth - right.minWidth)
    .map((candidate) => {
      const responsive = candidate.width === 0
      const width = responsive ? '100%' : `${candidate.width}px`
      const heightRule = responsive
        ? 'min-height: 120px;'
        : `height: ${candidate.height}px;`
      return `
        @media (min-width: ${candidate.minWidth}px) {
          [data-ad-slot="${slot.id}"] {
            display: ${candidate.code ? 'block' : 'none'};
            width: ${width};
          }
          [data-ad-slot="${slot.id}"] [data-ad-content] {
            ${heightRule}
          }
        }
      `
    }).join('')

  if (
    !ADS_ENABLED ||
    !slot ||
    slot.variants.every(({ code }) => code.length === 0)
  ) {
    return null
  }

  return (
    <>
      <style>{`[data-ad-slot="${slot.id}"] { display: none; }${reservationStyles}`}</style>
      <div
        data-ad-slot={slot.id}
        className={className}
        style={{ maxWidth: '100%', marginInline: 'auto' }}
      >
        <div className="mb-1 text-center text-[10px] uppercase tracking-widest text-zinc-600">
          Advertisement
        </div>
        <AdBody
          key={`${slot.id}-${variant?.minWidth ?? 'unselected'}`}
          variant={variant}
        />
      </div>
    </>
  )
}
