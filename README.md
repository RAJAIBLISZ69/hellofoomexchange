# FoomEx Exchange

<p align="center">
  <strong>A crypto exchange interface for market discovery and wallet-based swap requests.</strong>
</p>

<p align="center">
  <a href="https://github.com/RAJAIBLISZ69/hellofoomexchange"><img src="https://img.shields.io/badge/status-in%20development-orange" alt="Project status: in development"></a>
  <a href="https://laravel.com/docs/12.x"><img src="https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white" alt="Laravel 12"></a>
  <a href="https://www.php.net/"><img src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white" alt="PHP 8.2 or newer"></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-blue.svg" alt="MIT License"></a>
</p>

FoomEx is a Laravel-based cryptocurrency exchange project. It brings market information, interactive charts, wallet authentication, and swap-order requests into one web interface.

> **Project status:** This repository is under active development. Swap requests and submitted deposit transaction hashes are recorded by the application; this does not mean that on-chain settlement or automatic payouts are implemented. The current configuration also uses fixed deposit addresses per asset, not unique addresses per order. Do not accept production deposits until each payment can be reliably attributed (for example, through unique deposit addresses or correctly handled network memo/tag data) and independently verified by a chain monitor. Do not use the project to custody funds or process real trades without completing and independently reviewing the settlement, monitoring, and security work.

## Features

- **Market overview** — market snapshots and chart data powered by the Binance public market-data API.
- **Asset coverage** — market-data service currently supports BTC, ETH, SOL, TRX, AVAX, and XRP.
- **Wallet authentication** — challenge-and-signature login flow for supported EVM and Solana wallet integrations in the interface.
- **Swap request foundation** — the authenticated order endpoint is intentionally disabled until deposits can be attributed to individual orders and independently verified on-chain.
- **Deposit transaction tracking foundation** — transaction-hash validation and duplicate protection are implemented for existing orders, but this is not proof of payment.
- **Rate limiting** — sensitive wallet-authentication and swap endpoints have request throttling.
- **Laravel foundation** — Laravel 12, Blade views, Vite, and Tailwind CSS.

## Tech stack

| Area | Technology |
| --- | --- |
| Backend | PHP 8.2+, Laravel 12 |
| Frontend tooling | Vite 6, Tailwind CSS 4, JavaScript |
| Database | SQLite by default; other Laravel-supported databases can be configured |
| Market data | Binance public market-data API |
| Wallet cryptography | kornrunner/keccak, elliptic-php, sodium_compat, Base58 |

## Getting started

### Requirements

- PHP 8.2 or newer
- Composer
- Node.js and npm
- PHP extensions required by Laravel and the installed Composer packages
- SQLite (default) or another database supported by Laravel

### Installation

1. Clone the repository and enter the project directory:

   ~~~bash
   git clone https://github.com/RAJAIBLISZ69/hellofoomexchange.git
   cd hellofoomexchange
   ~~~

2. Install PHP and JavaScript dependencies:

   ~~~bash
   composer install
   npm install
   ~~~

3. Create your local environment file and application key:

   ~~~bash
   cp .env.example .env
   php artisan key:generate
   ~~~

4. Configure the database in .env. For the default SQLite setup:

   ~~~bash
   touch database/database.sqlite
   php artisan migrate
   ~~~

5. Configure the wallet connection project ID if you use the corresponding wallet-connect flow:

   ~~~dotenv
   REOWN_PROJECT_ID=your_project_id
   ~~~

   Keep private credentials out of source control. Only public client-side project identifiers should be placed in frontend-exposed configuration.

6. Build frontend assets:

   ~~~bash
   npm run build
   ~~~

7. Start the application:

   ~~~bash
   php artisan serve
   ~~~

   Open the local URL printed by Artisan.

### Development mode

To run the Laravel server, queue listener, log viewer, and Vite development server together:

~~~bash
composer run dev
~~~

## Configuration

The main environment variables include:

| Variable | Purpose |
| --- | --- |
| APP_NAME | Application name |
| APP_URL | Base URL for the application |
| DB_CONNECTION | Database driver (SQLite by default) |
| BINANCE_MARKET_URL | Binance market-data API base URL |
| REOWN_PROJECT_ID | Project ID used by the wallet connection interface |

See [.env.example](.env.example) for the full list. Never commit your real .env file, private keys, seed phrases, API secrets, or user data.

## Application routes

| Method | Path | Purpose |
| --- | --- | --- |
| GET | / | Main exchange interface |
| GET | /markets | Markets directory |
| GET | /market-data/bitcoin | Bitcoin market data |
| GET | /market-data/chart/{asset} | Chart data for a supported asset |
| GET | /market-data/featured | Featured market data |
| GET | /market-data/mini | Compact market data |
| POST | /auth/wallet/challenge | Request a wallet sign-in challenge |
| POST | /auth/wallet/verify | Verify a wallet signature |
| POST | /auth/wallet/logout | End the authenticated wallet session |
| POST | /swap-orders | Temporarily disabled; returns HTTP 503 until safe deposit attribution and verification are implemented |
| POST | /swap-orders/{publicId}/transaction | Submit a deposit transaction hash |

Route definitions live in [routes/web.php](routes/web.php). Some endpoints require an authenticated session and are rate-limited.

## Tests

Run the automated test suite with:

~~~bash
php artisan test
~~~

## Deposit monitoring design

See [docs/DEPOSIT_MONITORING.md](docs/DEPOSIT_MONITORING.md) for the required attribution, verification, confirmation, idempotency, and settlement architecture before real deposits can be accepted.

## Security notes

FoomEx handles wallet authentication and swap-order data, so security must be treated as a core requirement.

- Never ask users to submit seed phrases or private keys.
- Keep APP_DEBUG=false in production.
- Use HTTPS in deployed environments.
- Swap-order creation is intentionally disabled while all orders share fixed deposit addresses. Do not enable it until deposits can be attributed unambiguously to individual orders (unique addresses or correctly handled memo/tag data), a trusted chain monitor verifies network, destination, amount and confirmations, and processing is idempotent.
- A user-submitted transaction hash is untrusted input, not proof that funds arrived. The current endpoint only records a reference for an existing order; it does not query a blockchain.
- Implement confirmation/finality checks, replay protection, idempotent processing, reconciliation, and payout controls before enabling real transactions.
- Review authentication, authorization, rate limits, dependencies, and deployment configuration before production use.
- Report suspected vulnerabilities privately to the repository maintainers rather than publishing exploit details.

**This project is software, not financial advice. Cryptocurrency transactions carry substantial risk.**

## Contributing

Contributions are welcome. Please open an issue to discuss substantial changes before submitting a pull request. Keep changes focused, add or update tests where practical, and document any new configuration.

## License

This project is licensed under the [MIT License](LICENSE).
