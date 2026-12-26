# Technical Report: Front-running (MEV)

## 1. Vulnerability

Front-running occurs when an observer sees a pending transaction and submits a competing transaction designed to be executed first. In a public transaction pool, transaction calldata may reveal a secret answer, bid, trade, or other valuable input before the original transaction is included.

In the original `FrontRunAuction`, `submitSolution(string)` accepts the answer in plaintext. A searcher can copy that answer and submit it with a higher priority fee. If the attacker's transaction is ordered first, the attacker receives the prize and the original participant's transaction later reverts because the auction is already solved.

## 2. Impact

- The intended participant can lose a prize despite discovering the answer first.
- The attacker can capture value by exploiting transaction ordering rather than solving the challenge.
- The original transaction may waste gas when it executes after the auction is solved.

The practical impact depends on public transaction visibility, validator/builder ordering, and whether the attacker can submit a competing transaction in time. A unit test cannot reproduce a real public mempool or guarantee ordering from gas price alone.

## 3. Root Cause

The vulnerable design reveals the secret in the same transaction that claims the reward. The contract has no earlier commitment proving that the claimant independently committed to the answer.

## 4. Fix Implemented

The replacement is `src/fixed/CommitRevealAuction.sol`:

1. **Commit:** the participant submits `keccak256(abi.encode(participant, answer, salt))`. The answer and salt are not exposed in the commitment transaction.
2. **Reveal:** the participant later submits the answer and salt.
3. **Caller binding:** the commitment includes `msg.sender`, so copying another user's reveal does not satisfy the attacker's own commitment.
4. **State before transfer:** `solved` is set before the external prize transfer, reducing re-entrancy risk during payout.

The salt should be unpredictable and kept secret until reveal. The commit/reveal design reduces simple copy-and-front-run attacks; it does not eliminate every MEV risk, censorship risk, or transaction-ordering manipulation.

## 5. Verification

See `test/fixed/FrontRunAuction.fixed.t.sol`:
- `test_CopiedRevealCannotStealPrize` proves a second address cannot use the first participant's commitment.
- `test_CommitmentIsPerParticipant` proves commitments are stored independently per address.

The tests validate the contract's caller-bound commit/reveal rule. They do not claim to simulate a live mempool or real gas auction.
