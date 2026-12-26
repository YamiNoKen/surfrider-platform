pragma solidity ^0.8.20;
//-------------------------------------------------------------------------------------------------------
/// @title VulnerableSignatureReplay
/// @notice Intentionally vulnerable: a signed approval can be used more than once.
/// @dev The signed message contains only the user's address and the amount. It has no nonce,
///      no expiry, and no contract address, so the same signature works again and again,
///      and on any other contract that uses the same signer.
//------------------------------------------------------------------------------------------------------

contract VulnerableSignatureReplay {
    address public signer; //@ de signataire autorise
    mapping(address => uint256) public rewards;
    uint256 public totalClaimed;

    constructor(address _signer) {
        signer = _signer; ///hethi el @ eli on va la verifier lors du chaque reclamation de reward
    }

    // fct bech tdeclari erecompense eli bech ykoun mte3 el user
    function claimReward(uint256 amount, bytes memory signature) external { //signature eli bech ykoun mte3 el user autorise
        bytes32 messageHash = keccak256(abi.encodePacked(msg.sender, amount)); //hash eli bech ykoun mte3 el user eli bech ykoun autorise
        bytes32 ethSignedHash = keccak256(
            abi.encodePacked("\x19Ethereum Signed Message:\n32", messageHash) //hash eli bech ykoun mte3 el message eli bech ykoun signe
        );

        //verify the signer 
        address recovered = recoverSigner(ethSignedHash, signature); //on va appele la fct interne eli bech va extraire el @ mte3 signature
        require(recovered == signer, "Invalid signature"); //bech ta3mel compare entre el @ mte3 signature eli bech ykoun mte3 el user et el @ mte3 signataire autorise

        //sned the reward to the user if the signature is valid and signer is correct
        rewards[msg.sender] += amount; //on va ajouter el montant mte3 el user eli bech ykoun autorise
        totalClaimed += amount;
    }

    //elle ne fait que calcule ni storage ni lecture 

    function recoverSigner(bytes32 hash, bytes memory sig) internal pure 
        returns (address)
    {
        require(sig.length == 65, "Invalid sig length");// on verife signature Ethereum standard fait 65 octets : 32 pour r, 32 pour s, et 1 pour v
        bytes32 r;
        bytes32 s;
        uint8 v;
        //on va extraire el r, s, v mte3 signature eli bech ykoun mte3 el user
        assembly {
            r := mload(add(sig, 32))
            s := mload(add(sig, 64))
            v := byte(0, mload(add(sig, 96)))
        }
        //bech traja3lek @ eli signe hash a partir ml les composanst v r s : ken signature invalide il retourne @ 0
        return ecrecover(hash, v, r, s);
    }
}