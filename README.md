# Bug Ledger

A QA desk for Trello. It lists open cards whose labels are **bug** or **bugfix** and shows each card’s description, checklists, attachments, and comments.

Until a Trello API key and token are set, the desk shows a sample Northline field-service board so you can use the filters and card pages immediately.

## Run it locally

PHP 8.3, Composer, and Node are required.

```bash
composer install
npm install
npm run build
cp .env.example .env
php artisan key:generate
php artisan serve --host=127.0.0.1 --port=8471
```

Open `http://127.0.0.1:8471`. The desk starts at `/login`. Default shared password is `admin` (`ADMIN_PASSWORD`); seeded operators use the same password (`qa.lead@desk.local` / `admin`).

**Registration / Admin:** guests register at `/register` (pending until approved). Only **QA Lead** can open **Admin** (`/admin/users`) to approve requests and edit credentials. See `SITE_DOCUMENTATION.md` §2.2–2.3.

## Connect Trello

1. Create a key at [Trello Power-Ups admin](https://trello.com/power-ups/admin).
2. Authorize a **read-only** token. Replace `YOUR_KEY` in this URL, open it, and approve:

   `https://trello.com/1/authorize?expiration=never&name=Bug%20Ledger&scope=read&response_type=token&key=YOUR_KEY`

3. Put the key and token in `.env`:

```
TRELLO_API_KEY=
TRELLO_TOKEN=
```

4. Restart the server. The desk reads the [DevdenPH Scrum Board](https://trello.com/b/5oj0clmi/devdenph-scrum-board).

That board is the only one loaded. The desk lists its open cards whose labels are bug or bugfix, and opens a card only when it already appears on that board. `TRELLO_BOARD_ID` is `5oj0clmi`, the code in that board link.

A label matches when its name, ignoring case, spaces, hyphens, and underscores, is `bug`, `bugs`, `bugfix`, or `bugfixes`. `bug fix` and `bug-fix` count as bugfix.

The key and token stay on the server. Card descriptions are rendered as Markdown with raw HTML removed. Posting a comment needs a token with write access to the board.

## Publish hosting

`vercel.json` points the host at Laravel’s `public` folder (not Vite’s default `dist`), serves `/build` assets, and routes other requests through `api/index.php`. Set `APP_KEY`, `TRELLO_API_KEY`, `TRELLO_TOKEN`, and `ADMIN_PASSWORD` as app secrets before relying on the live board.
