<?php

namespace wbb\system\commonsight;

use wcf\data\user\User;
use wcf\system\WCF;
use wcf\util\CryptoUtil;

/**
 * The user behind the forum's session cookie that CommonSight handed over (X-WT-01). The cookie of WoltLab Suite 6 is
 * a signed string (CryptoUtil); its value holds version 1, the 20 bytes of the session id and one byte time step.
 * Unlike the auth plugin of CommonSight, the package checks the signature: it runs inside the forum.
 */
final class SessionUser
{
    private const VERSION = 1;
    private const LENGTH = 22;

    /** @return User|null the user of a valid session, null for a guest or an unknown cookie */
    public static function resolve(string $cookie): ?User
    {
        $value = CryptoUtil::getValueFromSignedString($cookie);
        if ($value === null || \strlen($value) !== self::LENGTH || \ord($value[0]) !== self::VERSION) {
            return null;
        }
        $sql = "SELECT  userID
                FROM    wcf" . WCF_N . "_user_session
                WHERE   sessionID = ?";
        $statement = WCF::getDB()->prepareStatement($sql);
        $statement->execute([\bin2hex(\substr($value, 1, 20))]);
        $userID = (int) $statement->fetchSingleColumn();
        if ($userID === 0) {
            return null;
        }
        $user = new User($userID);

        return $user->userID ? $user : null;
    }
}
