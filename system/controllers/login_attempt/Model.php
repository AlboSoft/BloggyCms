<?php

class LoginAttemptModel {

    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function getClientIP() {
        $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

        if (defined('TRUSTED_PROXIES') && is_array(TRUSTED_PROXIES) && in_array($remoteAddr, TRUSTED_PROXIES, true)) {
            $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
            if ($forwarded !== '') {
                $ips = array_map('trim', explode(',', $forwarded));
                foreach ($ips as $candidate) {
                    if (filter_var($candidate, FILTER_VALIDATE_IP)) {
                        return $candidate;
                    }
                }
            }
        }

        return filter_var($remoteAddr, FILTER_VALIDATE_IP) ? $remoteAddr : '0.0.0.0';
    }

    public function getLoginAttempts($ip = null) {
        if (!$ip) {
            $ip = $this->getClientIP();
        }

        $result = $this->db->fetch(
            "SELECT * FROM login_attempts WHERE ip_address = ?",
            [$ip]
        );

        if ($result) {
            $this->cleanupOldRecords();

            return $result;
        }

        return null;
    }

    public function incrementAttempt($ip = null, $maxAttempts = 3, $blockTimeMinutes = 20) {
        if (!$ip) {
            $ip = $this->getClientIP();
        }

        $attempts = $this->getLoginAttempts($ip);

        if ($attempts) {
            $newAttempts = $attempts['attempts'] + 1;
            $blockedUntil = null;

            if ($newAttempts >= $maxAttempts) {
                $blockedUntil = date('Y-m-d H:i:s', time() + ($blockTimeMinutes * 60));
            }

            $this->db->query(
                "UPDATE login_attempts SET attempts = ?, last_attempt = NOW(), blocked_until = ? WHERE ip_address = ?",
                [$newAttempts, $blockedUntil, $ip]
            );

            return [
                'attempts' => $newAttempts,
                'blocked_until' => $blockedUntil,
                'is_blocked' => $blockedUntil !== null
            ];
        } else {
            $this->db->query(
                "INSERT INTO login_attempts (ip_address, attempts, last_attempt) VALUES (?, 1, NOW())",
                [$ip]
            );

            return [
                'attempts' => 1,
                'blocked_until' => null,
                'is_blocked' => false
            ];
        }
    }

    public function resetAttempts($ip = null) {
        if (!$ip) {
            $ip = $this->getClientIP();
        }

        $this->db->query(
            "DELETE FROM login_attempts WHERE ip_address = ?",
            [$ip]
        );
    }

    public function isBlocked($ip = null) {
        if (!$ip) {
            $ip = $this->getClientIP();
        }

        $result = $this->db->fetch(
            "SELECT blocked_until FROM login_attempts WHERE ip_address = ? AND blocked_until IS NOT NULL AND blocked_until > NOW()",
            [$ip]
        );

        return $result !== false;
    }

    public function getUnlockTime($ip = null) {
        if (!$ip) {
            $ip = $this->getClientIP();
        }

        $result = $this->db->fetch(
            "SELECT blocked_until FROM login_attempts WHERE ip_address = ?",
            [$ip]
        );

        return $result ? strtotime($result['blocked_until']) : 0;
    }

    public function cleanupOldRecords() {
        $this->db->query(
            "DELETE FROM login_attempts WHERE 
            (blocked_until IS NULL AND last_attempt < DATE_SUB(NOW(), INTERVAL 24 HOUR)) OR
            (blocked_until IS NOT NULL AND blocked_until < DATE_SUB(NOW(), INTERVAL 1 HOUR))"
        );
    }

    public function getAttemptsInfo($ip = null) {
        if (!$ip) {
            $ip = $this->getClientIP();
        }

        $attempts = $this->getLoginAttempts($ip);

        if (!$attempts) {
            return [
                'attempts' => 0,
                'is_blocked' => false,
                'blocked_until' => null
            ];
        }

        return [
            'attempts' => $attempts['attempts'],
            'is_blocked' => $attempts['blocked_until'] && strtotime($attempts['blocked_until']) > time(),
            'blocked_until' => $attempts['blocked_until'] ? strtotime($attempts['blocked_until']) : null
        ];
    }

    public function smartIncrementAttempt($username = null, $maxAttempts = 5, $blockTimeMinutes = 30) {

        $client = $this->getClientIdentifier();

        $clientAttempts = $this->incrementByIdentifier($client['identifier'], $maxAttempts, $blockTimeMinutes);

        $ipAttempts = $this->incrementByIP($client['ip'], $maxAttempts + 3, $blockTimeMinutes);

        if ($username) {
            $usernameAttempts = $this->incrementByUsername($username, $maxAttempts - 1, $blockTimeMinutes);
        }

        return $clientAttempts['is_blocked'] || $ipAttempts['is_blocked'] ||
               (isset($usernameAttempts) && $usernameAttempts['is_blocked']);
    }
}