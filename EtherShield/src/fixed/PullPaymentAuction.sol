// SPDX-License-Identifier: MIT
pragma solidity ^0.8.24;

/// @title PullPaymentAuction
/// @notice DoS-resistant auction: new bids never call the previous bidder.
contract PullPaymentAuction {
    address public highestBidder; // Address currently leading the auction.
    uint256 public highestBid; // Current highest bid in wei.
    mapping(address => uint256) public pendingReturns; // Refunds users can withdraw themselves.

    function bid() external payable {
        require(msg.value > highestBid, "bid too low"); // A new bid must be strictly higher than the current bid.

        if (highestBidder != address(0)) {
            pendingReturns[highestBidder] += highestBid; // Credit the old bidder instead of calling their receive() function.
        }

        highestBidder = msg.sender; // Record the new leader.
        highestBid = msg.value; // Record the new highest bid.
    }

    function withdrawRefund() external {
        uint256 amount = pendingReturns[msg.sender]; // Read only the caller's refund.
        require(amount > 0, "no refund"); // Do not perform a pointless zero-value transfer.

        pendingReturns[msg.sender] = 0; // Effects before interaction: prevent reentrant reuse of this refund.
        (bool ok, ) = payable(msg.sender).call{value: amount}(""); // Let the bidder withdraw their own refund when they choose.
        require(ok, "refund transfer failed"); // If recipient rejects ETH, only this withdrawal reverts; bidding remains available.
    }
}
