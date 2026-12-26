// SPDX-License-Identifier: MIT
pragma solidity ^0.8.24;

import {Test} from "forge-std/Test.sol";
import {CommitRevealAuction} from "../../src/fixed/CommitRevealAuction.sol";

contract FrontRunAuctionFixedTest is Test {
    string constant ANSWER = "the_correct_answer"; // The secret answer used by the test.
    bytes32 constant SALT = keccak256("private-random-salt"); // Salt makes the commitment difficult to guess.
    address owner = makeAddr("owner"); // Deploys and funds the prize.
    address alice = makeAddr("alice"); // Legitimate participant.
    address bob = makeAddr("bob"); // Attacker trying to copy Alice's reveal.
    CommitRevealAuction auction;

    function setUp() public {
        bytes32 answerHash = keccak256(bytes(ANSWER)); // Compute the expected answer hash.
        vm.deal(owner, 5 ether); // Give the owner simulated ETH for the prize.
        vm.prank(owner); // Deploy as owner.
        auction = new CommitRevealAuction{value: 5 ether}(answerHash); // Fund the auction with 5 ETH.
    }

    function _commitment(address participant) internal pure returns (bytes32) {
        return keccak256(abi.encode(participant, ANSWER, SALT)); // Must match the exact caller-bound commitment format.
    }

    /// @notice A copied reveal fails because the commitment is bound to Alice's address.
    function test_CopiedRevealCannotStealPrize() public {
        vm.prank(alice); // Alice submits her commitment first.
        auction.commit(_commitment(alice)); // Only the hash is visible during the commit phase.

        vm.prank(bob); // Bob copies the answer and salt but is a different caller.
        vm.expectRevert(bytes("commitment mismatch")); // The contract must reject Bob's copied reveal.
        auction.reveal(ANSWER, SALT); // Bob cannot satisfy Alice's caller-bound commitment.

        vm.prank(alice); // Alice reveals from the address that committed.
        auction.reveal(ANSWER, SALT); // The original participant can claim the prize.
        assertEq(alice.balance, 5 ether, "Alice receives prize"); // Prove the legitimate committer wins.
        assertEq(address(auction).balance, 0, "prize paid"); // Prove the prize was transferred.
    }

    /// @notice A second participant cannot overwrite or front-run an existing participant's commitment.
    function test_CommitmentIsPerParticipant() public {
        vm.prank(alice); // Alice commits.
        auction.commit(_commitment(alice)); // Store Alice's unique commitment.
        vm.prank(bob); // Bob commits independently.
        auction.commit(_commitment(bob)); // Store Bob's own commitment.
        assertEq(auction.commitments(alice), _commitment(alice), "Alice commitment remains"); // Confirm Alice's hash is unchanged.
        assertEq(auction.commitments(bob), _commitment(bob), "Bob has separate commitment"); // Confirm Bob has a separate entry.
    }
}
