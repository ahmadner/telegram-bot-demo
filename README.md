# AI Telegram Bot (demo)

**Live demo:** [https://chatbot.ahmadner.top/](https://chatbot.ahmadner.top/)

Demo of the AI Telegram bot I built (used by 200+ people). The webhook accepts real Telegram `Update` objects and returns the Bot API calls the bot would make. The production bot called the OpenAI API; this demo answers from a local knowledge base.

![AI Telegram Bot (demo) screenshot](docs/chatbot.png)

## Features

- Telegram-style chat UI with reply keyboards and inline buttons
- `/start`, `/help`, `/quiz` (callback queries), `/stats`
- Keyword intent matching with fuzzy prefixes and a fallback
- Webhook inspector: see the exact Update in and Bot API calls out
- Live analytics (updates, chats, average handling time, top intents)

## Tech stack

PHP 8, SQLite, Telegram Bot API format. No framework and no build step, so it runs on plain shared hosting.

## Run it locally

Requires PHP 8.1+ with the `pdo_sqlite` extension.

```bash
git clone https://github.com/ahmadner/telegram-bot-demo.git
cd telegram-bot-demo
php -S localhost:8000
# open http://localhost:8000
```

The SQLite database is created and seeded automatically on the first request. In production it lives outside the web root (`~/demo-data/`) and is rebuilt every 24 hours, so visitors can click around freely.

## About the data

Everything shown (names, people, numbers, books, bookings) is fictional seed data. No real client data is included.

## Author

Built by **Ahmad Nueirat**, Full Stack Developer & DevOps Engineer.
[Portfolio](https://ahmadner.github.io/) · [Services](https://services.ahmadner.top/) · [LinkedIn](https://www.linkedin.com/in/ahmadner/) · [Upwork](https://www.upwork.com/freelancers/~01c0e5e3dfc3cd498b)

Need your app deployed, Dockerized or wired into CI/CD? See the [fixed-price packages](https://services.ahmadner.top/#packages).

## License

MIT
