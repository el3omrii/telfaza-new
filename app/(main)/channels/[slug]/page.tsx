import type { Metadata } from 'next'
import Image from 'next/image'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { getChannel, getChannels, getRelatedChannels, storageUrl } from '@/lib/api'
import ClientChannelPlayer from '@/components/channel/ClientChannelPlayer'
import { RelatedChannelsSlider } from '@/components/channel/RelatedChannelsSlider'
import ChannelActionButtons from '@/components/channel/ChannelActionButtons'
import LiveViewerCount from '@/components/channel/LiveViewerCount'
import ClientChannelChat from '@/components/channel/ClientChannelChat'
import ChannelSidebarTabs from '@/components/channel/ChannelSidebarTabs'
import AdSlot from '@/components/ads/AdSlot'
import { fmtViews } from '@/lib/utils'
import { buildMetadata, generateVideoSchema } from '@/lib/seo'
import ReactMarkDown from "react-markdown"
import rehypeRaw from "rehype-raw"

interface Props {
  params: { slug: string }
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { slug } = await params
  try {
    const ch = await getChannel(slug)
    return buildMetadata({
      title: `Watch ${ch.name} Live Streaming Online`,
      description: ch.metadescription ?? `Watch ${ch.name} live on ${process.env.NEXT_PUBLIC_APP_NAME}.`,
      path: `/channels/${ch.slug}`,
      imageUrl : ch.image
    })
  } catch {
    return buildMetadata({
      title: 'Channel not found',
      description: 'The requested channel could not be found.',
      path: '/channels',
    })
  }
}

/*export async function generateStaticParams() {
  const { data } = await getChannels({ per_page: 200 })
  return data.map((c) => ({ slug: c.slug }))
}*/

export default async function ChannelDetailPage({ params }: Props) {
  const { slug } = await params
  let channel
  try {
    channel = await getChannel(slug)
  } catch {
    notFound()
  }
  // Top watched channels
  const topwatched = await getChannels({ per_page: 6, sort: 'views' })
        .then(r => r.data.filter(c => c.id !== channel.id).slice(0, 5))

  const related = await getRelatedChannels(channel.slug)
  const logo = storageUrl(channel.logo)
  const flag = "https://flagcdn.com/"+channel.country?.flag.toLowerCase()+".svg"
  const descriptionBlocks = (channel.description ?? '').split(/\n\s*\n/)
  const hasRawHtmlBlock = descriptionBlocks.some((block) => block.trimStart().startsWith('<'))
  const canSplitDescription = descriptionBlocks.length > 2 && !hasRawHtmlBlock
  const Icon = {
    Eye: () => (
      <svg className="w-5 h-5" viewBox="0 0 24 24" stroke="currentColor"
        strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
          <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>
      </svg>
    ),
  };
  const embedUrl = `${process.env.NEXT_PUBLIC_APP_URL}/embed/${channel.slug}`
  const videoSchema = generateVideoSchema({
    name: channel.name,
    description: channel.metadescription ?? undefined,
    thumbnailUrl: storageUrl(channel.image) ?? undefined,
    embedUrl: embedUrl,
    uploadDate: channel.created_at,
    interactionCount: channel.views,
  })

  return (
    <main className="max-w-7xl w-full mx-auto mt-8 md:mt-16 px-6 md:px-12">
      <script
        type="application/ld+json"
        dangerouslySetInnerHTML={{ __html: JSON.stringify(videoSchema) }}
      />
      {/* ── Hero header ── */}
      <div className="border-b border-white/[0.07] bg-zinc-900 px-5 py-8">
        <div className="grid grid-cols-[auto_1fr] md:grid-cols-[auto_1fr_auto] items-start gap-2 md:gap-6">
          {/* Logo */}
          <div className="flex h-18 w-18 md:h-24 md:w-24 items-center justify-center overflow-hidden rounded-2xl border border-white/10 bg-zinc-800">
            {logo ? (
              // eslint-disable-next-line @next/next/no-img-element
              <Image src={logo} alt={channel.name} className="h-full w-full object-contain" width="96" height="96" />
            ) : (
              <span className="font-head text-xl font-black text-zinc-400">
                {channel.name.slice(0, 3).toUpperCase()}
              </span>
            )}
          </div>

          {/* Info */}
          <div>
            <h1 className="font-head mb-2 text-lg md:text-xl lg:text-3xl font-extrabold tracking-tight text-white">
              {channel.name} Live Streaming Online
            </h1>
            <div className="mb-3 flex flex-wrap gap-1.5">
              {channel.featured && (
                <Badge variant="accent">✦ Featured</Badge>
              )}
              {channel.quality && (
                <Badge variant="teal">{channel.quality}</Badge>
              )}
              {channel.country && (
                <Badge variant="muted">
                  {channel.country.name}
                </Badge>
              )}
              {channel.language && (
                <Badge variant="muted">{channel.language}</Badge>
              )}
            </div>
            
          </div>

          {/* Stats */}
          <div className="flex col-start-2 sm:col-start-auto items-end gap-3">
            <div className="text-right">
              <div className="flex justify-end items-center gap-2 font-head text-2xl font-bold text-lime-400">
                <Icon.Eye />
                <span>{fmtViews(channel.views)}</span>
              </div>
              <div className="flex items-center justify-end gap-1 text-xs text-zinc-500 text-nowrap">
                 total views
              </div>
            </div>
            <div className="text-right">
              <LiveViewerCount channelId={channel.id} initialCount={channel.active_viewers ?? 0} />
            </div>
          </div>
        </div>
      </div>

      {/* ── Main layout ── */}
      <div className="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_320px] lg:auto-rows-max">
        {/* Player */}
        <div className="order-1 border-r-0 border-white/[0.07] lg:col-start-1 lg:row-start-1 lg:border-r">
          <div className="aspect-video w-full bg-black">
            <ClientChannelPlayer channel={channel} />
          </div>
        </div>

        {/* Right column: display contents on mobile, spanning item on desktop */}
        <aside className="contents lg:col-start-2 lg:row-span-2 lg:block">
          {channel.chat_enabled && (
            <div className="order-2 lg:order-none lg:h-[490px]">
              <ClientChannelChat channelSlug={channel.slug} />
            </div>
          )}
            <div className="order-2 px-5 py-6 lg:order-none">
              <ChannelSidebarTabs related={related} topWatched={topwatched} />
            </div>
            <div className="hidden lg:block sticky top-20 px-5 pb-6">
              <AdSlot slotId="sidebar" />
            </div>
          
        </aside>

        {/* Channel meta */}
        <div className="order-3 border-r-0 border-white/[0.07] lg:col-start-1 lg:row-start-2 lg:border-r">
          <ChannelActionButtons channelId={channel.id} channelName={channel.name} slug={channel.slug} />
          <AdSlot slotId="below-player" className="my-6" />
          {/* Description */}
          {channel.description && (
            <>
              {canSplitDescription ? (
                <>
                  <div className="prose prose-invert max-w-none text-sm md:text-base font-light leading-relaxed text-zinc-400">
                    <ReactMarkDown rehypePlugins={[rehypeRaw]}>
                      {descriptionBlocks.slice(0, 2).join('\n\n')}
                    </ReactMarkDown>
                  </div>
                  <AdSlot slotId="in-description" className="my-6" />
                  <div className="prose prose-invert max-w-none text-sm md:text-base font-light leading-relaxed text-zinc-400">
                    <ReactMarkDown rehypePlugins={[rehypeRaw]}>
                      {descriptionBlocks.slice(2).join('\n\n')}
                    </ReactMarkDown>
                  </div>
                </>
              ) : (
                <>
                  <div className="prose prose-invert max-w-none text-sm md:text-base font-light leading-relaxed text-zinc-400">
                    <ReactMarkDown rehypePlugins={[rehypeRaw]}>{channel.description}</ReactMarkDown>
                  </div>
                  <AdSlot slotId="in-description" className="my-6" />
                </>
              )}
            </>
            )}
          {/* Categories & Tags */}
          <div className="flex flex-col lg:flex-row space-y-5 py-6 gap-6">
            {channel.categories && channel.categories.length > 0 && (
              <div>
                <p className="mb-2 text-[11px] uppercase tracking-widest text-zinc-500">
                  Categories
                </p>
                <div className="flex flex-wrap gap-2">
                  {channel.categories.map(cat => (
                    <Link
                      key={cat.id}
                      href={`/categories/${cat.slug}`}
                      className="rounded-lg border px-3 py-1.5 text-xs transition-all hover:opacity-80"
                      style={{
                        background: `${cat.color}18`,
                        color: cat.color,
                        borderColor: `${cat.color}40`,
                      }}
                    >
                      {cat.name}
                    </Link>
                  ))}
                </div>
              </div>
            )}
            <div>
                <p className="mb-2 text-[11px] uppercase tracking-widest text-zinc-500">
                  Language
                </p>
                    <Link
                      href=""
                      className="rounded-lg border border-gray-500 px-3 py-1.5 text-zinc-400 text-xs transition-all hover:opacity-80"
                    >
                      {channel.language}
                  </Link>
              </div>

            <div>
                <p className="mb-2 text-[11px] uppercase tracking-widest text-zinc-500">
                  Country
                </p>
                <div className="flex">
                    <Link
                      href={`/countries/${channel.country?.slug}`}
                      className="flex flex-row gap-2 items-center text-zinc-400 text-xs transition-all hover:opacity-80"
                    >
                      <img src={flag} alt={channel.country?.name} width="24" height="24" className="rounded-md w-6 h-6" />
                      <span className="rounded-lg border border-gray-500 bg-zinc-900 px-3 py-1.5">{channel.country?.name}</span>
                    </Link>
                </div>
              </div>
              </div>
              <div className="space-y-5">
            {channel.tags && channel.tags.length > 0 && (
              <div>
                <p className="mb-2 text-[11px] uppercase tracking-widest text-zinc-500">Tags</p>
                <div className="flex flex-wrap gap-2">
                  {channel.tags.map(tag => (
                    <Link
                      key={tag.id}
                      href={`/tags/${tag.slug}`}
                      className="rounded-full border border-white/[0.07] bg-zinc-900 px-3 py-1 text-xs text-zinc-400 transition-all hover:border-teal-400/30 hover:text-teal-400"
                    >
                      #{tag.name}
                    </Link>
                  ))}
                </div>
              </div>
            )}
            {related.length > 0 && (
              <div className="py-2 max-w-sm sm:max-w-xl md:max-w-2xl lg:max-w-4xl overflow-x-hidden">
                <h3 className="text-lg my-8">Related Channels</h3>
                <RelatedChannelsSlider channels={related} />
              </div>
            )}
          </div>
        </div>
      </div>
    </main>
  )
}

// ── Badge helper ──
function Badge({
  variant,
  children,
}: {
  variant: 'accent' | 'teal' | 'muted'
  children: React.ReactNode
}) {
  const cls = {
    accent: 'bg-lime-400/10 text-lime-400 border-lime-400/20',
    teal:   'bg-teal-400/10 text-teal-400 border-teal-400/20',
    muted:  'bg-zinc-800 text-zinc-400 border-white/[0.07]',
  }[variant]

  return (
    <span className={`rounded border px-2 py-0.5 text-[10px] font-medium ${cls}`}>
      {children}
    </span>
  )
}
