<?php
include("connection/database.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? ($_POST['id'] ? 'edit' : 'add');

    $id      = $_POST['id'] ?? null;
    $name    = $_POST['name'] ?? null;
    $email   = $_POST['email'] ?? null;
    $service = $_POST['service'] ?? null;
    $date    = $_POST['date'] ?? null;
    $time    = $_POST['time'] ?? null; // NOW captured for both add AND edit

    $success = false;
    $message = "Operation failed.";

    if ($action === 'add') {
        // Check for time conflicts (1-hour buffer)
        if (hasTimeConflict($conn, $date, $time)) {
            echo "Time slot unavailable. Please choose a time at least 1 hour apart from existing appointments.";
            exit;
        }

        $sql = "INSERT INTO clients (name, email, service, date, time) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);

        $success = $stmt->execute([$name, $email, $service, $date, $time]);
        if ($success) $message = "Client appointment added successfully";

    } elseif ($action === 'edit') {
        // Check for time conflicts (excluding current appointment)
        if (hasTimeConflict($conn, $date, $time, $id)) {
            echo "Time slot unavailable. Please choose a time at least 1 hour apart from existing appointments.";
            exit;
        }

        // UPDATE: Now includes time field
        $sql = "UPDATE clients 
                SET name = ?, email = ?, service = ?, date = ?, time = ? 
                WHERE client_id = ?";
        $stmt = $conn->prepare($sql);

        $success = $stmt->execute([$name, $email, $service, $date, $time, $id]);
        if ($success) $message = "Client appointment updated successfully";

    } elseif ($action === 'delete') {
        $sql = "DELETE FROM clients WHERE client_id = ?";
        $stmt = $conn->prepare($sql);

        $success = $stmt->execute([(int)$id]);
        if ($success) $message = "Client appointment deleted successfully";

    } else {
        $message = "Invalid action";
    }

    echo $message;
}

/**
 * Check if the requested time conflicts with existing appointments
 * Requires 1-hour buffer between appointments on the same date
 */
function hasTimeConflict($conn, $date, $time, $excludeId = null) {
    // Convert time to DateTime for calculation
    $requestedTime = strtotime($time);
    
    // Calculate 1-hour buffer (before and after)
    $bufferStart = date('H:i:s', strtotime('-1 hour', $requestedTime));
    $bufferEnd = date('H:i:s', strtotime('+1 hour', $requestedTime));

    // Query to find conflicting appointments
    $sql = "SELECT client_id, time 
            FROM clients 
            WHERE date = :date 
            AND time > :buffer_start 
            AND time < :buffer_end";
    
    // If editing, exclude the current appointment
    if ($excludeId) {
        $sql .= " AND client_id != :exclude_id";
    }

    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':date', $date);
    $stmt->bindValue(':buffer_start', $bufferStart);
    $stmt->bindValue(':buffer_end', $bufferEnd);
    
    if ($excludeId) {
        $stmt->bindValue(':exclude_id', $excludeId, PDO::PARAM_INT);
    }
    
    $stmt->execute();
    $conflicts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return count($conflicts) > 0;
}
?>