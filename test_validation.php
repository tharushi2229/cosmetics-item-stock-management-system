<?php
// Test script to verify the validation logic
echo "Testing validation logic for issue quantity <= current stock + load quantity\n\n";

// Test cases
$test_cases = [
    [
        'current_stock' => 100,
        'load_qty' => 50,
        'issue_qty' => 120,
        'expected' => false, // Should fail: 120 > 100 + 50 = 150
        'description' => 'Issue quantity exceeds available stock after load'
    ],
    [
        'current_stock' => 100,
        'load_qty' => 50,
        'issue_qty' => 150,
        'expected' => true, // Should pass: 150 == 100 + 50 = 150
        'description' => 'Issue quantity equals available stock after load'
    ],
    [
        'current_stock' => 100,
        'load_qty' => 50,
        'issue_qty' => 100,
        'expected' => true, // Should pass: 100 < 100 + 50 = 150
        'description' => 'Issue quantity less than available stock after load'
    ],
    [
        'current_stock' => 0,
        'load_qty' => 100,
        'issue_qty' => 50,
        'expected' => true, // Should pass: 50 <= 0 + 100 = 100
        'description' => 'No current stock, but load quantity allows issuing'
    ]
];

foreach ($test_cases as $index => $test) {
    $is_valid = ($test['issue_qty'] <= ($test['current_stock'] + $test['load_qty']));
    $status = $is_valid === $test['expected'] ? 'PASS' : 'FAIL';
    
    echo "Test " . ($index + 1) . ": {$test['description']}\n";
    echo "Current Stock: {$test['current_stock']}, Load Qty: {$test['load_qty']}, Issue Qty: {$test['issue_qty']}\n";
    echo "Available after load: " . ($test['current_stock'] + $test['load_qty']) . "\n";
    echo "Expected: " . ($test['expected'] ? 'VALID' : 'INVALID') . "\n";
    echo "Actual: " . ($is_valid ? 'VALID' : 'INVALID') . "\n";
    echo "Status: $status\n\n";
}

echo "Validation logic test completed.\n";
?>
