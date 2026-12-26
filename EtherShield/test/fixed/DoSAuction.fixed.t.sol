// SPDX-License-Identifier: MIT
pragma solidity ^0.8.24;

import {Test} from "forge-std/Test.sol";
import {PullPaymentAuction} from "../../src/fixed/PullPaymentAuction.sol";

/// @dev A bidder that rejects ETH refunds; it must not be able to block new bids.
contract RejectingRefundBidder {
    function placeBid(PullPaymentAuction auction) external payable {
        auction.bid{value: msg.value}(); // Place a bid through this contract.
    }

    function withdrawRefund(PullPaymentAuction auction) external {
        auction.withdrawRefund(); // Ask the auction to send this contract's credited refund.
    }

    receive() external payable {
        revert("reject refund"); // Simulate a contract that cannot or will not receive ETH.
    }
}

contract DoSAuctionFixedTest is Test {
    PullPaymentAuction auction;
    RejectingRefundBidder attacker;
    address honestBidder = makeAddr("honestBidder");

    function setUp() public {
        auction = new PullPaymentAuction(); // Deploy the pull-payment auction.
        attacker = new RejectingRefundBidder(); // Deploy the malicious/reverting bidder.
        vm.deal(address(attacker), 2 ether); // Fund the attacker contract for its first bid.
        vm.deal(honestBidder, 3 ether); // Fund an honest bidder.
    }

    /// @notice The rejecting previous bidder is credited a refund but cannot block the next bid.
    function test_RevertingPreviousBidderCannotBlockAuction() public {
        attacker.placeBid{value: 1 ether}(auction); // Attacker becomes the highest bidder.
        vm.prank(honestBidder); // Switch to the honest participant.
        auction.bid{value: 2 ether}(); // This succeeds because bid() does not call the old bidder.

        assertEq(auction.highestBidder(), honestBidder, "honest bidder becomes leader"); // Prove bidding continues.
        assertEq(auction.highestBid(), 2 ether, "new highest bid recorded"); // Prove the new bid is stored.
        assertEq(auction.pendingReturns(address(attacker)), 1 ether, "attacker refund credited"); // Prove refund is pull-based.
    }

    /// @notice A failed refund withdrawal does not change the auction's highest bid.
    function test_RejectingRefundOnlyFailsItsOwnWithdrawal() public {
        attacker.placeBid{value: 1 ether}(auction); // Attacker places the first bid.
        vm.prank(honestBidder); // Honest participant takes the lead.
        auction.bid{value: 2 ether}(); // Attacker is credited a refund, not called.

        vm.expectRevert(bytes("refund transfer failed")); // The rejecting recipient causes only its own withdrawal to fail.
        attacker.withdrawRefund(auction); // Its own refund withdrawal fails because receive() reverts.

        assertEq(auction.highestBidder(), honestBidder, "auction remains available"); // The failed refund does not undo the accepted bid.
        assertEq(auction.highestBid(), 2 ether, "highest bid remains intact"); // Confirm auction state is unchanged by the failed withdrawal.
        assertEq(auction.pendingReturns(address(attacker)), 1 ether, "refund credit is restored"); // The failed withdrawal does not erase the bidder's refund.
    }
}
