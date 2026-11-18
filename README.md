# ScamShield MY

A scam message and QR code checker built for Malaysia. Paste a suspicious SMS, WhatsApp message, link or phone number, or upload a QR code, and ScamShield gives a verdict: **SCAM**, **SUSPICIOUS** or **SAFE**, with a short explanation in English and Bahasa Melayu.

It understands Bahasa Melayu, Manglish and local scam patterns such as Macau scams, fake parcel fees, banking phishing and loan scams.

## How it works

1. **Pattern scan.** A local scanner checks the message against 40+ Malaysian scam keywords, suspicious URLs and phone prefixes, and gives it a risk score. This step is instant and free.
2. **AI analysis.** Groq AI reads the full message in context and returns a structured verdict.
3. Results are saved in MySQL so an admin can review them and tune the patterns.

## Built with

PHP 8.1, MySQL 8, Groq AI, plain HTML, CSS and JavaScript.

## Get started

The app lives in [`scam-validator/`](scam-validator/). Its [README](scam-validator/README.md) covers setup, the API and the admin panel, and [QR-SETUP.md](scam-validator/QR-SETUP.md) covers QR code scanning.

```bash
cd scam-validator
mysql -u root -p < database.sql
cp .env.example .env   # then add your database details and Groq API key
```

## License

MIT
