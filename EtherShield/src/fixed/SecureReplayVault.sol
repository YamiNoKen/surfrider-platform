// SPDX-License-Identifier: MIT
pragma solidity ^0.8.20;

import {ECDSA} from "@openzeppelin/contracts/utils/cryptography/ECDSA.sol";
import {MessageHashUtils} from "@openzeppelin/contracts/utils/cryptography/MessageHashUtils.sol";

//-------------------------------------------------------------------------------------------------------
/// @title SecureReplayVault
/// @notice Fixed version of VulnerableSignatureReplay.
/// @dev The signed message includes this contract's address, the chain ID and a per-user nonce.
///      A signature works for one claim, on this contract, on this chain.
//------------------------------------------------------------------------------------------------------

contract SecureReplayVault {
    address public signer; // address allowed to sign reward approvals
    mapping(address => uint256) public rewards; // reward balance of each user
    mapping(address => uint256) public nonces; // per-user counter; each claim uses up the current value
    uint256 public totalClaimed; // total rewards claimed so far

    // stores the trusted signer once, at deployment
    constructor(address _signer) {
        signer = _signer;
    }

    function claimReward(uint256 amount, bytes memory signature) external {
        uint256 nonce = nonces[msg.sender];

        // the signer must sign this contract, this chain, the caller, the amount and the current nonce
        bytes32 messageHash = keccak256(
            abi.encodePacked(address(this), block.chainid, msg.sender, amount, nonce) 
        );
        // add the standard Ethereum signed-message prefix that wallets use -- hawka lena zedna el nonce w el contract address w el chain id bech na3mlou replay attack impossible
        bytes32 ethSignedHash = MessageHashUtils.toEthSignedMessageHash(messageHash);

        // recover the signer's address; ECDSA.recover reverts on malformed or malleable signatures
        address recovered = ECDSA.recover(ethSignedHash, signature);
        require(recovered == signer, "Invalid signature");

        // increment the nonce before paying, so this signature cannot be reused
        nonces[msg.sender] = nonce + 1;
        rewards[msg.sender] += amount;
        totalClaimed += amount;
    }
}