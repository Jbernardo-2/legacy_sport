<?php
declare(strict_types=1);

final class Usuario
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function all(): array
    {
        return $this->db->query(
            'SELECT id,nombre,email,rol,estado,es_principal,created_at
             FROM usuarios_admin
             ORDER BY id DESC'
        )->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id,nombre,email,rol,estado,es_principal
             FROM usuarios_admin
             WHERE id=? LIMIT 1'
        );
        $statement->execute([$id]);
        $user = $statement->fetch();
        return $user ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id,nombre,email,rol,estado,es_principal
             FROM usuarios_admin
             WHERE email=? LIMIT 1'
        );
        $statement->execute([trim($email)]);
        $user = $statement->fetch();
        return $user ?: null;
    }

    public function authenticate(string $email, string $password): ?array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM usuarios_admin WHERE email=? AND estado="Activo" LIMIT 1'
        );
        $statement->execute([trim($email)]);
        $user = $statement->fetch();
        return $user && password_verify($password, $user['password_hash']) ? $user : null;
    }

    public function save(
        ?int $id,
        string $name,
        string $email,
        string $password,
        string $status,
        int $currentUserId
    ): ?int {
        $name = trim($name);
        $email = trim($email);
        $passwordLength = mb_strlen($password);

        if ($name === '' || mb_strlen($name) > 100) {
            throw new InvalidArgumentException('El nombre es obligatorio y no debe superar 100 caracteres.');
        }
        if ($email === '' || mb_strlen($email) > 180 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Ingresa un correo válido de hasta 180 caracteres.');
        }
        if (!in_array($status, ['Activo', 'Inactivo'], true)) {
            throw new InvalidArgumentException('El estado seleccionado no es válido.');
        }
        if (($id === null && ($passwordLength < 8 || $passwordLength > 128))
            || ($id !== null && $password !== '' && ($passwordLength < 8 || $passwordLength > 128))) {
            throw new InvalidArgumentException('La contraseña debe tener entre 8 y 128 caracteres.');
        }
        if ($id !== null && $id < 1) {
            throw new InvalidArgumentException('El usuario seleccionado no es válido.');
        }
        if ($id === $currentUserId && $status !== 'Activo') {
            throw new InvalidArgumentException('No puedes desactivar tu propio usuario.');
        }

        $this->db->beginTransaction();
        try {
            if ($id !== null) {
                $find = $this->db->prepare(
                    'SELECT id FROM usuarios_admin WHERE id=? FOR UPDATE'
                );
                $find->execute([$id]);
                if (!$find->fetch()) {
                    $this->db->commit();
                    return null;
                }
            }

            $duplicate = $this->db->prepare('SELECT id FROM usuarios_admin WHERE email=? LIMIT 1');
            $duplicate->execute([$email]);
            $duplicateId = $duplicate->fetchColumn();
            if ($duplicateId !== false && (int) $duplicateId !== $id) {
                throw new InvalidArgumentException('Ya existe un usuario con ese correo.');
            }

            if ($status === 'Inactivo') {
                $this->ensureAnotherActiveAdministrator($id);
            }

            if ($id === null) {
                $insert = $this->db->prepare(
                    'INSERT INTO usuarios_admin (nombre,email,password_hash,rol,estado)
                     VALUES (?,?,?,"Administrador",?)'
                );
                $insert->execute([
                    $name,
                    $email,
                    password_hash($password, PASSWORD_DEFAULT),
                    $status,
                ]);
                $id = (int) $this->db->lastInsertId();
            } elseif ($password === '') {
                $update = $this->db->prepare(
                    'UPDATE usuarios_admin
                     SET nombre=?,email=?,rol="Administrador",estado=?
                     WHERE id=?'
                );
                $update->execute([$name, $email, $status, $id]);
            } else {
                $update = $this->db->prepare(
                    'UPDATE usuarios_admin
                     SET nombre=?,email=?,password_hash=?,rol="Administrador",estado=?
                     WHERE id=?'
                );
                $update->execute([
                    $name,
                    $email,
                    password_hash($password, PASSWORD_DEFAULT),
                    $status,
                    $id,
                ]);
            }

            $this->db->commit();
            return $id;
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($exception->getCode() === '23000') {
                throw new InvalidArgumentException('Ya existe un usuario con ese correo.', 0, $exception);
            }
            throw $exception;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function delete(int $id, int $currentUserId): bool
    {
        if ($id < 1) {
            throw new InvalidArgumentException('El usuario seleccionado no es válido.');
        }
        if ($id === $currentUserId) {
            throw new InvalidArgumentException('No puedes eliminar tu propio usuario.');
        }

        $this->db->beginTransaction();
        try {
            $find = $this->db->prepare(
                'SELECT id,rol,estado FROM usuarios_admin WHERE id=? FOR UPDATE'
            );
            $find->execute([$id]);
            $user = $find->fetch();
            if (!$user) {
                $this->db->commit();
                return false;
            }

            if ($user['rol'] === 'Administrador' && $user['estado'] === 'Activo') {
                $this->ensureAnotherActiveAdministrator($id);
            }

            $delete = $this->db->prepare('DELETE FROM usuarios_admin WHERE id=?');
            $delete->execute([$id]);
            $this->db->commit();
            return $delete->rowCount() === 1;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function ensureAnotherActiveAdministrator(?int $excludedId): void
    {
        $sql = 'SELECT id FROM usuarios_admin WHERE rol="Administrador" AND estado="Activo"';
        $parameters = [];
        if ($excludedId !== null) {
            $sql .= ' AND id<>?';
            $parameters[] = $excludedId;
        }
        $statement = $this->db->prepare($sql . ' FOR UPDATE');
        $statement->execute($parameters);
        if ($statement->fetchColumn() === false) {
            throw new InvalidArgumentException('Debe quedar al menos un administrador activo.');
        }
    }
}
