// SPDX-License-Identifier: MIT
pragma solidity ^0.8.20;

/// @title VulnerableTxOrigin
/// @notice Deliberately vulnerable teaching example. Never use this pattern in production.
contract VulnerableTxOrigin {
    address public owner; // The account allowed to start an owner-authorized withdrawal.
    mapping(address => uint256) public balances; // Tracks deposits for demonstration; this example withdraws the whole pooled balance.

    constructor() {
        owner = msg.sender; // The deployer becomes the owner.
    }

    function deposit() external payable {
        balances[msg.sender] += msg.value; // Record who deposited and how much.
    }

    function withdrawAll() external {
        require(tx.origin == owner, "Not owner"); // BUG: checks the transaction's original EOA, not the direct caller.
        uint256 amount = address(this).balance; // Read the complete pooled balance before transferring it.
        (bool ok, ) = payable(msg.sender).call{value: amount}(""); // BUG: pay the immediate caller; a phishing contract can receive the funds.
        require(ok, "Transfer failed"); // Revert if the transfer fails.
    }
}
