<?php
/** The before-fix live probe is preserved in6ade8994f9, not current acceptance. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
echo "Historical live diagnosis archived at6ade8994f9:tests/real-estate-browser-audit.php.\n";
echo "No current probe executed. Use tests/real-estate-browser.php for current acceptance; tests/real-estate-audit.php pins the old backend.\n";
