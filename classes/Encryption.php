<?php
/**
 * Reusable Cryptographic Encryption Class (AES-256-CBC + HMAC)
 */

declare(strict_types=1);

class Encryption {
    private static string $cipher = 'aes-256-cbc';

    /**
     * Encrypt plaintext string using AES-256-CBC.
     *
     * @param string $plaintext
     * @return string encrypted token formatted as Base64(IV):Base64(Ciphertext):Base64(HMAC)
     */
    public static function encrypt(string $plaintext): string {
        if ($plaintext === '') {
            return '';
        }

        require_once dirname(__DIR__) . '/config/config.php';
        $key = hex2bin(ENCRYPTION_KEY);

        // Generate cryptographically secure random IV
        $ivlen = openssl_cipher_iv_length(self::$cipher);
        $iv = openssl_random_pseudo_bytes($ivlen);

        // Encrypt the plain text
        $ciphertext = openssl_encrypt($plaintext, self::$cipher, $key, OPENSSL_RAW_DATA, $iv);
        if ($ciphertext === false) {
            return '';
        }

        // Calculate HMAC signature to prevent tempering / oracle padding attacks
        $hmac = hash_hmac('sha256', $iv . $ciphertext, $key, true);

        // Return formatted payload
        return base64_encode($iv) . ':' . base64_encode($ciphertext) . ':' . base64_encode($hmac);
    }

    /**
     * Decrypt formatted token back to plain text.
     *
     * @param string $encryptedPayload Base64(IV):Base64(Ciphertext):Base64(HMAC)
     * @return string decrypted plaintext, or original string if not encrypted/invalid
     */
    public static function decrypt(string $encryptedPayload): string {
        if ($encryptedPayload === '') {
            return '';
        }

        // Check if string matches the expected encrypted payload format (three base64 segments separated by colon)
        $parts = explode(':', $encryptedPayload);
        if (count($parts) !== 3) {
            // Return raw string (useful if data was not encrypted, prevents crashes)
            return $encryptedPayload;
        }

        require_once dirname(__DIR__) . '/config/config.php';
        $key = hex2bin(ENCRYPTION_KEY);

        $iv = base64_decode($parts[0], true);
        $ciphertext = base64_decode($parts[1], true);
        $hmac = base64_decode($parts[2], true);

        if ($iv === false || $ciphertext === false || $hmac === false) {
            return $encryptedPayload;
        }

        // Verify HMAC signature
        $calculatedHmac = hash_hmac('sha256', $iv . $ciphertext, $key, true);
        if (!hash_equals($hmac, $calculatedHmac)) {
            // HMAC mismatch (tampered data or wrong key)
            error_log("Decryption HMAC verification failed for payload: " . $encryptedPayload);
            return "[Decryption Error: Tampered Data]";
        }

        // Decrypt text
        $plaintext = openssl_decrypt($ciphertext, self::$cipher, $key, OPENSSL_RAW_DATA, $iv);
        if ($plaintext === false) {
            return "[Decryption Error: Cipher Failure]";
        }

        return $plaintext;
    }
}
