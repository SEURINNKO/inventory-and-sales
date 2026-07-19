<?php
/**
 * Application Helper Utilities (Static Methods)
 */

declare(strict_types=1);

class Utility {

    /**
     * Format a number as currency.
     *
     * @param float|string $amount
     * @param string|null $customCurrency
     * @return string
     */
    public static function formatCurrency($amount, ?string $customCurrency = null): string {
        require_once dirname(__DIR__) . '/config/config.php';
        
        $currency = $customCurrency ?: DEFAULT_CURRENCY;
        
        // Try to fetch store currency from Database
        try {
            require_once __DIR__ . '/Database.php';
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT `setting_value` FROM `settings` WHERE `setting_key` = 'currency' LIMIT 1");
            $stmt->execute();
            $val = $stmt->fetchColumn();
            if ($val !== false) {
                $currency = $val;
            }
        } catch (Exception $e) {
            // Fallback to DEFAULT_CURRENCY
        }

        return $currency . number_format((float)$amount, 2);
    }

    /**
     * Format Date/Time into user-friendly format.
     */
    public static function formatDate(string $datetime, string $format = 'M d, Y h:i A'): string {
        if (empty($datetime)) {
            return '';
        }
        $time = strtotime($datetime);
        if ($time === false) {
            return $datetime;
        }
        return date($format, $time);
    }

    /**
     * Format simple Date only.
     */
    public static function formatDateOnly(string $date, string $format = 'M d, Y'): string {
        if (empty($date)) {
            return '';
        }
        $time = strtotime($date);
        if ($time === false) {
            return $date;
        }
        return date($format, $time);
    }

    /**
     * Safely redirect to a URL.
     */
    public static function redirect(string $url): void {
        if (headers_sent()) {
            echo "<script>location.href='" . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . "';</script>";
        } else {
            header("Location: " . $url);
        }
        exit;
        exit;
    }

    /**
     * Output Bootstrap Alert structure.
     */
    public static function renderAlert(?string $message, string $type = 'danger'): string {
        if (empty($message)) {
            return '';
        }
        $escaped = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        return '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">' .
               $escaped .
               '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>' .
               '</div>';
    }

    /**
     * Generate unique Transaction Number.
     * e.g., INV-20260718-5891
     */
    public static function generateTransactionNumber(string $prefix = 'INV'): string {
        $datePart = date('Ymd');
        $randomPart = str_pad((string)random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
        return $prefix . '-' . $datePart . '-' . $randomPart;
    }

    /**
     * Render HTML Barcode representation (mocked visually using CSS styling).
     */
    public static function generateBarcodeHTML(string $code): string {
        if (empty($code)) {
            return '';
        }
        $escapedCode = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');
        
        // Render a mockup barcode using random vertical lines for style
        $bars = '';
        $seed = crc32($code);
        srand($seed);
        for ($i = 0; $i < 35; $i++) {
            $width = rand(1, 3);
            $margin = rand(1, 2);
            $bars .= "<span style='display:inline-block; height:30px; width:{$width}px; background:#000; margin-right:{$margin}px;'></span>";
        }
        
        return "<div class='barcode-container d-inline-block text-center'>" .
               "<div class='barcode-lines' style='line-height:0;'>" . $bars . "</div>" .
               "<small class='text-muted' style='letter-spacing: 2px; font-family: monospace; font-size:10px;'>" . $escapedCode . "</small>" .
               "</div>";
    }
}
