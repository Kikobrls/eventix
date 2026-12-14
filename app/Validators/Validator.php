<?php

declare(strict_types=1);

namespace App\Validators;

/**
 * Aturan validasi berbasis string, mis. 'required|email|max:150'.
 * Validator domain yang lebih spesifik dapat membungkus kelas ini.
 */
final class Validator
{
    private array $errors = [];
    private array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function validate(array $rules): array
    {
        foreach ($rules as $field => $ruleString) {
            $value = $this->data[$field] ?? null;
            $rulesList = explode('|', $ruleString);
            $label = str_replace('_', ' ', $field);

            foreach ($rulesList as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                $isNullable = in_array('nullable', $rulesList, true);
                $isEmpty = $value === null || $value === '' || $value === [];

                if ($name === 'nullable') {
                    continue;
                }
                if ($isNullable && $isEmpty) {
                    break;
                }

                switch ($name) {
                    case 'required':
                        if ($isEmpty) {
                            $this->errors[$field] = ucfirst($label) . ' wajib diisi.';
                        }
                        break;
                    case 'email':
                        if (!$isEmpty && !filter_var((string) $value, FILTER_VALIDATE_EMAIL)) {
                            $this->errors[$field] = 'Format email tidak valid.';
                        }
                        break;
                    case 'min':
                        if (!$isEmpty && is_numeric($value) && (float) $value < (float) $param) {
                            $this->errors[$field] = ucfirst($label) . ' minimal ' . $param . '.';
                        }
                        break;
                    case 'max':
                        if (!$isEmpty && mb_strlen((string) $value) > (int) $param) {
                            $this->errors[$field] = ucfirst($label) . ' maksimal ' . $param . ' karakter.';
                        }
                        break;
                    case 'numeric':
                        if (!$isEmpty && !is_numeric($value)) {
                            $this->errors[$field] = ucfirst($label) . ' harus berupa angka.';
                        }
                        break;
                    case 'in':
                        $allowed = explode(',', (string) $param);
                        if (!$isEmpty && !in_array((string) $value, $allowed, true)) {
                            $this->errors[$field] = ucfirst($label) . ' tidak valid.';
                        }
                        break;
                    case 'date':
                        if (!$isEmpty && strtotime((string) $value) === false) {
                            $this->errors[$field] = ucfirst($label) . ' harus berupa tanggal.';
                        }
                        break;
                    case 'phone':
                        if (!$isEmpty && !preg_match('/^[0-9+\-\s]{8,20}$/', (string) $value)) {
                            $this->errors[$field] = 'Nomor WhatsApp tidak valid.';
                        }
                        break;
                }
                if (isset($this->errors[$field])) {
                    break;
                }
            }
        }
        return $this->errors;
    }

    public static function emailIsValid(string $email): bool
    {
        return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
    }
}
