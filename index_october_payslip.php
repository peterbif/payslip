<?php
// Include the class
require_once 'vendor/PdfToText.php';  // Adjust path

require_once 'admin/includes/config.php';

$database = new Database();
$db = $database->connect();

$uploadId = 439;  // Your October upload_payslip.Id
$docPath = '/home4/uchibada/public_html/payslip/admin/uploads/payslips/355OCTOBER2025.pdf';  // Full server path

// Clear old index
$db->prepare("DELETE FROM payslip_index WHERE upload_id = ?")->execute([$uploadId]);

// Load the PDF (this is efficient - doesn't explode memory immediately)
$pdf = new PdfToText($docPath);

// Get total pages (quick operation)
$pageCount = $pdf->PageCount;
echo "Total pages: $pageCount<br>";

// Optional flags for better handling (experiment if needed)
// $pdf->Options = PdfToText::PDFOPT_NO_PAGE_SEPARATOR | PdfToText::PDFOPT_REPEAT_SEPARATOR;

for ($pageNumber = 1; $pageNumber <= $pageCount; $pageNumber++) {
    try {
        // Extract text from ONE page only - keeps memory very low
        $pageText = $pdf->GetPageText($pageNumber);

        $identifier = null;

        // Your existing regex logic
        if (preg_match('/IPPIS\s*Number\s*:\s*(\d{6})/i', $pageText, $m)) {
            $identifier = trim($m[1]);
        } elseif (preg_match('/Employee\s*Number\s*:\s*(\d{4,6})/i', $pageText, $m)) {
            $identifier = trim($m[1]);
        } elseif (preg_match('/File\s*Number\s*:\s*([A-Z]*[\.\s]*\d+)/i', $pageText, $m)) {
            $raw = trim($m[1]);
            $identifier = preg_replace('/[^A-Z0-9]/', '', strtoupper($raw));
        }

        if ($identifier) {
            $stmt = $db->prepare("INSERT IGNORE INTO payslip_index (upload_id, identifier, page_number) VALUES (?, ?, ?)");
            $stmt->execute([$uploadId, $identifier, $pageNumber]);
            echo "Indexed: $identifier on page $pageNumber<br>";
        }

        // Force cleanup
        unset($pageText);
        gc_collect_cycles();

        // Optional: Log progress every 100 pages
        if ($pageNumber % 100 === 0) {
            echo "Processed $pageNumber pages...<br>";
            flush();
        }

    } catch (Exception $e) {
        echo "Error on page $pageNumber: " . $e->getMessage() . "<br>";
    }
}

echo "Indexing complete! Total pages processed: $pageCount";