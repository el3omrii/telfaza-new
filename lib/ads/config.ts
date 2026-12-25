// Paste the ad network's snippet into `code` for the matching size; empty code = slot renders nothing.
export type AdVariant = {
  minWidth: number
  width: number
  height: number
  code: string
}

export type AdSlotConfig = {
  id: string
  variants: AdVariant[]
}

export const ADS_ENABLED = process.env.NEXT_PUBLIC_ADS_ENABLED === 'true'

export const AD_SLOTS: Record<string, AdSlotConfig> = {
  sidebar: {
    id: 'sidebar',
    variants: [
      {
        minWidth: 1024,
        width: 300,
        height: 250,
        code: `<script data-cfasync="false">
  if (typeof atAsyncOptions !== 'object') var atAsyncOptions = [];
  atAsyncOptions.push({
    key: 'ecc77b4484c8ab903edff935e74be1b4',
    format: 'js',
    async: true,
    container: 'atContainer-ecc77b4484c8ab903edff935e74be1b4',
    params: {},
  });
  var script = document.createElement('script');
  script.type = 'text/javascript';
  script.async = true;
  script.src = 'https://czernik.org/22/ecc77b4484c8ab903edff935e74be1b4';
  script.fetchPriority = 'high';
  script.setAttribute('data-cfasync', 'false');
  document.getElementsByTagName('head')[0].appendChild(script);
</script>

<div id="atContainer-ecc77b4484c8ab903edff935e74be1b4"></div>`,
      },
    ],
  },
  'below-player': {
    id: 'below-player',
    variants: [
      {
        minWidth: 1280,
        width: 728,
        height: 90,
        code: `<script data-cfasync="false">
  if (typeof atAsyncOptions !== 'object') var atAsyncOptions = [];
  atAsyncOptions.push({
    key: '1cb18de9c82be142b15cda64a0ae6e67',
    format: 'js',
    async: true,
    container: 'atContainer-1cb18de9c82be142b15cda64a0ae6e67',
    params: {},
  });
  var script = document.createElement('script');
  script.type = 'text/javascript';
  script.async = true;
  script.src = 'https://czernik.org/22/1cb18de9c82be142b15cda64a0ae6e67';
  script.fetchPriority = 'high';
  script.setAttribute('data-cfasync', 'false');
  document.getElementsByTagName('head')[0].appendChild(script);
</script>

<div id="atContainer-1cb18de9c82be142b15cda64a0ae6e67"></div>`,
      },
      {
        minWidth: 768,
        width: 468,
        height: 60,
        code: `<script data-cfasync="false">
  if (typeof atAsyncOptions !== 'object') var atAsyncOptions = [];
  atAsyncOptions.push({
    key: 'cd048d2e0699dd6a65d48f0dfc4be2bd',
    format: 'js',
    async: true,
    container: 'atContainer-cd048d2e0699dd6a65d48f0dfc4be2bd',
    params: {},
  });
  var script = document.createElement('script');
  script.type = 'text/javascript';
  script.async = true;
  script.src = 'https://czernik.org/22/cd048d2e0699dd6a65d48f0dfc4be2bd';
  script.fetchPriority = 'high';
  script.setAttribute('data-cfasync', 'false');
  document.getElementsByTagName('head')[0].appendChild(script);
</script>

<div id="atContainer-cd048d2e0699dd6a65d48f0dfc4be2bd"></div>`,
      },
      { minWidth: 0, width: 300, height: 250, code: `<script data-cfasync="false">
  if (typeof atAsyncOptions !== 'object') var atAsyncOptions = [];
  atAsyncOptions.push({
    key: 'ecc77b4484c8ab903edff935e74be1b4',
    format: 'js',
    async: true,
    container: 'atContainer-ecc77b4484c8ab903edff935e74be1b4',
    params: {},
  });
  var script = document.createElement('script');
  script.type = 'text/javascript';
  script.async = true;
  script.src = 'https://czernik.org/22/ecc77b4484c8ab903edff935e74be1b4';
  script.fetchPriority = 'high';
  script.setAttribute('data-cfasync', 'false');
  document.getElementsByTagName('head')[0].appendChild(script);
</script>

<div id="atContainer-ecc77b4484c8ab903edff935e74be1b4"></div>` },
    ],
  },
  'in-description': {
    id: 'in-description',
    variants: [
      {
        minWidth: 0,
        width: 0,
        height: 0,
        code: `<div id="container-3b2215364e256392813973c6e3a49dd7"></div>
<script async fetchpriority="high" data-cfasync="false" src="https://czernik.org/21/3b2215364e256392813973c6e3a49dd7"></script>`,
      },
    ],
  },
}
