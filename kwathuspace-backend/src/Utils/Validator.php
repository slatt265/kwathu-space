<?php

namespace KwathuSpace\Utils;

class Validator {
    public static function validate($data, $rules) {
        $errors = [];
        
        foreach ($rules as $field => $ruleString) {
            $rules = explode('|', $ruleString);
            $value = $data[$field] ?? null;
            
            foreach ($rules as $rule) {
                $ruleParts = explode(':', $rule);
                $ruleName = $ruleParts[0];
                $ruleValue = $ruleParts[1] ?? null;
                
                if (!$self::validateRule($field, $value, $ruleName, $ruleValue, $data)) {
                    $errors[$field][] = self::getErrorMessage($field, $ruleName, $ruleValue);
                }
            }
        }
        
        return [
            'success' => empty($errors),
            'errors' => $errors
        ];
    }
    
    private static function validateRule($field, $value, $rule, $ruleValue, $data) {
        switch ($rule) {
            case 'required':
                return !empty($value) || $value === '0' || $value === 0;
                
            case 'email':
                return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
                
            case 'string':
                return is_string($value);
                
            case 'numeric':
                return is_numeric($value);
                
            case 'integer':
                return filter_var($value, FILTER_VALIDATE_INT) !== false;
                
            case 'min':
                if (is_numeric($value)) {
                    return $value >= $ruleValue;
                } elseif (is_string($value)) {
                    return strlen($value) >= $ruleValue;
                }
                return false;
                
            case 'max':
                if (is_numeric($value)) {
                    return $value <= $ruleValue;
                } elseif (is_string($value)) {
                    return strlen($value) <= $ruleValue;
                }
                return false;
                
            case 'in':
                $allowedValues = explode(',', $ruleValue);
                return in_array($value, $allowedValues);
                
            case 'array':
                return is_array($value);
                
            case 'sometimes':
                return true; // Only validate if present
                
            case 'required_if':
                list($otherField, $expectedValue) = explode(',', $ruleValue);
                if (($data[$otherField] ?? null) == $expectedValue) {
                    return !empty($value);
                }
                return true;
                
            default:
                return true;
        }
    }
    
    private static function getErrorMessage($field, $rule, $ruleValue) {
        $messages = [
            'required' => "The {$field} field is required",
            'email' => "The {$field} must be a valid email address",
            'string' => "The {$field} must be a string",
            'numeric' => "The {$field} must be a number",
            'integer' => "The {$field} must be an integer",
            'min' => "The {$field} must be at least {$ruleValue}",
            'max' => "The {$field} may not be greater than {$ruleValue}",
            'in' => "The {$field} must be one of: {$ruleValue}",
            'array' => "The {$field} must be an array",
            'required_if' => "The {$field} field is required when {$ruleValue}"
        ];
        
        return $messages[$rule] ?? "The {$field} field is invalid";
    }
    
    public static function sanitize($data, $rules) {
        $sanitized = [];
        
        foreach ($rules as $field => $filters) {
            if (isset($data[$field])) {
                $value = $data[$field];
                
                foreach (explode('|', $filters) as $filter) {
                    switch ($filter) {
                        case 'trim':
                            $value = trim($value);
                            break;
                        case 'escape':
                            $value = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
                            break;
                        case 'lowercase':
                            $value = strtolower($value);
                            break;
                        case 'uppercase':
                            $value = strtoupper($value);
                            break;
                        case 'integer':
                            $value = (int) $value;
                            break;
                        case 'float':
                            $value = (float) $value;
                            break;
                        case 'string':
                            $value = (string) $value;
                            break;
                    }
                }
                
                $sanitized[$field] = $value;
            }
        }
        
        return $sanitized;
    }
}