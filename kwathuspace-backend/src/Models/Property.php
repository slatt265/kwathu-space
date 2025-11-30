<?php

namespace KwathuSpace\Models;

use Exception;

class Property extends BaseModel {
    protected $table = 'properties';

    public function __construct() {
        parent::__construct();
    }

    public function create($propertyData) {
        try {
            $this->validateRequired($propertyData, [
                'title', 'price', 'location', 'property_type', 'user_id'
            ]);

            $propertyData['created_at'] = date('Y-m-d H:i:s');
            $propertyData['updated_at'] = date('Y-m-d H:i:s');
            $propertyData['status'] = 'active';

            $result = $this->db->from($this->table)
                ->insert($propertyData)
                ->execute();

            if (empty($result->data)) {
                throw new Exception('Failed to create property');
            }

            return $result->data[0];
        } catch (Exception $e) {
            $this->handleException($e, 'Property::create');
        }
    }

    public function findById($id) {
        try {
            $result = $this->db->from($this->table)
                ->select('*, users(name, email, phone, verification_status)')
                ->eq('id', $id)
                ->execute();

            return !empty($result->data) ? $result->data[0] : null;
        } catch (Exception $e) {
            $this->handleException($e, 'Property::findById');
        }
    }

    public function search($filters = [], $page = 1, $limit = 10) {
        try {
            $query = $this->db->from($this->table)
                ->select('*, users(name, email, phone, verification_status)');

            // Apply filters
            if (!empty($filters['location'])) {
                $query->ilike('location', '%' . $filters['location'] . '%');
            }

            if (!empty($filters['property_type'])) {
                $query->eq('property_type', $filters['property_type']);
            }

            if (!empty($filters['min_price'])) {
                $query->gte('price', $filters['min_price']);
            }

            if (!empty($filters['max_price'])) {
                $query->lte('price', $filters['max_price']);
            }

            if (!empty($filters['verified_only'])) {
                $query->eq('verification_status', 'verified');
            }

            if (!empty($filters['bedrooms'])) {
                $query->gte('bedrooms', $filters['bedrooms']);
            }

            // Pagination
            $offset = ($page - 1) * $limit;
            $query->range($offset, $limit);

            // Order by
            $query->order('created_at', ['ascending' => false]);

            $result = $query->execute();

            return [
                'data' => $result->data,
                'total' => $this->getTotalCount($filters),
                'page' => $page,
                'limit' => $limit
            ];
        } catch (Exception $e) {
            $this->handleException($e, 'Property::search');
        }
    }

    private function getTotalCount($filters) {
        try {
            $query = $this->db->from($this->table)
                ->select('id', ['count' => 'exact']);

            if (!empty($filters['location'])) {
                $query->ilike('location', '%' . $filters['location'] . '%');
            }

            if (!empty($filters['property_type'])) {
                $query->eq('property_type', $filters['property_type']);
            }

            if (!empty($filters['verified_only'])) {
                $query->eq('verification_status', 'verified');
            }

            $result = $query->execute();
            return $result->count;
        } catch (Exception $e) {
            return 0;
        }
    }

    public function getUserProperties($userId, $page = 1, $limit = 10) {
        try {
            $offset = ($page - 1) * $limit;
            
            $result = $this->db->from($this->table)
                ->select('*')
                ->eq('user_id', $userId)
                ->range($offset, $limit)
                ->order('created_at', ['ascending' => false])
                ->execute();

            return [
                'data' => $result->data,
                'total' => $this->getUserPropertiesCount($userId),
                'page' => $page,
                'limit' => $limit
            ];
        } catch (Exception $e) {
            $this->handleException($e, 'Property::getUserProperties');
        }
    }

    private function getUserPropertiesCount($userId) {
        try {
            $result = $this->db->from($this->table)
                ->select('id', ['count' => 'exact'])
                ->eq('user_id', $userId)
                ->execute();
            
            return $result->count;
        } catch (Exception $e) {
            return 0;
        }
    }

    public function updateStatus($id, $status) {
        try {
            $result = $this->db->from($this->table)
                ->update([
                    'status' => $status,
                    'updated_at' => date('Y-m-d H:i:s')
                ])
                ->eq('id', $id)
                ->execute();

            return !empty($result->data);
        } catch (Exception $e) {
            $this->handleException($e, 'Property::updateStatus');
        }
    }
}