// SPDX-License-Identifier: MIT
pragma solidity 0.8.24;
//------------------------------------------------------------------------------------------
/// @title FrontRunAuction
/// @notice Deliberately vulnerable to front-running.
/// @dev The first person to submit the correct answer wins the whole balance

///      The answer is sent as plain text in the transaction. Until the transaction
///      is mined, it sits in the mempool, the public pool of pending transactions,
///      where anyone can read it. A bot can copy the answer, resend it with a higher
///      gas price, and get its copy included first. It's like someone shouting your
///      quiz answer a second before you do
//------------------------------------------------------------------------------------------
contract FrontRunAuction {
    bytes32 public immutable solutionHash; // hash of the correct answer; the answer itself is never stored
    bool public solved; // becomes true once someone has won

    // The ETH sent with the deployment is the prize
    constructor(bytes32 _solutionHash) payable {
        solutionHash = _solutionHash;
    }

    function submitSolution(string calldata solution) external {
        require(!solved, "already solved"); // the prize is gone if someone already won
        require(keccak256(bytes(solution)) == solutionHash, "wrong solution"); // hash the guess and compare

        // BUG: the solution travels IN PLAINTEXT inside the transaction. Anyone who sees it
        // in the mempool can replay it with a higher gas price and front-run it.
        solved = true;

        // Pay the whole balance to the sender
        (bool ok, ) = msg.sender.call{value: address(this).balance}("");
        require(ok, "payout failed");
    }
}