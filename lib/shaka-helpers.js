let p2pModulePromise = null;

async function getP2PModule() {
  if (!p2pModulePromise) {
    p2pModulePromise = import('@swarmcloud/shaka');
  }

  return p2pModulePromise;
}

export const RequestType = {
  MANIFEST: 0,
  SEGMENT: 1,
  LICENSE: 2,
};

export async function createP2PEngine({ shaka, player, channelId }) {
  const { default: P2PEngineShaka } = await getP2PModule();
  if (!P2PEngineShaka.isSupported()) return null;

  const token = process.env.NEXT_PUBLIC_SWARMCLOUD_TOKEN;
  const p2pConfig = token
    ? { token, channelId: `telfazalive-${channelId}` }
    : {};

  return new P2PEngineShaka(player, p2pConfig, shaka);
}

export function shouldRetrySource(errorDetail) {
  if (!errorDetail || typeof errorDetail.code === 'undefined') {
    return false;
  }

  const isGeoBlocked = errorDetail.code === 1002 && errorDetail.data?.[1] === 403;
  const isRestricted = errorDetail.code === 4000;
  const isCritical = errorDetail.severity === 2;

  return isGeoBlocked || isRestricted || isCritical;
}

export function buildShakaConfig({ link, drm, clearkeys }) {
  const clearKeys = drm && clearkeys ? clearkeys : {};
  const config = {
    drm: {
      clearKeys,
    },
  };

  if (link?.includes('/hls2/')) {
    config.manifest = {
      retryParameters: { maxAttempts: 5, baseDelay: 2000 },
    };
  }

  return config;
}

export function getUniqueRenditions(tracks) {
  const byHeight = new Map();

  for (const track of tracks) {
    if (!track.height) continue;

    const previousTrack = byHeight.get(track.height);
    if (!previousTrack || (track.bandwidth ?? 0) > (previousTrack.bandwidth ?? 0)) {
      byHeight.set(track.height, track);
    }
  }

  return [...byHeight.values()]
    .sort((a, b) => b.height - a.height)
    .map((track) => ({ id: String(track.id), height: track.height }));
}

const signedUrlCache = new Map();
const STREAM_ORIGIN = process.env.HLS_STREAM_ORIGIN || 'https://stream.telfazalive.com';

async function requestSignedStream(uri) {
  return fetch('/api/hls/sign', {
    method: 'POST',
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ uri }),
  });
}

function parseStreamUrl(url) {
  if (typeof url === 'string') return url;
  if (url && typeof url.url === 'string') return url.url;
  return null;
}

export function getSignedUrlExpiry(url, fallbackSeconds = 1800) {
  const resolvedUrl = parseStreamUrl(url);
  if (!resolvedUrl) return null;

  try {
    const exp = Number(new URL(resolvedUrl).searchParams.get('exp'));
    if (Number.isFinite(exp) && exp > 0) return exp;
  } catch {
    // Fall through to the default expiry below.
  }

  return Math.floor(Date.now() / 1000) + fallbackSeconds;
}

export async function resolveStreamUrl(link, options = {}) {
  if (!link || !link.includes(STREAM_ORIGIN)) return link;

  const uri = new URL(link).pathname;
  if (!uri) return link;

  if (!options.force && /[?&](sig|exp)=/.test(link)) return link;

  const now = Math.floor(Date.now() / 1000);
  const cached = signedUrlCache.get(uri);
  if (!options.force && cached && cached.exp - now > 60) return cached.url;

  const res = await requestSignedStream(uri);
  if (!res.ok) throw new Error(`sign API failed: ${res.status}`);

  const result = await res.json();
  const url = parseStreamUrl(result);
  if (!url) throw new Error('sign API returned no stream URL');

  const exp =
    typeof result === 'object' && Number.isFinite(Number(result.exp))
      ? Number(result.exp)
      : getSignedUrlExpiry(url);
  signedUrlCache.set(uri, { url, exp });
  return url;
}

export function createStreamUrlRenewal({ originalLink, initialUrl }) {
  let timer = null;
  let currentUrl = parseStreamUrl(initialUrl) || initialUrl;
  let expiry = getSignedUrlExpiry(initialUrl);

  let entryPathname = null;
  try {
    entryPathname = new URL(originalLink).pathname;
  } catch {
    entryPathname = null;
  }

  const clear = () => {
    if (timer !== null) {
      clearTimeout(timer);
      timer = null;
    }
  };

  const rearm = (url) => {
    clear();
    currentUrl = parseStreamUrl(url) || url;
    expiry = getSignedUrlExpiry(url);

    const delay = Math.max(
      1000,
      expiry * 1000 - Date.now() - 5 * 60 * 1000
    );
    timer = setTimeout(refresh, delay);
  };

  const refresh = async () => {
    timer = null;
    try {
      const freshUrl = await resolveStreamUrl(originalLink, { force: true });
      rearm(freshUrl);
    } catch (error) {
      console.warn('Failed to renew signed stream URL; retrying in 60 seconds.', error);
      timer = setTimeout(refresh, 60 * 1000);
    }
  };

  const schedule = () => {
    clear();
    const delay = Math.max(
      1000,
      expiry * 1000 - Date.now() - 5 * 60 * 1000
    );
    timer = setTimeout(refresh, delay);
  };

  if (originalLink?.includes(STREAM_ORIGIN)) {
    schedule();
  }

  return {
    clear,
    rearm,
    getUrl: () => currentUrl,
    getExpiry: () => expiry,
    getEntryPathname: () => entryPathname,
  };
}

export function setupSnrtUrlFix(shakaPlayer) {
  let capturedToken = null;
  const TOKEN_PARAM = 'token';
  const networkingEngine = shakaPlayer.getNetworkingEngine();

  if (!networkingEngine) {
    throw new Error('Shaka networking engine is not available');
  }

  const responseFilter = (type, response) => {
    const originalUri = response.originalUri || '';

    if (!originalUri.includes('/snrt/')) return Promise.resolve();

    if (type === RequestType.MANIFEST) {
      const finalUrl = response.uri;
      if (!finalUrl) return Promise.resolve();

      try {
        const url = new URL(finalUrl);
        url.searchParams.get('token');
        url.searchParams.get('token_path');
        url.searchParams.get('expires');
        const match = finalUrl.match(new RegExp(`[?&]${TOKEN_PARAM}=(.+)`));
        capturedToken = match ? match[1] : null;
      } catch (error) {
        console.log(error);
      }

      if (capturedToken) {
        console.log('✅ Token captured:', capturedToken);
        shakaPlayer._debugToken = capturedToken;
      }
    }

    return Promise.resolve();
  };

  const requestFilter = (type, request) => {
    if (!capturedToken || capturedToken.trim() === '') return;
    if (type === RequestType.LICENSE || type === RequestType.SEGMENT) return;

    console.log('✏️  RequestFilter:', { type, uris: request.uris });

    request.uris.forEach((uri, index) => {
      if (uri.includes(`${TOKEN_PARAM}=`)) return;

      try {
        const url = new URL(uri);
        url.searchParams.set(TOKEN_PARAM, capturedToken);
        request.uris[index] = url.toString();
      } catch {
        const separator = uri.includes('?') ? '&' : '?';
        request.uris[index] = `${uri}${separator}${TOKEN_PARAM}=${capturedToken}`;
      }
    });
  };

  networkingEngine.registerResponseFilter(responseFilter);
  networkingEngine.registerRequestFilter(requestFilter);

  return () => {
    networkingEngine.unregisterResponseFilter(responseFilter);
    networkingEngine.unregisterRequestFilter(requestFilter);
  };
}

export async function destroyShakaPlayer(player, video) {
  video?.pause();

  try {
    if (player) await player.destroy();
  } finally {
    if (video) {
      video.removeAttribute('src');
      video.srcObject = null;
      video.load();
    }
  }
}

export function destroyP2PEngine(p2pEngineRef) {
  if (!p2pEngineRef.current) return;

  try {
    p2pEngineRef.current.destroy();
  } catch (error) {
    console.warn('Failed to destroy P2P engine', error);
  } finally {
    p2pEngineRef.current = null;
  }
}

export function attachAnalyticsTracking({ video, api, channel, link, setPlayEventSent }) {
  if (!api) return () => {};

  const handlePlay = () => {
    setPlayEventSent((previousValue) => {
      if (previousValue) return previousValue;

      if (typeof window.parent !== 'undefined' && window.parent.gtag) {
        window.parent.gtag('event', 'video_play', {
          channel_name: channel.name || 'unknown',
          channel_id: channel.id || 'unknown',
          source_url: link || 'unknown',
          video_title: channel.name || 'unknown',
          event_category: 'video',
          event_label: 'play',
        });
      }

      return true;
    });
  };

  const handleError = (event) => {
    const errorDetail = event?.detail ?? event;
    if (!errorDetail || typeof errorDetail.code === 'undefined') return;

    if (typeof window.parent !== 'undefined' && window.parent.gtag) {
      window.parent.gtag('event', 'video_error', {
        channel_name: channel.name || 'unknown',
        channel_id: channel.id || 'unknown',
        source_url: link || 'unknown',
        error_code: errorDetail.code,
        error_message: errorDetail.message || 'Unknown error',
        error_severity: errorDetail.severity || 'unknown',
        event_category: 'video',
        event_label: 'error',
      });
    }
  };

  video.addEventListener('play', handlePlay);
  api.addEventListener('error', handleError);

  return () => {
    video.removeEventListener('play', handlePlay);
    api.removeEventListener('error', handleError);
  };
}
