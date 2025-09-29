<?php
// test-sync.php - Archivo temporal para debug
error_log('🧪 TEST-Sync: Archivo cargado');

add_action('wp_ajax_tiendapro_test_connection', 'test_ajax_connection');
add_action('wp_ajax_nopriv_tiendapro_test_connection', 'test_ajax_connection');

function test_ajax_connection() {
    error_log('🧪 TEST-Sync: Hook AJAX ejecutado');
    wp_die('✅ Test AJAX funcionando');
}