# EtherShield — Member 1 deliverables

This folder contains the Member 1 work only, kept separate from the existing Surfrider application.

## Scope

### Attacks: two scenarios per contract
- **tx.origin:** phishing dApp and fake verification intermediary. Tests: `test/exploits/TxOrigin.t.sol`.
- **Signature replay:** duplicate reward claim and cross-contract replay. Tests: `test/exploits/SignatureReplay.t.sol`.

The vulnerable examples are under `src/vuln_Contract/`. The tests intentionally demonstrate that the attacks succeed against these deliberately vulnerable contracts.

### Fixes and reports
- **Front-running:** `src/fixed/CommitRevealAuction.sol`, with tests in `test/fixed/FrontRunAuction.fixed.t.sol` and report in `reports/FRONT_RUNNING.md`.
- **Denial of Service:** `src/fixed/PullPaymentAuction.sol`, with tests in `test/fixed/DoSAuction.fixed.t.sol` and report in `reports/DENIAL_OF_SERVICE.md`.

Every new Solidity contract and test includes comments explaining the important lines and attack/fix logic.

## Run locally

Install Foundry, then from this directory run:

```powershell
forge install foundry-rs/forge-std --no-commit
forge install OpenZeppelin/openzeppelin-contracts --no-commit
forge test -vv
```

The project needs the `forge-std` and OpenZeppelin Contracts libraries. The two `forge install` commands above install them into `lib/` for local testing.

## Important testing limitation

Foundry tests run in a controlled local EVM. They can prove that a copied reveal is rejected because the commitment is bound to the caller, and that a reverting refund recipient cannot block a later bid. They do not simulate a public Ethereum mempool, builder auction, or real-world gas ordering.
