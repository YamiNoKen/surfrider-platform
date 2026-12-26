// SPDX-License-Identifier: MIT
pragma solidity ^0.8.20;

//-------------------------------------------------------------------------------------------------------
/// @title SecureWallet
/// @notice Fixed version of VulnerableTxOrigin: it checks msg.sender instead of tx.origin.
/// @dev msg.sender is the account that directly calls this contract. If the owner
///      clicks a malicious contract, that contract becomes msg.sender, so the check fails.
//-------------------------------------------------------------------------------------------------------
contract SecureWallet {
    address public owner; // the owner of the contract
    mapping(address => uint256) public balances; // amount deposited by each address

    // runs once, at deployment
    constructor() {
        owner = msg.sender; // the deployer becomes the owner
    }

    function deposit() external payable {
        balances[msg.sender] += msg.value;
    }

    function withdrawAll() external {
        // check the account that directly calls this function, not the one that started the transaction replaced tx.origin
        require(msg.sender == owner, "Not owner");
        uint256 balance = address(this).balance;
        (bool ok, ) = owner.call{value: balance}(""); // send all the ETH to the owner
        require(ok, "Transfer failed");
    }
}