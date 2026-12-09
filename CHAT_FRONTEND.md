# Frontend chat integration

Subscribe to `chat.{slug}` with Laravel Echo and Pusher JS:

```js
Echo.channel(`chat.${channelSlug}`)
  .listen('.message.sent', (payload) => {
    // payload: id, nickname, message, channel_slug, created_at
  })
  .listen('.message.deleted', (payload) => {
    // payload: id, channel_slug
  });
```

The public channel is non-private, and chat payloads never include IP addresses.
