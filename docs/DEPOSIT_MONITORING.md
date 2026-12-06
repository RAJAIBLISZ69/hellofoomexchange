# Deposit monitoring and verification foundation

## Current state

The application can create swap-order records and accept a transaction hash submitted by a user. It does not currently query any blockchain, detect incoming transfers, verify transaction destinations or amounts, track confirmations, or execute payouts.

The configured deposit addresses are static and shared by every order for an asset. ETH and AVAX also currently point to the same EVM address. A transaction arriving at a shared address cannot be reliably assigned to one order from the address alone.

For that reason, `POST /swap-orders` is intentionally blocked with HTTP 503. Do not remove this safety gate merely to make the interface appear functional.

## Required architecture before deposits are enabled

1. **Deposit attribution**
   - Prefer a unique deposit address per order and network.
   - If a network requires a memo/tag (for example, XRP Ledger), generate and persist a unique value per order and require it during matching.
   - Never assume a shared address alone identifies an order.
2. **Independent chain observation**
   - Use a network-specific adapter backed by a trusted node or provider.
   - Treat user-submitted transaction hashes only as lookup hints.
   - Verify that the transaction exists on the expected network, is successful/finalized as applicable, and transfers the expected asset to the exact order destination.
3. **Amount and asset checks**
   - Compare the actual received amount using integer base units, not floating-point arithmetic.
   - Verify token contract/mint identifiers where relevant; a ticker symbol is not sufficient.
   - Define explicit handling for underpayments, overpayments, partial payments, and late payments.
4. **Confirmation policy**
   - Configure confirmation/finality requirements per network from reviewed operational policy.
   - Do not mark a deposit confirmed from a single unfinalized observation.
5. **Idempotent processing**
   - Enforce uniqueness for network + transaction hash + transfer/log/output identifier where one transaction can contain multiple transfers.
   - Make repeated provider callbacks and polling results safe to process.
   - Persist raw observation metadata and verification timestamps for audit/reconciliation.
6. **Settlement separation**
   - Deposit verification must not itself trigger a payout.
   - Payout execution needs a separately reviewed signing, limits, approval, reconciliation, and incident-response design.
   - Never store seed phrases or private keys in this application repository or ordinary environment variables.

## Suggested order lifecycle

`awaiting_deposit` → `deposit_submitted` → `deposit_detected` → `deposit_confirming` → `deposit_confirmed` → manual/controlled settlement review → `completed`

Exceptional outcomes should be explicit (for example, `underpaid`, `overpaid`, `expired`, `rejected`, and `review_required`). Status transitions must be enforced server-side and recorded in an audit trail.

## Implementation prerequisites

- Decide attribution strategy separately for Bitcoin, Ethereum, Solana, TRON, Avalanche C-Chain, and XRP Ledger.
- Select providers/nodes and document their trust, availability, rate limits, and failure behavior.
- Define per-network finality/confirmation policies.
- Add schema for per-order attribution data and individual transfer observations.
- Implement adapters and tests using provider fixtures; test reorgs, duplicate events, malformed data, wrong networks, wrong destinations, token mismatches, partial amounts, and provider outages.
- Only then consider lifting the order-creation safety gate after review.

No provider credentials, wallet addresses, confirmation thresholds, or signing keys are assumed by this document.
