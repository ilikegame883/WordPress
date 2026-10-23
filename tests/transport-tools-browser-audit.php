<?php
/** Historical live defect expectations retired after772 correction; not an acceptance test. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
echo json_encode([
    'mode'=>'Retired before-change public browser probes, NOT current correctness passes',
    'historicalRevision'=>'6b32073fe4:tests/transport-tools-browser-audit.php',
    'historicalParkingObservations'=>16,
    'currentAcceptance'=>['tests/parking-browser.php','tests/ev-charger-browser.php'],
    'note'=>'Pinned PHP transport diagnosis remains in tests/transport-tools-audit.php; do not restore old live defects as acceptance.'
],JSON_PRETTY_PRINT).PHP_EOL;
