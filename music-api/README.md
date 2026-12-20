# Trackfinder

A responsive song-search website backed by the official YouTube Data API v3. Search by song or artist to see video thumbnails, titles, channel names, and links to YouTube. Use **Load more results** to request additional pages.

If no API key is configured, the site provides a direct YouTube search link instead. This fallback does not display result cards inside the site; YouTube does not provide a reliable, supported keyless API for that.

## Requirements

- PHP 8.1+ with the cURL and mbstring extensions enabled
- A YouTube Data API v3 key with the YouTube Data API enabled in Google Cloud

## Configure and run with WAMP

1. Set `YOUTUBE_API_KEY` in the environment inherited by Apache, then restart Apache. For example, add this to the Apache configuration:

   ```apache
   SetEnv YOUTUBE_API_KEY "your-api-key"
   ```

   Keep your real key private and do not put it in `app.js` or other browser-served files. Restrict the key to the YouTube Data API and, where possible, to your server.
2. Ensure PHP's `curl` and `mbstring` extensions are enabled.
3. Open `http://localhost/music-api/`.

The browser calls `api/search.php`; the PHP endpoint keeps the API key on the server. YouTube returns results in pages (up to 50 per API request) and applies its own ranking, availability, and quota limits, so no client can guarantee every matching video.

## Handling higher traffic

The PHP endpoint caches each normalized query/page for 10 minutes in the system temporary directory. Concurrent identical requests wait for the same cache entry instead of each calling YouTube. Cache hits remain available for the cache lifetime even if the API key is temporarily unavailable; unique searches and expired pages still use quota. Caching cannot eliminate quota use for many unique searches, so monitor usage in Google Cloud and consider serving static assets through a CDN. The keyless direct-search fallback sends users to YouTube and avoids backend API calls, but it does not return result data to this site.

## Deploy with Render or Railway

This project includes a Dockerfile for either platform:

1. Push the project to a Git repository and create a web service from it on Render or Railway. Both platforms can build from the included `Dockerfile`.
2. In the deployed service's environment-variable settings, add `YOUTUBE_API_KEY` with your YouTube Data API key as its value.
3. If a browser-based project will call this API, add `ALLOWED_ORIGINS` with each frontend's exact origin, comma-separated (include this site's origin too if its browser UI will call the endpoint). For example: `https://music.example.com,https://app.example.com`. Do not include URL paths or a trailing slash. Requests from origins not on this list are rejected.
4. Deploy or redeploy the service. The container listens on the port provided by the platform.

Do not add the real API key to the Dockerfile, repository, or browser code. The search cache is stored in the container's temporary directory; it may be cleared when the service restarts, and separate replicas do not share it. Use a shared cache such as Redis if deploying multiple replicas.

The endpoint supports `GET` and browser CORS preflight `OPTIONS`. CORS is not authentication: it restricts browser origins but does not stop scripts or server-to-server callers from reaching a public endpoint. Do not expose the YouTube API key to clients; for private server-to-server use, add authentication and rate limiting before making the endpoint public.

### Call the API from another browser project

Replace the URL with your deployed API service URL. Add your frontend's origin to `ALLOWED_ORIGINS` in the API service settings.

```js
const response = await fetch(
  `https://your-api-service.example.com/api/search.php?q=${encodeURIComponent("song name")}`
);
const data = await response.json();
if (!response.ok) throw new Error(data.error);
console.log(data.items);
```

For another results page, pass the returned `nextPageToken` as the `pageToken` query parameter. The YouTube API key stays on the API server; never add it to this browser request.
