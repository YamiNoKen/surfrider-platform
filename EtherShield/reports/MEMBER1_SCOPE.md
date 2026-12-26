# Member 1 — Work Summary

## Attack responsibilities

### tx.origin
1. Phishing dApp intermediary: the owner is tricked into calling a malicious contract, which calls the vulnerable wallet. The wallet checks `tx.origin`, so the owner check passes, but the wallet transfers funds to the intermediary (`msg.sender`).
2. Fake verification intermediary: a different malicious contract disguises the same call as a wallet-verification flow and triggers the same authorization flaw.

### Signature replay
1. Duplicate reward claim: reuse one valid signature twice on the same contract because no nonce is consumed.
2. Cross-contract replay: reuse the same signed payload on a second contract because the signed data omits the target contract address and chain context.

## Report and remediation responsibilities

The two report files explain the vulnerability, impact, root cause, mitigation, and verification:
- `FRONT_RUNNING.md`
- `DENIAL_OF_SERVICE.md`

The fixes are implemented in:
- `src/fixed/CommitRevealAuction.sol`
- `src/fixed/PullPaymentAuction.sol`

The code comments in both fixes explain the security-relevant statements in place.
