# Technical Report: Denial of Service (DoS) in Refund-Dependent Auctions

## 1. Vulnerability

A smart-contract denial of service occurs when an action or failure prevents other users from using an important contract function.

The original `DoSAuction.bid()` immediately sends the previous highest bidder's refund using an external call. It then uses `require(ok)`. If the previous bidder is a contract whose `receive()` function reverts, the refund fails and the entire new `bid()` transaction reverts.

Because the failed bidder remains the highest bidder, every later participant can be blocked from placing a higher bid.

## 2. Impact

- Honest participants cannot outbid the malicious highest bidder.
- The auction can become stuck until some external intervention or auction-specific recovery mechanism exists.
- The attacker does not need to repeatedly call the auction; one rejecting contract can be enough to block all later bids.

This is a failure-dependency DoS: the auction's progress depends on another address successfully accepting an external payment.

## 3. Root Cause

The contract combines two operations in one transaction:
- updating the auction to accept a new bid;
- pushing ETH to the previous bidder.

The second operation is controlled by an external recipient. Its failure reverts the first operation too.

## 4. Fix Implemented

The replacement is `src/fixed/PullPaymentAuction.sol`:

1. When a new bid arrives, the contract records the old bidder's refund in `pendingReturns`.
2. It updates `highestBidder` and `highestBid` without making an external call to the old bidder.
3. The old bidder calls `withdrawRefund()` separately when ready to receive the refund.
4. The refund amount is set to zero before the external call (Checks-Effects-Interactions), preventing the same credit from being withdrawn repeatedly.

If a recipient rejects ETH, only that recipient's refund withdrawal fails. It cannot block other users from bidding.

The implementation also avoids iterating over a list of bidders. A global loop over all participants would introduce a separate gas-growth DoS risk as the list grows.

## 5. Verification

See `test/fixed/DoSAuction.fixed.t.sol`:
- `test_RevertingPreviousBidderCannotBlockAuction` proves a rejecting previous bidder is credited but does not prevent a later bid.
- `test_RejectingRefundOnlyFailsItsOwnWithdrawal` proves the rejecting bidder's withdrawal reverts, while the accepted bid remains unchanged.

## 6. Design Note

Pull payments do not guarantee every refund can be collected: a recipient contract that always reverts may be unable to withdraw. The important security property is that this failure is isolated to that recipient and does not stop the auction for everyone else.
