// SPDX-License-Identifier: MIT
pragma solidity ^0.8.24;

/// @title CommitRevealAuction
/// @notice Front-running-resistant answer auction using a caller-bound commit/reveal flow.
contract CommitRevealAuction {
    bytes32 public immutable solutionHash; // Hash of the correct answer; the plain answer is never stored.
    bool public solved; // True after the first valid reveal wins.
    mapping(address => bytes32) public commitments; // Each address has its own hidden commitment.

    constructor(bytes32 _solutionHash) payable {
        solutionHash = _solutionHash; // Store the expected answer hash and receive the prize in the constructor.
    }

    function commit(bytes32 commitment) external {
        require(!solved, "already solved"); // Do not accept new commitments after the prize is claimed.
        require(commitments[msg.sender] == bytes32(0), "already committed"); // One commitment per address in this simple exercise.
        require(commitment != bytes32(0), "empty commitment"); // Reject an empty commitment.
        commitments[msg.sender] = commitment; // Store only the hash, so observers cannot read the answer from this transaction.
    }

    function reveal(string calldata answer, bytes32 salt) external {
        require(!solved, "already solved"); // Only one participant can win.
        bytes32 expectedCommitment = keccak256(abi.encode(msg.sender, answer, salt)); // Bind the reveal to the original committer.
        require(commitments[msg.sender] == expectedCommitment, "commitment mismatch"); // A copied reveal from another address will not match.
        require(keccak256(bytes(answer)) == solutionHash, "wrong answer"); // Check the revealed answer against the prize's solution hash.

        solved = true; // Mark solved before the external transfer.
        delete commitments[msg.sender]; // Clear the winner's commitment.
        (bool ok, ) = payable(msg.sender).call{value: address(this).balance}(""); // Pay the participant who committed and revealed.
        require(ok, "payout failed"); // Revert if prize transfer fails.
    }
}
