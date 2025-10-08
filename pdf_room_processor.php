<?php
// Enhanced PDF Processing for Room Availability
// This script processes uploaded PDF files to extract room availability information

require_once 'vendor/autoload.php';

use Smalot\PdfParser\Parser;

function extractRoomDataFromPDF($filePath) {
    try {
        $parser = new Parser();
        $pdf = $parser->parseFile($filePath);
        $text = $pdf->getText();
        
        // Extract room names and availability
        $roomData = [];
        
        // Common room patterns
        $roomPatterns = [
            '/(CS-\d+)/i',           // CS-101, CS-102, etc.
            '/(LAB-\d+)/i',          // LAB-101, LAB-102, etc.
            '/(Room\s+\d+)/i',       // Room 101, Room 102, etc.
            '/(\w+\s+\d+)/i'         // General pattern for room names
        ];
        
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
        $timeSlots = [
            '8:30', '10:00', '11:30', '1:00', '1:30', '3:00', '4:30',
            '8:30-10:00', '10:00-11:30', '11:30-1:00', '1:30-3:00', '3:00-4:30'
        ];
        
        // Extract room names
        $rooms = [];
        foreach ($roomPatterns as $pattern) {
            preg_match_all($pattern, $text, $matches);
            if (!empty($matches[1])) {
                $rooms = array_merge($rooms, $matches[1]);
            }
        }
        
        // Remove duplicates and clean up
        $rooms = array_unique($rooms);
        $rooms = array_filter($rooms, function($room) {
            return strlen(trim($room)) > 2;
        });
        
        // If no rooms found, use default rooms
        if (empty($rooms)) {
            $rooms = ['CS-101', 'CS-102', 'CS-103', 'CS-104', 'CS-105', 'CS-106', 'CS-107', 'CS-108', 'LAB-101', 'LAB-102', 'LAB-103'];
        }
        
        // Extract occupied slots
        $occupiedSlots = [];
        
        // Look for patterns indicating occupied rooms
        $occupiedPatterns = [
            '/(\w+)\s+(\w+)\s+(\d+:\d+)/i',  // Room Day Time
            '/(\w+-\d+)\s+(\w+)\s+(\d+)/i',   // CS-101 Monday 1
        ];
        
        foreach ($occupiedPatterns as $pattern) {
            preg_match_all($pattern, $text, $matches, PREG_SET_ORDER);
            foreach ($matches as $match) {
                if (count($match) >= 4) {
                    $room = trim($match[1]);
                    $day = trim($match[2]);
                    $time = trim($match[3]);
                    
                    // Convert time to slot number
                    $slot = convertTimeToSlot($time);
                    if ($slot) {
                        $occupiedSlots[] = [
                            'room' => $room,
                            'day' => $day,
                            'slot' => $slot
                        ];
                    }
                }
            }
        }
        
        return [
            'success' => true,
            'rooms' => array_values($rooms),
            'occupied_slots' => $occupiedSlots,
            'total_rooms' => count($rooms),
            'extracted_text' => substr($text, 0, 500) // First 500 chars for debugging
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage(),
            'rooms' => ['CS-101', 'CS-102', 'CS-103', 'CS-104', 'CS-105', 'CS-106', 'CS-107', 'CS-108', 'LAB-101', 'LAB-102', 'LAB-103'],
            'occupied_slots' => []
        ];
    }
}

function convertTimeToSlot($time) {
    $timeSlots = [
        '8:30' => 1, '8:30-10:00' => 1,
        '10:00' => 2, '10:00-11:30' => 2,
        '11:30' => 3, '11:30-1:00' => 3,
        '1:30' => 4, '1:30-3:00' => 4,
        '3:00' => 5, '3:00-4:30' => 5
    ];
    
    foreach ($timeSlots as $timePattern => $slot) {
        if (strpos($time, $timePattern) !== false) {
            return $slot;
        }
    }
    
    // Try to extract hour and convert
    if (preg_match('/(\d+):(\d+)/', $time, $matches)) {
        $hour = intval($matches[1]);
        if ($hour >= 8 && $hour < 10) return 1;
        if ($hour >= 10 && $hour < 12) return 2;
        if ($hour >= 12 && $hour < 14) return 3;
        if ($hour >= 14 && $hour < 16) return 4;
        if ($hour >= 16 && $hour < 18) return 5;
    }
    
    return null;
}

function processRoomPDFToDatabase($filePath, $conn) {
    try {
        // Extract data from PDF
        $pdfData = extractRoomDataFromPDF($filePath);
        
        if (!$pdfData['success']) {
            return $pdfData;
        }
        
        // Clear existing room schedule data
        $conn->query("DELETE FROM room_schedule");
        
        $rooms = $pdfData['rooms'];
        $occupiedSlots = $pdfData['occupied_slots'];
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
        $slots = [1, 2, 3, 4, 5];
        
        $roomsProcessed = 0;
        
        // Create occupied slots lookup
        $occupiedLookup = [];
        foreach ($occupiedSlots as $slot) {
            $key = $slot['room'] . '_' . $slot['day'] . '_' . $slot['slot'];
            $occupiedLookup[$key] = true;
        }
        
        // Insert room schedule data
        foreach ($rooms as $room) {
            foreach ($days as $day) {
                foreach ($slots as $slot) {
                    $key = $room . '_' . $day . '_' . $slot;
                    $isAllocated = isset($occupiedLookup[$key]);
                    
                    $stmt = $conn->prepare("INSERT INTO room_schedule (room_name, day_of_week, slot_number, is_allocated, class_name, subject, teacher) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $class_name = $isAllocated ? 'Occupied' : null;
                    $subject = $isAllocated ? 'Scheduled' : null;
                    $teacher = $isAllocated ? 'System' : null;
                    
                    $stmt->bind_param("ssiisss", $room, $day, $slot, $isAllocated, $class_name, $subject, $teacher);
                    if ($stmt->execute()) {
                        $roomsProcessed++;
                    }
                }
            }
        }
        
        return [
            'success' => true,
            'rooms_processed' => $roomsProcessed,
            'rooms_found' => count($rooms),
            'occupied_slots_found' => count($occupiedSlots),
            'extracted_text' => $pdfData['extracted_text'] ?? ''
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage(),
            'rooms_processed' => 0
        ];
    }
}

// Test function to process a PDF file
if (isset($_GET['test']) && isset($_GET['file'])) {
    $filePath = $_GET['file'];
    if (file_exists($filePath)) {
        $result = processRoomPDFToDatabase($filePath, $conn);
        echo "<pre>";
        print_r($result);
        echo "</pre>";
    } else {
        echo "File not found: " . $filePath;
    }
}
?>


