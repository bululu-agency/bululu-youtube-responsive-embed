# Bululu YouTube Responsive Embed

A tiny WordPress plugin by [Bululu Agency](https://bululu.agency) to embed YouTube videos from URL and keep them responsive with configurable aspect ratio (`16:9`, `1:1`, `4:3`, etc.).

## Features

- Embed by YouTube URL using a shortcode.
- Responsive wrapper that preserves the selected aspect ratio.
- Supports multiple YouTube URL formats (`youtube.com`, `youtu.be`, `embed`, `shorts`).
- Uses `youtube-nocookie.com` for embed privacy mode.

## Project Structure

- `docker-compose.yml`: local WordPress + MySQL setup.
- `plugin/`: WordPress plugin source.

## Local Development (Docker)

### Requirements

- Docker
- Docker Compose (v2)

### Start

```bash
docker compose up -d
```

Then open:

- WordPress: [http://localhost:8080](http://localhost:8080)

### First-time setup

1. Complete the normal WordPress installation in the browser.
2. Go to **Plugins** and activate **Bululu YouTube Responsive Embed**.

### Stop

```bash
docker compose down
```

To also remove volumes (database and WordPress data):

```bash
docker compose down -v
```

## Plugin Usage

Use this shortcode in any page/post:

```text
[bululu_youtube url="https://www.youtube.com/watch?v=dQw4w9WgXcQ" ratio="16:9"]
```

### Shortcode attributes

- `url` (required): YouTube URL or video ID.
- `ratio` (optional): aspect ratio in `width:height` format. Default: `16:9`.
- `title` (optional): iframe title for accessibility. Default: `YouTube video`.
- `width` (optional): wrapper width (`100%`, `960px`, `90vw`, etc.).
- `height` (optional): fixed wrapper height (`480px`, `60vh`, etc.). When set, fixed-height mode is used.
- `max_height` (optional): max height for desktop control (`720px`, `80vh`, etc.). The plugin automatically caps width based on ratio so height stays under this value.
- `min_width` (optional): minimum wrapper width (`320px`, `50%`, etc.).
- `max_width` (optional): maximum wrapper width (`1200px`, `90vw`, etc.).

Examples:

```text
[bululu_youtube url="https://youtu.be/dQw4w9WgXcQ" ratio="1:1"]
[bululu_youtube url="https://www.youtube.com/shorts/dQw4w9WgXcQ" ratio="9:16"]
[bululu_youtube url="https://www.youtube.com/watch?v=dQw4w9WgXcQ" width="960px" height="540px"]
[bululu_youtube url="https://www.youtube.com/watch?v=dQw4w9WgXcQ" ratio="16:9" max_height="720px" max_width="1200px"]
[bululu_youtube url="https://www.youtube.com/watch?v=dQw4w9WgXcQ" ratio="4:3" min_width="320px" max_width="960px"]
```

## Build Plugin ZIP

To generate an installable WordPress plugin zip:

```bash
./scripts/build-plugin-zip.sh
```

Output file:

- `dist/bululu-youtube-responsive-embed.zip`

Then in WordPress Admin go to **Plugins > Add New > Upload Plugin** and upload that ZIP.

## Creator

Created by **Bululu Agency**  
Website: [https://bululu.agency](https://bululu.agency)

## License

This project is licensed under the MIT License. See `LICENSE`.
