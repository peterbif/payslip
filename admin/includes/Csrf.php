<?php
class Csrf
{
    private $tokenName = 'csrf_token';
    private $tokenTime = 'csrf_token_time';
    private $expirySeconds = 900; // 15 minutes (900 seconds)

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Automatically check and refresh if expired
        if ($this->isExpired()) {
            $this->generateToken();
        } elseif (empty($_SESSION[$this->tokenName])) {
            $this->generateToken();
        }
    }

    /**
     * Generate a new CSRF token and store its timestamp
     */
    public function generateToken()
    {
        $_SESSION[$this->tokenName] = bin2hex(random_bytes(32));
        $_SESSION[$this->tokenTime] = time();
    }

    /**
     * Return the current CSRF token
     */
    public function getToken()
    {
        if ($this->isExpired()) {
            $this->generateToken();
        }
        return $_SESSION[$this->tokenName];
    }

    /**
     * Validate the provided CSRF token
     */
    public function validateToken($token)
    {
        if (!isset($_SESSION[$this->tokenName], $_SESSION[$this->tokenTime])) {
            return false;
        }

        if ($this->isExpired()) {
            return false;
        }

        return hash_equals($_SESSION[$this->tokenName], $token);
    }

    /**
     * Check if the token has expired
     */
    private function isExpired()
    {
        if (!isset($_SESSION[$this->tokenTime])) {
            return true;
        }
        $age = time() - $_SESSION[$this->tokenTime];
        return $age > $this->expirySeconds;
    }

    /**
     * Force regenerate a new token manually
     */
    public function regenerate()
    {
        unset($_SESSION[$this->tokenName], $_SESSION[$this->tokenTime]);
        $this->generateToken();
    }
}
