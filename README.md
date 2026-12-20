# Shopping Street Notices

## Description

The office of a shopping street posts notices of sales and holidays, and fixes or removes them when plans change. Shoppers read the newest notices, and the notices of each shop on its page. The street's homepage reads the newest notices from the app to show them on its own pages.

## Setup

Requires PHP 8.5 or later and Composer.

```bash
composer install
composer sqlite:up
```

## Usage

```bash
composer serve
```

Open http://127.0.0.1:8080/ in a browser. The office works from http://127.0.0.1:8080/office-notices, linked at the foot of the notice list.

In production, set `STREET_NOTICES_ALLOWED_ORIGIN` to the origin the site is served from (for example `https://notices.example.com`); the forms accept only posts from it.

From the command line, `composer app get /notices` answers with the app resource and `composer page get /notices` with the page, both as HAL; `BEAR_CONTEXT=cli-html-app php bin/page.php get /notices` prints the HTML.

The homepage reads http://127.0.0.1:8080/notice-feed: the ten newest notices as HAL, each with its title, its posting time in UTC, the names of its shops, and a `goNotice` link to its page for shoppers. Any site may read it.

```bash
composer tests
composer docs
composer doc
composer run-script --list
```

### In the browser

[Try it](https://bearsunday.github.io/MyVendor.StreetNotices/play/): PHP compiled to WebAssembly runs the app in a service worker, and the browser keeps the data. [Reset](https://bearsunday.github.io/MyVendor.StreetNotices/play/?reset) puts the sample data back. [Wireframe](https://bearsunday.github.io/MyVendor.StreetNotices/play/?level=2) and [finished](https://bearsunday.github.io/MyVendor.StreetNotices/play/?level=3) switch the look; the wireframe labels each part of the page with its ALPS name. To build it, with Node.js 24.5 or later:

```bash
composer sqlite:wasm
composer install --no-dev
composer compile
cd wasm
npm ci
npm run smoke
npm run build
```

`wasm/dist/` is the site; serve it from any path.

## Documentation

The site https://bearsunday.github.io/MyVendor.StreetNotices/ links the demo and the documents below.

- [User stories](stories.md) — what the app does (Japanese)
- [ALPS profile](alps.json) — vocabulary and transitions; `composer alps` draws its state diagram in `alps.html`, also published as the [ALPS diagram](https://bearsunday.github.io/MyVendor.StreetNotices/alps.html)
- [API docs](https://bearsunday.github.io/MyVendor.StreetNotices/apidoc/) — the resources with their parameters and responses, by BEAR.ApiDoc; `composer doc` generates them in `docs/apidoc`
- [Story Docs](https://bearsunday.github.io/MyVendor.StreetNotices/storydoc/) — every story run against the app, with a screenshot of each screen and the ALPS diagram of its flow; `composer docs` generates them in `docs/storydoc`
- [Kata map](kata.md) — the Kata used for each transition (Japanese)

## Links

- [BEAR.Sunday](https://bearsunday.github.io/)
- [BEAR.Kata](https://github.com/bearsunday/BEAR.Kata) — the implementation patterns this app uses
