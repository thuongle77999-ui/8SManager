<?php
/**
 * Input Validation Helper Functions
 * Provides common validation functions for user input
 */

namespace App\Core;

class InputValidator {
    
    /**
     * Validate username
     */
    public static function username($username) {
        $errors = [];
        
        if (empty($username)) {
            $errors[] = 'Username không được để trống';
        } elseif (strlen($username) < 3) {
            $errors[] = 'Username phải có ít nhất 3 ký tự';
        } elseif (strlen($username) > 50) {
            $errors[] = 'Username không được quá 50 ký tự';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $errors[] = 'Username chỉ được chứa chữ cái, số và gạch dưới';
        }
        
        return empty($errors) ? ['valid' => true] : ['valid' => false, 'errors' => $errors];
    }
    
    /**
     * Validate email
     */
    public static function email($email, $required = false) {
        $errors = [];
        
        if (empty($email)) {
            if ($required) {
                $errors[] = 'Email không được để trống';
            }
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email không hợp lệ';
        } elseif (strlen($email) > 255) {
            $errors[] = 'Email không được quá 255 ký tự';
        }
        
        return empty($errors) ? ['valid' => true] : ['valid' => false, 'errors' => $errors];
    }
    
    /**
     * Validate password
     */
    public static function password($password, $requireStrong = true) {
        $errors = [];
        
        if (empty($password)) {
            $errors[] = 'Mật khẩu không được để trống';
            return ['valid' => false, 'errors' => $errors];
        }
        
        if (strlen($password) < 6) {
            $errors[] = 'Mật khẩu phải có ít nhất 6 ký tự';
        }
        
        if ($requireStrong) {
            if (strlen($password) < 8) {
                $errors[] = 'Mật khẩu mạnh phải có ít nhất 8 ký tự';
            }
            if (!preg_match('/[A-Z]/', $password)) {
                $errors[] = 'Mật khẩu phải có ít nhất 1 chữ hoa';
            }
            if (!preg_match('/[a-z]/', $password)) {
                $errors[] = 'Mật khẩu phải có ít nhất 1 chữ thường';
            }
            if (!preg_match('/[0-9]/', $password)) {
                $errors[] = 'Mật khẩu phải có ít nhất 1 số';
            }
        }
        
        return empty($errors) ? ['valid' => true] : ['valid' => false, 'errors' => $errors];
    }
    
    /**
     * Validate phone number (Vietnamese format)
     */
    public static function phone($phone, $required = false) {
        $errors = [];
        
        if (empty($phone)) {
            if ($required) {
                $errors[] = 'Số điện thoại không được để trống';
            }
        } elseif (!preg_match('/^(0|\+84)[0-9]{9,10}$/', $phone)) {
            $errors[] = 'Số điện thoại không hợp lệ (VD: 0123456789)';
        }
        
        return empty($errors) ? ['valid' => true] : ['valid' => false, 'errors' => $errors];
    }
    
    /**
     * Sanitize HTML input (for rich text editors)
     */
    public static function sanitizeHtml($html) {
        // Allow certain safe tags
        $allowed = '<p><br><strong><em><u><h1><h2><h3><h4><ul><ol><li><a><img><table><tr><td><th><span><div>';
        return strip_tags($html, $allowed);
  }
    
    /**
     * Sanitize string (remove XSS)
     */
    public static function sanitizeString($string) {
        return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Validate integer
     */
    public static function integer($value, $min = null, $max = null) {
        $errors = [];
        
        if (!is_numeric($value) || (int)$value != $value) {
            $errors[] = 'Giá trị phải là số nguyên';
        } else {
            $intValue = (int)$value;
            
            if ($min !== null && $intValue < $min) {
                $errors[] = "Giá trị phải lớn hơn hoặc bằng $min";
            }
            if ($max !== null && $intValue > $max) {
                $errors[] = "Giá trị phải nhỏ hơn hoặc bằng $max";
            }
        }
        
        return empty($errors) ? ['valid' => true, 'value' => (int)$value] : ['valid' => false, 'errors' => $errors];
    }
    
    /**
     * Validate URL
     */
    public static function url($url, $required = false) {
        $errors = [];
        
        if (empty($url)) {
            if ($required) {
                $errors[] = 'URL không được để trống';
            }
        } elseif (!filter_var($url, FILTER_VALIDATE_URL)) {
            $errors[] = 'URL không hợp lệ';
        }
        
        return empty($errors) ? ['valid' => true] : ['valid' => false, 'errors' => $errors];
    }
    
    /**
     * Validate enum (value must be in allowed list)
     */
    public static function enum($value, array $allowed, $fieldName = 'Giá trị') {
        if (!in_array($value, $allowed, true)) {
            return [
                'valid' => false,
                'errors' => ["$fieldName không hợp lệ. Cho phép: " . implode(', ', $allowed)]
            ];
        }
        
        return ['valid' => true];
    }
}
?>
