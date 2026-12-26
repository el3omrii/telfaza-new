# Frontend chat integration

Subscribe to `chat.{slug}` with Laravel Echo and Pusher JS:

```js
Echo.channel(`chat.${channelSlug}`)
  .listen('.message.sent', (payload) => {
    // payload: id, nickname, message, channel_slug, country_code, created_at
    const time = new Date(payload.created_at).toLocaleTimeString();
    const flagUrl = payload.country_code
      ? `https://flagcdn.com/w20/${payload.country_code.toLowerCase()}.png`
      : null;
  })
  .listen('.message.deleted', (payload) => {
    // payload: id, channel_slug
  });
```

Render the flag when `country_code` is present and show `created_at` in the user's
local time. The public channel is non-private, and chat payloads never include IP addresses.
