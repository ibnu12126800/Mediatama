<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class Setup extends Seeder
{
    public function run()
    {
        if ($this->db->tableExists('mt_users')) {
            throw new \RuntimeException('Database sudah terpasang.');
        }
        $password = bin2hex(random_bytes(10));
        foreach (explode(';', file_get_contents(APPPATH . 'Database/schema.sql')) as $sql) {
            if (trim($sql) !== '') {
                $this->db->query(trim($sql));
            }
        }
        $this->db->table('mt_users')->insert([
            'name' => 'Admin', 'email' => 'admin@mediatama.test', 'role_id' => 1,
            'password' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        echo "admin@mediatama.test  $password\n";
    }
}
