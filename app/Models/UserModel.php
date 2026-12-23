<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    private const CUSTOMER_ROLE_ID = 2;

    protected $table = 'mt_users';
    protected $allowedFields = ['name', 'email', 'password', 'role_id'];

    public function findWithRole(int $id): ?array
    {
        return $this->select('mt_users.*, mt_roles.name AS role')
            ->join('mt_roles', 'mt_roles.id = mt_users.role_id')
            ->find($id);
    }

    public function findByEmail(string $email): ?array
    {
        return $this->where('email', $email)->first();
    }

    public function customers(): array
    {
        return $this->select('id, name, email')
            ->where('role_id', self::CUSTOMER_ROLE_ID)
            ->orderBy('id', 'DESC')
            ->findAll();
    }

    public function emailTaken(string $email, int $exceptId): bool
    {
        return $this->where('email', $email)->where('id !=', $exceptId)->countAllResults() > 0;
    }

    public function saveCustomer(int $id, array $data): void
    {
        $data['role_id'] = self::CUSTOMER_ROLE_ID;
        if ($id) {
            $this->where('role_id', self::CUSTOMER_ROLE_ID)->update($id, $data);
        } else {
            $this->insert($data);
        }
    }

    public function deleteCustomer(int $id): void
    {
        $this->where('role_id', self::CUSTOMER_ROLE_ID)->delete($id);
    }
}
