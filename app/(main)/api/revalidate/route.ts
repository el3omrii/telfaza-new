import { revalidatePath, revalidateTag } from 'next/cache'
import { NextRequest, NextResponse } from 'next/server'

const REVALIDATE_SECRET = process.env.REVALIDATE_SECRET
const REVALIDATION_POLL_ATTEMPTS = 10
const REVALIDATION_POLL_INTERVAL_MS = 500

function normalizeTags(value: unknown): string[] {
  if (typeof value === 'string') return [value]
  if (!Array.isArray(value)) return []
  return value.filter((tag): tag is string => typeof tag === 'string' && tag.length > 0)
}

function normalizePaths(value: unknown): string[] {
  if (typeof value === 'string') return [value]
  if (!Array.isArray(value)) return []
  return value.filter((path): path is string =>
    typeof path === 'string' && path.startsWith('/') && !path.startsWith('//') && !path.includes('\\')
  )
}

async function requestOriginPath(url: URL, host: string): Promise<string | null> {
  const response = await fetch(url, {
    cache: 'no-store',
    headers: { host },
    redirect: 'manual',
  })
  const cacheStatus = response.headers.get('x-nextjs-cache')
  await response.body?.cancel()

  if (response.status >= 500) {
    throw new Error(`Origin returned HTTP ${response.status} for ${url.pathname}`)
  }

  return cacheStatus
}

async function waitForFreshPage(url: URL, host: string): Promise<void> {
  let cacheStatus = await requestOriginPath(url, host)

  for (let attempt = 0; cacheStatus === 'STALE' && attempt < REVALIDATION_POLL_ATTEMPTS; attempt++) {
    await new Promise(resolve => setTimeout(resolve, REVALIDATION_POLL_INTERVAL_MS))
    cacheStatus = await requestOriginPath(url, host)
  }

  if (cacheStatus === 'STALE') {
    throw new Error(`Next.js did not finish regenerating ${url.pathname} in time`)
  }
}

export async function POST(request: NextRequest) {
  if (REVALIDATE_SECRET) {
    const providedSecret = request.headers.get('x-revalidate-secret') ?? request.nextUrl.searchParams.get('secret')
    if (providedSecret !== REVALIDATE_SECRET) {
      return NextResponse.json({ message: 'Unauthorized' }, { status: 401 })
    }
  }

  const body = await request.json().catch(() => ({}))
  const channelSlugs = Array.from(new Set([
    ...normalizeTags((body as { channelSlugs?: unknown }).channelSlugs),
    ...normalizeTags((body as { oldSlug?: unknown }).oldSlug),
    ...normalizeTags((body as { newSlug?: unknown }).newSlug),
  ]))
  const paths = Array.from(new Set([
    ...normalizePaths((body as { paths?: unknown }).paths),
    ...channelSlugs.map(slug => `/channels/${slug}`),
  ]))
  const tags = Array.from(new Set([
    ...normalizeTags((body as { tags?: unknown }).tags),
    ...normalizeTags((body as { tag?: unknown }).tag),
    ...channelSlugs.map(slug => `channel:${slug}`),
  ]))

  if (paths.length === 0 && tags.length === 0) {
    return NextResponse.json({ message: 'No paths or tags provided' }, { status: 400 })
  }

  tags.forEach(tag => revalidateTag(tag, 'max'))
  paths.forEach(path => revalidatePath(path))

  if (paths.length === 0) {
    return NextResponse.json({
      revalidated: true,
      paths,
      tags,
      cloudflarePurged: false,
      message: 'No paths provided; Cloudflare URLs could not be determined',
    })
  }

  const zoneId = process.env.CF_ZONE_ID
  const apiToken = process.env.CF_API_TOKEN
  const siteUrl = process.env.NEXT_PUBLIC_SITE_URL ?? process.env.NEXT_PUBLIC_APP_URL

  if (!zoneId || !apiToken || !siteUrl) {
    return NextResponse.json({
      revalidated: true,
      paths,
      tags,
      cloudflarePurged: false,
      error: 'CF_ZONE_ID, CF_API_TOKEN, and NEXT_PUBLIC_SITE_URL (or NEXT_PUBLIC_APP_URL) must be configured',
    }, { status: 500 })
  }

  try {
    const publicOrigin = new URL(siteUrl)
    if (publicOrigin.protocol !== 'https:' && publicOrigin.protocol !== 'http:') {
      throw new Error('Site URL must use HTTP or HTTPS')
    }
    //direct admin public ip
    const localOrigin = new URL('http://176.9.86.61')
    const host = publicOrigin.host
    const publicUrls = paths.map(path => new URL(path, publicOrigin))

    for (const publicUrl of publicUrls) {
      if (publicUrl.origin !== publicOrigin.origin) {
        throw new Error(`Invalid revalidation path: ${publicUrl.pathname}`)
      }

      const localUrl = new URL(`${publicUrl.pathname}${publicUrl.search}`, localOrigin)
      await waitForFreshPage(localUrl, host)
    }

    const cloudflareResponse = await fetch(
      `https://api.cloudflare.com/client/v4/zones/${encodeURIComponent(zoneId)}/purge_cache`,
      {
        method: 'POST',
        headers: {
          Authorization: `Bearer ${apiToken}`,
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          files: publicUrls.map(url => url.toString()),
        }),
      }
    )
    const cloudflareResult: unknown = await cloudflareResponse.json().catch(() => null)
    const cloudflareSucceeded =
      typeof cloudflareResult === 'object' &&
      cloudflareResult !== null &&
      'success' in cloudflareResult &&
      cloudflareResult.success === true

    if (!cloudflareResponse.ok || !cloudflareSucceeded) {
      const error =
        typeof cloudflareResult === 'object' &&
        cloudflareResult !== null &&
        'errors' in cloudflareResult
          ? cloudflareResult.errors
          : `Cloudflare purge failed with HTTP ${cloudflareResponse.status}`
      return NextResponse.json({
        revalidated: true,
        paths,
        tags,
        cloudflarePurged: false,
        error,
      }, { status: 502 })
    }

    return NextResponse.json({
      revalidated: true,
      paths,
      tags,
      cloudflarePurged: true,
    })
  } catch (error) {
    return NextResponse.json({
      revalidated: true,
      paths,
      tags,
      cloudflarePurged: false,
      error: error instanceof Error ? error.message : 'Failed to regenerate pages before purging Cloudflare',
    }, { status: 502 })
  }
}
