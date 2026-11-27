<?php

class Reservation
{
    // MySQL error codes we can safely retry: deadlock, lock wait timeout
    private const RETRYABLE_ERRORS = [1213, 1205];
    private const MAX_ATTEMPTS = 3;

    private Database $db;

    public function __construct()
    {
        $this->db = new Database;
    }

    /* ------------------------------------------------------------------
       Reading
       ------------------------------------------------------------------ */

    /**
     * Bookings list for the back-office, newest first, with optional filters.
     * Filters are added as bound parameters, never concatenated into the SQL.
     */
    public function findAll(?string $date = null, ?string $status = null): array
    {
        $where = [];
        $params = [];

        if ($date) {
            $where[] = 'booking_date = :date';
            $params[':date'] = $date;
        }
        if ($status) {
            $where[] = 'status = :status';
            $params[':status'] = $status;
        }

        $sql = 'SELECT id, full_name, phone, email, booking_date, time_slot, guests, message, status, created_at
                FROM reservations'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY created_at DESC, id DESC';

        $this->db->query($sql);
        foreach ($params as $name => $value) {
            $this->db->bind($name, $value);
        }

        return $this->db->resultSet();
    }

    /**
     * Guests booked per time slot on a date (cancelled excluded), e.g. ['12:00' => 36, '13:30' => 8, '15:00' => 0]
     */
    public function slotTotals(string $date): array
    {
        $this->db->query(
            "SELECT TIME_FORMAT(time_slot, '%H:%i') AS slot, SUM(guests) AS total
             FROM reservations
             WHERE booking_date = :date AND status <> 'cancelled'
             GROUP BY time_slot"
        );
        $this->db->bind(':date', $date);

        $totals = array_fill_keys(TIME_SLOTS, 0);
        foreach ($this->db->resultSet() as $row) {
            $totals[$row->slot] = (int) $row->total;
        }
        return $totals;
    }

    /**
     * Total guests already booked for a date + time slot (cancelled bookings don't count).
     * With $forUpdate = true (inside a transaction) the matching rows and the gap around
     * them are locked, so no other booking can be added to this slot until we commit.
     */
    public function bookedGuests(string $date, string $slot, bool $forUpdate = false): int
    {
        $sql = "SELECT COALESCE(SUM(guests), 0) AS total
                FROM reservations
                WHERE booking_date = :date
                  AND time_slot = :slot
                  AND status <> 'cancelled'";
        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $this->db->query($sql);
        $this->db->bind(':date', $date);
        $this->db->bind(':slot', $slot);

        return (int) $this->db->single()->total;
    }

    /* ------------------------------------------------------------------
       Writing
       ------------------------------------------------------------------ */

    /**
     * Saves the booking only if the slot still has room for it.
     *
     * Count + insert run in one transaction with the slot locked, so two guests
     * booking the last seats at the same moment can't push the slot over capacity.
     *
     * @return array{success: bool, id?: int, remaining?: int}
     */
    public function createIfAvailable(array $booking): array
    {
        return $this->transaction(function () use ($booking) {
            $booked = $this->bookedGuests($booking['booking_date'], $booking['time_slot'], true);

            if ($booked + $booking['guests'] > SLOT_CAPACITY) {
                return ['success' => false, 'remaining' => max(0, SLOT_CAPACITY - $booked)];
            }

            $this->db->query(
                'INSERT INTO reservations
                    (full_name, phone, email, booking_date, time_slot, guests, message)
                 VALUES
                    (:full_name, :phone, :email, :booking_date, :time_slot, :guests, :message)'
            );
            $this->db->bind(':full_name', $booking['full_name']);
            $this->db->bind(':phone', $booking['phone']);
            $this->db->bind(':email', $booking['email']);
            $this->db->bind(':booking_date', $booking['booking_date']);
            $this->db->bind(':time_slot', $booking['time_slot']);
            $this->db->bind(':guests', $booking['guests']);
            $this->db->bind(':message', $booking['message']); // null when empty
            $this->db->execute();

            return ['success' => true, 'id' => (int) $this->db->lastInsertId()];
        });
    }

    /**
     * Changes a booking's status.
     * Re-activating a cancelled booking takes seats again, so it re-checks the slot capacity.
     *
     * @return array{success: bool, message: string}
     */
    public function updateStatus(int $id, string $status): array
    {
        if (!in_array($status, BOOKING_STATUSES, true)) {
            return ['success' => false, 'message' => 'Invalid status.'];
        }

        return $this->transaction(function () use ($id, $status) {
            $this->db->query('SELECT id, booking_date, time_slot, guests, status FROM reservations WHERE id = :id FOR UPDATE');
            $this->db->bind(':id', $id);
            $booking = $this->db->single();

            if (!$booking) {
                return ['success' => false, 'message' => "Booking #$id was not found."];
            }
            if ($booking->status === $status) {
                return ['success' => true, 'message' => "Booking #$id is already $status."];
            }

            if ($booking->status === 'cancelled') {
                $booked = $this->bookedGuests($booking->booking_date, $booking->time_slot, true);
                if ($booked + $booking->guests > SLOT_CAPACITY) {
                    return [
                        'success' => false,
                        'message' => "Booking #$id can't be restored: the slot already has $booked of "
                            . SLOT_CAPACITY . " guests and this booking is for {$booking->guests}.",
                    ];
                }
            }

            $this->db->query('UPDATE reservations SET status = :status WHERE id = :id');
            $this->db->bind(':status', $status);
            $this->db->bind(':id', $id);
            $this->db->execute();

            return ['success' => true, 'message' => "Booking #$id is now $status."];
        });
    }

    /* ------------------------------------------------------------------
       Helpers
       ------------------------------------------------------------------ */

    /**
     * Runs $work inside a transaction and commits.
     * A result with success = false is rolled back (nothing was written).
     * Two requests locking the same slot can deadlock; MySQL cancels one of them.
     * Waiting a moment and retrying is the standard fix.
     */
    private function transaction(callable $work): array
    {
        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            try {
                $this->db->beginTransaction();
                $result = $work();

                if ($result['success']) {
                    $this->db->commit();
                } else {
                    $this->db->rollBack();
                }
                return $result;
            } catch (PDOException $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                $code = $e->errorInfo[1] ?? null;
                if (in_array($code, self::RETRYABLE_ERRORS, true) && $attempt < self::MAX_ATTEMPTS) {
                    usleep(random_int(20_000, 120_000));
                    continue;
                }
                throw $e;
            }
        }

        throw new RuntimeException('Transaction failed after ' . self::MAX_ATTEMPTS . ' attempts.');
    }
}
