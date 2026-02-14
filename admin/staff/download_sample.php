<?php
require_once '../includes/config.php';
require_once '../simplexlsxgen-master/src/SimpleXLSXGen.php';

use Shuchkin\SimpleXLSXGen;

$staff = [
    ['Id', 'IppisNo', 'FullName', 'Surname', 'FirstName', 'MiddleName', 'Department', 'Email', 'Status'],
    [1, '123456', 'test test test', 'test', 'test', 'test', 'test', 'testtest@example.com', 'Active'],
];

// Create spreadsheet from array
$xlsx = SimpleXLSXGen::fromArray($staff);

// Download the file
$xlsx->downloadAs('staff_import_sample.xlsx');

exit;
?>