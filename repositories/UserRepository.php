<?php
/**
 * User Repository
 */

require_once __DIR__ . '/../models/User.php';

class UserRepository {
    private $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function findById($id) {
        $stmt = $this->db->prepare("SELECT * FROM `users` WHERE `id` = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? new User($row) : null;
    }

    public function findByEmail($email) {
        $stmt = $this->db->prepare("SELECT * FROM `users` WHERE `email` = :email");
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return $row ? new User($row) : null;
    }

    public function create(User $user) {
        $stmt = $this->db->prepare("
            INSERT INTO `users` (`full_name`, `email`, `password_hash`, `role`)
            VALUES (:full_name, :email, :password_hash, :role)
        ");
        $stmt->execute([
            'full_name' => $user->fullName,
            'email' => $user->email,
            'password_hash' => $user->passwordHash,
            'role' => $user->role
        ]);
        $user->id = $this->db->lastInsertId();
        return $user;
    }

    public function update(User $user) {
        $stmt = $this->db->prepare("
            UPDATE `users`
            SET `full_name` = :full_name, `email` = :email, `role` = :role
            WHERE `id` = :id
        ");
        return $stmt->execute([
            'id' => $user->id,
            'full_name' => $user->fullName,
            'email' => $user->email,
            'role' => $user->role
        ]);
    }

    public function getAll($role = null) {
        $sql = "SELECT * FROM `users`";
        $params = [];
        if ($role) {
            $sql .= " WHERE `role` = :role";
            $params['role'] = $role;
        }
        $sql .= " ORDER BY `created_at` DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $users = [];
        foreach ($rows as $row) {
            $users[] = new User($row);
        }
        return $users;
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM `users` WHERE `id` = :id");
        return $stmt->execute(['id' => $id]);
    }

    public function changePassword($id, $hashedPassword) {
        $stmt = $this->db->prepare("UPDATE `users` SET `password_hash` = :password_hash WHERE `id` = :id");
        return $stmt->execute([
            'id' => $id,
            'password_hash' => $hashedPassword
        ]);
    }
}

