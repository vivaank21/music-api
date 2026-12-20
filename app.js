const form = document.querySelector("#search-form");
const input = document.querySelector("#song-query");
const grid = document.querySelector("#results-grid");
const messagePanel = document.querySelector("#message-panel");
const messageText = messagePanel.querySelector("p");
const fallbackLink = document.querySelector("#fallback-link");
const heading = document.querySelector("#results-heading");
const kicker = document.querySelector("#results-kicker");
const resultCount = document.querySelector("#result-count");
const loadMoreButton = document.querySelector("#load-more");

let nextPageToken = null;
let currentQuery = "";
let isLoading = false;

function setLoading(loading) {
    isLoading = loading;
    form.querySelector("button").disabled = loading;
    loadMoreButton.disabled = loading;
    form.querySelector("button span:first-child").textContent = loading ? "Searching…" : "Search";
}

function showMessage(message, state = "empty", fallbackUrl = null) {
    messagePanel.hidden = false;
    messagePanel.className = `message-panel ${state}`;
    messageText.textContent = message;
    fallbackLink.hidden = !fallbackUrl;
    if (fallbackUrl) fallbackLink.href = fallbackUrl;
}

function createResultCard(item) {
    const card = document.createElement("article");
    card.className = "result-card";

    const link = document.createElement("a");
    link.className = "thumbnail-link";
    link.href = item.url;
    link.target = "_blank";
    link.rel = "noopener noreferrer";
    link.setAttribute("aria-label", `Watch ${item.title} on YouTube`);

    const image = document.createElement("img");
    image.className = "thumbnail";
    image.src = item.thumbnail;
    image.alt = "";
    image.loading = "lazy";
    image.referrerPolicy = "no-referrer";
    image.addEventListener("error", () => {
        image.hidden = true;
        link.classList.add("thumbnail-missing");
    }, { once: true });

    const playButton = document.createElement("span");
    playButton.className = "play-button";
    playButton.setAttribute("aria-hidden", "true");
    playButton.textContent = "▶";

    link.append(image, playButton);

    const details = document.createElement("div");
    details.className = "result-details";
    const title = document.createElement("h3");
    title.className = "result-title";
    title.textContent = item.title;
    const artist = document.createElement("p");
    artist.className = "result-artist";
    artist.textContent = item.artist;
    details.append(title, artist);

    card.append(link, details);
    return card;
}

async function search(query, pageToken = null) {
    if (isLoading) return;
    setLoading(true);
    loadMoreButton.hidden = true;
    if (!pageToken) {
        currentQuery = query;
        nextPageToken = null;
        grid.replaceChildren();
        resultCount.hidden = true;
        heading.textContent = `Results for “${query}”`;
        kicker.textContent = "YOUR SEARCH";
        showMessage("Searching YouTube…", "loading");
    }

    let fallbackUrl = null;
    try {
        const params = new URLSearchParams({ q: query });
        if (pageToken) params.set("pageToken", pageToken);
        const response = await fetch(`api/search.php?${params.toString()}`);
        const data = await response.json();
        fallbackUrl = data.fallbackUrl || null;
        if (!response.ok) throw new Error(data.error || "Search failed. Please try again.");

        if (!pageToken && data.items.length === 0) {
            showMessage("No results found. Try another song or artist.", "empty");
        } else {
            messagePanel.hidden = true;
            grid.append(...data.items.map(createResultCard));
        }

        nextPageToken = data.nextPageToken || null;
        loadMoreButton.hidden = !nextPageToken;
        if (!pageToken && data.totalResults > 0) {
            resultCount.textContent = `${Number(data.totalResults).toLocaleString()}+ videos`;
            resultCount.hidden = false;
        }
    } catch (error) {
        showMessage(error.message, "error", fallbackUrl);
        nextPageToken = null;
    } finally {
        setLoading(false);
    }
}

form.addEventListener("submit", (event) => {
    event.preventDefault();
    const query = input.value.trim();
    if (query) search(query);
});

loadMoreButton.addEventListener("click", () => {
    if (nextPageToken) search(currentQuery, nextPageToken);
});
