<?php

namespace KwathuSpace\Models;

use Exception;
use KwathuSpace\Utils\Security;

class User extends BaseModel {
    protected $table = 'users';

    public function __construct() {
        parent::__construct();
    }

    public function create($userData) {
        try {
            $this->validateRequired($userData, ['email', 'password', 'user_type']);
            
            // Check if user already exists
            $existingUser = $this->db->from($this->table)
                ->select('*')
                ->eq('email', $userData['email'])
                ->execute();
            
            if (!empty($existingUser->data)) {
                throw new Exception('User with this email already exists');
            }

            // Hash password
            $userData['password'] = Security::hashPassword($userData['password']);
            $userData['created_at'] = date('Y-m-d H:i:s');
            $userData['updated_at'] = date('Y-m-d H:i:s');

            // Insert user
            $result = $this->db->from($this->table)
                ->insert($userData)
                ->execute();

            if (empty($result->data)) {
                throw new Exception('Failed to create user');
            }

            return $result->data[0];
        } catch (Exception $e) {
            $this->handleException($e, 'User::create');
        }
    }

    public function findByEmail($email) {
        try {
            $result = $this->db->from($this->table)
                ->select('*')
                ->eq('email', $email)
                ->execute();

            return !empty($result->data) ? $result->data[0] : null;
        } catch (Exception $e) {
            $this->handleException($e, 'User::findByEmail');
        }
    }

    public function findById($id) {
        try {
            $result = $this->db->from($this->table)
                ->select('*')
                ->eq('id', $id)
                ->execute();

            return !empty($result->data) ? $result->data[0] : null;
        } catch (Exception $e) {
            $this->handleException($e, 'User::findById');
        }
    }

    public function update($id, $data) {
        try {
            $data['updated_at'] = date('Y-m-d H:i:s');
            
            $result = $this->db->from($this->table)
                ->update($data)
                ->eq('id', $id)
                ->execute();

            return !empty($result->data) ? $result->data[0] : null;
        } catch (Exception $e) {
            $this->handleException($e, 'User::update');
        }
    }

    public function verifyPassword($password, $hash) {
        return Security::verifyPassword($password, $hash);
    }

    public function updateLastLogin($userId) {
        return $this->update($userId, ['last_login' => date('Y-m-d H:i:s')]);
    }
}