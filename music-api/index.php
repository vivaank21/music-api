<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0d0e12">
    <title>Trackfinder — Find music on YouTube</title>
    <link rel="stylesheet" href="styles.css">
    <script src="app.js" defer></script>
</head>
<body>
    <main class="page-shell">
        <header class="topbar">
            <a class="brand" href="./" aria-label="Trackfinder home">
                <span class="brand-mark" aria-hidden="true">♫</span>
                <span>trackfinder</span>
            </a>
            <span class="topbar-note"><span class="status-dot"></span> YouTube music search</span>
        </header>

        <section class="hero" aria-labelledby="page-title">
            <p class="eyebrow"><span class="eyebrow-line"></span> YOUR NEXT LISTEN STARTS HERE</p>
            <h1 id="page-title">Find the song.<br><span>Feel the moment.</span></h1>
            <p class="hero-copy">Search YouTube for songs, artists, live versions, and more.</p>

            <form class="search-form" id="search-form" role="search">
                <label class="sr-only" for="song-query">Song or artist name</label>
                <span class="search-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none">
                        <circle cx="10.8" cy="10.8" r="6.8"></circle>
                        <path d="m16 16 4.2 4.2"></path>
                    </svg>
                </span>
                <input id="song-query" name="q" type="search" placeholder="Try “Midnight City” or “M83”" autocomplete="off" maxlength="100" required>
                <button class="search-button" type="submit">
                    <span>Search</span>
                    <span aria-hidden="true">↗</span>
                </button>
            </form>
            <p class="search-hint">Search by song title, artist, or both</p>
        </section>

        <section class="results-section" aria-labelledby="results-heading" aria-live="polite">
            <div class="results-heading-row">
                <div>
                    <p class="section-kicker" id="results-kicker">READY WHEN YOU ARE</p>
                    <h2 id="results-heading">What are you listening for?</h2>
                </div>
                <span class="result-count" id="result-count" hidden></span>
            </div>

            <div class="message-panel" id="message-panel">
                <span class="message-icon" aria-hidden="true">♫</span>
                <p>Your search results will show up here.</p>
                <a class="fallback-link" id="fallback-link" hidden target="_blank" rel="noopener noreferrer">Open YouTube search <span aria-hidden="true">↗</span></a>
            </div>
            <div class="results-grid" id="results-grid"></div>
            <button class="load-more" id="load-more" type="button" hidden>Load more results <span aria-hidden="true">↓</span></button>
        </section>

        <footer class="footer">
            <span>Made for music discovery</span>
            <span>Results provided by YouTube</span>
        </footer>
    </main>
</body>
</html>
