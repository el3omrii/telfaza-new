'use client'

import { FormEvent, useCallback, useEffect, useRef, useState } from 'react'
import Pusher from 'pusher-js'
import { getChatMessages, sendChatMessage } from '@/lib/api'

interface ChatMessage {
  id: number | string
  nickname: string
  message: string
  channel_slug: string
  created_at: string
  country_code?: string | null
}

type ConnectionState = 'Connecting…' | 'Reconnecting…' | 'Connected'

const NICKNAME_KEY = 'telfaza_chat_nickname'
const MAX_MESSAGES = 200
const MAX_MESSAGE_LENGTH = 500
const EMOJIS = [
  '😀', '😂', '😍', '🥰', '😎', '🤩',
  '👍', '👏', '🙌', '🔥', '❤️', '⚽',
  '🎉', '🎊', '🏆', '💯', '🙏', '😊',
]
const NICKNAME_COLORS = [
  'text-lime-400',
  'text-cyan-400',
  'text-sky-400',
  'text-violet-400',
  'text-fuchsia-400',
  'text-pink-400',
  'text-orange-400',
  'text-amber-400',
  'text-emerald-400',
  'text-red-400',
]

function nicknameColor(nickname: string) {
  let hash = 0
  for (let index = 0; index < nickname.length; index += 1) {
    hash = ((hash << 5) - hash + nickname.charCodeAt(index)) | 0
  }
  return NICKNAME_COLORS[Math.abs(hash) % NICKNAME_COLORS.length]
}

function formatTime(createdAt: string) {
  const date = new Date(createdAt)
  if (Number.isNaN(date.getTime())) return ''

  return date.toLocaleTimeString(undefined, {
    hour: '2-digit',
    minute: '2-digit',
    hour12: false,
  })
}

function mergeMessages(current: ChatMessage[], incoming: ChatMessage[]) {
  const seen = new Set(current.map((item) => String(item.id)))
  const next = [...current]
  for (const item of incoming) {
    const key = String(item.id)
    if (!seen.has(key)) {
      seen.add(key)
      next.push(item)
    }
  }
  return next.slice(-MAX_MESSAGES)
}

export default function LiveChat({ channelSlug }: { channelSlug: string }) {
  const [messages, setMessages] = useState<ChatMessage[]>([])
  const [historyLoading, setHistoryLoading] = useState(true)
  const [historyError, setHistoryError] = useState(false)
  const [historyRetry, setHistoryRetry] = useState(0)
  const [nickname, setNickname] = useState('')
  const [nicknameDraft, setNicknameDraft] = useState('')
  const [editingNickname, setEditingNickname] = useState(false)
  const [draft, setDraft] = useState('')
  const [sendError, setSendError] = useState('')
  const [sending, setSending] = useState(false)
  const [connectionState, setConnectionState] = useState<ConnectionState>('Connecting…')
  const [showNewMessages, setShowNewMessages] = useState(false)
  const [collapsed, setCollapsed] = useState(false)
  const [emojiPickerOpen, setEmojiPickerOpen] = useState(false)
  const listRef = useRef<HTMLDivElement>(null)
  const messageInputRef = useRef<HTMLInputElement>(null)
  const atBottomRef = useRef(true)

  const scrollToBottom = useCallback(() => {
    const list = listRef.current
    if (!list) return
    list.scrollTop = list.scrollHeight
    atBottomRef.current = true
    setShowNewMessages(false)
  }, [])

  useEffect(() => {
    const stored = window.localStorage.getItem(NICKNAME_KEY)?.trim() || ''
    setNickname(stored)
    setNicknameDraft(stored)
  }, [])

  useEffect(() => {
    let cancelled = false

    async function loadHistory() {
      setHistoryLoading(true)
      setHistoryError(false)
      try {
        const data = await getChatMessages(channelSlug)
        if (!cancelled) {
          setMessages(mergeMessages([], Array.isArray(data) ? data : []).slice(-MAX_MESSAGES))
          setHistoryLoading(false)
          requestAnimationFrame(() => scrollToBottom())
        }
      } catch {
        if (!cancelled) {
          setHistoryError(true)
          setHistoryLoading(false)
        }
      }
    }

    void loadHistory()
    return () => {
      cancelled = true
    }
  }, [channelSlug, historyRetry, scrollToBottom])

  useEffect(() => {
    const pusher = new Pusher(process.env.NEXT_PUBLIC_PUSHER_KEY!, {
      wsHost: process.env.NEXT_PUBLIC_PUSHER_HOST,
      wsPort: parseInt(process.env.NEXT_PUBLIC_PUSHER_PORT || '6001', 10),
      cluster: process.env.NEXT_PUBLIC_PUSHER_CLUSTER!,
      enabledTransports: ['ws', 'wss'],
    })
    const channel = pusher.subscribe(`chat.${channelSlug}`)

    const handleState = (state: { previous: string; current: string }) => {
      if (state.current === 'connected') setConnectionState('Connected')
      else if (state.current === 'connecting') setConnectionState('Connecting…')
      else setConnectionState('Reconnecting…')
    }

    pusher.connection.bind('state_change', handleState)
    channel.bind('pusher:subscription_succeeded', () => setConnectionState('Connected'))
    channel.bind('pusher:subscription_error', () => setConnectionState('Reconnecting…'))
    channel.bind('message.sent', (payload: ChatMessage) => {
      if (payload.channel_slug !== channelSlug) return
      setMessages((current) => mergeMessages(current, [payload]))
      if (atBottomRef.current) requestAnimationFrame(() => scrollToBottom())
      else setShowNewMessages(true)
    })
    channel.bind('message.deleted', (payload: { id: number | string; channel_slug: string }) => {
      if (payload.channel_slug !== channelSlug) return
      setMessages((current) =>
        current.filter((item) => String(item.id) !== String(payload.id)).slice(-MAX_MESSAGES)
      )
    })

    return () => {
      pusher.connection.unbind('state_change', handleState)
      pusher.unsubscribe(`chat.${channelSlug}`)
      pusher.disconnect()
    }
  }, [channelSlug, scrollToBottom])

  const saveNickname = (event: FormEvent) => {
    event.preventDefault()
    const next = nicknameDraft.trim()
    if (!next) return
    window.localStorage.setItem(NICKNAME_KEY, next)
    setNickname(next)
    setEditingNickname(false)
  }

  const insertEmoji = (emoji: string) => {
    const input = messageInputRef.current
    const codePoints = Array.from(draft)
    const utf16ToCodePointIndex = (position: number) => {
      let utf16Length = 0
      for (let index = 0; index < codePoints.length; index += 1) {
        if (utf16Length >= position) return index
        utf16Length += codePoints[index].length
      }
      return codePoints.length
    }
    const startIndex = utf16ToCodePointIndex(input?.selectionStart ?? draft.length)
    const endIndex = utf16ToCodePointIndex(input?.selectionEnd ?? draft.length)
    const nextCodePoints = [
      ...codePoints.slice(0, startIndex),
      ...Array.from(emoji),
      ...codePoints.slice(endIndex),
    ]
    const limited = nextCodePoints.slice(0, MAX_MESSAGE_LENGTH).join('')
    setDraft(limited)
    setSendError('')
    setEmojiPickerOpen(false)

    requestAnimationFrame(() => {
      const position = Array.from(limited)
        .slice(0, startIndex + Array.from(emoji).length)
        .reduce((total, character) => total + character.length, 0)
      input?.focus()
      input?.setSelectionRange(position, position)
    })
  }

  const sendMessage = async (event: FormEvent) => {
    event.preventDefault()
    setSendError('')
    const message = draft.trim()
    if (!nickname) {
      setEditingNickname(true)
      setSendError('Choose a nickname first')
      return
    }
    if (!message) return
    if (Array.from(message).length > MAX_MESSAGE_LENGTH) {
      setSendError(`Message must be ${MAX_MESSAGE_LENGTH} characters or fewer`)
      return
    }

    setSending(true)
    try {
      const response = await sendChatMessage(channelSlug, { nickname, message })
      if (response.status === 429) {
        setSendError("You're sending too fast — wait a moment")
        return
      }
      if (response.status === 403) {
        setSendError('You are banned from this chat')
        return
      }
      if (response.status === 422) {
        const data = await response.json().catch(() => null) as
          | { message?: string; errors?: Record<string, string[]> }
          | null
        const validation = data?.errors
          ? Object.values(data.errors).flat()[0]
          : data?.message
        setSendError(validation || 'The message could not be sent')
        return
      }
      if (!response.ok) throw new Error(`API ${response.status}`)
      setDraft('')
      atBottomRef.current = true
    } catch {
      setSendError('Could not send your message. Please try again.')
    } finally {
      setSending(false)
    }
  }

  const handleScroll = () => {
    const list = listRef.current
    if (!list) return
    const bottom = list.scrollHeight - list.scrollTop - list.clientHeight < 40
    atBottomRef.current = bottom
    if (bottom) setShowNewMessages(false)
  }

  return (
    <section className="relative flex h-[520px] min-h-0 flex-col border-y border-white/[0.07] bg-zinc-950 lg:h-full lg:border-y-0 lg:border-l">
      <header className="flex h-12 shrink-0 items-center justify-between border-b border-white/[0.07] px-3">
        <button
          type="button"
          className="flex items-center gap-2 text-sm font-bold text-zinc-100"
          onClick={() => setCollapsed((value) => !value)}
          aria-expanded={!collapsed}
        >
          <span>Live chat</span>
          <span className="text-zinc-600 lg:hidden">{collapsed ? '+' : '−'}</span>
        </button>
        <span className={`text-[11px] ${connectionState === 'Connected' ? 'text-zinc-500' : 'text-amber-400'}`}>
          {connectionState}
        </span>
      </header>

      {!collapsed && (
        <>
          <div className="shrink-0 border-b border-white/[0.07] bg-zinc-900/70 px-3 py-2 text-center text-xs font-medium text-zinc-300">
            Welcome, be respectful 🙏
          </div>
          <div
            ref={listRef}
            onScroll={handleScroll}
            className="chat-scrollbar min-h-0 flex-1 overflow-y-auto px-3 py-2 text-sm"
            aria-live="polite"
          >
            {historyLoading ? (
              <p className="py-6 text-center text-xs text-zinc-500">Loading messages…</p>
            ) : historyError ? (
              <div className="flex h-full items-center justify-center text-center">
                <div>
                  <p className="text-sm text-zinc-400">Couldn’t load the chat.</p>
                  <button
                    type="button"
                    onClick={() => setHistoryRetry((value) => value + 1)}
                    className="mt-3 rounded-md border border-white/10 px-3 py-1.5 text-xs text-zinc-200 hover:bg-zinc-800"
                  >
                    Retry
                  </button>
                </div>
              </div>
            ) : messages.length === 0 ? (
              <p className="py-6 text-center text-xs text-zinc-500">No messages yet.</p>
            ) : (
              <div className="space-y-2">
                {messages.map((item) => {
                  const countryCode = item.country_code
                  const hasFlag = Boolean(
                    countryCode &&
                    /^[A-Za-z]{2}$/.test(countryCode) &&
                    !['XX', 'T1'].includes(countryCode.toUpperCase())
                  )
                  const time = formatTime(item.created_at)

                  return (
                    <div key={String(item.id)} className="break-words leading-5 text-zinc-300">
                      {time && (
                        <span
                          className="mr-1.5 text-[10px] text-zinc-500"
                          title={new Date(item.created_at).toLocaleString()}
                        >
                          {time}
                        </span>
                      )}
                      {hasFlag && countryCode && (
                        <img
                          src={`https://flagcdn.com/w40/${countryCode.toLowerCase()}.png`}
                          width={16}
                          height={12}
                          className="mr-1.5 inline-block rounded-[2px] align-[-1px]"
                          alt={countryCode}
                          title={countryCode}
                          loading="lazy"
                        />
                      )}
                      <span className={`mr-1.5 font-semibold ${nicknameColor(item.nickname)}`}>
                        {item.nickname}
                      </span>
                      <span>{item.message}</span>
                    </div>
                  )
                })}
              </div>
            )}
          </div>

          {showNewMessages && (
            <button
              type="button"
              onClick={scrollToBottom}
              className="absolute bottom-[104px] left-1/2 -translate-x-1/2 rounded-full border border-white/10 bg-zinc-800 px-3 py-1.5 text-xs font-medium text-white shadow-lg"
            >
              New messages ↓
            </button>
          )}

          <div className="shrink-0 border-t border-white/[0.07] p-2.5">
            {!nickname || editingNickname ? (
              <form onSubmit={saveNickname} className="flex gap-2">
                <input
                  value={nicknameDraft}
                  onChange={(event) => setNicknameDraft(event.target.value.slice(0, 30))}
                  maxLength={30}
                  placeholder="Choose a nickname"
                  className="min-w-0 flex-1 rounded-md border border-white/10 bg-zinc-900 px-2.5 py-2 text-sm text-white outline-none placeholder:text-zinc-600 focus:border-lime-400/50"
                />
                <button
                  type="submit"
                  disabled={!nicknameDraft.trim()}
                  className="rounded-md bg-lime-400 px-3 text-xs font-bold text-zinc-950 disabled:opacity-40"
                >
                  Save
                </button>
              </form>
            ) : (
              <>
                <button
                  type="button"
                  onClick={() => {
                    setNicknameDraft(nickname)
                    setEditingNickname(true)
                  }}
                  className="mb-1.5 text-[11px] text-zinc-500 hover:text-zinc-300"
                >
                  Chatting as <span className="text-zinc-300">{nickname}</span> · Change
                </button>
                <form onSubmit={sendMessage} className="flex gap-2">
                  <div className="relative">
                    <button
                      type="button"
                      onClick={() => setEmojiPickerOpen((open) => !open)}
                      className="flex h-full min-w-9 items-center justify-center rounded-md border border-white/10 bg-zinc-900 px-2 text-base text-zinc-300 hover:border-white/20"
                      aria-label="Choose emoji"
                      aria-expanded={emojiPickerOpen}
                    >
                      ☺
                    </button>
                    {emojiPickerOpen && (
                      <div
                        className="absolute bottom-full left-0 mb-2 grid w-[220px] grid-cols-6 gap-1 rounded-lg border border-white/10 bg-zinc-900 p-2 shadow-xl"
                        role="dialog"
                        aria-label="Emoji picker"
                      >
                        {EMOJIS.map((emoji) => (
                          <button
                            key={emoji}
                            type="button"
                            onClick={() => insertEmoji(emoji)}
                            className="flex h-8 items-center justify-center rounded text-lg hover:bg-zinc-800"
                            aria-label={`Insert ${emoji}`}
                          >
                            {emoji}
                          </button>
                        ))}
                      </div>
                    )}
                  </div>
                  <input
                    ref={messageInputRef}
                    value={draft}
                    onChange={(event) => setDraft(Array.from(event.target.value).slice(0, MAX_MESSAGE_LENGTH).join(''))}
                    placeholder="Write a message"
                    className="min-w-0 flex-1 rounded-md border border-white/10 bg-zinc-900 px-2.5 py-2 text-sm text-white outline-none placeholder:text-zinc-600 focus:border-lime-400/50"
                  />
                  <button
                    type="submit"
                    disabled={sending || !draft.trim()}
                    className="rounded-md bg-lime-400 px-3 text-xs font-bold text-zinc-950 disabled:opacity-40"
                  >
                    Send
                  </button>
                </form>
              </>
            )}
            {sendError && (
              <p className="mt-1.5 text-[11px] text-red-400" role="alert">
                {sendError}
              </p>
            )}
          </div>
        </>
      )}
    </section>
  )
}
