import https from 'node:https'
import { revalidatePath, revalidateTag } from 'next/cache'
import { NextRequest, NextResponse } from 'next/server'

const REVALIDATE_SECRET = process.env.REVALIDATE_SECRET
const ORIGIN_IP = process.env.ORIGIN_IP || "176.9.86.61"
const REVALIDATION_POLL_ATTEMPTS = 10
const REVALIDATION_POLL_INTERVAL_MS = 500

function normalizeTags(value: unknown): string[] {
  if (typeof value === 'string') return value.length > 0 ? [value] : []
  if (!Array.isArray(value)) return []
  return value.filter((tag): tag is string => typeof tag === 'string' && tag.length > 0)
}

function normalizePaths(value: unknown): string[] {
  if (typeof value === 'string') {
    return value.startsWith('/') && !value.startsWith('//') && !value.includes('\\') ? [value] : []
  }
  if (!Array.isArray(value)) return []
  return value.filter((path): path is string =>
    typeof path === 'string' && path.startsWith('/') && !path.startsWith('//') && !path.includes('\\')
  )
}

/**
 * Connects directly to the DirectAdmin origin IP over HTTPS while sending
 * the proper TLS SNI (servername) and HTTP Host header so Apache/Passenger
 * routes the request to your Next.js app instead of the default server vhost.
 */
function requestOriginPath(
  originIp: string,
  host: string,
  pathWithSearch: string
): Promise<{ statusCode: number; cacheStatus: string | null }> {
  return new Promise((resolve, reject) => {
    const req = https.request(
      {
        hostname: originIp,
        port: 443,
        path: pathWithSearch,
        method: 'GET',
        servername: host, // Required for Apache/DirectAdmin SSL virtual host routing
        headers: {
          Host: host,
          'Cache-Control': 'no-cache',
          'User-Agent': 'NextJS-Origin-Warmer',
        },
        timeout: 10000,
      },
      (res) => {
        const statusCode = res.statusCode ?? 500
        const rawCacheHeader = res.headers['x-nextjs-cache']
        const cacheStatus = Array.isArray(rawCacheHeader) ? rawCacheHeader[0] : (rawCacheHeader ?? null)

        // Drain the response body so the socket closes cleanly
        res.resume()
        res.on('end', () => {
          if (statusCode >= 500) {
            reject(new Error(`Origin returned HTTP ${statusCode} for ${pathWithSearch}`))
          } else {
            resolve({ statusCode, cacheStatus })
          }
        })
      }
    )

    req.on('timeout', () => {
      req.destroy(new Error(`Origin request timed out for ${pathWithSearch}`))
    })
    req.on('error', reject)
    req.end()
  })
}

async function waitForFreshPage(originIp: string, host: string, pathWithSearch: string): Promise<void> {
  let { statusCode, cacheStatus } = await requestOriginPath(originIp, host, pathWithSearch)

  // If the page is now a 404 (e.g., an oldSlug that was renamed), no regeneration is needed
  if (statusCode === 404) return

  // Ensure it actually hit Next.js and not DirectAdmin's default Apache page
  if (statusCode >= 300 && statusCode < 400) {
    throw new Error(`Unexpected redirect (${statusCode}) from origin for ${pathWithSearch}`)
  }

  for (let attempt = 0; cacheStatus === 'STALE' && attempt < REVALIDATION_POLL_ATTEMPTS; attempt++) {
    await new Promise((resolve) => setTimeout(resolve, REVALIDATION_POLL_INTERVAL_MS))
    const nextRes = await requestOriginPath(originIp, host, pathWithSearch)
    statusCode = nextRes.statusCode
    cacheStatus = nextRes.cacheStatus
    if (statusCode === 404) return
  }

  if (cacheStatus === 'STALE') {
    throw new Error(`Next.js did not finish regenerating ${pathWithSearch} in time`)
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
    ...channelSlugs.map((slug) => `/channels/${slug}`),
  ]))
  const tags = Array.from(new Set([
    ...normalizeTags((body as { tags?: unknown }).tags),
    ...normalizeTags((body as { tag?: unknown }).tag),
    ...channelSlugs.map((slug) => `channel:${slug}`),
  ]))

  if (paths.length === 0 && tags.length === 0) {
    return NextResponse.json({ message: 'No paths or tags provided' }, { status: 400 })
  }

  tags.forEach((tag) => revalidateTag(tag, 'max'))
  paths.forEach((path) => revalidatePath(path))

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

  if (!zoneId || !apiToken || !siteUrl || !ORIGIN_IP) {
    return NextResponse.json(
      {
        revalidated: true,
        paths,
        tags,
        cloudflarePurged: false,
        error: 'CF_ZONE_ID, CF_API_TOKEN, ORIGIN_IP, and NEXT_PUBLIC_SITE_URL must be configured',
      },
      { status: 500 }
    )
  }

  try {
    const publicOrigin = new URL(siteUrl)
    if (publicOrigin.protocol !== 'https:' && publicOrigin.protocol !== 'http:') {
      throw new Error('Site URL must use HTTP or HTTPS')
    }

    const host = publicOrigin.host
    const publicUrls = paths.map((path) => new URL(path, publicOrigin))

    // 1. Warm all paths in parallel against DirectAdmin's origin IP
    await Promise.all(
      publicUrls.map((publicUrl) => {
        if (publicUrl.origin !== publicOrigin.origin) {
          throw new Error(`Invalid revalidation path: ${publicUrl.pathname}`)
        }
        return waitForFreshPage(ORIGIN_IP, host, `${publicUrl.pathname}${publicUrl.search}`)
      })
    )

    // 2. Purge Cloudflare cache (Cloudflare accepts up to 30 URLs per request)
    const cloudflareResponse = await fetch(
      `https://api.cloudflare.com/client/v4/zones/${encodeURIComponent(zoneId)}/purge_cache`,
      {
        method: 'POST',
        headers: {
          Authorization: `Bearer ${apiToken}`,
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          files: publicUrls.map((url) => url.toString()),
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

      return NextResponse.json(
        {
          revalidated: true,
          paths,
          tags,
          cloudflarePurged: false,
          error,
        },
        { status: 502 }
      )
    }

    return NextResponse.json({
      revalidated: true,
      paths,
      tags,
      cloudflarePurged: true,
    })
  } catch (error) {
    return NextResponse.json(
      {
        revalidated: true,
        paths,
        tags,
        cloudflarePurged: false,
        error: error instanceof Error ? error.message : 'Failed to regenerate pages before purging Cloudflare',
      },
      { status: 502 }
    )
  }
}
