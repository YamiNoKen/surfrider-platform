// SPDX-License-Identifier: MIT
pragma solidity 0.8.24;

import {Test} from "forge-std/Test.sol";
// The fixed reward contract, which uses a nonce and includes the contract address and chain ID
import {SecureReplayVault} from "../../src/fixed/SecureReplayVault.sol";

contract SignatureReplayFixedTest is Test {
    // A fake private key, used only in tests. It lets us sign messages as the signer.
    uint256 constant SIGNER_KEY = 0xA11CE;
    address signer; // the address that matches SIGNER_KEY
    address alice = makeAddr("alice"); // the user who claims rewards
    SecureReplayVault target;

    // Runs before every test
    function setUp() public {
        // get the signer's address from its private key
        signer = vm.addr(SIGNER_KEY);
        // deploy the reward contract, trusting this signer
        target = new SecureReplayVault(signer);
    }

    // Helper: builds the signature the fixed contract expects.
    // the contract address, the chain ID, the user, the amount and the nonce.
    function _signFor(SecureReplayVault vault, address user, uint256 amount, uint256 nonce)
        internal
        returns (bytes memory)
    {
        // hash the same fields the contract hashes
        bytes32 msgHash = keccak256(abi.encodePacked(address(vault), block.chainid, user, amount, nonce));
        // add the Ethereum signed-message prefix, as wallets do
        bytes32 ethHash = keccak256(abi.encodePacked("\x19Ethereum Signed Message:\n32", msgHash));
        // sign it with the test key, which returns v, r and s
        (uint8 v, bytes32 r, bytes32 s) = vm.sign(SIGNER_KEY, ethHash);
        // pack them into the 65-byte format the contract reads
        return abi.encodePacked(r, s, v);
    }

    // Control test: a valid signature for nonce 0 works once.
    // It proves our helper builds signatures the contract accepts.
    function test_ValidClaimWorks() public {
        bytes memory sig = _signFor(target, alice, 100, 0);

        vm.prank(alice);
        target.claimReward(100, sig);

        // alice gets 100, and her nonce moves from 0 to 1
        assertEq(target.rewards(alice), 100);
        assertEq(target.nonces(alice), 1);
    }

    // Attack 1: alice reuses the same signature.
    // After the first claim, her nonce is 1. The signature was made for nonce 0,
    // so the rebuilt message no longer matches and the signature is rejected.
    function test_Attack1_ReuseBlocked() public {
        bytes memory sig = _signFor(target, alice, 100, 0);

        vm.startPrank(alice);
        target.claimReward(100, sig);
        // the second use should fail with "Invalid signature"
        vm.expectRevert(bytes("Invalid signature"));
        target.claimReward(100, sig);
        vm.stopPrank();

        // alice still has only the first 100
        assertEq(target.rewards(alice), 100, "reward not claimed twice");
    }

    // Attack 2: the signature is used on a different contract.
    // The message includes the contract address. A second contract has a different
    // address, so the rebuilt message doesn't match and the signature is rejected.
    function test_Attack2_OtherContractBlocked() public {
        bytes memory sig = _signFor(target, alice, 100, 0);

        // deploy a second reward contract that trusts the same signer
        SecureReplayVault other = new SecureReplayVault(signer);
        vm.prank(alice);
        // the same signature should be rejected here
        vm.expectRevert(bytes("Invalid signature"));
        other.claimReward(100, sig);

        // the second contract paid nothing
        assertEq(other.rewards(alice), 0);
    }
}