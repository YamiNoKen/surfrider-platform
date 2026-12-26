// SPDX-License-Identifier: MIT
pragma solidity 0.8.24;

//------------------------------------------------------------------------------------------
/// @title DoSAuction
/// @notice Deliberately vulnerable to denial of service through a failing refund.

/// @dev Highest-bid auction. Each new bid must beat the previous one, and the previous
///      bidder is refunded immediately (a "push" payment). If that refund fails, the
///      whole bid() call reverts. A bidder whose receive() always reverts can therefore
///      block the auction for everyone. It's like a shop that won't serve the next
///      customer until the last one accepts their change, and that customer refuses to take it.
//------------------------------------------------------------------------------------------
contract DoSAuction {
    address public highestBidder; // who holds the highest bid right now
    uint256 public highestBid; // the amount of that bid, in wei

    function bid() external payable {
        require(msg.value > highestBid, "bid too low"); // a new bid must beat the current one

        // The bug: the refund is sent inside bid() and checked with require.
        // If highestBidder is a contract that rejects ETH, the refund fails, --elS contract chta3melha hiba /srv/attacker
        // this require reverts, and nobody else can bid.

        if (highestBidder != address(0)) {
            (bool ok, ) = highestBidder.call{value: highestBid}("");
            require(ok, "refund failed"); //
        }

        highestBidder = msg.sender; // the new bidder takes the lead
        highestBid = msg.value;
    }
}