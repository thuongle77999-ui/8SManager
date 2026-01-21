<?php
/**
 * Script to add section visibility checks to all frontend pages
 * Run once to update all pages: php apply_visibility_checks.php
 */

// Pages that need visibility checks
$pages_to_fix = [
    'nhat.php' => 'nhat',
    'duc.php' => 'duc', 
    'han.php' => 'han',
    'xkldjp.php' => 'xkldjp',
    'xkldhan.php' => 'xkldhan',
    'xklddailoan.php' => 'xklddailoan',
    'xkldchauau.php' => 'xkldchauau',
    've-icogroup.php' => 've-icogroup',
    'huong-nghiep.php' => 'huong-nghiep',
    'icocareer.php' => 'icocareer',
    'icocollege.php' => 'icocollege',
    'icoschool.php' => 'icoschool',
    'ngoai-ngu-ico.php' => 'ngoai-ngu-ico'
];

$fonend_dir = __DIR__ . '/fonend/';
$fixed_count = 0;
$failed = [];

foreach ($pages_to_fix as $filename => $page_key) {
    $filepath = $fonend_dir . $filename;
    
    if (!file_exists($filepath)) {
        $failed[] = "$filename (not found)";
        continue;
    }
    
    $content = file_get_contents($filepath);
    $original = $content;
    
    // Pattern 1: Find banner sections without visibility check
    // Look for: <section class="page-banner"
    $pattern1 = '/(<section\s+class="page-banner"[^>]*>)/i';
    if (preg_match($pattern1, $content, $matches)) {
        // Check if it's already wrapped with visibility check
        $pos = strpos($content, $matches[1]);
        $before = substr($content, max(0, $pos - 200), 200);
        
        if (strpos($before, "is_section_visible('$page_key', 0)") === false) {
            // Add visibility check before banner
            $replacement = "<?php if (is_section_visible('$page_key', 0)): ?>\n" . $matches[1];
            $content = preg_replace($pattern1, $replacement, $content, 1);
            
            // Find closing </section> for banner and add endif
            $sections = preg_split('/(<\/?section[^>]*>)/i', $content, -1, PREG_SPLIT_DELIM_CAPTURE);
            $depth = 0;
            $banner_found = false;
            $result = '';
            
            foreach ($sections as $i => $part) {
                if (preg_match('/<section/i', $part)) {
                    if (!$banner_found && preg_match('/page-banner/i', $part)) {
                        $banner_found = true;
                    }
                    if ($banner_found) $depth++;
                } elseif (preg_match('/<\/section>/i', $part)) {
                    if ($banner_found) {
                        $depth--;
                        if ($depth == 0) {
                            $result .= $part . "\n<?php endif; ?>";
                            $banner_found = false;
                            continue;
                        }
                    }
                }
                $result .= $part;
            }
            $content = $result;
        }
    }
    
    // Save if changed
    if ($content !== $original) {
        file_put_contents($filepath, $content);
        $fixed_count++;
        echo "✅ Fixed: $filename (added banner visibility check)\n";
    } else {
        echo "⏭️  Skipped: $filename (already has visibility check or no banner found)\n";
    }
}

echo "\n=== Summary ===\n";
echo "Fixed: $fixed_count pages\n";
if (!empty($failed)) {
    echo "Failed: " . count($failed) . " pages\n";
    foreach ($failed as $f) {
        echo "  - $f\n";
    }
}
echo "\nDone! Refresh your browser to see changes.\n";
?>
