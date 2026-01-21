<?php
function calculateSlabBill($units, $type) {
    if ($units <= 0) return 150.00; 

    if ($type == 'household') {
        if ($units <= 200) {
            return $units * 8.0;
        } elseif ($units <= 450) {
            return (200 * 8.0) + (($units - 200) * 12.0);
        } else {
            return (200 * 8.0) + (250 * 12.0) + (($units - 450) * 18.0);
        }
    }

    if ($type == 'commercial') {
        return $units * 5.0;
    }

    if ($type == 'industrial') {
        return $units * 3.0;
    }

    return $units * 5.0;
}
?>