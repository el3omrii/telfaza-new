'use client'

import dynamic from 'next/dynamic'

const LiveChat = dynamic(() => import('./LiveChat'), {
  ssr: false,
  loading: () => (
    <div className="h-[520px] border-y border-white/[0.07] bg-zinc-950 lg:h-full lg:border-y-0 lg:border-l" />
  ),
})

export default function ClientChannelChat({ channelSlug }: { channelSlug: string }) {
  return <LiveChat channelSlug={channelSlug} />
}
