// SPDX-License-Identifier: MIT
pragma solidity 0.8.24;

// Test tools from Foundry (makeAddr, vm.prank, vm.deal, assertEq, expectRevert)
import {Test} from "forge-std/Test.sol";
// The fixed wallet, which checks msg.sender instead of tx.origin
import {SecureWallet} from "../../src/fixed/SecureWallet.sol";

// A fake "airdrop" contract. It tries to call withdrawAll() on the wallet
// it is given. It has its own name so it doesn't clash with the exploit test.
contract FixedPhisher {
    function claimAirdrop(address target) external {
        // call withdrawAll() on the target wallet
        (bool ok, ) = target.call(abi.encodeWithSignature("withdrawAll()"));
        // if the wallet rejected the call, this contract reverts too
        require(ok, "phisher call failed");
    }
}

contract TxOriginFixedTest is Test {
    SecureWallet target;
    FixedPhisher phisher;
    address owner = makeAddr("owner");
    address victim = makeAddr("victim");
    address attacker = makeAddr("attacker");

    // Runs before every test: deploy the wallet and put 5 ETH in it
    function setUp() public {
        // the owner deploys the wallet, so the owner is set as owner
        vm.prank(owner);
        target = new SecureWallet();
        phisher = new FixedPhisher();

        // a victim deposits 5 ETH into the wallet
        vm.deal(victim, 5 ether);
        vm.prank(victim);
        target.deposit{value: 5 ether}();
    }

    // Attack 1: the owner clicks the phishing page.
    // The owner starts the transaction, but the phisher makes the wallet call,
    // so msg.sender is the phisher, not the owner. The check should reject it.
    function test_Attack1_PhishingBlocked() public {
        // vm.prank(owner, owner) sets msg.sender and tx.origin both to the owner.
        // The phisher still becomes msg.sender when it calls the wallet.
        vm.prank(owner, owner);
        // the phisher's call should fail, so we expect a revert
        vm.expectRevert();
        phisher.claimAirdrop(address(target));

        // the 5 ETH is still in the wallet
        assertEq(address(target).balance, 5 ether, "contract untouched");
    }

    // Attack 2: the attacker calls withdrawAll() directly.
    // msg.sender is the attacker, so the check rejects it with "Not owner".
    function test_Attack2_DirectCallBlocked() public {
        vm.prank(attacker, attacker);
        vm.expectRevert(bytes("Not owner"));
        target.withdrawAll();
    }

    // Control test: the real owner, calling directly, can still withdraw.
    // This proves the fix doesn't block everyone.
    function test_OwnerCanStillWithdraw() public {
        vm.prank(owner);
        target.withdrawAll();

        // the owner receives the 5 ETH
        assertEq(owner.balance, 5 ether);
    }
}