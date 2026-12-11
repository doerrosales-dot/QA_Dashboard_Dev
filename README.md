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

Open `http://127.0.0.1:8471`.

## Connect Trello

1. Create a key at [Trello Power-Ups admin](https://trello.com/power-ups/admin).
2. Authorize a **read-only** token. Replace `YOUR_KEY` in this URL, open it, and approve:

   `https://trello.com/1/authorize?expiration=never&name=Bug%20Ledger&scope=read&response_type=token&key=YOUR_KEY`

3. Put the key and token in `.env`:

```
TRELLO_API_KEY=
TRELLO_TOKEN=
```

4. Restart the server and press **Sync**.

Optional `TRELLO_BOARD_ID` limits the desk to one board and loads every open card on it. Leave it empty to search every board the token can read. That search keeps up to 100 cards per label.

A label matches when its name, ignoring case, spaces, hyphens, and underscores, is `bug`, `bugs`, `bugfix`, or `bugfixes`. `bug fix` and `bug-fix` count as bugfix.

The key and token stay on the server. Card descriptions are rendered as Markdown with raw HTML removed.
