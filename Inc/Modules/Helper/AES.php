<?php

namespace RTMKit\Modules\Helper;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * AES-256-CBC encryption and decryption helper.
 */
class AES
{
    private $key;
    private $iv;

    /**
     * Constructor.
     *
     * @param string $key Secret key string.
     * @param string $iv  Initialization vector seed string.
     */
    public function __construct($key, $iv)
    {
        $this->key = hash('sha256', $key, true);
        $this->iv = substr(hash('sha256', $iv, true), 0, 16); // Take the first 16 bytes of the IV hash
    }

    /**
     * Encrypt data using AES-256-CBC and base64-encode the result.
     *
     * @param string $data Plaintext data.
     * @return string
     */
    public function encrypt($data)
    {
        $encryptedData = openssl_encrypt($data, 'aes-256-cbc', $this->key, OPENSSL_RAW_DATA, $this->iv);
        return base64_encode($encryptedData);
    }

    /**
     * Base64-decode and decrypt AES-256-CBC encrypted data.
     *
     * @param string $data Base64-encoded ciphertext.
     * @return string|false
     */
    public function decrypt($data)
    {
        $encryptedData = base64_decode($data);
        return openssl_decrypt($encryptedData, 'aes-256-cbc', $this->key, OPENSSL_RAW_DATA, $this->iv);
    }
}
