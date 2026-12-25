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
        code: `<script>
  atOptions = {
    'key' : 'ecc77b4484c8ab903edff935e74be1b4',
    'format' : 'iframe',
    'height' : 250,
    'width' : 300,
    'params' : {}
  };
</script>
<script data-cfasync="false" src="https://czernik.org/22/ecc77b4484c8ab903edff935e74be1b4"></script>`,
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
        code: `<script>
  atOptions = {
    'key' : '1cb18de9c82be142b15cda64a0ae6e67',
    'format' : 'iframe',
    'height' : 90,
    'width' : 728,
    'params' : {}
  };
</script>
<script data-cfasync="false" src="https://czernik.org/22/1cb18de9c82be142b15cda64a0ae6e67"></script>`,
      },
      {
        minWidth: 768,
        width: 468,
        height: 60,
        code: `<script>
  atOptions = {
    'key' : 'cd048d2e0699dd6a65d48f0dfc4be2bd',
    'format' : 'iframe',
    'height' : 60,
    'width' : 468,
    'params' : {}
  };
</script>
<script data-cfasync="false" src="https://czernik.org/22/cd048d2e0699dd6a65d48f0dfc4be2bd"></script>`,
      },
      { minWidth: 0, width: 300, height: 250, code: `<script>
  atOptions = {
    'key' : 'ecc77b4484c8ab903edff935e74be1b4',
    'format' : 'iframe',
    'height' : 250,
    'width' : 300,
    'params' : {}
  };
</script>
<script data-cfasync="false" src="https://czernik.org/22/ecc77b4484c8ab903edff935e74be1b4"></script>` },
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
