<?php

class MenuItem
{
    private Database $db;

    public function __construct()
    {
        $this->db = new Database;
    }

    // Dishes shown on the website
    public function findActive(): array
    {
        $this->db->query('SELECT * FROM menu_items WHERE is_active = 1 ORDER BY sort_order, id');
        return $this->db->resultSet();
    }

    // All dishes, for the back-office
    public function findAll(): array
    {
        $this->db->query('SELECT * FROM menu_items ORDER BY sort_order, id');
        return $this->db->resultSet();
    }

    public function find(int $id)
    {
        $this->db->query('SELECT * FROM menu_items WHERE id = :id');
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    // Next free position, so a new dish goes to the end of the menu by default
    public function nextSortOrder(): int
    {
        $this->db->query('SELECT COALESCE(MAX(sort_order), 0) + 10 AS next FROM menu_items');
        return (int) $this->db->single()->next;
    }

    public function create(array $dish): int
    {
        $this->db->query(
            'INSERT INTO menu_items (name, description, price, image, sort_order, is_active)
             VALUES (:name, :description, :price, :image, :sort_order, :is_active)'
        );
        $this->bindDish($dish);
        $this->db->bind(':image', $dish['image']);
        $this->db->execute();

        return (int) $this->db->lastInsertId();
    }

    // $dish['image'] is only updated when a new image was uploaded
    public function update(int $id, array $dish): void
    {
        $this->db->query(
            'UPDATE menu_items
             SET name = :name, description = :description, price = :price,
                 sort_order = :sort_order, is_active = :is_active'
            . (isset($dish['image']) ? ', image = :image' : '')
            . ' WHERE id = :id'
        );
        $this->bindDish($dish);
        if (isset($dish['image'])) {
            $this->db->bind(':image', $dish['image']);
        }
        $this->db->bind(':id', $id);
        $this->db->execute();
    }

    public function setActive(int $id, bool $active): void
    {
        $this->db->query('UPDATE menu_items SET is_active = :active WHERE id = :id');
        $this->db->bind(':active', $active ? 1 : 0);
        $this->db->bind(':id', $id);
        $this->db->execute();
    }

    public function delete(int $id): void
    {
        $this->db->query('DELETE FROM menu_items WHERE id = :id');
        $this->db->bind(':id', $id);
        $this->db->execute();
    }

    private function bindDish(array $dish): void
    {
        $this->db->bind(':name', $dish['name']);
        $this->db->bind(':description', $dish['description']);
        $this->db->bind(':price', $dish['price']);          // string like "75.00": exact for DECIMAL
        $this->db->bind(':sort_order', $dish['sort_order']);
        $this->db->bind(':is_active', $dish['is_active']);
    }
}
